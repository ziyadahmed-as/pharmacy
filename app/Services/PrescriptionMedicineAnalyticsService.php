<?php

namespace App\Services;

use App\Models\Prescription;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Medicine-level rankings, classification mix, and role-gated staff/customer
 * breakdowns for the Prescription Management Dashboard.
 */
final class PrescriptionMedicineAnalyticsService
{
    /**
     * Completed prescription-linked sale-lines query (each SaleLine counted at most once).
     */
    public function completedRxSaleLinesQuery(CarbonInterface $start, CarbonInterface $end, ?int $creatorId = null): QueryBuilder
    {
        $hasRxLineCol = Schema::hasColumn('sale_lines', 'prescription_line_id');

        $query = DB::table('sale_lines as sl')
            ->join('sales as s', 's.id', '=', 'sl.sale_id')
            ->where('s.status', 'completed')
            ->whereBetween('s.completed_at', [$start, $end])
            ->where(function ($q) use ($hasRxLineCol) {
                $fallbackMatch = function ($sub): void {
                    $sub->whereNotNull('s.prescription_id')
                        ->whereExists(function ($ex) {
                            $ex->selectRaw('1')
                                ->from('prescription_lines as pl_chk')
                                ->whereColumn('pl_chk.prescription_id', 's.prescription_id')
                                ->whereColumn('pl_chk.product_id', 'sl.product_id');
                        });
                };

                if ($hasRxLineCol) {
                    $q->whereNotNull('sl.prescription_line_id')
                        ->orWhere($fallbackMatch);
                } else {
                    $fallbackMatch($q);
                }
            });

        if ($creatorId !== null) {
            $query->where(function ($q) use ($creatorId, $hasRxLineCol) {
                if ($hasRxLineCol) {
                    $q->whereExists(function ($ex) use ($creatorId) {
                        $ex->selectRaw('1')
                            ->from('prescription_lines as pl_own')
                            ->join('prescriptions as p_own', 'p_own.id', '=', 'pl_own.prescription_id')
                            ->whereColumn('pl_own.id', 'sl.prescription_line_id')
                            ->where('p_own.created_by', $creatorId);
                    })->orWhere(function ($sub) use ($creatorId) {
                        $sub->whereNull('sl.prescription_line_id')
                            ->whereExists(function ($ex) use ($creatorId) {
                                $ex->selectRaw('1')
                                    ->from('prescriptions as p_own2')
                                    ->whereColumn('p_own2.id', 's.prescription_id')
                                    ->where('p_own2.created_by', $creatorId);
                            });
                    });
                } else {
                    $q->whereExists(function ($ex) use ($creatorId) {
                        $ex->selectRaw('1')
                            ->from('prescriptions as p_own2')
                            ->whereColumn('p_own2.id', 's.prescription_id')
                            ->where('p_own2.created_by', $creatorId);
                    });
                }
            });
        }

        return $query;
    }

