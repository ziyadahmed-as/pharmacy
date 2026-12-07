<?php

namespace App\Reports\Definitions\Sales;

use App\Enums\Role;
use App\Models\SaleLine;
use App\Models\User;
use App\Reports\Definitions\BaseReportDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FEFO allocation report — shows how the POS allocated stock batches
 * in every sale transaction within the period (UC-30 §7.3).
 *
 * Each row is one SaleLine allocation:
 *   receipt_no | product | batch_no | expiry_date | qty_deducted
 *   | allocation_type (Auto FEFO / Manual Override)
 *   | override_reason | cashier
 *
 * This provides full traceability between sales, batch allocations, and
 * the FEFO / manual-override decisions made at the POS.
 *
 * @uc UC-30
 * @fr FR-7.3
 * @ac AC-29, AC-02
 * @br BR-01, BR-02
 */
class SalesFEFOAllocationReport extends BaseReportDefinition
{
    public function key(): string
    {
        return 'sales_fefo_allocation';
    }

    public function name(): string
    {
        return __('reports.sales_fefo_allocation_name');
    }

    public function category(): string
    {
        return 'sales';
    }

    public function description(): string
    {
        return __('reports.sales_fefo_allocation_desc');
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }

        // OW and PM only — staff do not need to see FEFO allocation details
        return $user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager);
    }

    public function availableFilters(): array
    {
        return [
            'date_range'  => true,
            'product_id'  => true,
            'user_id'     => true,    // cashier filter
            'search'      => true,    // receipt_no, product, batch_no
            'status'      => true,    // 'all' | 'override_only'
        ];
    }

    public function headers(User $user): array
    {
        $headers = [
            __('reports.col_receipt_no'),
            __('reports.col_sale_date'),
            __('reports.col_product'),
            __('reports.col_batch_no'),
            __('reports.col_expiry_date'),
            __('reports.col_qty_deducted'),
            __('reports.col_allocation_type'),
            __('reports.col_override_reason'),
            __('reports.col_cashier'),
        ];

        if ($this->canViewCost($user)) {
            $headers[] = __('reports.col_unit_price');
            $headers[] = __('reports.col_line_subtotal');
        }

        return $headers;
    }

    public function query(array $filters, User $user): array
    {
        [$start, $end] = $this->parseDateRange($filters);
        $canCost       = $this->canViewCost($user);

        $hasBatchNoCol = Schema::hasColumn('sale_lines', 'batch_no');
        $hasBatchExpCol = Schema::hasColumn('sale_lines', 'batch_expiry_date');
        $batchNoExpr = $hasBatchNoCol ? 'COALESCE(sale_lines.batch_no, batches.batch_no)' : 'batches.batch_no';
        $batchExpExpr = $hasBatchExpCol ? 'COALESCE(sale_lines.batch_expiry_date, batches.expiry_date)' : 'batches.expiry_date';

        $query = SaleLine::query()
            ->join('sales',   'sales.id',   '=', 'sale_lines.sale_id')
            ->join('users',   'users.id',   '=', 'sales.user_id')
            ->join('products','products.id','=', 'sale_lines.product_id')
            ->join('batches', 'batches.id', '=', 'sale_lines.batch_id')
            ->where('sales.status', 'completed')
            ->whereDate('sales.completed_at', '>=', $start)
            ->whereDate('sales.completed_at', '<=', $end)
            ->select([
                'sales.receipt_no',
                'sales.completed_at',
                'products.brand',
                'products.generic_name',
                DB::raw("{$batchNoExpr} AS resolved_batch_no"),
                DB::raw("{$batchExpExpr} AS resolved_expiry"),
                'sale_lines.quantity',
                'sale_lines.unit_price',
                'sale_lines.subtotal',
                'sale_lines.is_fefo_override',
                'sale_lines.override_reason',
                'users.name AS cashier_name',
            ])
            ->orderBy('sales.completed_at', 'desc')
            ->orderBy('sales.receipt_no',   'desc')
            ->orderBy('sale_lines.id',      'asc');

        // ── Filters ───────────────────────────────────────────────────────────

        if (! empty($filters['product_id'])) {
            $query->where('sale_lines.product_id', (int) $filters['product_id']);
        }

        if (! empty($filters['user_id'])) {
            $query->where('sales.user_id', (int) $filters['user_id']);
        }

        // 'override_only' status filter — show only manual FEFO overrides
        if (($filters['status'] ?? '') === 'override_only') {
            $query->where('sale_lines.is_fefo_override', true);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim($filters['search']).'%';
            $query->where(function ($q) use ($term) {
                $q->where('sales.receipt_no',      'like', $term)
                  ->orWhere('products.brand',      'like', $term)
                  ->orWhere('products.generic_name','like', $term)
                  ->orWhere('batches.batch_no',    'like', $term);
            });
        }

        // ── Build rows ────────────────────────────────────────────────────────
        $allLines = $query->get();

        $rows      = [];
        $totQty    = 0;
        $totRev    = 0;
        $overrides = 0;

        foreach ($allLines as $line) {
            $isOverride    = (bool) $line->is_fefo_override;
            $allocType     = $isOverride
                ? __('reports.allocation_manual_override')
                : __('reports.allocation_auto_fefo');
            $overrideReason = $isOverride
                ? ($line->override_reason ?: '—')
                : '—';

            $qty    = (int) $line->quantity;
            $rev    = (int) $line->subtotal;

            $totQty += $qty;
            $totRev += $rev;
            if ($isOverride) {
                $overrides++;
            }

            $row = [
                $line->receipt_no,
                $line->completed_at ? \Carbon\Carbon::parse($line->completed_at)->format('Y-m-d H:i') : '—',
                $line->brand.' ('.$line->generic_name.')',
                $line->resolved_batch_no ?? '—',
                $line->resolved_expiry
                    ? \Carbon\Carbon::parse($line->resolved_expiry)->format('Y-m-d')
                    : '—',
                (string) $qty,
                $allocType,
                $overrideReason,
                $line->cashier_name ?? '—',
            ];

            if ($canCost) {
                $row[] = $this->formatMoney((int) $line->unit_price);
                $row[] = $this->formatMoney($rev);
            }

            $rows[] = $row;
        }

        $summary = [
            'total_allocations'  => count($rows),
            'total_qty_deducted' => $totQty,
            'manual_overrides'   => $overrides,
        ];

        if ($canCost) {
            $summary['total_revenue'] = $this->formatMoney($totRev);
        }

        return [
            'headers'   => $this->headers($user),
            'rows'      => $rows,
            'summary'   => $summary,
            'row_count' => count($rows),
        ];
    }
}
