<?php

namespace App\Actions\Prescriptions;

use App\Models\Customer;
use App\Models\Prescription;
use App\Models\PrescriptionLine;
use App\Models\Product;
use App\Models\User;
use App\Services\ActingRole;
use App\Services\AuditLogger;
use App\Services\DocumentSequence;
use App\Services\FefoBatchResolver;
use App\Services\PriceResolver;
use App\Services\ProductImageService;
use App\Services\SellabilityGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Register a new prescription with multiple medicine lines (already verified)
 * and return the full POS cart payload ready for CompleteSale.
 *
 * This is the "express" dispensing path:
 *   Register Prescription → Verify inline → Populate POS cart → Pay
 *
 * Prescription is created in STATUS_VERIFIED so the POS can dispense
 * immediately without a separate verification step.
 *
 * @uc UC-19 (extended), UC-21
 */
class RegisterAndLoadCart
{
    /**
     * @param  User  $user  Cashier / pharmacist executing the registration
     * @param  array{name?: string, phone?: string, customer_id?: int|null}  $patientData
     * @param  string  $prescriberName
     * @param  string  $prescriberRegNo
     * @param  string  $prescriptionDate  Y-m-d
     * @param  string|null  $hospitalName
     * @param  array<int, array{product_id: int, dose: string, quantity: int, frequency?: string, route?: string, duration?: string, instructions?: string}>  $lines
     * @param  string|null  $scanPath  Already-stored private disk path
     *
     * @return array{prescription: Prescription, cart: list<array<string,mixed>>, warnings: list<string>}
     *
     * @throws InvalidArgumentException
     */
    public function execute(
        User $user,
        array $patientData,
        string $prescriberName,
        string $prescriberRegNo,
        string $prescriptionDate,
        ?string $hospitalName,
        array $lines,
        ?string $scanPath = null,
    ): array {
        if (! $user->hasPermission('prescriptions.register')) {
            throw new \Illuminate\Auth\Access\AuthorizationException(__('prescriptions.unauthorized_to_register'));
        }

        if (empty($lines)) {
            throw new InvalidArgumentException(__('prescriptions.at_least_one_line_required'));
        }

        $prescriberName = trim($prescriberName);
        if ($prescriberName === '') {
            throw new InvalidArgumentException(__('prescriptions.prescriber_name_required'));
        }

        $prescriberRegNo = trim($prescriberRegNo);
        if ($prescriberRegNo === '') {
            throw new InvalidArgumentException(__('prescriptions.prescriber_reg_no_required'));
        }

        // Validate all lines before touching the DB
        $validatedLines = [];
        foreach ($lines as $index => $line) {
            $product = Product::find($line['product_id'] ?? null);
            if (! $product) {
                throw new InvalidArgumentException("Line " . ($index + 1) . ": " . __('prescriptions.product_not_found'));
            }

            if (! $product->is_active) {
                throw new InvalidArgumentException("Product \"{$product->brand}\" is inactive.");
            }

            if (! in_array($product->classification, ['rx', 'controlled'], true)) {
                throw new InvalidArgumentException(__('prescriptions.only_rx_controlled_allowed', [
                    'product' => $product->brand,
                ]));
            }

            $dose = trim((string) ($line['dose'] ?? ''));
            if ($dose === '') {
                $dose = '—'; // allow blank dose at POS express entry
            }

            $qty = (int) ($line['quantity'] ?? 0);
            if ($qty <= 0) {
                throw new InvalidArgumentException(__('prescriptions.quantity_must_be_positive'));
            }

            $validatedLines[] = [
                'product'       => $product,
                'dose'          => $dose,
                'frequency'     => trim((string) ($line['frequency'] ?? '')) ?: null,
                'route'         => trim((string) ($line['route'] ?? '')) ?: null,
                'duration'      => trim((string) ($line['duration'] ?? '')) ?: null,
                'instructions'  => trim((string) ($line['instructions'] ?? '')) ?: null,
                'qty'           => $qty,
            ];
        }

        return DB::transaction(function () use (
            $user, $patientData, $prescriberName, $prescriberRegNo,
            $prescriptionDate, $hospitalName, $validatedLines, $scanPath
        ) {
            // Resolve or create customer
            $customer = $this->resolveCustomer($patientData);

            // Create prescription, pre-verified for express dispensing
            $prescriptionNumber = DocumentSequence::next('prescription', 'RX');

            $prescription = Prescription::create([
                'prescription_number'        => $prescriptionNumber,
                'customer_id'                => $customer?->id,
                'prescriber_name'            => $prescriberName,
                'prescriber_registration_no' => $prescriberRegNo,
                'doctor_name'                => $prescriberName,
                'hospital_name'              => $hospitalName ?: null,
                'prescription_date'          => $prescriptionDate,
                'status'                     => Prescription::STATUS_VERIFIED,
                'scan_path'                  => $scanPath,
                'created_by'                 => $user->id,
                'verified_by'                => $user->id,
                'verified_at'                => now(),
            ]);

            // Status history: registered → verified in one step (express POS dispensing)
            $roleUsed = ActingRole::for($user)?->value;
            $prescription->statusHistory()->createMany([
                [
                    'from_status' => null,
                    'to_status'   => Prescription::STATUS_REGISTERED,
                    'user_id'     => $user->id,
                    'role_used'   => $roleUsed,
                    'notes'       => 'Registered via POS express dispensing',
                ],
                [
                    'from_status' => Prescription::STATUS_REGISTERED,
                    'to_status'   => Prescription::STATUS_VERIFIED,
                    'user_id'     => $user->id,
                    'role_used'   => $roleUsed,
                    'notes'       => 'Auto-verified at POS by dispensing pharmacist',
                ],
            ]);

            // Create all prescription lines
            $lineCols = array_flip(Schema::getColumnListing('prescription_lines'));
            $cartItems    = [];
            $warnings     = [];

            foreach ($validatedLines as $vLine) {
                $product = $vLine['product'];

                $pLine = $prescription->lines()->create(array_intersect_key([
                    'product_id'          => $product->id,
                    'dose'                => $vLine['dose'],
                    'frequency'           => $vLine['frequency'],
                    'route'               => $vLine['route'],
                    'duration'            => $vLine['duration'],
                    'instructions'        => $vLine['instructions'],
                    'quantity_prescribed' => $vLine['qty'],
                    'quantity_dispensed'  => 0,
                    'remaining_quantity'  => $vLine['qty'],
                    'refills_allowed'     => 0,
                    'refills_used'        => 0,
                ], $lineCols));

                // Build cart entry for this line
                $cartEntry = $this->buildCartEntry($product, $pLine, $vLine['qty'], $warnings);
                if ($cartEntry !== null) {
                    $cartItems[] = $cartEntry;
                }
            }

            AuditLogger::record(
                action: 'prescription.registered',
                subject: $prescription,
                old: [],
                new: [
                    'prescription_number' => $prescription->prescription_number,
                    'prescriber'          => $prescriberName,
                    'lines_count'         => count($validatedLines),
                    'created_from'        => 'pos_express',
                ],
                user: $user,
                description: "Express prescription {$prescription->prescription_number} registered and verified by {$user->name}"
            );

            return [
                'prescription' => $prescription,
                'cart'         => $cartItems,
                'warnings'     => $warnings,
            ];
        });
    }

