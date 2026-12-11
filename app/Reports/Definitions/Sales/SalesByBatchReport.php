<?php

namespace App\Reports\Definitions\Sales;

use App\Enums\Role;
use App\Models\SaleLine;
use App\Models\User;
use App\Reports\Definitions\BaseReportDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sales report broken down at batch level (UC-30 §7.2).
 *
 * Each row represents one batch for one product showing:
 * total qty sold, revenue, cost (from unit_cost snapshot on sale_lines),
 * gross profit, and the batch's current remaining balance.
 *
 * Uses sale_lines.unit_cost (snapshot at time of sale) for cost calculations,
 * so the report is correct even if batch unit_cost changes later.
 *
 * Uses batches.quantity_on_hand (SSOT) for the remaining balance.
 *
 * @uc UC-30
 * @fr FR-7.2
 * @ac AC-29
 * @br BR-06
 */
class SalesByBatchReport extends BaseReportDefinition
{
    public function key(): string
    {
        return 'sales_by_batch';
    }

    public function name(): string
    {
        return __('reports.sales_by_batch_name');
    }

    public function category(): string
    {
        return 'sales';
    }

    public function description(): string
    {
        return __('reports.sales_by_batch_desc');
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }

        return $user->hasAnyRole([Role::Owner, Role::PharmacyManager, Role::PharmacyStaff]);
    }

    public function availableFilters(): array
    {
        return [
            'date_range' => true,
            'product_id' => true,
            'category_id' => true,
            'search' => true,         // searches batch_no, product brand, generic_name
        ];
    }

    public function headers(User $user): array
    {
        $headers = [
            __('reports.col_product'),
            __('reports.col_batch_no'),
            __('reports.col_expiry_date'),
            __('reports.col_supplier'),
            __('reports.col_units_sold'),
            __('reports.col_revenue'),
            __('reports.col_remaining_qty'),
            __('reports.col_batch_status'),
        ];

        if ($this->canViewCost($user)) {
            $headers[] = __('reports.col_unit_cost');
            $headers[] = __('reports.col_cost_of_goods');
            $headers[] = __('reports.col_gross_profit');
            $headers[] = __('reports.col_margin_pct');
        }

        return $headers;
    }

    public function query(array $filters, User $user): array
    {
        [$start, $end] = $this->parseDateRange($filters);
        $isStaff       = $this->isStaffOnly($user);
        $canCost       = $this->canViewCost($user);

        $hasLineUnitCost = Schema::hasColumn('sale_lines', 'unit_cost');
        $hasQtyOnHand = Schema::hasColumn('batches', 'quantity_on_hand');

        // ── 1. Aggregate sale_lines by batch within the date range ────────────
        // Single SQL query: group by (batch_id, product_id), sum qty + revenue + cost.
        $costExpr = $hasLineUnitCost
            ? 'COALESCE(sale_lines.unit_cost, batches.unit_cost, 0)'
            : 'COALESCE(batches.unit_cost, 0)';

        $agg = SaleLine::query()
            ->select([
                'sale_lines.batch_id',
                'sale_lines.product_id',
                DB::raw('SUM(sale_lines.quantity)              AS total_qty'),
                DB::raw('SUM(sale_lines.subtotal)              AS total_revenue'),
                DB::raw("SUM(sale_lines.quantity * {$costExpr}) AS total_cost"),
            ])
            ->join('sales', 'sales.id', '=', 'sale_lines.sale_id')
            ->leftJoin('batches', 'batches.id', '=', 'sale_lines.batch_id')
            ->where('sales.status', 'completed')
            ->whereDate('sales.completed_at', '>=', $start)
            ->whereDate('sales.completed_at', '<=', $end)
            ->groupBy('sale_lines.batch_id', 'sale_lines.product_id');

        if ($isStaff) {
            $agg->where('sales.user_id', $user->id);
        }

        if (! empty($filters['product_id'])) {
            $agg->where('sale_lines.product_id', (int) $filters['product_id']);
        }

        if (! empty($filters['category_id'])) {
            $agg->whereHas('product', fn ($q) => $q->where('category_id', (int) $filters['category_id']));
        }

        $batchCols = array_values(array_intersect(
            ['id', 'product_id', 'batch_no', 'expiry_date', 'unit_cost', 'supplier_name', 'quantity_on_hand', 'status'],
            Schema::getColumnListing('batches')
        ));

        $aggregated = $agg->with([
            'batch:'.implode(',', $batchCols),
            'product:id,brand,generic_name',
        ])->get();

        // ── 2. Apply search filter in PHP (batch_no, brand, generic_name) ─────
        if (! empty($filters['search'])) {
            $term = mb_strtolower(trim($filters['search']));
            $aggregated = $aggregated->filter(function ($row) use ($term) {
                return str_contains(mb_strtolower((string) ($row->batch?->batch_no ?? '')), $term)
                    || str_contains(mb_strtolower((string) ($row->product?->brand ?? '')), $term)
                    || str_contains(mb_strtolower((string) ($row->product?->generic_name ?? '')), $term);
            });
        }

        // ── 3. Sort by product brand, then expiry ─────────────────────────────
        $aggregated = $aggregated->sortBy([
            fn ($a, $b) => strcmp((string) ($a->product?->brand ?? ''), (string) ($b->product?->brand ?? '')),
            fn ($a, $b) => strcmp((string) ($a->batch?->expiry_date ?? ''), (string) ($b->batch?->expiry_date ?? '')),
        ]);

        // ── 4. Build output rows ──────────────────────────────────────────────
        $rows = [];
        $totQty    = 0;
        $totRev    = 0;
        $totCost   = 0;
        $totProfit = 0;

        foreach ($aggregated as $row) {
            $batch   = $row->batch;
            $product = $row->product;

            $qty     = (int)   $row->total_qty;
            $rev     = (int)   $row->total_revenue;
            $cost    = $canCost ? (int) $row->total_cost : 0;
            $profit  = $rev - $cost;
            $margin  = $rev > 0 ? round(($profit / $rev) * 100, 1) : 0.0;
            $remain  = $batch ? ($hasQtyOnHand ? (int) $batch->quantity_on_hand : $batch->sellableStockQuantity()) : 0;

            $totQty    += $qty;
            $totRev    += $rev;
            $totCost   += $cost;
            $totProfit += $profit;

            $baseRow = [
                $product?->brand ?? '—',
                $batch?->batch_no ?? '—',
                $batch?->expiry_date?->format('Y-m-d') ?? '—',
                $batch?->supplier_name ?? '—',
                (string) $qty,
                $this->formatMoney($rev),
                (string) $remain,
                $batch?->status ?? '—',
            ];

            if ($canCost) {
                $batchUnitCost = $batch?->unit_cost;
                $baseRow[] = $batchUnitCost !== null ? $this->formatMoney($batchUnitCost) : '—';
                $baseRow[] = $this->formatMoney($cost);
                $baseRow[] = $this->formatMoney($profit);
                $baseRow[] = $margin.'%';
            }

            $rows[] = $baseRow;
        }

        $summary = [
            'total_batches'    => count($rows),
            'total_units_sold' => $totQty,
            'total_revenue'    => $this->formatMoney($totRev),
        ];

        if ($canCost) {
            $summary['total_cost_of_goods_sold'] = $this->formatMoney($totCost);
            $summary['total_gross_profit']        = $this->formatMoney($totProfit);
            $overallMargin = $totRev > 0 ? round(($totProfit / $totRev) * 100, 1) : 0.0;
            $summary['overall_margin_pct'] = $overallMargin.'%';
        }

        return [
            'headers'   => $this->headers($user),
            'rows'      => $rows,
            'summary'   => $summary,
            'row_count' => count($rows),
        ];
    }
}
