<?php

namespace App\Services;

use App\Models\Prescription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Database-driven analytics, KPIs, trends, and paginated records for the
 * Prescription Management Dashboard. All counts and totals derive strictly
 * from persisted prescription and completed sale records.
 */
final class PrescriptionDashboardService
{
    public function __construct(
        private readonly PrescriptionMedicineAnalyticsService $medicineAnalytics = new PrescriptionMedicineAnalyticsService,
    ) {}

    /**
     * Resolve dashboard date range and matching prior comparison period.
     *
     * @return array<string, mixed>
     */
    public function resolveDateRange(string $preset, ?string $customStart = null, ?string $customEnd = null): array
    {
        $today = Carbon::today();

        [$start, $end, $label] = match ($preset) {
            'today' => [$today->copy()->startOfDay(), $today->copy()->endOfDay(), __('prescriptions.range_today')],
            'yesterday' => [$today->copy()->subDay()->startOfDay(), $today->copy()->subDay()->endOfDay(), __('prescriptions.range_yesterday')],
            'last_7_days' => [$today->copy()->subDays(6)->startOfDay(), $today->copy()->endOfDay(), __('prescriptions.range_last_7')],
            'this_month' => [$today->copy()->startOfMonth()->startOfDay(), $today->copy()->endOfDay(), __('prescriptions.range_this_month')],
            'previous_month' => [
                $today->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay(),
                $today->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay(),
                __('prescriptions.range_prev_month'),
            ],
            'custom' => $this->parseCustomRange($customStart, $customEnd, $today),
            default => [$today->copy()->subDays(29)->startOfDay(), $today->copy()->endOfDay(), __('prescriptions.range_last_30')],
        };

        $daysSpan = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        $prevEnd = $start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($daysSpan - 1)->startOfDay();

        return [
            'preset' => in_array($preset, ['today', 'yesterday', 'last_7_days', 'last_30_days', 'this_month', 'previous_month', 'custom'], true)
                ? $preset
                : 'last_30_days',
            'label' => $label,
            'start' => $start,
            'end' => $end,
            'prev_start' => $prevStart,
            'prev_end' => $prevEnd,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
        ];
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string} */
    private function parseCustomRange(?string $customStart, ?string $customEnd, Carbon $fallback): array
    {
        try {
            $s = $customStart ? Carbon::parse($customStart)->startOfDay() : $fallback->copy()->subDays(29)->startOfDay();
        } catch (\Throwable) {
            $s = $fallback->copy()->subDays(29)->startOfDay();
        }

        try {
            $e = $customEnd ? Carbon::parse($customEnd)->endOfDay() : $fallback->copy()->endOfDay();
        } catch (\Throwable) {
            $e = $fallback->copy()->endOfDay();
        }

        if ($s->gt($e)) {
            [$s, $e] = [$e->copy()->startOfDay(), $s->copy()->endOfDay()];
        }

        return [$s, $e, $s->toDateString().' – '.$e->toDateString()];
    }

    /**
     * Build the full analytics payload for the Prescription Management Dashboard.
     *
     * @param  array<string, mixed>  $range
     * @return array<string, mixed>
     */
    public function buildAnalytics(
        User $viewer,
        array $range,
        string $trendGranularity = 'day',
        string $medicineSort = 'purchased_qty',
        string $medicineDir = 'desc',
    ): array {
        $start = $range['start'];
        $end = $range['end'];
        $prevStart = $range['prev_start'];
        $prevEnd = $range['prev_end'];
        $creatorId = $this->isStaffOnly($viewer) ? (int) $viewer->id : null;

        $breakdowns = $this->medicineAnalytics->buildRoleBreakdowns($start, $end, $viewer, $creatorId);

        return [
            'kpis' => $this->buildKpis($start, $end, $prevStart, $prevEnd, $creatorId),
            'status' => $this->buildStatusBreakdown($start, $end, $creatorId),
            'medicines' => $this->medicineAnalytics->buildMedicineAnalytics($start, $end, $medicineSort, $medicineDir, $creatorId),
            'trends' => $this->medicineAnalytics->buildTrends($start, $end, $trendGranularity, $creatorId),
            'staff_activity' => $breakdowns['staff_activity'],
            'customer_activity' => $breakdowns['customer_activity'],
            'can_view_staff' => $breakdowns['can_view_staff'],
            'can_view_customers' => $breakdowns['can_view_customers'],
        ];
    }

