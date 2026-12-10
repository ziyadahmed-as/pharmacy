<?php

namespace App\Services;

use App\Exceptions\FefoOverrideException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\SellabilityException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\QuarantineRecord;
use App\Models\Recall;
use App\Models\RecallBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves batches for stock issue according to First-Expired, First-Out (FEFO).
 *
 * @uc UC-13
 *
 * @fr FR-3.2, FR-2.4
 *
 * @br BR-01, BR-02
 *
 * @ac AC-02
 */
class FefoBatchResolver
{
    /**
     * Retrieve all eligible, sellable batches for a product ordered by expiry ascending (FEFO).
     *
     * @return Collection<int, Batch>
     */
    public static function getEligibleBatches(Product $product): Collection
    {
        // 1. Recalled batches must not be eligible (via open QuarantineRecord or open RecallBatch)
        $recalledBatchIds = QuarantineRecord::where('status', QuarantineRecord::STATUS_OPEN)
            ->where('reason', QuarantineRecord::REASON_RECALLED)
            ->pluck('batch_id');

        // Guard: recall_batches may not exist on a partially-migrated schema.
        if (\Illuminate\Support\Facades\Schema::hasTable('recall_batches')
            && \Illuminate\Support\Facades\Schema::hasTable('recalls')) {
            $recalledBatchIds = $recalledBatchIds->merge(
                RecallBatch::whereHas('recall', fn ($q) => $q->where('status', Recall::STATUS_OPEN))
                    ->pluck('batch_id')
            );
        }

        $recalledBatchIds = $recalledBatchIds->unique()->all();

        $hasBatchCols = \Illuminate\Support\Facades\Schema::hasColumn('batches', 'quantity_on_hand')
            && \Illuminate\Support\Facades\Schema::hasColumn('batches', 'status');

        return Batch::query()
            ->where('product_id', $product->id)
            ->where('expiry_date', '>', now())
            ->when($hasBatchCols, function ($q) {
                $q->where('quantity_on_hand', '>', 0)
                  ->where('status', Batch::STATUS_SELLABLE);
            }, function ($q) {
                $q->whereHas('stocks', fn ($sq) => $sq->where('status', 'sellable')->where('quantity', '>', 0))
                  ->with(['stocks' => fn ($sq) => $sq->where('status', 'sellable')]);
            })
            ->whereNotIn('id', $recalledBatchIds)
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Resolve available sellable quantity for a single batch across SSOT and batch_stocks schemas.
     */
    public static function batchAvailableQuantity(Batch $batch): int
    {
        return (int) ($batch->quantity_on_hand ?? (
            $batch->relationLoaded('stocks')
                ? $batch->stocks->where('status', 'sellable')->sum('quantity')
                : $batch->stocks()->where('status', 'sellable')->sum('quantity')
        ));
    }

    /**
     * Total eligible sellable quantity across all non-expired, non-quarantined, non-recalled batches.
     */
    public static function getAvailableStock(Product $product): int
    {
        return self::getEligibleBatches($product)
            ->sum(fn (Batch $b) => self::batchAvailableQuantity($b));
    }

    /**
     * Preview FEFO batch allocations without executing a sale (no SellabilityGuard side-effects).
     *
     * @return array<int, array{batch: Batch, quantity: int}>
     */
    public static function previewAllocations(Product $product, int $requestedQuantity): array
    {
        $eligibleBatches = self::getEligibleBatches($product);
        $allocations = [];
        $remainingNeeded = max(0, $requestedQuantity);

        foreach ($eligibleBatches as $batch) {
            if ($remainingNeeded <= 0) {
                break;
            }

            $batchSellable = self::batchAvailableQuantity($batch);
            if ($batchSellable <= 0) {
                continue;
            }

            $take = min($remainingNeeded, $batchSellable);
            $allocations[] = [
                'batch' => $batch,
                'quantity' => $take,
            ];
            $remainingNeeded -= $take;
        }

        return $allocations;
    }

    /**
     * Resolve batch allocations for a given requested quantity in base units.
     * Splits across multiple batches if necessary under FEFO.
     * If an override batch is chosen, requires a non-empty reason and audits the override.
     *
     * @param  int  $requestedQuantity  In base units
     * @return array<int, array{batch: Batch, quantity: int, is_override: bool, override_reason: ?string}>
     *
     * @throws InsufficientStockException
     * @throws FefoOverrideException
     * @throws SellabilityException
     */
    public static function resolve(
        Product $product,
        int $requestedQuantity,
        ?int $overrideBatchId = null,
        ?string $overrideReason = null,
        ?User $actor = null
    ): array {
        $user = $actor ?? Auth::user();

        // 1. Manual Batch Override (A2)
        if ($overrideBatchId !== null) {
            $eligible = self::getEligibleBatches($product);
            $earliest = $eligible->first();

            $isDifferentFromEarliest = (! $earliest || $earliest->id !== $overrideBatchId);

            $trimmedReason = trim((string) $overrideReason);
            if ($isDifferentFromEarliest && $trimmedReason === '') {
                throw new FefoOverrideException(__('sales.fefo_override_reason_required'));
            }

            $batch = Batch::with(['batchStocks' => fn ($q) => $q->where('status', 'sellable')])
                ->where('product_id', $product->id)
                ->findOrFail($overrideBatchId);

            // Guard check
            SellabilityGuard::check($product, $batch, $requestedQuantity, $user, 'sell');

            $availableSellable = (int) ($batch->quantity_on_hand ?? $batch->stocks()->where('status', 'sellable')->sum('quantity'));
            if ($availableSellable < $requestedQuantity) {
                throw new InsufficientStockException(__('sales.insufficient_batch_stock', [
                    'batch' => $batch->batch_no,
                    'available' => $availableSellable,
                    'requested' => $requestedQuantity,
                ]));
            }

            if ($isDifferentFromEarliest) {
                AuditLogger::record(
                    action: 'sale.fefo_override',
                    subject: $batch,
                    old: ['default_batch_id' => $earliest?->id, 'default_batch_no' => $earliest?->batch_no],
                    new: ['selected_batch_id' => $batch->id, 'selected_batch_no' => $batch->batch_no, 'reason' => $trimmedReason],
                    metadata: [
                        'product_id' => $product->id,
                        'brand' => $product->brand,
                        'quantity' => $requestedQuantity,
                        'reason' => $trimmedReason,
                    ],
                    user: $user,
                    description: "FEFO batch override for {$product->brand}: chosen {$batch->batch_no} instead of {$earliest?->batch_no} with reason: {$trimmedReason}"
                );
            }

            return [
                [
                    'batch' => $batch,
                    'quantity' => $requestedQuantity,
                    'is_override' => $isDifferentFromEarliest,
                    'override_reason' => $isDifferentFromEarliest ? $trimmedReason : null,
                ],
            ];
        }

        // 2. Default FEFO resolution
        $eligibleBatches = self::getEligibleBatches($product);
        $totalAvailable = 0;
        foreach ($eligibleBatches as $b) {
            $totalAvailable += (int) ($b->quantity_on_hand ?? $b->stocks()->where('status', 'sellable')->sum('quantity'));
        }

        if ($totalAvailable < $requestedQuantity) {
            throw new InsufficientStockException(__('sales.insufficient_product_stock', [
                'product' => $product->brand,
                'available' => $totalAvailable,
                'requested' => $requestedQuantity,
            ]));
        }

        $allocations = [];
        $remainingNeeded = $requestedQuantity;

        foreach ($eligibleBatches as $batch) {
            $batchSellable = (int) ($batch->quantity_on_hand ?? $batch->stocks()->where('status', 'sellable')->sum('quantity'));
            if ($batchSellable <= 0) {
                continue;
            }

            $take = min($remainingNeeded, $batchSellable);

            // Re-verify with SellabilityGuard
            SellabilityGuard::check($product, $batch, $take, $user, 'sell');

            $allocations[] = [
                'batch' => $batch,
                'quantity' => $take,
                'is_override' => false,
                'override_reason' => null,
            ];

            $remainingNeeded -= $take;
            if ($remainingNeeded <= 0) {
                break;
            }
        }

        return $allocations;
    }
}
