<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Query object for Stock on Hand (UC-11 Step 1).
 * Supports search (name, generic, barcode), filters (low_stock, near_expiry, expired, quarantine).
 * Strictly hides buying price and buying value from users without cost.view permission (BR-06).
 *
 * @uc UC-11 @fr FR-2.10, 7.2 @br BR-06 @ac AC-16
 */
class StockOnHandQuery
{
    /**
     * @param array{
     *     search?: ?string,
     *     filter?: ?string,
     *     category_id?: ?int,
     * } $filters
     */
    public function __construct(private array $filters = []) {}

    public function builder(?User $viewer = null): Builder
    {
        $canViewCost = $viewer !== null && $viewer->hasPermission('cost.view');
        $f = $this->filters;

        $batchColumns = $canViewCost
            ? ['id', 'product_id', 'batch_no', 'manufacturing_date', 'expiry_date', 'unit_cost', 'supplier_name', 'created_at']
            : ['id', 'product_id', 'batch_no', 'manufacturing_date', 'expiry_date', 'supplier_name', 'created_at'];

        $nearExpiryWindows = setting('inventory.near_expiry_alert_days', [90, 60, 30]);
        $nearExpiryDays = (int) max(is_array($nearExpiryWindows) ? $nearExpiryWindows : [90]);
        $today = Carbon::today()->format('Y-m-d');
        $nearExpiryThreshold = Carbon::today()->addDays($nearExpiryDays)->format('Y-m-d');

        $query = Product::query()
            ->with([
                'category',
                'batches' => function ($bQ) use ($batchColumns, $f) {
                    $existingBatchCols = \Illuminate\Support\Facades\Schema::getColumnListing('batches');
                $selectCols = array_values(array_intersect(
                    array_merge($batchColumns, ['quantity_on_hand', 'quarantine_qty', 'status']),
                    $existingBatchCols
                ));
                $bQ->select($selectCols)
                        ->when(! empty($f['location_id']), fn ($q) => $q->whereHas('stocks', fn ($s) => $s->where('location_id', $f['location_id'])))
                        ->with(['stocks' => function ($sQ) use ($f) {
                            $sQ->select(['id', 'batch_id', 'location_id', 'status', 'quantity'])
                                ->with('location')
                                ->when(! empty($f['location_id']), fn ($q) => $q->where('location_id', $f['location_id']));
                        }])
                        ->orderBy('expiry_date');
                },
            ]);

        // Search: name, generic name, barcode
        if (! empty($f['search'])) {
            $term = trim($f['search']);
            $query->where(function (Builder $q) use ($term) {
                $q->where('brand', 'like', "%{$term}%")
                    ->orWhere('generic_name', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%");
            });
        }

        // Category filter
        if (! empty($f['category_id'])) {
            $query->where('category_id', $f['category_id']);
        }

        // Location filter
        if (! empty($f['location_id'])) {
            $query->whereHas('batches.stocks', fn ($sQ) => $sQ->where('location_id', $f['location_id'])->where('quantity', '>', 0));
        }

        $hasBatchSsot = Schema::hasColumn('batches', 'quantity_on_hand')
            && Schema::hasColumn('batches', 'quarantine_qty')
            && Schema::hasColumn('batches', 'status');

        // Status filters
        if (! empty($f['filter'])) {
            switch ($f['filter']) {
                case 'low_stock':
                    if ($hasBatchSsot) {
                        $query->where(function (Builder $q) use ($today) {
                            $q->whereRaw('(
                                SELECT COALESCE(SUM(blo.quantity_on_hand), 0)
                                FROM batches blo
                                WHERE blo.product_id  = products.id
                                  AND blo.expiry_date > ?
                                  AND blo.status       = "SELLABLE"
                            ) <= products.reorder_level', [$today]);
                        });
                    } else {
                        $query->whereRaw('(
                            SELECT COALESCE(SUM(bs_lo.quantity), 0)
                            FROM batches blo
                            INNER JOIN batch_stocks bs_lo ON bs_lo.batch_id = blo.id
                            WHERE blo.product_id = products.id
                              AND blo.expiry_date > ?
                              AND bs_lo.status = "sellable"
                        ) <= products.reorder_level', [$today]);
                    }
                    break;

                case 'near_expiry':
                    $query->whereHas('batches', function ($bQ) use ($today, $nearExpiryThreshold, $hasBatchSsot) {
                        $bQ->where('expiry_date', '>', $today)
                            ->where('expiry_date', '<=', $nearExpiryThreshold);
                        if ($hasBatchSsot) {
                            $bQ->where('quantity_on_hand', '>', 0);
                        } else {
                            $bQ->whereHas('stocks', fn ($s) => $s->where('status', 'sellable')->where('quantity', '>', 0));
                        }
                    });
                    break;

                case 'expired':
                    $query->whereHas('batches', function ($bQ) use ($today, $hasBatchSsot) {
                        $bQ->where('expiry_date', '<=', $today);
                        if ($hasBatchSsot) {
                            $bQ->where(function ($q) {
                                $q->where('quantity_on_hand', '>', 0)
                                    ->orWhere('quarantine_qty', '>', 0);
                            });
                        } else {
                            $bQ->whereHas('stocks', fn ($s) => $s->where('quantity', '>', 0));
                        }
                    });
                    break;

                case 'quarantine':
                    $query->whereHas('batches', function ($bQ) use ($hasBatchSsot) {
                        if ($hasBatchSsot) {
                            $bQ->where('quarantine_qty', '>', 0);
                        } else {
                            $bQ->whereHas('stocks', fn ($s) => $s->where('status', 'quarantine')->where('quantity', '>', 0));
                        }
                    });
                    break;
            }
        }

        // Nearest-expiry sort (UC-13, UC-11):
        //   1. Products with sellable stock first  (has_stock DESC)
        //   2. Among in-stock: earliest expiry first  (min_expiry ASC, NULLs last)
        //   3. Tiebreak by brand name  (brand ASC)
        $today = Carbon::today()->toDateString();

        if (! $hasBatchSsot) {
            $minExpiryLegacy = <<<'SQL'
                SELECT MIN(bne.expiry_date)
                FROM batches AS bne
                INNER JOIN batch_stocks AS bsne ON bsne.batch_id = bne.id
                WHERE bne.product_id = products.id
                  AND bne.expiry_date > ?
                  AND bsne.status = 'sellable'
                  AND bsne.quantity > 0
            SQL;

            $totalSellableLegacy = <<<'SQL'
                SELECT COALESCE(SUM(bsnts.quantity), 0)
                FROM batches AS bnts
                INNER JOIN batch_stocks AS bsnts ON bsnts.batch_id = bnts.id
                WHERE bnts.product_id = products.id
                  AND bnts.expiry_date > ?
                  AND bsnts.status = 'sellable'
                  AND bsnts.quantity > 0
            SQL;

            return $query->orderByRaw("(({$totalSellableLegacy}) > 0) DESC, ({$minExpiryLegacy}) ASC, products.brand ASC", [$today, $today]);
        }

        $minExpirySql = <<<'SQL'
            SELECT MIN(bne.expiry_date)
            FROM batches AS bne
            WHERE bne.product_id  = products.id
              AND bne.expiry_date > ?
              AND bne.status      = 'SELLABLE'
              AND bne.quantity_on_hand > 0
        SQL;

        $totalSellableSql = <<<'SQL'
            SELECT COALESCE(SUM(bnts.quantity_on_hand), 0)
            FROM batches AS bnts
            WHERE bnts.product_id  = products.id
              AND bnts.expiry_date > ?
              AND bnts.status      = 'SELLABLE'
              AND bnts.quantity_on_hand > 0
        SQL;

        $hasSqlExpr = "({$totalSellableSql}) > 0";
        $orderRaw = "({$hasSqlExpr}) DESC, ({$minExpirySql}) ASC, products.brand ASC";

        return $query
            ->orderByRaw($orderRaw, [$today, $today]);
    }

    /**
     * Compute aggregated stock metrics for a product.
     *
     * @return array{
     *     total_sellable: int,
     *     total_quarantine: int,
     *     total_valuation: ?int,
     *     has_near_expiry: bool,
     *     has_expired: bool,
     *     nearest_expiry: ?string,
     *     active_batches: int
     * }
     */
    public static function metrics(Product $product, bool $canViewCost): array
    {
        $totalSellable = 0;
        $totalQuarantine = 0;
        $totalValuation = $canViewCost ? 0 : null;

        $nearExpiryWindows = setting('inventory.near_expiry_alert_days', [90, 60, 30]);
        $nearExpiryDays = (int) max(is_array($nearExpiryWindows) ? $nearExpiryWindows : [90]);
        $today = Carbon::today()->format('Y-m-d');
        $nearExpiryThreshold = Carbon::today()->addDays($nearExpiryDays)->format('Y-m-d');

        $hasNearExpiry = false;
        $hasExpired = false;
        $nearestExpiry = null;
        $activeBatches = 0;

        foreach ($product->batches as $batch) {
            $exp = $batch->expiry_date?->format('Y-m-d');
            $attrs = $batch->getAttributes();

            if (array_key_exists('quantity_on_hand', $attrs) && $attrs['quantity_on_hand'] !== null) {
                $batchSellable = (int) $attrs['quantity_on_hand'];
                $batchQuarantine = (int) ($attrs['quarantine_qty'] ?? 0);
            } else {
                $stocks = $batch->relationLoaded('stocks') ? $batch->stocks : $batch->stocks()->get();
                $batchSellable = (int) $stocks->where('status', 'sellable')->sum('quantity');
                $batchQuarantine = (int) $stocks->where('status', 'quarantine')->sum('quantity');
            }

            $batchQty = $batchSellable + $batchQuarantine;
            if ($batchQty > 0) {
                $activeBatches++;
            }

            $totalSellable += $batchSellable;
            $totalQuarantine += $batchQuarantine;

            if ($batchSellable > 0 && $exp && $exp > $today) {
                $isSellableStatus = ! array_key_exists('status', $attrs) || $attrs['status'] === 'SELLABLE';
                if ($isSellableStatus && ($nearestExpiry === null || $exp < $nearestExpiry)) {
                    $nearestExpiry = $exp;
                }
            }

            if ($batchQty > 0 && $exp) {
                if ($exp <= $today) {
                    $hasExpired = true;
                } elseif ($exp <= $nearExpiryThreshold) {
                    $hasNearExpiry = true;
                }
            }

            if ($canViewCost && $batch->unit_cost !== null) {
                $totalValuation += (int) ($batchSellable * $batch->unit_cost);
            }
        }

        return [
            'total_sellable' => $totalSellable,
            'total_quarantine' => $totalQuarantine,
            'total_valuation' => $totalValuation,
            'has_near_expiry' => $hasNearExpiry,
            'has_expired' => $hasExpired,
            'nearest_expiry' => $nearestExpiry,
            'active_batches' => $activeBatches,
        ];
    }
}