    /**
     * Build ranked Prescription Medicine Sales table and medicine/classification charts.
     *
     * @return array<string, mixed>
     */
    public function buildMedicineAnalytics(Carbon $start, Carbon $end, string $sortBy, string $sortDir, ?int $creatorId = null): array
    {
        if (! Schema::hasTable('prescription_lines') || ! Schema::hasTable('products')) {
            return [
                'ranked' => [],
                'top_by_qty' => [],
                'top_by_revenue' => [],
                'top_by_prescribed' => [],
                'by_classification' => [],
            ];
        }

        $sDate = $start->toDateString();
        $eDate = $end->toDateString();
        $openList = [
            Prescription::STATUS_REGISTERED,
            Prescription::STATUS_PENDING_VERIFICATION,
            Prescription::STATUS_VERIFIED,
            Prescription::STATUS_PARTIALLY_DISPENSED,
        ];

        $prescribedRows = DB::table('prescription_lines as pl')
            ->join('prescriptions as p', 'p.id', '=', 'pl.prescription_id')
            ->when($creatorId !== null, fn ($q) => $q->where('p.created_by', $creatorId))
            ->whereDate('p.prescription_date', '>=', $sDate)
            ->whereDate('p.prescription_date', '<=', $eDate)
            ->whereNotIn('p.status', [Prescription::STATUS_CANCELLED, Prescription::STATUS_REJECTED])
            ->groupBy('pl.product_id')
            ->selectRaw(
                'pl.product_id,
                 COALESCE(SUM(pl.quantity_prescribed), 0) as prescribed_qty,
                 COUNT(DISTINCT pl.prescription_id) as rx_count,
                 COALESCE(SUM(CASE WHEN p.status IN (?,?,?,?) THEN COALESCE(pl.remaining_quantity, CASE WHEN pl.quantity_prescribed > pl.quantity_dispensed THEN pl.quantity_prescribed - pl.quantity_dispensed ELSE 0 END) ELSE 0 END), 0) as remaining_qty',
                $openList
            )
            ->get()
            ->keyBy('product_id');

        $soldRows = (Schema::hasTable('sale_lines') && Schema::hasTable('sales'))
            ? $this->completedRxSaleLinesQuery($start, $end, $creatorId)
                ->groupBy('sl.product_id')
                ->selectRaw('sl.product_id, COALESCE(SUM(sl.quantity), 0) as purchased_qty, COALESCE(SUM(sl.subtotal), 0) as revenue_santim')
                ->get()
                ->keyBy('product_id')
            : collect();

        $productIds = $prescribedRows->keys()->merge($soldRows->keys())->unique()->values()->all();
        if ($productIds === []) {
            return [
                'ranked' => [],
                'top_by_qty' => [],
                'top_by_revenue' => [],
                'top_by_prescribed' => [],
                'by_classification' => [],
            ];
        }

        $products = DB::table('products')
            ->whereIn('id', $productIds)
            ->get(['id', 'brand', 'generic_name', 'strength', 'dosage_form', 'classification', 'unit'])
            ->keyBy('id');

        $rows = [];
        $classTotals = [];
        foreach ($productIds as $pid) {
            $prod = $products->get($pid);
            if (! $prod) {
                continue;
            }
            $pr = $prescribedRows->get($pid);
            $sr = $soldRows->get($pid);

            $purchasedQty = (int) ($sr->purchased_qty ?? 0);
            $revenueSantim = (int) ($sr->revenue_santim ?? 0);

            $rows[] = [
                'product_id' => $pid,
                'name' => trim($prod->brand.' '.($prod->strength ?? '')),
                'generic_name' => $prod->generic_name,
                'dosage_form' => $prod->dosage_form,
                'classification' => $prod->classification,
                'unit' => $prod->unit ?: 'unit',
                'prescribed_qty' => (int) ($pr->prescribed_qty ?? 0),
                'purchased_qty' => $purchasedQty,
                'rx_count' => (int) ($pr->rx_count ?? 0),
                'revenue_santim' => $revenueSantim,
                'remaining_qty' => (int) ($pr->remaining_qty ?? 0),
            ];

            $cls = (string) ($prod->classification ?: 'rx');
            $classTotals[$cls] ??= ['qty' => 0, 'revenue' => 0];
            $classTotals[$cls]['qty'] += $purchasedQty;
            $classTotals[$cls]['revenue'] += $revenueSantim;
        }

        $allowedSorts = ['purchased_qty', 'prescribed_qty', 'rx_count', 'revenue_santim', 'remaining_qty', 'name'];
        $sortKey = in_array($sortBy, $allowedSorts, true) ? $sortBy : 'purchased_qty';
        $desc = strtolower($sortDir) !== 'asc';

        usort($rows, function (array $a, array $b) use ($sortKey, $desc): int {
            $cmp = $sortKey === 'name'
                ? strcasecmp($a['name'], $b['name'])
                : ($a[$sortKey] <=> $b[$sortKey]);

            return $desc ? -$cmp : $cmp;
        });

        $byQty = collect($rows)->sortByDesc('purchased_qty')->filter(fn ($r) => $r['purchased_qty'] > 0)->take(8);
        $byRev = collect($rows)->sortByDesc('revenue_santim')->filter(fn ($r) => $r['revenue_santim'] > 0)->take(8);
        $byPrescribed = collect($rows)->sortByDesc('prescribed_qty')->filter(fn ($r) => $r['prescribed_qty'] > 0)->take(8);

        $clsPalette = ['rx' => '#4f46e5', 'controlled' => '#e11d48', 'otc' => '#0d9488', 'non_drug' => '#64748b'];
        $classItems = [];
        $totalClassQty = array_sum(array_column($classTotals, 'qty'));
        foreach ($classTotals as $cls => $vals) {
            if ($vals['qty'] <= 0 && $vals['revenue'] <= 0) {
                continue;
            }
            $classItems[] = [
                'label' => strtoupper($cls),
                'value' => $vals['qty'],
                'display' => number_format($vals['qty']).' units · '.number_format($vals['revenue'] / 100, 2).' ETB',
                'pct' => $totalClassQty > 0 ? round(($vals['qty'] / $totalClassQty) * 100, 1) : 0.0,
                'color' => $clsPalette[$cls] ?? '#64748b',
            ];
        }

        return [
            'ranked' => $rows,
            'top_by_qty' => $byQty->map(fn ($r) => [
                'label' => $r['name'],
                'value' => $r['purchased_qty'],
                'display' => number_format($r['purchased_qty']).' '.$r['unit'],
                'sub' => $r['rx_count'].' Rx',
                'color' => '#0d9488',
            ])->values()->all(),
            'top_by_revenue' => $byRev->map(fn ($r) => [
                'label' => $r['name'],
                'value' => round($r['revenue_santim'] / 100, 2),
                'display' => number_format($r['revenue_santim'] / 100, 2).' ETB',
                'sub' => number_format($r['purchased_qty']).' units',
                'color' => '#4f46e5',
            ])->values()->all(),
            'top_by_prescribed' => $byPrescribed->map(fn ($r) => [
                'label' => $r['name'],
                'value' => $r['prescribed_qty'],
                'display' => number_format($r['prescribed_qty']).' '.$r['unit'],
                'sub' => $r['rx_count'].' Rx',
                'color' => '#7c3aed',
            ])->values()->all(),
            'by_classification' => $classItems,
        ];
    }

