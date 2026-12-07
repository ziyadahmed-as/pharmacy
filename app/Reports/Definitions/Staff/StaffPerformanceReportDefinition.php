<?php

namespace App\Reports\Definitions\Staff;

use App\Enums\Role;
use App\Models\Staff;
use App\Models\User;
use App\Reports\Definitions\BaseReportDefinition;
use App\Services\StaffPerformanceReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Per-staff performance report: scheduled & worked hours, sales, top products,
 * and Owner-only profit/margin (UC-30 / UC-39).
 */
class StaffPerformanceReportDefinition extends BaseReportDefinition
{
    public function key(): string
    {
        return 'staff_performance';
    }

    public function name(): string
    {
        return __('reports.staff_performance_name');
    }

    public function category(): string
    {
        return 'staff';
    }

    public function description(): string
    {
        return __('reports.staff_performance_desc');
    }

    public function canView(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }

        return $user->hasAnyRole([Role::Owner, Role::PharmacyManager, Role::PharmacyStaff]);
    }

    public function canViewCost(User $user): bool
    {
        if ($user->isSystemAdmin() || ! $user->canAccessBusinessData()) {
            return false;
        }

        return $user->hasRole(Role::Owner);
    }

    public function availableFilters(): array
    {
        return [
            'date_range' => true,
            'user_id' => true,
            'search' => true,
        ];
    }

    public function headers(User $user): array
    {
        $headers = [
            __('reports.col_staff_member'),
            __('reports.col_hours_scheduled'),
            __('reports.col_total_hours'),
            __('reports.col_transactions'),
            __('reports.col_units_sold'),
            __('reports.col_top_product'),
            __('reports.col_net_sales'),
        ];

        if ($this->canViewCost($user)) {
            $headers[] = __('reports.col_gross_profit');
            $headers[] = __('reports.col_margin_pct');
        }

        return $headers;
    }

    public function query(array $filters, User $user): array
    {
        [$start, $end] = $this->parseDateRange($filters);
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $utcStart = Carbon::parse($start, $tz)->startOfDay()->utc();
        $utcEnd = Carbon::parse($end, $tz)->endOfDay()->utc();

        $isStaffOnly = $this->isStaffOnly($user);
        $canCost = $this->canViewCost($user);

        if (! Schema::hasTable('staff')) {
            return [
                'headers' => $this->headers($user),
                'rows' => [],
                'summary' => [],
                'row_count' => 0,
            ];
        }

        $staffQuery = Staff::query()->orderBy('name');
        if ($isStaffOnly) {
            $staffQuery->where('user_id', $user->id);
        } elseif (! empty($filters['user_id'])) {
            $staffQuery->where('user_id', (int) $filters['user_id']);
        }
        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $staffQuery->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('title', 'like', $term));
        }

        $staffList = $staffQuery->get();
        $metrics = app(StaffPerformanceReport::class)->forStaffListRange(
            $staffList,
            $utcStart,
            $utcEnd,
            $start,
            $end,
            $canCost
        );

        $rows = [];
        $totWorkedMins = 0;
        $totRosterMins = 0;
        $totSales = 0;
        $totUnits = 0;
        $totNet = 0;
        $totProfit = 0;

        foreach ($staffList as $s) {
            $m = $metrics[$s->id] ?? null;
            if (! $m) {
                continue;
            }

            $totWorkedMins += $m['worked_minutes'];
            $totRosterMins += $m['roster_minutes'];
            $totSales += $m['sales_count'];
            $totUnits += $m['units_sold'];
            $totNet += $m['net_sales'];
            if ($canCost) {
                $totProfit += (int) ($m['profit'] ?? 0);
            }

            $row = [
                $s->name,
                StaffPerformanceReport::formatDuration($m['roster_minutes']),
                StaffPerformanceReport::formatDuration($m['worked_minutes'])." ({$m['shifts_count']})",
                (string) $m['sales_count'],
                (string) $m['units_sold'],
                $m['top_product'] ?? '—',
                $this->formatMoney($m['net_sales']),
            ];

            if ($canCost) {
                $row[] = $this->formatMoney((int) ($m['profit'] ?? 0));
                $row[] = $m['margin_pct'] !== null ? $m['margin_pct'].'%' : '—';
            }

            $rows[] = $row;
        }

        $summary = [
            'staff_count' => count($rows),
            'total_worked_hours' => StaffPerformanceReport::formatDuration($totWorkedMins),
            'total_rostered_hours' => StaffPerformanceReport::formatDuration($totRosterMins),
            'total_units_sold' => number_format($totUnits),
            'total_net_sales' => $this->formatMoney($totNet),
        ];

        if ($canCost) {
            $summary['total_gross_profit'] = $this->formatMoney($totProfit);
        }

        return [
            'headers' => $this->headers($user),
            'rows' => $rows,
            'summary' => $summary,
            'row_count' => count($rows),
        ];
    }
}
