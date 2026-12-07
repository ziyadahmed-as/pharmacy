<?php

namespace App\Services;

use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aggregates per-staff working time (roster + cash shifts), sales/profit, and
 * selling products breakdown for Owner oversight under the Staff module.
 */
final class StaffPerformanceReport
{
    /**
     * Resolve UTC query bounds for a named period.
     *
     * @return array{0: ?Carbon, 1: ?Carbon, 2: ?string, 3: ?string} [utcStart, utcEnd, dateFromStr, dateToStr]
     */
    public function resolveRange(string $period, ?string $customFrom = null, ?string $customTo = null): array
    {
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $now = Carbon::now($tz);

        if ($period === 'custom' && $customFrom && $customTo) {
            $startLocal = Carbon::parse($customFrom, $tz)->startOfDay();
            $endLocal = Carbon::parse($customTo, $tz)->endOfDay();
            if ($startLocal->gt($endLocal)) {
                [$startLocal, $endLocal] = [$endLocal->copy()->startOfDay(), $startLocal->copy()->endOfDay()];
            }

            return [$startLocal->copy()->utc(), $endLocal->copy()->utc(), $startLocal->toDateString(), $endLocal->toDateString()];
        }

        return match ($period) {
            'today' => [
                $now->copy()->startOfDay()->utc(),
                $now->copy()->endOfDay()->utc(),
                $now->toDateString(),
                $now->toDateString(),
            ],
            'week' => [
                $now->copy()->startOfWeek()->utc(),
                $now->copy()->endOfWeek()->utc(),
                $now->copy()->startOfWeek()->toDateString(),
                $now->copy()->endOfWeek()->toDateString(),
            ],
            'month' => [
                $now->copy()->startOfMonth()->utc(),
                $now->copy()->endOfMonth()->utc(),
                $now->copy()->startOfMonth()->toDateString(),
                $now->copy()->endOfMonth()->toDateString(),
            ],
            default => [null, null, null, null],
        };
    }

    /**
     * Batch summary metrics keyed by staff.id for the Staff Directory table.
     *
     * @param  Collection<int, Staff>  $staffList
     * @return array<int, array{
     *     roster_minutes: int,
     *     worked_minutes: int,
     *     shifts_count: int,
     *     sales_count: int,
     *     units_sold: int,
     *     net_sales: int,
     *     profit: ?int,
     *     margin_pct: ?float,
     *     top_product: ?string
     * }>
     */
    public function forStaffList(Collection $staffList, string $period, bool $includeProfit): array
    {
        if ($staffList->isEmpty()) {
            return [];
        }

        [$utcStart, $utcEnd, $dateFrom, $dateTo] = $this->resolveRange($period);

        return $this->forStaffListRange($staffList, $utcStart, $utcEnd, $dateFrom, $dateTo, $includeProfit);
    }