    /**
     * Build permission-gated staff/cashier and customer prescription analytics.
     *
     * @return array<string, mixed>
     */
    public function buildRoleBreakdowns(Carbon $start, Carbon $end, User $viewer, ?int $creatorId = null): array
    {
        $canViewStaff = $viewer->hasAnyRole(['owner', 'pharmacy_manager']) || $viewer->hasPermission('staff.manage');
        $canViewCustomers = $viewer->hasPermission('customers.view');

        $staffActivity = [];
        if ($canViewStaff && Schema::hasTable('users') && Schema::hasTable('sales') && Schema::hasTable('sale_lines')) {
            $staffRows = $this->completedRxSaleLinesQuery($start, $end, $creatorId)
                ->join('users as u', 'u.id', '=', 's.user_id')
                ->groupBy('u.id', 'u.name')
                ->selectRaw('u.id, u.name, COUNT(DISTINCT s.id) as sales_count, COALESCE(SUM(sl.quantity), 0) as units_sold, COALESCE(SUM(sl.subtotal), 0) as revenue_santim')
                ->orderByDesc('units_sold')
                ->limit(8)
                ->get();

            foreach ($staffRows as $sr) {
                $staffActivity[] = [
                    'label' => $sr->name,
                    'value' => (int) $sr->units_sold,
                    'display' => number_format((int) $sr->units_sold).' units · '.number_format(((int) $sr->revenue_santim) / 100, 2).' ETB',
                    'sub' => (int) $sr->sales_count.' Rx sales',
                    'color' => '#0284c7',
                ];
            }
        }

        $customerActivity = [];
        if ($canViewCustomers && Schema::hasTable('customers') && Schema::hasTable('sales') && Schema::hasTable('sale_lines')) {
            $custRows = $this->completedRxSaleLinesQuery($start, $end, $creatorId)
                ->join('customers as c', 'c.id', '=', 's.customer_id')
                ->groupBy('c.id', 'c.name')
                ->selectRaw('c.id, c.name, COUNT(DISTINCT s.id) as purchases_count, COALESCE(SUM(sl.quantity), 0) as units_sold, COALESCE(SUM(sl.subtotal), 0) as revenue_santim')
                ->orderByDesc('revenue_santim')
                ->limit(8)
                ->get();

            foreach ($custRows as $cr) {
                $customerActivity[] = [
                    'label' => $cr->name,
                    'value' => round(((int) $cr->revenue_santim) / 100, 2),
                    'display' => number_format(((int) $cr->revenue_santim) / 100, 2).' ETB',
                    'sub' => number_format((int) $cr->units_sold).' units · '.(int) $cr->purchases_count.' visits',
                    'color' => '#0d9488',
                ];
            }
        }

        return [
            'can_view_staff' => $canViewStaff,
            'can_view_customers' => $canViewCustomers,
            'staff_activity' => $staffActivity,
            'customer_activity' => $customerActivity,
        ];
    }

