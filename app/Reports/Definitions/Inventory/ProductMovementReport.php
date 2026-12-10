<?php

namespace App\Reports\Definitions\Inventory;

use App\Models\Product;
use App\Models\SaleLine;
use App\Models\User;
use App\Reports\Definitions\BaseReportDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Product movement report (Fast and slow movers).
 */
class ProductMovementReport extends BaseReportDefinition
{
    public function key(): string
    {
        return 'product_movement';
    }

    public function name(): string
    {
        return __('reports.product_movement_name', [], 'en') ?: 'Product Movement (Fast & Slow Movers)';
    }

    public function category(): string
    {
        return 'inventory';
    }

    public function description(): string
    {
        return __('reports.product_movement_desc', [], 'en') ?: 'Inventory velocity analysis identifying fast-moving top sellers and slow-moving or dead stock.';
    }

    public function availableFilters(): array
    {
        return [
            'date_range' => true,
            'category_id' => true,
        ];
    }

    public function headers(User $user): array
    {
        return [
            __('reports.col_product', [], 'en') ?: 'Product',
            __('reports.col_category', [], 'en') ?: 'Category',
            __('reports.col_qty_sold', [], 'en') ?: 'Units Sold',
            __('reports.col_sales_revenue', [], 'en') ?: 'Total Revenue',
            __('reports.col_stock_on_hand', [], 'en') ?: 'Stock on Hand',
            __('reports.col_velocity', [], 'en') ?: 'Movement Velocity',
        ];
    }

    public function query(array $filters, User $user): array
    {
        [$start, $end] = $this->parseDateRange($filters);

        $products = Product::with(['category', 'batches.batchStocks' => fn ($q) => $q->where('status', 'sellable')])
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('category_id', $filters['category_id']))
            ->get();

        // Single grouped aggregate instead of 2 queries per product (scalable for large catalogues).
        $salesByProduct = Schema::hasTable('sale_lines') && Schema::hasTable('sales')
            ? DB::table('sale_lines as sl')
                ->join('sales as s', 's.id', '=', 'sl.sale_id')
                ->where('s.status', 'completed')
                ->whereDate('s.completed_at', '>=', $start)
                ->whereDate('s.completed_at', '<=', $end)
                ->selectRaw('sl.product_id, COALESCE(SUM(sl.quantity), 0) as qty_sold, COALESCE(SUM(sl.subtotal), 0) as rev')
                ->groupBy('sl.product_id')
                ->get()
                ->keyBy('product_id')
            : collect();

        $rows = [];
        $totalUnits = 0;

        foreach ($products as $p) {
            $agg = $salesByProduct->get($p->id);
            $qtySold = (int) ($agg->qty_sold ?? 0);
            $rev = (int) ($agg->rev ?? 0);

            $stockOnHand = (int) $p->batches->sum(fn ($b) => $b->sellableStockQuantity());
            $totalUnits += $qtySold;

            $velocity = 'Slow / Dormant';
            if ($qtySold > 50) {
                $velocity = 'Fast Mover';
            } elseif ($qtySold > 10) {
                $velocity = 'Moderate';
            }

            $rows[] = [
                $p->brand,
                $p->category?->name ?? 'Uncategorized',
                $qtySold,
                $this->formatMoney($rev),
                $stockOnHand,
                $velocity,
            ];
        }

        // Sort by units sold descending
        usort($rows, fn ($a, $b) => $b[2] <=> $a[2]);

        $fastCount     = count(array_filter($rows, fn ($r) => $r[5] === 'Fast Mover'));
        $moderateCount = count(array_filter($rows, fn ($r) => $r[5] === 'Moderate'));
        $dormantCount  = count(array_filter($rows, fn ($r) => $r[5] === 'Slow / Dormant'));

        return [
            'headers' => $this->headers($user),
            'rows' => $rows,
            'summary' => [
                'products_count'  => count($rows),
                'total_units_sold'=> $totalUnits,
                'fast_movers'     => $fastCount,
                'moderate_movers' => $moderateCount,
                'slow_dormant'    => $dormantCount,
            ],
            'row_count' => count($rows),
        ];
    }
}