    /**
     * Batch summary metrics keyed by staff.id for an explicit UTC/date range.
     *
     * @param  Collection<int, Staff>  $staffList
     * @return array<int, array{
     *     roster_minutes: int,
     *     worked_minutes: int,
     *     shifts_count: int,
     *     sales_count: int,
     *     units_sold: int,
     *     net_sales: int,
     *     profit: ?int,
     *     margin_pct: ?float,
     *     top_product: ?string
     * }>
     */
    public function forStaffListRange(
        Collection $staffList,
        ?Carbon $utcStart,
        ?Carbon $utcEnd,
        ?string $dateFrom,
        ?string $dateTo,
        bool $includeProfit
    ): array {
        if ($staffList->isEmpty()) {
            return [];
        }

        $staffIds = $staffList->pluck('id')->all();
        $userToStaff = [];
        foreach ($staffList as $s) {
            if ($s->user_id) {
                $userToStaff[(int) $s->user_id] = (int) $s->id;
            }
        }
        $userIds = array_keys($userToStaff);

        $result = [];
        foreach ($staffIds as $sid) {
            $result[(int) $sid] = [
                'roster_minutes' => 0,
                'worked_minutes' => 0,
                'shifts_count' => 0,
                'sales_count' => 0,
                'units_sold' => 0,
                'net_sales' => 0,
                'profit' => $includeProfit ? 0 : null,
                'margin_pct' => $includeProfit ? null : null,
                'top_product' => null,
            ];
        }

        // 1. Scheduled roster minutes
        if (Schema::hasTable('roster_entries')) {
            $rosterQ = DB::table('roster_entries')->whereIn('staff_id', $staffIds);
            if ($dateFrom && $dateTo) {
                $rosterQ->whereBetween('date', [$dateFrom, $dateTo]);
            }
            foreach ($rosterQ->get(['staff_id', 'start_time', 'end_time']) as $r) {
                $mins = $this->diffTimeMinutes((string) $r->start_time, (string) $r->end_time);
                $result[(int) $r->staff_id]['roster_minutes'] += $mins;
            }
        }

        if ($userIds === []) {
            return $result;
        }

        // 2. Actual cash shifts working time
        if (Schema::hasTable('shifts')) {
            $shiftsQ = DB::table('shifts')->whereIn('user_id', $userIds);
            if ($utcStart && $utcEnd) {
                $shiftsQ->whereBetween('opened_at', [$utcStart, $utcEnd]);
            }
            foreach ($shiftsQ->get(['user_id', 'opened_at', 'closed_at']) as $sh) {
                $sid = $userToStaff[(int) $sh->user_id] ?? null;
                if ($sid === null) {
                    continue;
                }
                $result[$sid]['shifts_count']++;
                $result[$sid]['worked_minutes'] += $this->diffTimestampMinutes($sh->opened_at, $sh->closed_at);
            }
        }

        // 3. Sales, Refunds, Profit & Top Selling Product
        if (Schema::hasTable('sales')) {
            $salesQ = DB::table('sales')
                ->where('status', 'completed')
                ->whereIn('user_id', $userIds);
            if ($utcStart && $utcEnd) {
                $salesQ->whereBetween('completed_at', [$utcStart, $utcEnd]);
            }
            $salesAgg = $salesQ
                ->selectRaw('user_id, COUNT(*) as cnt, COALESCE(SUM(total), 0) as gross')
                ->groupBy('user_id')
                ->get();

            $grossByStaff = [];
            foreach ($salesAgg as $row) {
                $sid = $userToStaff[(int) $row->user_id] ?? null;
                if ($sid === null) {
                    continue;
                }
                $result[$sid]['sales_count'] = (int) $row->cnt;
                $grossByStaff[$sid] = (int) $row->gross;
                $result[$sid]['net_sales'] = (int) $row->gross;
            }

            if (Schema::hasTable('sale_returns')) {
                $retQ = DB::table('sale_returns')
                    ->where('status', 'completed')
                    ->whereIn('user_id', $userIds);
                if ($utcStart && $utcEnd) {
                    $retQ->whereBetween('completed_at', [$utcStart, $utcEnd]);
                }
                foreach ($retQ->selectRaw('user_id, COALESCE(SUM(total_refund), 0) as refunds')->groupBy('user_id')->get() as $row) {
                    $sid = $userToStaff[(int) $row->user_id] ?? null;
                    if ($sid === null) {
                        continue;
                    }
                    $result[$sid]['net_sales'] = max(0, ($grossByStaff[$sid] ?? 0) - (int) $row->refunds);
                }
            }

            if (Schema::hasTable('sale_lines') && Schema::hasTable('products')) {
                $hasLineUnitCost = Schema::hasColumn('sale_lines', 'unit_cost');
                $hasBatches = Schema::hasTable('batches');
                $costExpr = $hasLineUnitCost
                    ? ($hasBatches ? 'COALESCE(sl.unit_cost, b.unit_cost, 0)' : 'COALESCE(sl.unit_cost, 0)')
                    : ($hasBatches ? 'COALESCE(b.unit_cost, 0)' : '0');

                $linesQ = DB::table('sale_lines as sl')
                    ->join('sales as s', 's.id', '=', 'sl.sale_id')
                    ->join('products as p', 'p.id', '=', 'sl.product_id');

                if ($hasBatches) {
                    $linesQ->leftJoin('batches as b', 'b.id', '=', 'sl.batch_id');
                }

                $linesQ->where('s.status', 'completed')
                    ->whereIn('s.user_id', $userIds);

                if ($utcStart && $utcEnd) {
                    $linesQ->whereBetween('s.completed_at', [$utcStart, $utcEnd]);
                }

                $lineRows = $linesQ
                    ->selectRaw("s.user_id, sl.product_id, p.brand, COALESCE(SUM(sl.quantity), 0) as qty, COALESCE(SUM(sl.subtotal), 0) as rev, COALESCE(SUM(sl.quantity * ({$costExpr})), 0) as cogs")
                    ->groupBy('s.user_id', 'sl.product_id', 'p.brand')
                    ->get();

                $topQty = [];
                $lineRevByStaff = [];
                $lineCogsByStaff = [];

                foreach ($lineRows as $lr) {
                    $sid = $userToStaff[(int) $lr->user_id] ?? null;
                    if ($sid === null) {
                        continue;
                    }
                    $qty = (int) $lr->qty;
                    $result[$sid]['units_sold'] += $qty;
                    $lineRevByStaff[$sid] = ($lineRevByStaff[$sid] ?? 0) + (int) $lr->rev;
                    $lineCogsByStaff[$sid] = ($lineCogsByStaff[$sid] ?? 0) + (int) $lr->cogs;

                    if (! isset($topQty[$sid]) || $qty > $topQty[$sid]) {
                        $topQty[$sid] = $qty;
                        $result[$sid]['top_product'] = $lr->brand.' ('.$qty.')';
                    }
                }

                if ($includeProfit) {
                    foreach ($result as $sid => $row) {
                        $rev = $lineRevByStaff[$sid] ?? 0;
                        $cogs = $lineCogsByStaff[$sid] ?? 0;
                        $profit = $rev - $cogs;
                        $result[$sid]['profit'] = $profit;
                        $result[$sid]['margin_pct'] = $rev > 0 ? round(($profit / $rev) * 100, 1) : null;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Full individual staff report for `/staff/{id}`: working time, sales/profit, and selling products.
     *
     * @return array{
     *     summary: array{
     *         roster_shifts_count: int,
     *         roster_minutes: int,
     *         worked_shifts_count: int,
     *         worked_minutes: int,
     *         sales_count: int,
     *         units_sold: int,
     *         gross_sales: int,
     *         refunds: int,
     *         net_sales: int,
     *         cogs: ?int,
     *         profit: ?int,
     *         margin_pct: ?float
     *     },
     *     shifts: Collection<int, array<string, mixed>>,
     *     products: Collection<int, array<string, mixed>>
     * }
     */
    public function forStaffMember(
        Staff $staff,
        string $period,
        bool $includeProfit,
        ?string $customFrom = null,
        ?string $customTo = null
    ): array {
        [$utcStart, $utcEnd, $dateFrom, $dateTo] = $this->resolveRange($period, $customFrom, $customTo);

        $summary = [
            'roster_shifts_count' => 0,
            'roster_minutes' => 0,
            'worked_shifts_count' => 0,
            'worked_minutes' => 0,
            'sales_count' => 0,
            'units_sold' => 0,
            'gross_sales' => 0,
            'refunds' => 0,
            'net_sales' => 0,
            'cogs' => $includeProfit ? 0 : null,
            'profit' => $includeProfit ? 0 : null,
            'margin_pct' => null,
        ];

        // 1. Roster working time
        if (Schema::hasTable('roster_entries')) {
            $rosterQ = DB::table('roster_entries')->where('staff_id', $staff->id);
            if ($dateFrom && $dateTo) {
                $rosterQ->whereBetween('date', [$dateFrom, $dateTo]);
            }
            $rosterRows = $rosterQ->get(['start_time', 'end_time']);
            $summary['roster_shifts_count'] = $rosterRows->count();
            foreach ($rosterRows as $r) {
                $summary['roster_minutes'] += $this->diffTimeMinutes((string) $r->start_time, (string) $r->end_time);
            }
        }

        $shiftsList = collect();
        $productsList = collect();

        if (! $staff->user_id) {
            return [
                'summary' => $summary,
                'shifts' => $shiftsList,
                'products' => $productsList,
            ];
        }

        $userId = (int) $staff->user_id;

        // 2. Actual cash shifts working time
        if (Schema::hasTable('shifts')) {
            $hasTills = Schema::hasTable('tills');
            $hasSales = Schema::hasTable('sales');

            $shiftsQ = DB::table('shifts as sh')
                ->where('sh.user_id', $userId)
                ->orderByDesc('sh.opened_at');

            if ($hasTills) {
                $shiftsQ->leftJoin('tills as t', 't.id', '=', 'sh.till_id');
            }
            if ($utcStart && $utcEnd) {
                $shiftsQ->whereBetween('sh.opened_at', [$utcStart, $utcEnd]);
            }

            $shiftCols = ['sh.id', 'sh.opened_at', 'sh.closed_at', 'sh.status'];
            $shiftCols[] = $hasTills ? 't.name as till_name' : DB::raw('NULL as till_name');
            $rawShifts = $shiftsQ->get($shiftCols);

            $salesByShift = [];
            if ($hasSales && $rawShifts->isNotEmpty()) {
                $shiftIds = $rawShifts->pluck('id')->all();
                $salesByShift = DB::table('sales')
                    ->where('status', 'completed')
                    ->whereIn('shift_id', $shiftIds)
                    ->selectRaw('shift_id, COUNT(*) as cnt, COALESCE(SUM(total), 0) as total')
                    ->groupBy('shift_id')
                    ->get()
                    ->keyBy('shift_id')
                    ->all();
            }

            $summary['worked_shifts_count'] = $rawShifts->count();
            $shiftsList = $rawShifts->map(function ($sh) use (&$summary, $salesByShift) {
                $mins = $this->diffTimestampMinutes($sh->opened_at, $sh->closed_at);
                $summary['worked_minutes'] += $mins;
                $sMeta = $salesByShift[$sh->id] ?? null;

                return [
                    'id' => (int) $sh->id,
                    'till_name' => $sh->till_name ?? '—',
                    'opened_at' => $sh->opened_at ? Carbon::parse($sh->opened_at) : null,
                    'closed_at' => $sh->closed_at ? Carbon::parse($sh->closed_at) : null,
                    'status' => (string) $sh->status,
                    'minutes' => $mins,
                    'sales_count' => (int) ($sMeta->cnt ?? 0),
                    'sales_total' => (int) ($sMeta->total ?? 0),
                ];
            });
        }

        // 3. Sales & Refunds totals
        if (Schema::hasTable('sales')) {
            $salesAggQ = DB::table('sales')
                ->where('status', 'completed')
                ->where('user_id', $userId);
            if ($utcStart && $utcEnd) {
                $salesAggQ->whereBetween('completed_at', [$utcStart, $utcEnd]);
            }
            $agg = $salesAggQ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as gross')->first();
            $summary['sales_count'] = (int) ($agg->cnt ?? 0);
            $summary['gross_sales'] = (int) ($agg->gross ?? 0);

            if (Schema::hasTable('sale_returns')) {
                $retQ = DB::table('sale_returns')
                    ->where('status', 'completed')
                    ->where('user_id', $userId);
                if ($utcStart && $utcEnd) {
                    $retQ->whereBetween('completed_at', [$utcStart, $utcEnd]);
                }
                $summary['refunds'] = (int) $retQ->sum('total_refund');
            }
            $summary['net_sales'] = max(0, $summary['gross_sales'] - $summary['refunds']);

            // 4. Selling Products breakdown (with Cost & Profit for Owner)
            if (Schema::hasTable('sale_lines') && Schema::hasTable('products')) {
                $hasLineUnitCost = Schema::hasColumn('sale_lines', 'unit_cost');
                $hasBatches = Schema::hasTable('batches');
                $costExpr = $hasLineUnitCost
                    ? ($hasBatches ? 'COALESCE(sl.unit_cost, b.unit_cost, 0)' : 'COALESCE(sl.unit_cost, 0)')
                    : ($hasBatches ? 'COALESCE(b.unit_cost, 0)' : '0');

                $prodQ = DB::table('sale_lines as sl')
                    ->join('sales as s', 's.id', '=', 'sl.sale_id')
                    ->join('products as p', 'p.id', '=', 'sl.product_id');

                if ($hasBatches) {
                    $prodQ->leftJoin('batches as b', 'b.id', '=', 'sl.batch_id');
                }

                $prodQ->where('s.status', 'completed')
                    ->where('s.user_id', $userId);

                if ($utcStart && $utcEnd) {
                    $prodQ->whereBetween('s.completed_at', [$utcStart, $utcEnd]);
                }

                $rawProducts = $prodQ
                    ->selectRaw("
                        sl.product_id,
                        p.brand,
                        p.generic_name,
                        p.strength,
                        p.unit,
                        COUNT(DISTINCT s.id) as tx_count,
                        COALESCE(SUM(sl.quantity), 0) as qty_sold,
                        COALESCE(SUM(sl.subtotal), 0) as revenue,
                        COALESCE(SUM(sl.quantity * ({$costExpr})), 0) as cost,
                        MAX(s.completed_at) as last_sold_at
                    ")
                    ->groupBy('sl.product_id', 'p.brand', 'p.generic_name', 'p.strength', 'p.unit')
                    ->orderByDesc('revenue')
                    ->get();

                $totalRev = 0;
                $totalCogs = 0;

                $productsList = $rawProducts->map(function ($row) use (&$summary, &$totalRev, &$totalCogs, $includeProfit) {
                    $qty = (int) $row->qty_sold;
                    $rev = (int) $row->revenue;
                    $cost = (int) $row->cost;
                    $profit = $rev - $cost;

                    $summary['units_sold'] += $qty;
                    $totalRev += $rev;
                    $totalCogs += $cost;

                    return [
                        'product_id' => (int) $row->product_id,
                        'brand' => (string) $row->brand,
                        'generic_name' => $row->generic_name ? (string) $row->generic_name : null,
                        'strength' => $row->strength ? (string) $row->strength : null,
                        'unit' => (string) ($row->unit ?? 'piece'),
                        'tx_count' => (int) $row->tx_count,
                        'qty_sold' => $qty,
                        'revenue' => $rev,
                        'cost' => $includeProfit ? $cost : null,
                        'profit' => $includeProfit ? $profit : null,
                        'margin_pct' => ($includeProfit && $rev > 0) ? round(($profit / $rev) * 100, 1) : null,
                        'last_sold_at' => $row->last_sold_at ? Carbon::parse($row->last_sold_at) : null,
                    ];
                });

                if ($includeProfit) {
                    $grossProfit = $totalRev - $totalCogs;
                    $summary['cogs'] = $totalCogs;
                    $summary['profit'] = $grossProfit;
                    $summary['margin_pct'] = $totalRev > 0 ? round(($grossProfit / $totalRev) * 100, 1) : null;
                }
            }
        }

        return [
            'summary' => $summary,
            'shifts' => $shiftsList,
            'products' => $productsList,
        ];
    }

    public static function formatDuration(int $totalMinutes): string
    {
        if ($totalMinutes <= 0) {
            return '0h 00m';
        }
        $hours = intdiv($totalMinutes, 60);
        $mins = $totalMinutes % 60;

        return sprintf('%dh %02dm', $hours, $mins);
    }

    private function diffTimeMinutes(string $startTime, string $endTime): int
    {
        try {
            $s = Carbon::parse($startTime);
            $e = Carbon::parse($endTime);
            if ($e->lessThanOrEqualTo($s)) {
                return 0;
            }

            return (int) $s->diffInMinutes($e);
        } catch (\Throwable) {
            return 0;
        }
    }

    private function diffTimestampMinutes(mixed $openedAt, mixed $closedAt): int
    {
        if (! $openedAt) {
            return 0;
        }
        try {
            $start = Carbon::parse($openedAt);
            $end = $closedAt ? Carbon::parse($closedAt) : now();
            if ($end->lessThanOrEqualTo($start)) {
                return 0;
            }

            return (int) $start->diffInMinutes($end);
        } catch (\Throwable) {
            return 0;
        }
    }
}