    /**
     * Build a POS cart array entry for one prescription line.
     * Returns null and appends to $warnings if the product has no stock or price.
     *
     * @param  list<string>  $warnings  Passed by reference
     */
    private function buildCartEntry(Product $product, PrescriptionLine $pLine, int $qty, array &$warnings): ?array
    {
        $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
        $availableStock  = $eligibleBatches->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));

        if ($availableStock <= 0) {
            $warnings[] = "Prescribed product \"{$product->brand}\" currently has no eligible sellable stock and was not added to the cart.";
            return null;
        }

        $priceRecord = PriceResolver::at($product, null);
        if (! $priceRecord) {
            $warnings[] = "No selling price configured for \"{$product->brand}\". Add a price in the catalogue before selling.";
            return null;
        }

        $qtyToLoad = min($qty, $availableStock);
        $earliest  = $eligibleBatches->first();

        $batchesData = $eligibleBatches->map(fn ($b) => [
            'id'       => $b->id,
            'batch_no' => $b->batch_no,
            'expiry'   => $b->expiry_date?->format('Y-m-d') ?? '-',
            'stock'    => FefoBatchResolver::batchAvailableQuantity($b),
            'supplier' => $b->supplier_name ?? '—',
        ])->all();

        return [
            'temp_id'               => (string) \Illuminate\Support\Str::uuid(),
            'product_id'            => $product->id,
            'brand'                 => $product->brand,
            'generic_name'          => $product->generic_name ?? '',
            'classification'        => $product->classification,
            'prescription_required' => false,
            'unit_id'               => null,
            'unit_name'             => $product->unit ?: 'piece',
            'available_units'       => [],
            'quantity'              => $qtyToLoad,
            'unit_price'            => (int) $priceRecord->price,
            'subtotal'              => $qtyToLoad * (int) $priceRecord->price,
            'batch_id'              => $earliest->id,
            'batch_no'              => $earliest->batch_no,
            'expiry_date'           => $earliest->expiry_date?->format('Y-m-d') ?? '-',
            'supplier_name'         => $earliest->supplier_name ?? '—',
            'is_fefo_override'      => false,
            'override_reason'       => null,
            'available_batches'     => $batchesData,
            'thumbnail_url'         => ProductImageService::thumbnailUrl($product->thumbnail_path ?? null),
            'rx_linked'             => true,
            'prescription_line_id'  => $pLine->id,
        ];
    }

    private function resolveCustomer(array $patientData): ?Customer
    {
        if (! empty($patientData['customer_id'])) {
            return Customer::find((int) $patientData['customer_id']);
        }

        $name  = trim((string) ($patientData['name'] ?? ''));
        $phone = trim((string) ($patientData['phone'] ?? ''));

        if ($name === '' && $phone === '') {
            return null;
        }

        // Try to find by phone first (most unique identifier)
        if ($phone !== '') {
            $existing = Customer::where('phone', $phone)->first();
            if ($existing) {
                return $existing;
            }
        }

        // Create new customer if we have enough data
        if ($name !== '') {
            return Customer::create([
                'name'  => $name,
                'phone' => $phone ?: null,
            ]);
        }

        return null;
    }
}