    public function isStaffOnly(?User $viewer): bool
    {
        return $viewer !== null
            && ! $viewer->hasAnyRole([\App\Enums\Role::Owner, \App\Enums\Role::PharmacyManager]);
    }

    /** @return array<string, mixed> */
    private function buildKpis(Carbon $start, Carbon $end, Carbon $prevStart, Carbon $prevEnd, ?int $creatorId = null): array
    {
        $curRx = $this->prescriptionPeriodSummary($start, $end, $creatorId);
        $prevRx = $this->prescriptionPeriodSummary($prevStart, $prevEnd, $creatorId);
        $curSales = $this->completedRxSalesSummary($start, $end, $creatorId);
        $prevSales = $this->completedRxSalesSummary($prevStart, $prevEnd, $creatorId);

        return [
            'total_prescriptions' => [
                'value' => $curRx['total'],
                'delta_pct' => $this->deltaPercent($curRx['total'], $prevRx['total']),
            ],
            'active_prescriptions' => [
                'value' => $curRx['active'],
                'delta_pct' => $this->deltaPercent($curRx['active'], $prevRx['active']),
            ],
            'partially_purchased' => [
                'value' => $curRx['partially_purchased'],
                'delta_pct' => $this->deltaPercent($curRx['partially_purchased'], $prevRx['partially_purchased']),
            ],
            'fully_purchased' => [
                'value' => $curRx['fully_purchased'],
                'delta_pct' => $this->deltaPercent($curRx['fully_purchased'], $prevRx['fully_purchased']),
            ],
            'medicines_sold_units' => [
                'value' => $curSales['units_sold'],
                'delta_pct' => $this->deltaPercent($curSales['units_sold'], $prevSales['units_sold']),
            ],
            'rx_sales_revenue_santim' => [
                'value' => $curSales['revenue_santim'],
                'delta_pct' => $this->deltaPercent($curSales['revenue_santim'], $prevSales['revenue_santim']),
            ],
            'unique_medicines_sold' => [
                'value' => $curSales['unique_medicines'],
                'delta_pct' => $this->deltaPercent($curSales['unique_medicines'], $prevSales['unique_medicines']),
            ],
            'pending_or_expired' => [
                'pending' => $curRx['pending'],
                'expired' => $curRx['expired'],
                'cancelled' => $curRx['cancelled'],
                'value' => $curRx['pending'] + $curRx['expired'],
                'delta_pct' => $this->deltaPercent($curRx['pending'] + $curRx['expired'], $prevRx['pending'] + $prevRx['expired']),
            ],
        ];
    }

