<?php

namespace App\Actions\Sales;

use App\Actions\Credits\CompleteCreditSale;
use App\Exceptions\NoOpenShiftException;
use App\Exceptions\PaymentMismatchException;
use App\Exceptions\PrescriptionNotDispensableException;
use App\Exceptions\SellabilityException;
use App\Models\CreditAccount;
use App\Models\DailyClosing;
use App\Models\DispensingEvent;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Shift;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CurrentShift;
use App\Services\DocumentSequence;
use App\Services\FefoBatchResolver;
use App\Services\LicenceGate;
use App\Services\PriceResolver;
use App\Services\StockMovementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Complete an OTC or non-drug sale inside an open shift on a named till.
 *
 * @uc UC-13
 *
 * @fr FR-3.1, FR-3.2, FR-3.3, FR-3.4, FR-3.5, FR-3.11, FR-2.4
 *
 * @br BR-01, BR-02, BR-03, BR-04, BR-05, BR-20
 *
 * @ac AC-01, AC-02, AC-04, AC-20, AC-22, AC-31, AC-36
 */
class CompleteSale
{
    /**
     * Execute sale transaction atomically with FEFO stock deduction and receipt sequence.
     *
     * @param  User  $user  Cashier executing the sale
     * @param  array<int, array{product_id: int, quantity: int, unit_id?: int|null, batch_id?: int|null, override_reason?: string|null}>  $items
     * @param  array<int, array{method: string, amount: int, reference?: string|null}>  $payments
     * @param  int|null  $prescriptionId  When set, Rx/controlled products are allowed (UC-21)
     *
     * @throws AuthorizationException
     * @throws NoOpenShiftException
     * @throws PaymentMismatchException
     * @throws SellabilityException
     * @throws InvalidArgumentException
     */
    public function execute(
        User $user,
        array $items,
        array $payments,
        string $idempotencyKey,
        ?int $prescriptionId = null,
        ?string $patientName = null,
        ?string $prescriberName = null,
        ?int $customerId = null,
        bool $allowPrescriptionOverride = false,
        bool $syncPrescriptionLines = true,
    ): Sale {
        // 1. Authorisation: SA cannot process sales
        if ($user->isSystemAdmin()) {
            throw new AuthorizationException(__('sales.unauthorized_to_sell'));
        }

        // 1.5. Day lock check (FR-3.10, AC-24)
        if (DailyClosing::isLockedForDate(business_date())) {
            throw new \RuntimeException(__('closing.day_is_locked_error'));
        }

        // 2. Open Shift Check
        $shift = CurrentShift::requireForUser($user);
        if (! $shift->isOpen()) {
            throw new NoOpenShiftException(__('shifts.no_open_shift_error'));
        }

        if (empty($items)) {
            throw new InvalidArgumentException(__('sales.empty_cart_error'));
        }

        if (empty($payments)) {
            throw new InvalidArgumentException(__('sales.empty_payments_error'));
        }

        // 3. Atomically check idempotency and complete sale
        try {
            return DB::transaction(function () use ($user, $shift, $items, $payments, $idempotencyKey, $prescriptionId, $patientName, $prescriberName, $customerId, $allowPrescriptionOverride, $syncPrescriptionLines) {
                // Lock shift row
                $lockedShift = Shift::where('id', $shift->id)->lockForUpdate()->first();
                if (! $lockedShift || ! $lockedShift->isOpen()) {
                    throw new NoOpenShiftException(__('shifts.no_open_shift_error'));
                }

                // Day lock check inside transaction, after shift row is locked
                if (DailyClosing::isLockedForDate(business_date())) {
                    throw new \RuntimeException(__('closing.day_is_locked_error'));
                }

                // E5: Check idempotency key under lock
                $existing = Sale::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing->load(['lines.product', 'lines.batch', 'lines.unit', 'payments', 'shift.till', 'user']);
                }

                // STEP 3: Prescription verification inside action (supports primary prescriptionId and per-line prescription_line_id)
                $prescription = null;
                $touchedPrescriptions = [];
                $prescriptionLinesById = [];
                $prescriptionLineUsage = [];
                $hasAnyLinkedRxLine = $prescriptionId !== null
                    || collect($items)->contains(fn ($it) => ! empty($it['prescription_line_id']));

                if ($hasAnyLinkedRxLine) {
                    $checkRxValidity = function (Prescription $rx) use ($user): void {
                        if (! $rx->isDispensable()) {
                            throw new PrescriptionNotDispensableException(__('prescriptions.not_dispensable', ['status' => $rx->statusLabel()]));
                        }
                        if ($rx->isExpiredForDispensing() || $rx->isExpired()) {
                            throw new PrescriptionNotDispensableException(__('prescriptions.dispensing_expired'));
                        }
                        if (! app(LicenceGate::class)->allows($user, 'prescription.dispense')) {
                            $requiredCategories = array_values(array_filter(
                                (array) setting('prescriptions.licence_categories_allowed', [])
                            ));
                            if ($requiredCategories !== []) {
                                throw new PrescriptionNotDispensableException(__('prescriptions.dispense_refused_licence'));
                            }
                        }
                    };

                    if ($prescriptionId !== null) {
                        $prescription = Prescription::lockForUpdate()->with(['lines.product', 'customer'])->find($prescriptionId);
                        if (! $prescription) {
                            throw new PrescriptionNotDispensableException(__('prescriptions.prescription_not_found'));
                        }
                        $checkRxValidity($prescription);
                        $touchedPrescriptions[$prescription->id] = $prescription;
                        foreach ($prescription->lines as $pl) {
                            $prescriptionLinesById[$pl->id] = $pl;
                        }
                        $customerId ??= $prescription->customer_id;
                        $patientName ??= $prescription->customer?->name;
                        $prescriberName ??= $prescription->prescriber_name;
                    }

                    foreach ($items as $item) {
                        $product = Product::findOrFail($item['product_id']);
                        $needsRx = in_array($product->classification, ['rx', 'controlled'], true);

                        // Resolve the prescription line:
                        // 1. Use the explicit prescription_line_id when provided (multi-medicine / multi-Rx support)
                        // 2. Fall back to matching by product_id on the primary prescription
                        $pLine = null;
                        if (! empty($item['prescription_line_id'])) {
                            $explicitId = (int) $item['prescription_line_id'];
                            if (isset($prescriptionLinesById[$explicitId])) {
                                $pLine = $prescriptionLinesById[$explicitId];
                            } else {
                                $foundLine = \App\Models\PrescriptionLine::with('prescription.customer', 'prescription.lines.product')->find($explicitId);
                                if ($foundLine && $foundLine->prescription) {
                                    $extraRx = $touchedPrescriptions[$foundLine->prescription_id]
                                        ?? Prescription::lockForUpdate()->with(['lines.product', 'customer'])->find($foundLine->prescription_id);
                                    if ($extraRx) {
                                        $checkRxValidity($extraRx);
                                        $touchedPrescriptions[$extraRx->id] = $extraRx;
                                        foreach ($extraRx->lines as $pl) {
                                            $prescriptionLinesById[$pl->id] = $pl;
                                        }
                                        $pLine = $prescriptionLinesById[$explicitId] ?? null;
                                        $prescriptionId ??= $extraRx->id;
                                        $prescription ??= $extraRx;
                                        $customerId ??= $extraRx->customer_id;
                                        $patientName ??= $extraRx->customer?->name;
                                        $prescriberName ??= $extraRx->prescriber_name;
                                    }
                                }
                            }
                        }
                        if (! $pLine && $prescription) {
                            $pLine = $prescription->lines->firstWhere('product_id', $product->id);
                            if ($pLine) {
                                $prescriptionLinesById[$pLine->id] = $pLine;
                            }
                        }

                        if (! $pLine) {
                            if ($needsRx) {
                                throw new PrescriptionNotDispensableException(__('prescriptions.product_not_in_prescription', ['product' => $product->brand]));
                            }
                            continue; // OTC item in a mixed cart — allowed
                        }

                        $unit = ! empty($item['unit_id']) ? ProductUnit::find($item['unit_id']) : null;
                        $factor = $unit ? $unit->factor : 1;
                        $quantityInBaseUnits = max(1, (int) $item['quantity']) * $factor;

                        // Track usage PER LINE (not per product) to handle multi-line prescriptions correctly
                        $alreadyPlanned = $prescriptionLineUsage[$pLine->id] ?? 0;
                        $remaining      = $pLine->remainingQuantity();

                        if (($alreadyPlanned + $quantityInBaseUnits) > $remaining
                            && ! ($allowPrescriptionOverride && ! empty($item['override_reason']))) {
                            throw new PrescriptionNotDispensableException(__('prescriptions.quantity_exceeds_prescribed', [
                                'requested' => $alreadyPlanned + $quantityInBaseUnits,
                                'remaining' => $remaining,
                            ]));
                        }

                        $prescriptionLineUsage[$pLine->id] = $alreadyPlanned + $quantityInBaseUnits;
                    }
                }

                $plannedLines = [];
                $saleTotalSantim = 0;

                // 4. Validate products, prices, FEFO and build planned lines
                foreach ($items as $item) {
                    $product = Product::findOrFail($item['product_id']);

                    // A3: Prescription / Controlled drug restriction
                    if (in_array($product->classification, ['rx', 'controlled'], true) && $prescriptionId === null) {
                        throw new InvalidArgumentException(__('sales.prescription_required_error', ['product' => $product->brand]));
                    }

                    $unit = ! empty($item['unit_id']) ? ProductUnit::findOrFail($item['unit_id']) : null;
                    if ($unit && $unit->product_id !== $product->id) {
                        throw new InvalidArgumentException(__('sales.invalid_product_unit'));
                    }
                    $factor = $unit ? $unit->factor : 1;
                    $quantityInUnit = (int) ($item['quantity'] ?? 0);
                    if ($quantityInUnit <= 0) {
                        throw new InvalidArgumentException(__('sales.quantity_must_be_positive'));
                    }
                    $quantityInBaseUnits = $quantityInUnit * $factor;

                    // FR-1.4: loose / split-pack sale only for products flagged loose_allowed.
                    // Enforced server-side, not only hidden in the UI (BRD: permissions on server).
                    if ($unit && ! $product->loose_allowed) {
                        throw new InvalidArgumentException(__('sales.loose_not_allowed', [
                            'product' => $product->brand,
                        ]));
                    }

                    // Price resolution — prefer per-batch selling_price when set (only on a batch belonging to this product),
                    // fall back to product_prices for the standard case.
                    $overrideBatch = ! empty($item['batch_id'])
                        ? \App\Models\Batch::where('product_id', $product->id)->find((int) $item['batch_id'])
                        : null;
                    $batchSellingPrice = $overrideBatch?->selling_price;

                    if ($batchSellingPrice === null) {
                        // Standard path: resolve from product_prices table
                        $priceRecord = PriceResolver::at($product, $unit);
                        if (! $priceRecord) {
                            throw new InvalidArgumentException(__('sales.no_price_configured', ['product' => $product->brand]));
                        }
                        $unitPriceSantim = (int) $priceRecord->price;
                    } else {
                        // Per-batch override price
                        $unitPriceSantim = (int) $batchSellingPrice;
                    }
                    $lineSubtotal = $quantityInUnit * $unitPriceSantim;
                    $saleTotalSantim += $lineSubtotal;

                    // Resolve FEFO batches (or manual override)
                    $allocations = FefoBatchResolver::resolve(
                        product: $product,
                        requestedQuantity: $quantityInBaseUnits,
                        overrideBatchId: ! empty($item['batch_id']) ? (int) $item['batch_id'] : null,
                        overrideReason: $item['override_reason'] ?? null,
                        actor: $user
                    );

                    // If split across batches, calculate proportional subtotals
                    $totalAllocatedQty = array_sum(array_column($allocations, 'quantity'));
                    $allocatedSubtotal = 0;
                    foreach ($allocations as $idx => $alloc) {
                        $allocQty = $alloc['quantity'];
                        // Proportion of total subtotal for this split
                        if ($idx === count($allocations) - 1) {
                            $allocSubtotal = $lineSubtotal - $allocatedSubtotal;
                        } else {
                            $allocSubtotal = (int) round(($lineSubtotal * $allocQty) / $totalAllocatedQty);
                            $allocatedSubtotal += $allocSubtotal;
                        }

                        // Use explicit prescription_line_id from item when provided
                        $explicitLineId = ! empty($item['prescription_line_id']) ? (int) $item['prescription_line_id'] : null;
                        $matchedPLine = null;
                        if ($explicitLineId && isset($prescriptionLinesById[$explicitLineId])) {
                            $matchedPLine = $prescriptionLinesById[$explicitLineId];
                        }
                        if (! $matchedPLine && $prescription) {
                            $matchedPLine = $prescription->lines->firstWhere('product_id', $product->id);
                        }

                        $plannedLines[] = [
                            'product_id'           => $product->id,
                            'unit_id'              => $unit?->id,
                            'batch_id'             => $alloc['batch']->id,
                            'batch'                => $alloc['batch'],
                            'prescription_line_id' => $matchedPLine?->id,
                            'quantity'             => $allocQty,
                            'unit_price'           => $unitPriceSantim,
                            'subtotal'             => $allocSubtotal,
                            'is_fefo_override'     => $alloc['is_override'],
                            'override_reason'      => $alloc['override_reason'],
                        ];
                    }
                }

                // 5. Payment reconciliation (E3, AC-22)
                $totalPaymentsSantim = 0;
                foreach ($payments as $payment) {
                    $amount = (int) $payment['amount'];
                    if ($amount <= 0) {
                        throw new InvalidArgumentException(__('sales.payment_amount_invalid'));
                    }
                    $totalPaymentsSantim += $amount;
                }

                if ($totalPaymentsSantim !== $saleTotalSantim) {
                    throw new PaymentMismatchException(__('sales.payment_mismatch_error', [
                        'total' => number_format($saleTotalSantim / 100, 2),
                        'paid' => number_format($totalPaymentsSantim / 100, 2),
                    ]));
                }

                // 5b. Credit payment validation (UC-26 FR-5.3)
                $creditAmount = 0;
                $creditAccount = null;
                foreach ($payments as $payment) {
                    if (($payment['method'] ?? '') === 'credit') {
                        $creditAmount += (int) $payment['amount'];
                    }
                }

                if ($creditAmount > 0) {
                    if (! $customerId) {
                        throw new InvalidArgumentException(__('credits.no_credit_account'));
                    }

                    $creditAccount = CreditAccount::where('customer_id', $customerId)->first();
                    if (! $creditAccount) {
                        throw new InvalidArgumentException(__('credits.no_credit_account'));
                    }

                    if (! $creditAccount->hasRoom($creditAmount)) {
                        throw new \RuntimeException(__('credits.credit_limit_exceeded', [
                            'available' => number_format($creditAccount->availableCredit() / 100, 2),
                            'requested' => number_format($creditAmount / 100, 2),
                        ]));
                    }
                }

                // 6. Generate sequential gapless receipt number
                $receiptNo = DocumentSequence::next('sale', 'REC');

                // 7. Create Sale record
                $sale = Sale::create([
                    'receipt_no' => $receiptNo,
                    'shift_id' => $shift->id,
                    'user_id' => $user->id,
                    'customer_id' => $customerId,
                    'prescription_id' => $prescriptionId,
                    'status' => 'completed',
                    'total' => $saleTotalSantim,
                    'idempotency_key' => $idempotencyKey,
                    'reprint_count' => 0,
                    'completed_at' => now(),
                ]);

                // 8. Create Sale Lines and post stock movements
                $saleLineCols = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing('sale_lines'));
                $hasDispensingEvents = \Illuminate\Support\Facades\Schema::hasTable('dispensing_events');
                foreach ($plannedLines as $lineData) {
                    SaleLine::create(array_intersect_key([
                        'sale_id'              => $sale->id,
                        'product_id'           => $lineData['product_id'],
                        'unit_id'              => $lineData['unit_id'],
                        'batch_id'             => $lineData['batch_id'],
                        'prescription_line_id' => $lineData['prescription_line_id'] ?? null,
                        'batch_no'             => $lineData['batch']->batch_no,
                        'batch_expiry_date'    => $lineData['batch']->expiry_date,
                        'quantity'             => $lineData['quantity'],
                        'unit_price'           => $lineData['unit_price'],
                        'unit_cost'            => $lineData['batch']->unit_cost,
                        'subtotal'             => $lineData['subtotal'],
                        'is_fefo_override'     => $lineData['is_fefo_override'],
                        'override_reason'      => $lineData['override_reason'],
                    ], $saleLineCols));

                    // Post stock movement deduction (BR-04)
                    StockMovementService::post(
                        batch: $lineData['batch'],
                        signedQuantity: -$lineData['quantity'],
                        type: 'sale',
                        source: $sale,
                        user: $user,
                        status: 'sellable',
                        locationId: null,
                        description: "Sale {$receiptNo}",
                        secondPerson: null,
                        patientName: $patientName,
                        prescriberName: $prescriberName
                    );

                    if (! empty($touchedPrescriptions) && $syncPrescriptionLines) {
                        // Prefer explicit prescription_line_id from the item, fall back to product match
                        $pLine = null;
                        if (! empty($lineData['prescription_line_id'])) {
                            $pLine = $prescriptionLinesById[(int) $lineData['prescription_line_id']] ?? null;
                        }
                        if (! $pLine && $prescription) {
                            $pLine = $prescription->lines->firstWhere('product_id', $lineData['product_id']);
                        }
                        if ($pLine) {
                            $dispensed = (int) $lineData['quantity'];
                            $pLine->quantity_dispensed = (int) $pLine->quantity_dispensed + $dispensed;
                            if ($pLine->remaining_quantity !== null) {
                                $pLine->remaining_quantity = max(0, (int) $pLine->remaining_quantity - $dispensed);
                            }
                            $pLine->save();

                            if ($hasDispensingEvents) {
                                DispensingEvent::create([
                                    'prescription_line_id' => $pLine->id,
                                    'batch_id' => $lineData['batch_id'],
                                    'quantity' => $dispensed,
                                    'user_id' => $user->id,
                                    'sale_id' => $sale->id,
                                    'dispensed_at' => now(),
                                ]);
                            }
                        }
                    }
                }

                if (! empty($touchedPrescriptions) && $syncPrescriptionLines) {
                    foreach ($touchedPrescriptions as $touchedRx) {
                        $touchedRx->refresh();
                        $allDone = $touchedRx->lines->every(fn ($l) => $l->remainingQuantity() <= 0);
                        $targetStatus = $allDone
                            ? Prescription::STATUS_FULLY_DISPENSED
                            : Prescription::STATUS_PARTIALLY_DISPENSED;

                        if ($touchedRx->status !== $targetStatus) {
                            $touchedRx->transitionStatus(
                                $targetStatus,
                                $user,
                                "Dispensed via POS sale {$receiptNo}"
                            );
                        }
                    }
                }

                // 9. Record Payments
                $hasPmTable = \Illuminate\Support\Facades\Schema::hasTable('payment_methods');
                $paymentCols = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing('payments'));
                foreach ($payments as $paymentData) {
                    $methodCode = $paymentData['method'];
                    $pmModel = $hasPmTable ? PaymentMethod::where('code', $methodCode)->first() : null;

                    Payment::create(array_intersect_key([
                        'sale_id' => $sale->id,
                        'payment_method_id' => $pmModel?->id,
                        'method' => $methodCode,
                        'amount' => (int) $paymentData['amount'],
                        'reference' => ! empty($paymentData['reference']) ? trim($paymentData['reference']) : null,
                    ], $paymentCols));
                }

                // 9b. Charge credit account if applicable (UC-26)
                if ($creditAmount > 0 && $creditAccount) {
                    (new CompleteCreditSale)->execute($user, $sale, $creditAccount);
                }

                // 10. Audit log (BR-15)
                AuditLogger::record(
                    action: 'sale.completed',
                    subject: $sale,
                    old: [],
                    new: [
                        'receipt_no' => $sale->receipt_no,
                        'total' => $sale->total,
                        'shift_id' => $shift->id,
                        'lines_count' => count($plannedLines),
                        'payments_count' => count($payments),
                    ],
                    metadata: [
                        'total_etb' => $sale->totalEtb(),
                        'receipt_no' => $sale->receipt_no,
                    ],
                    user: $user,
                    description: "Sale {$sale->receipt_no} completed for {$sale->totalEtb()} ETB"
                );

                return $sale->load(['lines.product', 'lines.batch', 'lines.unit', 'payments', 'shift.till', 'user']);
            });
        } catch (UniqueConstraintViolationException $e) {
            $existing = Sale::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing->load(['lines.product', 'lines.batch', 'lines.unit', 'payments', 'shift.till', 'user']);
            }

            throw $e;
        }
    }
}
