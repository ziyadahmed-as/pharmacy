<?php

namespace App\Actions\Prescriptions;

use App\Models\Customer;
use App\Models\Prescriber;
use App\Models\Prescription;
use App\Models\PrescriptionLine;
use App\Models\Product;
use App\Models\ProductUnit;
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
        ?int $prescriberId = null,
    ): array {
        if (! $user->hasPermission('prescriptions.register')) {
            throw new \Illuminate\Auth\Access\AuthorizationException(__('prescriptions.unauthorized_to_register'));
        }

        if (empty($lines)) {
            throw new InvalidArgumentException(__('prescriptions.at_least_one_line_required'));
        }

        $prescriber = null;
        if ($prescriberId) {
            $prescriber = Prescriber::find($prescriberId);
            if ($prescriber) {
                $prescriberName = $prescriber->name;
                if (! empty($prescriber->licence_number)) {
                    $prescriberRegNo = $prescriber->licence_number;
                }
            }
        } elseif (Schema::hasTable('prescribers')) {
            $prescriber = Prescriber::where('licence_number', trim($prescriberRegNo))
                ->whereNotNull('licence_number')
                ->where('licence_number', '!=', '')
                ->first()
                ?? Prescriber::where('name', trim($prescriberName))->first();
            if ($prescriber) {
                $prescriberId = $prescriber->id;
            }
        }

        $prescriberName = trim($prescriberName);
        if ($prescriberName === '') {
            throw new InvalidArgumentException(__('prescriptions.prescriber_name_required'));
        }

        $prescriberRegNo = trim($prescriberRegNo);
        if ($prescriberRegNo === '') {
            throw new InvalidArgumentException(__('prescriptions.prescriber_reg_no_required'));
        }

        // Validate and merge duplicate (product_id, unit_id) entries cleanly before touching the DB
        $mergedByKey = [];
        foreach ($lines as $index => $line) {
            $product = Product::with('units')->find($line['product_id'] ?? null);
            if (! $product) {
                throw new InvalidArgumentException("Line " . ($index + 1) . ": " . __('prescriptions.product_not_found'));
            }

            if (! $product->is_active) {
                throw new InvalidArgumentException("Product \"{$product->brand}\" is inactive.");
            }

            if ($product->classification === 'non_drug') {
                throw new InvalidArgumentException("Product \"{$product->brand}\" is a non-drug item and does not belong on a prescription.");
            }

            $unit = ! empty($line['unit_id']) ? ProductUnit::find((int) $line['unit_id']) : null;
            if ($unit && $unit->product_id !== $product->id) {
                throw new InvalidArgumentException(__('sales.invalid_product_unit'));
            }
            if ($unit && ! $product->loose_allowed) {
                throw new InvalidArgumentException(__('sales.loose_not_allowed', ['product' => $product->brand]));
            }

            $dose = trim((string) ($line['dose'] ?? ''));
            if ($dose === '') {
                $dose = '—'; // allow blank dose at POS express entry
            }

            $qty = (int) ($line['quantity'] ?? 0);
            if ($qty <= 0) {
                throw new InvalidArgumentException(__('prescriptions.quantity_must_be_positive'));
            }

            $dedupeKey = $product->id . ':' . ($unit?->id ?? 'base');
            if (isset($mergedByKey[$dedupeKey])) {
                $mergedByKey[$dedupeKey]['qty'] += $qty;
                continue;
            }

            $mergedByKey[$dedupeKey] = [
                'product'      => $product,
                'unit'         => $unit,
                'dose'         => $dose,
                'frequency'    => trim((string) ($line['frequency'] ?? '')) ?: null,
                'route'        => trim((string) ($line['route'] ?? '')) ?: null,
                'duration'     => trim((string) ($line['duration'] ?? '')) ?: null,
                'instructions' => trim((string) ($line['instructions'] ?? '')) ?: null,
                'qty'          => $qty,
            ];
        }

        // Enforce controlled-drug licence requirement & validate FEFO eligible stock per line
        $hasControlled = false;
        $validatedLines = [];
        foreach ($mergedByKey as $entry) {
            /** @var Product $product */
            $product = $entry['product'];
            /** @var ProductUnit|null $unit */
            $unit = $entry['unit'];
            $factor = $unit ? max(1, (int) $unit->factor) : 1;
            $qtyInBase = $entry['qty'] * $factor;

            if ($product->classification === 'controlled') {
                $hasControlled = true;
            }

            $availableStock = FefoBatchResolver::getAvailableStock($product);
            if ($availableStock <= 0) {
                throw new InvalidArgumentException("Product \"{$product->brand}\" currently has no eligible sellable stock.");
            }
            if ($qtyInBase > $availableStock) {
                throw new InvalidArgumentException("Prescribed quantity ({$qtyInBase}) for \"{$product->brand}\" exceeds available sellable stock ({$availableStock}).");
            }

            $allocations = FefoBatchResolver::previewAllocations($product, $qtyInBase);
            $primaryBatch = $allocations[0]['batch'] ?? null;

            $entry['qty_in_base'] = $qtyInBase;
            $entry['suggested_batch_no'] = $primaryBatch?->batch_no;
            $entry['suggested_expiry_date'] = $primaryBatch?->expiry_date?->toDateString();
            $entry['allocations'] = $allocations;
            $validatedLines[] = $entry;
        }

        if ($hasControlled && trim((string) ($prescriber?->licence_number ?? $prescriberRegNo)) === '') {
            throw new InvalidArgumentException(__('prescriptions.controlled_requires_prescriber_licence', [
                'default' => 'Prescriptions containing controlled substances require a prescriber with a valid licence number.',
            ]));
        }

        return DB::transaction(function () use (
            $user, $patientData, $prescriberId, $prescriberName, $prescriberRegNo,
            $prescriptionDate, $hospitalName, $validatedLines, $scanPath
        ) {
            // Resolve or create customer
            $customer = $this->resolveCustomer($patientData);

            // Create prescription, pre-verified for express dispensing
            $prescriptionNumber = DocumentSequence::next('prescription', 'RX');

            $prescription = Prescription::create([
                'prescription_number'        => $prescriptionNumber,
                'customer_id'                => $customer?->id,
                'prescriber_id'              => $prescriberId,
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
                    'product_id'            => $product->id,
                    'dose'                  => $vLine['dose'],
                    'frequency'             => $vLine['frequency'],
                    'route'                 => $vLine['route'],
                    'duration'              => $vLine['duration'],
                    'instructions'          => $vLine['instructions'],
                    'suggested_batch_no'    => $vLine['suggested_batch_no'],
                    'suggested_expiry_date' => $vLine['suggested_expiry_date'],
                    'quantity_prescribed'   => $vLine['qty_in_base'],
                    'quantity_dispensed'    => 0,
                    'remaining_quantity'    => $vLine['qty_in_base'],
                    'refills_allowed'       => 0,
                    'refills_used'          => 0,
                ], $lineCols));

                // Build cart entry for this line
                $cartEntry = $this->buildCartEntry($product, $pLine, $vLine['qty'], $vLine['unit'], $warnings);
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
    private function buildCartEntry(Product $product, PrescriptionLine $pLine, int $qtyInChosenUnit, ?ProductUnit $unit, array &$warnings): ?array
    {
        $eligibleBatches = FefoBatchResolver::getEligibleBatches($product);
        $availableStock  = $eligibleBatches->sum(fn ($b) => FefoBatchResolver::batchAvailableQuantity($b));

        if ($availableStock <= 0) {
            $warnings[] = "Prescribed product \"{$product->brand}\" currently has no eligible sellable stock and was not added to the cart.";
            return null;
        }

        $priceRecord = PriceResolver::at($product, $unit);
        if (! $priceRecord) {
            $warnings[] = "No selling price configured for \"{$product->brand}\". Add a price in the catalogue before selling.";
            return null;
        }

        $factor = $unit ? max(1, (int) $unit->factor) : 1;
        $maxUnitsFromStock = intdiv($availableStock, $factor);
        $qtyToLoad = max(1, min($qtyInChosenUnit, max(1, $maxUnitsFromStock)));
        $qtyInBase = $qtyToLoad * $factor;

        $allocations = FefoBatchResolver::previewAllocations($product, $qtyInBase);
        $earliest    = $allocations[0]['batch'] ?? $eligibleBatches->first();

        $batchesData = $eligibleBatches->map(fn ($b) => [
            'id'       => $b->id,
            'batch_no' => $b->batch_no,
            'expiry'   => $b->expiry_date?->format('Y-m-d') ?? '-',
            'stock'    => FefoBatchResolver::batchAvailableQuantity($b),
            'supplier' => $b->supplier_name ?? '—',
        ])->all();

        $fefoAllocations = array_map(fn ($a) => [
            'batch_id' => $a['batch']->id,
            'batch_no' => $a['batch']->batch_no,
            'expiry'   => $a['batch']->expiry_date?->format('Y-m-d') ?? '-',
            'supplier' => $a['batch']->supplier_name ?? '—',
            'quantity' => $a['quantity'],
        ], $allocations);

        $unitsData = [];
        if ($product->loose_allowed && $product->relationLoaded('units') && $product->units->isNotEmpty()) {
            foreach ($product->units as $u) {
                $unitsData[] = [
                    'id'     => $u->id,
                    'name'   => $u->name,
                    'factor' => $u->factor,
                ];
            }
        }

        return [
            'temp_id'               => (string) \Illuminate\Support\Str::uuid(),
            'product_id'            => $product->id,
            'brand'                 => $product->brand,
            'generic_name'          => $product->generic_name ?? '',
            'strength'              => $product->strength,
            'dosage_form'           => $product->dosage_form,
            'classification'        => $product->classification,
            'prescription_required' => (bool) $product->prescription_required || in_array($product->classification, ['rx', 'controlled'], true),
            'unit_id'               => $unit?->id,
            'unit_name'             => $unit ? $unit->name : ($product->unit ?: 'piece'),
            'unit_factor'           => $factor,
            'available_units'       => $unitsData,
            'quantity'              => $qtyToLoad,
            'quantity_prescribed'   => (int) $pLine->quantity_prescribed,
            'unit_price'            => (int) $priceRecord->price,
            'subtotal'              => $qtyToLoad * (int) $priceRecord->price,
            'batch_id'              => $earliest->id,
            'batch_no'              => $earliest->batch_no,
            'expiry_date'           => $earliest->expiry_date?->format('Y-m-d') ?? '-',
            'supplier_name'         => $earliest->supplier_name ?? '—',
            'fefo_allocations'      => $fefoAllocations,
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