    /** @return array<string, int> */
    private function prescriptionPeriodSummary(Carbon $start, Carbon $end, ?int $creatorId = null): array
    {
        if (! Schema::hasTable('prescriptions')) {
            return array_fill_keys(['total', 'active', 'pending', 'verified', 'partially_purchased', 'fully_purchased', 'expired', 'cancelled'], 0);
        }

        $cutoffDate = $this->expiryCutoffDateString();
        $openStatuses = [
            Prescription::STATUS_REGISTERED,
            Prescription::STATUS_PENDING_VERIFICATION,
            Prescription::STATUS_VERIFIED,
            Prescription::STATUS_PARTIALLY_DISPENSED,
        ];
        $openList = "'".implode("','", $openStatuses)."'";
        $pendingList = "'".Prescription::STATUS_REGISTERED."','".Prescription::STATUS_PENDING_VERIFICATION."'";

        $q = DB::table('prescriptions')
            ->when($creatorId !== null, fn ($query) => $query->where('created_by', $creatorId))
            ->whereDate('prescription_date', '>=', $start->toDateString())
            ->whereDate('prescription_date', '<=', $end->toDateString());

        if ($cutoffDate !== null) {
            $row = $q->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN status IN ({$openList}) AND DATE(prescription_date) >= ? THEN 1 ELSE 0 END) as active_cnt,
                SUM(CASE WHEN status IN ({$pendingList}) AND DATE(prescription_date) >= ? THEN 1 ELSE 0 END) as pending_cnt,
                SUM(CASE WHEN status = ? AND DATE(prescription_date) >= ? THEN 1 ELSE 0 END) as verified_cnt,
                SUM(CASE WHEN status = ? AND DATE(prescription_date) >= ? THEN 1 ELSE 0 END) as partial_cnt,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as full_cnt,
                SUM(CASE WHEN status = ? OR (status IN ({$openList}) AND DATE(prescription_date) < ?) THEN 1 ELSE 0 END) as expired_cnt,
                SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as cancelled_cnt
            ", [
                $cutoffDate, $cutoffDate,
                Prescription::STATUS_VERIFIED, $cutoffDate,
                Prescription::STATUS_PARTIALLY_DISPENSED, $cutoffDate,
                Prescription::STATUS_FULLY_DISPENSED,
                Prescription::STATUS_EXPIRED, $cutoffDate,
                Prescription::STATUS_CANCELLED, Prescription::STATUS_REJECTED,
            ])->first();
        } else {
            $row = $q->selectRaw("
                COUNT(*) as total_cnt,
                SUM(CASE WHEN status IN ({$openList}) THEN 1 ELSE 0 END) as active_cnt,
                SUM(CASE WHEN status IN ({$pendingList}) THEN 1 ELSE 0 END) as pending_cnt,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as verified_cnt,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as partial_cnt,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as full_cnt,
                SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as expired_cnt,
                SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as cancelled_cnt
            ", [
                Prescription::STATUS_VERIFIED,
                Prescription::STATUS_PARTIALLY_DISPENSED,
                Prescription::STATUS_FULLY_DISPENSED,
                Prescription::STATUS_EXPIRED,
                Prescription::STATUS_CANCELLED, Prescription::STATUS_REJECTED,
            ])->first();
        }

        return [
            'total' => (int) ($row->total_cnt ?? 0),
            'active' => (int) ($row->active_cnt ?? 0),
            'pending' => (int) ($row->pending_cnt ?? 0),
            'verified' => (int) ($row->verified_cnt ?? 0),
            'partially_purchased' => (int) ($row->partial_cnt ?? 0),
            'fully_purchased' => (int) ($row->full_cnt ?? 0),
            'expired' => (int) ($row->expired_cnt ?? 0),
            'cancelled' => (int) ($row->cancelled_cnt ?? 0),
        ];
    }

    /** @return array{units_sold: int, revenue_santim: int, unique_medicines: int, completed_sales: int} */
    private function completedRxSalesSummary(Carbon $start, Carbon $end, ?int $creatorId = null): array
    {
        if (! Schema::hasTable('sale_lines') || ! Schema::hasTable('sales')) {
            return ['units_sold' => 0, 'revenue_santim' => 0, 'unique_medicines' => 0, 'completed_sales' => 0];
        }

        $row = $this->medicineAnalytics->completedRxSaleLinesQuery($start, $end, $creatorId)
            ->selectRaw('COALESCE(SUM(sl.quantity), 0) as units_sold, COALESCE(SUM(sl.subtotal), 0) as revenue_santim, COUNT(DISTINCT sl.product_id) as unique_meds, COUNT(DISTINCT s.id) as sales_cnt')
            ->first();

        return [
            'units_sold' => (int) ($row->units_sold ?? 0),
            'revenue_santim' => (int) ($row->revenue_santim ?? 0),
            'unique_medicines' => (int) ($row->unique_meds ?? 0),
            'completed_sales' => (int) ($row->sales_cnt ?? 0),
        ];
    }

    /** @return array<string, mixed> */
    private function buildStatusBreakdown(Carbon $start, Carbon $end, ?int $creatorId = null): array
    {
        $s = $this->prescriptionPeriodSummary($start, $end, $creatorId);
        $total = max(0, $s['total']);
        $activeUnpurchased = max(0, $s['pending'] + $s['verified']);

        $items = [
            ['key' => 'active', 'label' => __('prescriptions.status_bucket_active'), 'count' => $activeUnpurchased, 'color' => '#0d9488'],
            ['key' => 'partially_purchased', 'label' => __('prescriptions.status_bucket_partial'), 'count' => $s['partially_purchased'], 'color' => '#4f46e5'],
            ['key' => 'fully_purchased', 'label' => __('prescriptions.status_bucket_full'), 'count' => $s['fully_purchased'], 'color' => '#10b981'],
            ['key' => 'expired', 'label' => __('prescriptions.status_bucket_expired'), 'count' => $s['expired'], 'color' => '#f59e0b'],
            ['key' => 'cancelled', 'label' => __('prescriptions.status_bucket_cancelled'), 'count' => $s['cancelled'], 'color' => '#ef4444'],
        ];

        $chartItems = [];
        foreach ($items as &$item) {
            $item['pct'] = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0.0;
            $chartItems[] = [
                'label' => $item['label'],
                'value' => $item['count'],
                'display' => number_format($item['count']).' ('.$item['pct'].'%)',
                'pct' => $item['pct'],
                'color' => $item['color'],
            ];
        }

        return ['total' => $total, 'rows' => $items, 'chart_items' => $chartItems];
    }

    /** Paginated, searchable, sortable Prescription Records table with zero N+1 queries. */
    public function paginatedPrescriptions(
        ?Carbon $start = null,
        ?Carbon $end = null,
        string $search = '',
        string $statusFilter = '',
        string $sortField = 'id',
        string $sortDirection = 'desc',
        int $perPage = 10,
        ?\App\Models\User $viewer = null,
        ?int $createdBy = null,
        string $pageName = 'page',
    ): LengthAwarePaginator {
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
        $cutoffDate = $this->expiryCutoffDateString();
        $openStatuses = [
            Prescription::STATUS_REGISTERED,
            Prescription::STATUS_PENDING_VERIFICATION,
            Prescription::STATUS_VERIFIED,
            Prescription::STATUS_PARTIALLY_DISPENSED,
        ];

        $query = Prescription::query()
            ->when($viewer !== null, fn ($q) => $q->visibleTo($viewer))
            ->when($createdBy !== null && (! $viewer || $viewer->hasAnyRole([\App\Enums\Role::Owner, \App\Enums\Role::PharmacyManager])), fn ($q) => $q->where('created_by', $createdBy))
            ->with([
                'customer:id,name,phone',
                'creator:id,name',
                'prescriber:id,name,licence_number',
                'lines:id,prescription_id,product_id,quantity_prescribed,quantity_dispensed,remaining_quantity',
                'lines.product:id,brand,generic_name,strength',
                'sales' => fn ($q) => $q->where('status', 'completed')->select('id', 'prescription_id', 'receipt_no', 'total', 'completed_at')->latest('completed_at'),
            ])
            ->withCount('lines')
            ->withSum('lines as prescribed_qty_sum', 'quantity_prescribed')
            ->withSum('lines as purchased_qty_sum', 'quantity_dispensed')
            ->withSum('lines as remaining_qty_sum', 'remaining_quantity');

        if ($start !== null) {
            $query->whereDate('prescription_date', '>=', $start->toDateString());
        }
        if ($end !== null) {
            $query->whereDate('prescription_date', '<=', $end->toDateString());
        }

        $term = trim($search);
        if ($term !== '') {
            $query->where(function ($inner) use ($term) {
                $inner->where('prescription_number', 'like', "%{$term}%")
                    ->orWhere('prescriber_name', 'like', "%{$term}%")
                    ->orWhere('prescriber_registration_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"))
                    ->orWhereHas('lines.product', fn ($p) => $p->where('brand', 'like', "%{$term}%")->orWhere('generic_name', 'like', "%{$term}%"));
            });
        }

        if ($statusFilter !== '') {
            match ($statusFilter) {
                'bucket_active' => $query->whereIn('status', $openStatuses)
                    ->when($cutoffDate !== null, fn ($q) => $q->whereDate('prescription_date', '>=', $cutoffDate)),
                'bucket_pending' => $query->whereIn('status', [Prescription::STATUS_REGISTERED, Prescription::STATUS_PENDING_VERIFICATION])
                    ->when($cutoffDate !== null, fn ($q) => $q->whereDate('prescription_date', '>=', $cutoffDate)),
                'bucket_expired' => $query->where(function ($q) use ($openStatuses, $cutoffDate) {
                    $q->where('status', Prescription::STATUS_EXPIRED);
                    if ($cutoffDate !== null) {
                        $q->orWhere(fn ($s) => $s->whereIn('status', $openStatuses)->whereDate('prescription_date', '<', $cutoffDate));
                    }
                }),
                'bucket_cancelled' => $query->whereIn('status', [Prescription::STATUS_CANCELLED, Prescription::STATUS_REJECTED]),
                default => $query->where('status', $statusFilter),
            };
        }

        $dir = strtolower($sortDirection) === 'asc' ? 'asc' : 'desc';
        match ($sortField) {
            'prescription_number' => $query->orderBy('prescription_number', $dir),
            'prescription_date' => $query->orderBy('prescription_date', $dir)->orderBy('id', $dir),
            'status' => $query->orderBy('status', $dir)->orderBy('id', 'desc'),
            'prescribed_qty' => $query->orderBy('prescribed_qty_sum', $dir),
            'purchased_qty' => $query->orderBy('purchased_qty_sum', $dir),
            'remaining_qty' => $query->orderBy('remaining_qty_sum', $dir),
            default => $query->orderBy('id', $dir),
        };

        $paginator = $query->paginate($perPage, ['*'], $pageName);
        $this->hydrateCompletedPurchaseCounts($paginator->getCollection());

        return $paginator;
    }

    /**
     * Attach real completed-sale purchased quantities and remaining quantities to a collection of Prescriptions.
     *
     * @param  \Illuminate\Support\Collection<int, Prescription>  $prescriptions
     */
    public function hydrateCompletedPurchaseCounts(\Illuminate\Support\Collection $prescriptions): void
    {
        $ids = $prescriptions->pluck('id')->filter()->values()->all();
        $completedMap = $this->completedPurchasedQuantitiesByPrescription($ids);

        foreach ($prescriptions as $rx) {
            $prescribed = (int) ($rx->prescribed_qty_sum ?? $rx->lines->sum('quantity_prescribed'));
            $completedSaleQty = $completedMap[(int) $rx->id] ?? null;
            $dispensedFallback = (int) ($rx->purchased_qty_sum ?? $rx->lines->sum('quantity_dispensed'));
            $purchased = $completedSaleQty !== null ? (int) $completedSaleQty : $dispensedFallback;
            $remaining = max(0, $prescribed - $purchased);

            $rx->setAttribute('computed_prescribed_qty', $prescribed);
            $rx->setAttribute('computed_purchased_qty', $purchased);
            $rx->setAttribute('computed_remaining_qty', $remaining);
        }
    }

    /**
     * Aggregate actual purchased units per prescription from completed sales only (excludes voided/cancelled).
     *
     * @param  list<int|string>  $prescriptionIds
     * @return array<int, int>
     */
    public function completedPurchasedQuantitiesByPrescription(array $prescriptionIds): array
    {
        if (empty($prescriptionIds) || ! \Illuminate\Support\Facades\Schema::hasTable('sale_lines') || ! \Illuminate\Support\Facades\Schema::hasTable('sales')) {
            return [];
        }

        $hasLineId = \Illuminate\Support\Facades\Schema::hasColumn('sale_lines', 'prescription_line_id');

        if ($hasLineId) {
            $rows = \Illuminate\Support\Facades\DB::table('sale_lines as sl')
                ->join('sales as s', 's.id', '=', 'sl.sale_id')
                ->leftJoin('prescription_lines as pl', 'pl.id', '=', 'sl.prescription_line_id')
                ->where('s.status', 'completed')
                ->where(function ($q) use ($prescriptionIds) {
                    $q->whereIn('pl.prescription_id', $prescriptionIds)
                        ->orWhere(function ($sub) use ($prescriptionIds) {
                            $sub->whereNull('sl.prescription_line_id')
                                ->whereIn('s.prescription_id', $prescriptionIds)
                                ->whereExists(function ($ex) {
                                    $ex->selectRaw('1')
                                        ->from('prescription_lines as pl_chk')
                                        ->whereColumn('pl_chk.prescription_id', 's.prescription_id')
                                        ->whereColumn('pl_chk.product_id', 'sl.product_id');
                                });
                        });
                })
                ->selectRaw('COALESCE(pl.prescription_id, s.prescription_id) as rx_id, COALESCE(SUM(sl.quantity), 0) as qty_sum')
                ->groupBy('rx_id')
                ->get();
        } else {
            $rows = \Illuminate\Support\Facades\DB::table('sale_lines as sl')
                ->join('sales as s', 's.id', '=', 'sl.sale_id')
                ->where('s.status', 'completed')
                ->whereIn('s.prescription_id', $prescriptionIds)
                ->whereExists(function ($ex) {
                    $ex->selectRaw('1')
                        ->from('prescription_lines as pl_chk')
                        ->whereColumn('pl_chk.prescription_id', 's.prescription_id')
                        ->whereColumn('pl_chk.product_id', 'sl.product_id');
                })
                ->selectRaw('s.prescription_id as rx_id, COALESCE(SUM(sl.quantity), 0) as qty_sum')
                ->groupBy('s.prescription_id')
                ->get();
        }

        $map = [];
        foreach ($rows as $row) {
            if ($row->rx_id !== null) {
                $map[(int) $row->rx_id] = (int) $row->qty_sum;
            }
        }

        return $map;
    }

    private function expiryCutoffDateString(): ?string
    {
        $validityDays = (int) setting('prescriptions.validity_days', 0);

        return $validityDays > 0 ? now()->subDays($validityDays)->toDateString() : null;
    }

    private function deltaPercent(int|float $current, int|float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