    /**
     * Build daily, weekly, or monthly trends for Rx creations, completed sales, units, and revenue.
     *
     * @return array<string, mixed>
     */
    public function buildTrends(Carbon $start, Carbon $end, string $granularity, ?int $creatorId = null): array
    {
        $granularity = in_array($granularity, ['day', 'week', 'month'], true) ? $granularity : 'day';

        $rxDaily = Schema::hasTable('prescriptions')
            ? DB::table('prescriptions')
                ->when($creatorId !== null, fn ($q) => $q->where('created_by', $creatorId))
                ->whereDate('prescription_date', '>=', $start->toDateString())
                ->whereDate('prescription_date', '<=', $end->toDateString())
                ->selectRaw('DATE(prescription_date) as d, COUNT(*) as cnt')
                ->groupBy('d')
                ->pluck('cnt', 'd')
                ->all()
            : [];

        $saleDaily = (Schema::hasTable('sale_lines') && Schema::hasTable('sales'))
            ? $this->completedRxSaleLinesQuery($start, $end, $creatorId)
                ->selectRaw('DATE(s.completed_at) as d, COUNT(DISTINCT s.id) as purchases_cnt, COALESCE(SUM(sl.quantity), 0) as units_cnt, COALESCE(SUM(sl.subtotal), 0) as rev_santim')
                ->groupBy('d')
                ->get()
            : collect();

        $bucketKey = function (string $dateStr) use ($granularity): string {
            $c = Carbon::parse($dateStr);

            return match ($granularity) {
                'week' => $c->startOfWeek()->format('Y-m-d'),
                'month' => $c->format('Y-m'),
                default => $c->format('Y-m-d'),
            };
        };

        $rxFolded = [];
        foreach ($rxDaily as $d => $cnt) {
            $k = $bucketKey((string) $d);
            $rxFolded[$k] = ($rxFolded[$k] ?? 0) + (int) $cnt;
        }

        $saleFolded = [];
        foreach ($saleDaily as $row) {
            $k = $bucketKey((string) $row->d);
            $saleFolded[$k] ??= ['purchases' => 0, 'units' => 0, 'rev_santim' => 0];
            $saleFolded[$k]['purchases'] += (int) $row->purchases_cnt;
            $saleFolded[$k]['units'] += (int) $row->units_cnt;
            $saleFolded[$k]['rev_santim'] += (int) $row->rev_santim;
        }

        $buckets = $this->enumerateBuckets($start, $end, $granularity);
        $labels = $revenueSeries = $rxCreatedSeries = $purchasesSeries = $unitsSeries = [];

        foreach ($buckets as $key => $label) {
            $labels[] = $label;
            $sf = $saleFolded[$key] ?? null;
            $revenueSeries[] = $sf ? round($sf['rev_santim'] / 100, 2) : 0.0;
            $purchasesSeries[] = $sf ? $sf['purchases'] : 0;
            $unitsSeries[] = $sf ? $sf['units'] : 0;
            $rxCreatedSeries[] = (int) ($rxFolded[$key] ?? 0);
        }

        return [
            'granularity' => $granularity,
            'labels' => $labels,
            'revenue_etb' => $revenueSeries,
            'rx_created' => $rxCreatedSeries,
            'completed_purchases' => $purchasesSeries,
            'units_sold' => $unitsSeries,
        ];
    }

    /** @return array<string, string> */
    private function enumerateBuckets(Carbon $start, Carbon $end, string $granularity): array
    {
        $buckets = [];
        $cursor = $start->copy()->startOfDay();
        $limit = 0;

        if ($granularity === 'month') {
            $cursor->startOfMonth();
            while ($cursor->lte($end) && $limit++ < 36) {
                $buckets[$cursor->format('Y-m')] = $cursor->format('M Y');
                $cursor->addMonth();
            }

            return $buckets;
        }

        if ($granularity === 'week') {
            $cursor->startOfWeek();
            while ($cursor->lte($end) && $limit++ < 54) {
                $buckets[$cursor->format('Y-m-d')] = $cursor->format('M d');
                $cursor->addWeek();
            }

            return $buckets;
        }

        while ($cursor->lte($end) && $limit++ < 95) {
            $buckets[$cursor->format('Y-m-d')] = $cursor->format('M d');
            $cursor->addDay();
        }

        return $buckets;
    }
}
