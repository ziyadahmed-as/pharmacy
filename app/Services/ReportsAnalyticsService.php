<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Batch;
use App\Models\Prescription;
use App\Models\Staff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Real-time database analytics aggregator for the Reports & Analytics Dashboard (UC-30).
 * Respects role-based cost/profit visibility, configured timezone, and schema guards.
 */
final class ReportsAnalyticsService
{
    public function __construct(
        private readonly StaffPerformanceReport $staffReport
    ) {}

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string, 3: string} [utcStart, utcEnd, startDateStr, endDateStr]
     */
    public function resolveBounds(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $now = Carbon::now($tz);

        if ($period === 'custom' && $startDate && $endDate) {
            $s = Carbon::parse($startDate, $tz)->startOfDay();
            $e = Carbon::parse($endDate, $tz)->endOfDay();
            if ($s->gt($e)) {
                [$s, $e] = [$e->copy()->startOfDay(), $s->copy()->endOfDay()];
            }

            return [$s->copy()->utc(), $e->copy()->utc(), $s->toDateString(), $e->toDateString()];
        }

        [$s, $e] = match ($period) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
        };

        return [$s->copy()->utc(), $e->copy()->utc(), $s->toDateString(), $e->toDateString()];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDashboard(
        User $viewer,
        string $period = 'month',
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $categoryId = null,
        string $topMeasure = 'revenue',
        string $groupBy = 'day'
    ): array {
        [$utcStart, $utcEnd, $dateFrom, $dateTo] = $this->resolveBounds($period, $startDate, $endDate);

        $isOwner = $viewer->hasRole(Role::Owner);
        $isManager = $viewer->hasRole(Role::PharmacyManager);
        $isStaffOnly = $viewer->hasRole(Role::PharmacyStaff) && ! $isOwner && ! $isManager;
        $canViewCost = ! $viewer->isSystemAdmin() && ($isOwner || $isManager || $viewer->hasPermission('cost.view'));
        $staffScopeUserId = $isStaffOnly ? (int) $viewer->id : null;

        $salesStats = $this->computeSalesAndTrends($utcStart, $utcEnd, $dateFrom, $dateTo, $groupBy, $staffScopeUserId, $categoryId, $topMeasure, $canViewCost);
        $inventoryStats = $this->computeInventoryAnalytics($categoryId, $canViewCost);
        $financeStats = (! $isStaffOnly) ? $this->computeFinanceAnalytics($utcStart, $utcEnd, $dateFrom, $dateTo, $salesStats, $canViewCost) : [];
        $complianceStats = $isStaffOnly
            ? [
                'rx_status' => ['verified' => 0, 'partial' => 0, 'full' => 0, 'pending' => 0],
                'rx_units_sold' => 0,
                'cdr_total' => 0,
                'cdr_receipts' => 0,
                'cdr_sales' => 0,
                'recalled_batches' => 0,
                'open_quarantine_qty' => 0,
                'disposals_qty' => 0,
            ]
            : $this->computeComplianceAnalytics($utcStart, $utcEnd, $staffScopeUserId);
        $staffStats = (! $isStaffOnly) ? $this->computeStaffAnalytics($utcStart, $utcEnd, $dateFrom, $dateTo, $isOwner || $canViewCost) : [];
        $purchasingStats = (! $isStaffOnly) ? $this->computePurchasingAnalytics($utcStart, $utcEnd, $dateFrom, $dateTo) : [];
        $auditStats = (! $isStaffOnly && ($isOwner || $viewer->hasPermission('audit.access'))) ? $this->computeAuditAnalytics($utcStart, $utcEnd) : [];

        // Role-specific KPI panels surfaced in the dashboard stat strip
        $roleDashboard = $this->computeRoleDashboardKpis(
            $viewer, $isOwner, $isManager, $isStaffOnly, $canViewCost,
            $utcStart, $utcEnd, $salesStats, $inventoryStats, $financeStats, $complianceStats
        );

        return [
            'period_from' => $dateFrom,
            'period_to' => $dateTo,
            'can_view_cost' => $canViewCost,
            'is_staff_only' => $isStaffOnly,
            'is_owner' => $isOwner,
            'is_manager' => $isManager,
            'kpis' => [
                'gross_sales' => $salesStats['gross_sales'],
                'net_sales' => $salesStats['net_sales'],
                'sales_count' => $salesStats['sales_count'],
                'refunds_total' => $salesStats['refunds_total'],
                'refunds_count' => $salesStats['refunds_count'],
                'rx_sales_count' => $salesStats['rx_sales_count'],
                'cdr_transactions' => $complianceStats['cdr_total'],
                'total_products' => $inventoryStats['total_products'],
                'total_stock_units' => $inventoryStats['total_sellable_units'],
                'near_expiry_products' => $inventoryStats['near_expiry_products'],
                'expired_units' => $inventoryStats['expired_units'],
                'inventory_cost_value' => $canViewCost ? $inventoryStats['purchase_value'] : null,
                'inventory_selling_value' => $inventoryStats['selling_value'],
                'gross_profit' => $canViewCost ? $salesStats['gross_profit'] : null,
            ],
            'role_dashboard' => $roleDashboard,
            'sales' => $salesStats,
            'inventory' => $inventoryStats,
            'finance' => $financeStats,
            'compliance' => $complianceStats,
            'staff' => $staffStats,
            'purchasing' => $purchasingStats,
            'audit_analytics' => $auditStats,
        ];
    }

    /**
     * Compute the role-specific KPI stat cards shown at the top of the reports dashboard.
     * Each role receives a tailored set of operational KPIs relevant to their responsibilities.
     * Staff never see purchase costs, gross profit, store-wide financials, or other users' data.
     *
     * @return array<string, mixed>
     */
    private function computeRoleDashboardKpis(
        User $viewer,
        bool $isOwner,
        bool $isManager,
        bool $isStaffOnly,
        bool $canViewCost,
        Carbon $utcStart,
        Carbon $utcEnd,
        array $salesStats,
        array $inventoryStats,
        array $financeStats,
        array $complianceStats
    ): array {
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $fmtMoney = fn (?int $v): string => number_format(($v ?? 0) / 100, 2).' ETB';
        $today = Carbon::now($tz)->startOfDay()->utc();
        $todayEnd = Carbon::now($tz)->endOfDay()->utc();

        // ── OWNER: Executive overview ────────────────────────────────────────────
        if ($isOwner) {
            $pendingApprovals = Schema::hasTable('approval_requests')
                ? (int) DB::table('approval_requests')->where('status', 'pending')->count()
                : 0;
            $openShifts = Schema::hasTable('shifts')
                ? (int) DB::table('shifts')->where('status', 'open')->count()
                : 0;
            $operatingSurplus = $salesStats['net_sales'] - ($financeStats['expenses_total'] ?? 0);
            $lowStockCount = $inventoryStats['status_counts']['low_stock'] ?? 0;
            $outOfStockCount = $inventoryStats['status_counts']['out_of_stock'] ?? 0;

            return [
                'role' => 'owner',
                'stats' => [
                    ['key' => 'gross_sales',        'label' => 'Gross Sales',           'value' => $fmtMoney($salesStats['gross_sales']),                        'icon' => 'currency', 'color' => 'indigo'],
                    ['key' => 'net_sales',           'label' => 'Net Sales',             'value' => $fmtMoney($salesStats['net_sales']),                          'icon' => 'chart',    'color' => 'teal'],
                    ['key' => 'transactions',        'label' => 'Transactions',          'value' => number_format($salesStats['sales_count']),                    'icon' => 'receipt',  'color' => 'blue'],
                    ['key' => 'total_products',      'label' => 'Products',              'value' => number_format($inventoryStats['total_products']),              'icon' => 'package',  'color' => 'slate'],
                    ['key' => 'stock_units',         'label' => 'Sellable Units',        'value' => number_format($inventoryStats['total_sellable_units']),        'icon' => 'stack',    'color' => 'teal'],
                    ['key' => 'inv_purchase_value',  'label' => 'Inventory Buying Value', 'value' => $fmtMoney($inventoryStats['purchase_value']),                  'icon' => 'currency', 'color' => 'amber'],
                    ['key' => 'inv_selling_value',   'label' => 'Inventory Sell Value',  'value' => $fmtMoney($inventoryStats['selling_value']),                   'icon' => 'currency', 'color' => 'emerald'],
                    ['key' => 'gross_profit',        'label' => 'Gross Profit',          'value' => $fmtMoney($salesStats['gross_profit']),                        'icon' => 'trending', 'color' => 'emerald'],
                    ['key' => 'expenses',            'label' => 'Operating Expenses',    'value' => $fmtMoney($financeStats['expenses_total'] ?? 0),               'icon' => 'expense',  'color' => 'rose'],
                    ['key' => 'surplus',             'label' => 'Operating Surplus',     'value' => $fmtMoney($operatingSurplus),                                 'icon' => 'trending', 'color' => $operatingSurplus >= 0 ? 'emerald' : 'rose'],
                    ['key' => 'credit_outstanding',  'label' => 'Outstanding Credit',    'value' => $fmtMoney($financeStats['credit_outstanding'] ?? 0),          'icon' => 'credit',   'color' => 'amber'],
                    ['key' => 'near_expiry',         'label' => 'Near-Expiry Products',  'value' => number_format($inventoryStats['near_expiry_products']),        'icon' => 'warning',  'color' => 'amber'],
                    ['key' => 'expired',             'label' => 'Expired Stock (units)', 'value' => number_format($inventoryStats['expired_units']),               'icon' => 'danger',   'color' => 'rose'],
                    ['key' => 'refunds',             'label' => 'Refunds & Returns',     'value' => $fmtMoney($salesStats['refunds_total']),                       'icon' => 'return',   'color' => 'rose'],
                    ['key' => 'pending_approvals',   'label' => 'Pending Approvals',     'value' => number_format($pendingApprovals),                              'icon' => 'clock',    'color' => $pendingApprovals > 0 ? 'amber' : 'slate'],
                    ['key' => 'open_shifts',         'label' => 'Open Shifts',           'value' => number_format($openShifts),                                   'icon' => 'shift',    'color' => 'blue'],
                    ['key' => 'low_stock',           'label' => 'Low / Out of Stock',    'value' => number_format($lowStockCount + $outOfStockCount),              'icon' => 'alert',    'color' => ($lowStockCount + $outOfStockCount) > 0 ? 'amber' : 'slate'],
                    ['key' => 'cdr',                 'label' => 'Controlled Drug Txns',  'value' => number_format($complianceStats['cdr_total']),                  'icon' => 'shield',   'color' => 'purple'],
                ],
            ];
        }

        // ── PHARMACY MANAGER: Operational overview ────────────────────────────────
        if ($isManager) {
            $pendingApprovals = Schema::hasTable('approval_requests')
                ? (int) DB::table('approval_requests')->where('status', 'pending')->count()
                : 0;
            $pendingReceipts = Schema::hasTable('stock_receipts')
                ? (int) DB::table('stock_receipts')->where('status', 'pending_confirmation')->count()
                : 0;
            $pendingRx = Schema::hasTable('prescriptions')
                ? (int) DB::table('prescriptions')->where('status', 'pending_verification')->count()
                : 0;
            $openShifts = Schema::hasTable('shifts')
                ? (int) DB::table('shifts')->where('status', 'open')->count()
                : 0;
            $lowStockCount = $inventoryStats['status_counts']['low_stock'] ?? 0;
            $outOfStockCount = $inventoryStats['status_counts']['out_of_stock'] ?? 0;
            $operatingSurplus = $salesStats['net_sales'] - ($financeStats['expenses_total'] ?? 0);

            // Today's sales for the full store
            $todaySales = Schema::hasTable('sales')
                ? (int) DB::table('sales')->where('status', 'completed')->whereBetween('completed_at', [$today, $todayEnd])->sum('total')
                : 0;
            $todayTxCount = Schema::hasTable('sales')
                ? (int) DB::table('sales')->where('status', 'completed')->whereBetween('completed_at', [$today, $todayEnd])->count()
                : 0;

            return [
                'role' => 'manager',
                'stats' => [
                    ['key' => 'today_sales',        'label' => "Today's Sales",          'value' => $fmtMoney($todaySales),                                        'icon' => 'chart',    'color' => 'teal'],
                    ['key' => 'today_tx',           'label' => "Today's Transactions",   'value' => number_format($todayTxCount),                                   'icon' => 'receipt',  'color' => 'blue'],
                    ['key' => 'net_sales',          'label' => 'Period Net Sales',        'value' => $fmtMoney($salesStats['net_sales']),                            'icon' => 'currency', 'color' => 'indigo'],
                    ['key' => 'total_products',     'label' => 'Total Products',          'value' => number_format($inventoryStats['total_products']),               'icon' => 'package',  'color' => 'slate'],
                    ['key' => 'stock_units',        'label' => 'Available Stock Units',   'value' => number_format($inventoryStats['total_sellable_units']),         'icon' => 'stack',    'color' => 'teal'],
                    ['key' => 'low_stock',          'label' => 'Low / Out of Stock',      'value' => number_format($lowStockCount + $outOfStockCount),               'icon' => 'alert',    'color' => ($lowStockCount + $outOfStockCount) > 0 ? 'amber' : 'slate'],
                    ['key' => 'near_expiry',        'label' => 'Near-Expiry Products',    'value' => number_format($inventoryStats['near_expiry_products']),         'icon' => 'warning',  'color' => 'amber'],
                    ['key' => 'expired',            'label' => 'Expired Stock (units)',   'value' => number_format($inventoryStats['expired_units']),                'icon' => 'danger',   'color' => 'rose'],
                    ['key' => 'pending_receipts',   'label' => 'Pending Stock Receipts',  'value' => number_format($pendingReceipts),                                'icon' => 'package',  'color' => $pendingReceipts > 0 ? 'amber' : 'slate'],
                    ['key' => 'pending_rx',         'label' => 'Pending Rx Verification', 'value' => number_format($pendingRx),                                     'icon' => 'rx',       'color' => $pendingRx > 0 ? 'amber' : 'slate'],
                    ['key' => 'pending_approvals',  'label' => 'Pending Approvals',       'value' => number_format($pendingApprovals),                              'icon' => 'clock',    'color' => $pendingApprovals > 0 ? 'amber' : 'slate'],
                    ['key' => 'refunds',            'label' => 'Refunds & Returns',       'value' => $fmtMoney($salesStats['refunds_total']),                       'icon' => 'return',   'color' => 'rose'],
                    ['key' => 'expenses',           'label' => 'Operating Expenses',      'value' => $fmtMoney($financeStats['expenses_total'] ?? 0),               'icon' => 'expense',  'color' => 'rose'],
                    ['key' => 'surplus',            'label' => 'Operating Surplus',       'value' => $fmtMoney($operatingSurplus),                                 'icon' => 'trending', 'color' => $operatingSurplus >= 0 ? 'emerald' : 'rose'],
                    ['key' => 'credit_outstanding', 'label' => 'Customer Credit',         'value' => $fmtMoney($financeStats['credit_outstanding'] ?? 0),          'icon' => 'credit',   'color' => 'amber'],
                    ['key' => 'open_shifts',        'label' => 'Open Shifts',             'value' => number_format($openShifts),                                   'icon' => 'shift',    'color' => 'blue'],
                    ['key' => 'cdr',                'label' => 'Controlled Drug Txns',    'value' => number_format($complianceStats['cdr_total']),                  'icon' => 'shield',   'color' => 'purple'],
                ],
            ];
        }

        // ── PHARMACY STAFF: Personal activity only ───────────────────────────────
        if ($isStaffOnly) {
            $userId = (int) $viewer->id;

            $myTodaySales = Schema::hasTable('sales')
                ? (int) DB::table('sales')->where('status', 'completed')->where('user_id', $userId)->whereBetween('completed_at', [$today, $todayEnd])->sum('total')
                : 0;
            $myTodayTxCount = Schema::hasTable('sales')
                ? (int) DB::table('sales')->where('status', 'completed')->where('user_id', $userId)->whereBetween('completed_at', [$today, $todayEnd])->count()
                : 0;
            $myTodayUnits = Schema::hasTable('sale_lines') && Schema::hasTable('sales')
                ? (int) DB::table('sale_lines as sl')->join('sales as s', 's.id', '=', 'sl.sale_id')
                    ->where('s.status', 'completed')->where('s.user_id', $userId)
                    ->whereBetween('s.completed_at', [$today, $todayEnd])
                    ->sum('sl.quantity')
                : 0;
            $myPeriodSales = $salesStats['net_sales']; // already scoped to this user
            $myPeriodTxCount = $salesStats['sales_count'];
            $myDispensed = $complianceStats['rx_status']['full'] ?? 0;
            $myPendingRx = Schema::hasTable('prescriptions')
                ? (int) DB::table('prescriptions')->where('status', 'pending_verification')
                    ->where('created_by', $userId)->count()
                : 0;

            $activeShift = null;
            if (Schema::hasTable('shifts')) {
                $activeShift = DB::table('shifts')->where('user_id', $userId)->where('status', 'open')->first();
            }

            $myReturns = Schema::hasTable('sale_returns')
                ? (int) DB::table('sale_returns')->where('status', 'completed')->where('user_id', $userId)
                    ->whereBetween('completed_at', [$utcStart, $utcEnd])->count()
                : 0;

            return [
                'role' => 'staff',
                'stats' => [
                    ['key' => 'my_today_sales',    'label' => 'My Sales Today',          'value' => $fmtMoney($myTodaySales),                                      'icon' => 'chart',    'color' => 'teal'],
                    ['key' => 'my_today_tx',       'label' => 'My Transactions Today',   'value' => number_format($myTodayTxCount),                                 'icon' => 'receipt',  'color' => 'blue'],
                    ['key' => 'my_today_units',    'label' => 'Units Sold Today',         'value' => number_format($myTodayUnits),                                   'icon' => 'stack',    'color' => 'teal'],
                    ['key' => 'my_period_sales',   'label' => 'Period Net Sales',         'value' => $fmtMoney($myPeriodSales),                                      'icon' => 'currency', 'color' => 'indigo'],
                    ['key' => 'my_period_tx',      'label' => 'Period Transactions',      'value' => number_format($myPeriodTxCount),                                'icon' => 'receipt',  'color' => 'slate'],
                    ['key' => 'my_dispensed',      'label' => 'Prescriptions Dispensed', 'value' => number_format($myDispensed),                                    'icon' => 'rx',       'color' => 'purple'],
                    ['key' => 'my_pending_rx',     'label' => 'Pending Rx Tasks',         'value' => number_format($myPendingRx),                                   'icon' => 'clock',    'color' => $myPendingRx > 0 ? 'amber' : 'slate'],
                    ['key' => 'my_returns',        'label' => 'My Recorded Returns',      'value' => number_format($myReturns),                                     'icon' => 'return',   'color' => 'rose'],
                    ['key' => 'shift_status',      'label' => 'Current Shift',            'value' => $activeShift ? 'Open (Till #'.$activeShift->till_id.')' : 'No Open Shift', 'icon' => 'shift', 'color' => $activeShift ? 'emerald' : 'slate'],
                ],
            ];
        }

        return ['role' => 'unknown', 'stats' => []];
    }

    /**
     * Compute technical/security-only KPIs for the System Administrator.
     * Zero business data: no sales, no inventory costs, no patient data, no prescriptions.
     *
     * @return array<string, mixed>
     */
    public function computeAdminDashboard(): array
    {
        $totalUsers = Schema::hasTable('users') ? (int) DB::table('users')->count() : 0;
        $activeUsers = Schema::hasTable('users')
            ? (int) DB::table('users')->where('account_status', 'active')->count()
            : 0;
        $deactivatedUsers = Schema::hasTable('users')
            ? (int) DB::table('users')->where('account_status', 'inactive')->count()
            : 0;
        $pendingAccounts = Schema::hasTable('users')
            ? (int) DB::table('users')->where('account_status', 'pending_approval')->count()
            : 0;

        $today = business_date();
        $failedLogins = Schema::hasTable('audit_logs')
            ? (int) DB::table('audit_logs')->where('action', 'auth.login.failed')->whereDate('created_at', $today)->count()
            : 0;
        $totalAuditToday = Schema::hasTable('audit_logs')
            ? (int) DB::table('audit_logs')->whereDate('created_at', $today)->count()
            : 0;
        $totalAuditWeek = Schema::hasTable('audit_logs')
            ? (int) DB::table('audit_logs')->where('created_at', '>=', now()->subDays(7))->count()
            : 0;

        $pendingApprovals = Schema::hasTable('approval_requests')
            ? (int) DB::table('approval_requests')->where('status', 'pending')->count()
            : 0;

        $backupStatus = 'No data';
        $lastBackupAt = null;
        if (Schema::hasTable('backup_runs')) {
            $lastBackup = DB::table('backup_runs')->orderByDesc('created_at')->first(['status', 'created_at']);
            if ($lastBackup) {
                $backupStatus = ucfirst((string) $lastBackup->status);
                $lastBackupAt = Carbon::parse($lastBackup->created_at)->diffForHumans();
            }
        }

        $recentAuditEvents = collect();
        if (Schema::hasTable('audit_logs')) {
            $recentAuditEvents = DB::table('audit_logs as a')
                ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
                ->orderByDesc('a.id')
                ->limit(10)
                ->get(['a.action', 'a.created_at', 'u.name as user_name', 'u.username']);
        }

        return [
            'stats' => [
                ['key' => 'total_users',       'label' => 'Total Users',           'value' => number_format($totalUsers),     'icon' => 'users',   'color' => 'indigo'],
                ['key' => 'active_users',      'label' => 'Active Accounts',       'value' => number_format($activeUsers),    'icon' => 'check',   'color' => 'emerald'],
                ['key' => 'deactivated',       'label' => 'Deactivated Accounts',  'value' => number_format($deactivatedUsers), 'icon' => 'ban',   'color' => 'slate'],
                ['key' => 'pending_accounts',  'label' => 'Pending Approvals',     'value' => number_format($pendingAccounts), 'icon' => 'clock',  'color' => $pendingAccounts > 0 ? 'amber' : 'slate'],
                ['key' => 'failed_logins',     'label' => 'Failed Logins Today',   'value' => number_format($failedLogins),   'icon' => 'shield',  'color' => $failedLogins > 0 ? 'rose' : 'slate'],
                ['key' => 'audit_today',       'label' => 'Audit Events Today',    'value' => number_format($totalAuditToday), 'icon' => 'log',    'color' => 'blue'],
                ['key' => 'audit_week',        'label' => 'Audit Events (7 Days)', 'value' => number_format($totalAuditWeek), 'icon' => 'log',     'color' => 'blue'],
                ['key' => 'pending_sys_approvals', 'label' => 'System Approvals',  'value' => number_format($pendingApprovals), 'icon' => 'clock', 'color' => $pendingApprovals > 0 ? 'amber' : 'slate'],
                ['key' => 'backup_status',     'label' => 'Last Backup Status',    'value' => $backupStatus.($lastBackupAt ? ' ('.$lastBackupAt.')' : ''), 'icon' => 'backup', 'color' => $backupStatus === 'Completed' ? 'emerald' : ($backupStatus === 'Failed' ? 'rose' : 'slate')],
            ],
            'recent_events' => $recentAuditEvents,
        ];
    }

    /** @return array<string, mixed> */
    private function computeSalesAndTrends(
        Carbon $utcStart,
        Carbon $utcEnd,
        string $dateFrom,
        string $dateTo,
        string $groupBy,
        ?int $staffUserId,
        ?int $categoryId,
        string $topMeasure,
        bool $canViewCost
    ): array {
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $grossSales = 0;
        $salesCount = 0;
        $refundsTotal = 0;
        $refundsCount = 0;
        $rxSalesCount = 0;
        $totalCogs = 0;
        $totalLineRevenue = 0;
        $trendBuckets = [];
        $byCategory = [];
        $topProducts = [];
        $paymentMethods = [];

        if (Schema::hasTable('sales')) {
            $salesQ = DB::table('sales')
                ->where('status', 'completed')
                ->whereBetween('completed_at', [$utcStart, $utcEnd]);

            if ($staffUserId !== null) {
                $salesQ->where('user_id', $staffUserId);
            }

            $salesRows = $salesQ->get(['id', 'total', 'prescription_id', 'completed_at']);
            $salesCount = $salesRows->count();
            foreach ($salesRows as $s) {
                $grossSales += (int) $s->total;
                if ($s->prescription_id !== null) {
                    $rxSalesCount++;
                }
                $local = Carbon::parse($s->completed_at)->timezone($tz);
                $bKey = $this->bucketKey($local, $groupBy);
                if (! isset($trendBuckets[$bKey])) {
                    $trendBuckets[$bKey] = ['label' => $this->bucketLabel($local, $groupBy), 'gross' => 0, 'refunds' => 0, 'tx_count' => 0, 'return_qty' => 0];
                }
                $trendBuckets[$bKey]['gross'] += (int) $s->total;
                $trendBuckets[$bKey]['tx_count']++;
            }

            if (Schema::hasTable('sale_returns')) {
                $retQ = DB::table('sale_returns')
                    ->where('status', 'completed')
                    ->whereBetween('completed_at', [$utcStart, $utcEnd]);
                if ($staffUserId !== null) {
                    $retQ->where('user_id', $staffUserId);
                }
                $retRows = $retQ->get(['id', 'total_refund', 'completed_at']);
                $refundsCount = $retRows->count();

                $returnQtyByReturnId = [];
                if ($retRows->isNotEmpty() && Schema::hasTable('sale_return_lines')) {
                    $returnQtyByReturnId = DB::table('sale_return_lines')
                        ->whereIn('sale_return_id', $retRows->pluck('id')->all())
                        ->selectRaw('sale_return_id, COALESCE(SUM(quantity), 0) as qty')
                        ->groupBy('sale_return_id')
                        ->pluck('qty', 'sale_return_id')
                        ->all();
                }

                foreach ($retRows as $r) {
                    $refundsTotal += (int) $r->total_refund;
                    $local = Carbon::parse($r->completed_at)->timezone($tz);
                    $bKey = $this->bucketKey($local, $groupBy);
                    if (! isset($trendBuckets[$bKey])) {
                        $trendBuckets[$bKey] = ['label' => $this->bucketLabel($local, $groupBy), 'gross' => 0, 'refunds' => 0, 'tx_count' => 0, 'return_qty' => 0];
                    }
                    $trendBuckets[$bKey]['refunds'] += (int) $r->total_refund;
                    $trendBuckets[$bKey]['return_qty'] += (int) ($returnQtyByReturnId[$r->id] ?? 0);
                }
            }

            if (Schema::hasTable('payments')) {
                $payQ = DB::table('payments as pay')
                    ->join('sales as s', 's.id', '=', 'pay.sale_id')
                    ->where('s.status', 'completed')
                    ->whereBetween('s.completed_at', [$utcStart, $utcEnd]);
                if ($staffUserId !== null) {
                    $payQ->where('s.user_id', $staffUserId);
                }
                $payRows = $payQ
                    ->selectRaw('pay.method, COUNT(*) as cnt, COALESCE(SUM(pay.amount), 0) as amount')
                    ->groupBy('pay.method')
                    ->orderByDesc('amount')
                    ->get();

                $totalPay = max(1, (int) $payRows->sum('amount'));
                $palette = ['#0d9488', '#3b82f6', '#8b5cf6', '#f59e0b', '#ec4899', '#64748b'];
                foreach ($payRows as $i => $pr) {
                    $amt = (int) $pr->amount;
                    $paymentMethods[] = [
                        'method' => (string) $pr->method,
                        'label' => ucwords(str_replace('_', ' ', (string) $pr->method)),
                        'amount' => $amt,
                        'count' => (int) $pr->cnt,
                        'pct' => round(($amt / $totalPay) * 100, 1),
                        'color' => $palette[$i % count($palette)],
                    ];
                }
            }

            if (Schema::hasTable('sale_lines') && Schema::hasTable('products')) {
                $hasLineUnitCost = Schema::hasColumn('sale_lines', 'unit_cost');
                $hasBatches = Schema::hasTable('batches');
                $hasCategories = Schema::hasTable('categories');
                $costExpr = $hasLineUnitCost
                    ? ($hasBatches ? 'COALESCE(sl.unit_cost, b.unit_cost, 0)' : 'COALESCE(sl.unit_cost, 0)')
                    : ($hasBatches ? 'COALESCE(b.unit_cost, 0)' : '0');

                $lineBase = DB::table('sale_lines as sl')
                    ->join('sales as s', 's.id', '=', 'sl.sale_id')
                    ->join('products as p', 'p.id', '=', 'sl.product_id');

                if ($hasBatches) {
                    $lineBase->leftJoin('batches as b', 'b.id', '=', 'sl.batch_id');
                }
                if ($hasCategories) {
                    $lineBase->leftJoin('categories as c', 'c.id', '=', 'p.category_id');
                }

                $lineBase->where('s.status', 'completed')
                    ->whereBetween('s.completed_at', [$utcStart, $utcEnd]);

                if ($staffUserId !== null) {
                    $lineBase->where('s.user_id', $staffUserId);
                }
                if ($categoryId !== null) {
                    $lineBase->where('p.category_id', $categoryId);
                }

                // Category breakdown
                $catNameExpr = $hasCategories ? "COALESCE(c.name, 'Uncategorized')" : "'Uncategorized'";
                $catRows = (clone $lineBase)
                    ->selectRaw("{$catNameExpr} as cat_name, COALESCE(SUM(sl.quantity), 0) as qty, COALESCE(SUM(sl.subtotal), 0) as revenue")
                    ->groupBy('cat_name')
                    ->orderByDesc('revenue')
                    ->get();

                $catTotal = max(1, (int) $catRows->sum('revenue'));
                $catPalette = ['#0d9488', '#6366f1', '#0ea5e9', '#f59e0b', '#ec4899', '#10b981', '#8b5cf6'];
                foreach ($catRows as $idx => $cr) {
                    $rev = (int) $cr->revenue;
                    $byCategory[] = [
                        'label' => (string) $cr->cat_name,
                        'qty' => (int) $cr->qty,
                        'revenue' => $rev,
                        'pct' => round(($rev / $catTotal) * 100, 1),
                        'color' => $catPalette[$idx % count($catPalette)],
                    ];
                }

                // Top-selling products + COGS
                $prodRows = (clone $lineBase)
                    ->selectRaw("sl.product_id, p.brand, COALESCE(SUM(sl.quantity), 0) as qty, COALESCE(SUM(sl.subtotal), 0) as revenue, COALESCE(SUM(sl.quantity * ({$costExpr})), 0) as cogs")
                    ->groupBy('sl.product_id', 'p.brand')
                    ->get();

                foreach ($prodRows as $pr) {
                    $totalLineRevenue += (int) $pr->revenue;
                    $totalCogs += (int) $pr->cogs;
                }

                $sortedProds = $prodRows->sortByDesc($topMeasure === 'quantity' ? 'qty' : 'revenue')->take(8);
                foreach ($sortedProds as $pr) {
                    $topProducts[] = [
                        'product_id' => (int) $pr->product_id,
                        'label' => (string) $pr->brand,
                        'qty' => (int) $pr->qty,
                        'revenue' => (int) $pr->revenue,
                    ];
                }
            }
        }

        ksort($trendBuckets);
        $trendSeries = array_values(array_map(function ($b) {
            $b['net'] = max(0, $b['gross'] - $b['refunds']);

            return $b;
        }, $trendBuckets));

        return [
            'gross_sales' => $grossSales,
            'refunds_total' => $refundsTotal,
            'refunds_count' => $refundsCount,
            'net_sales' => max(0, $grossSales - $refundsTotal),
            'sales_count' => $salesCount,
            'rx_sales_count' => $rxSalesCount,
            'gross_profit' => $canViewCost ? ($totalLineRevenue - $totalCogs) : null,
            'cogs' => $canViewCost ? $totalCogs : null,
            'trend' => $trendSeries,
            'by_category' => $byCategory,
            'top_products' => $topProducts,
            'payment_methods' => $paymentMethods,
        ];
    }

    /** @return array<string, mixed> */
    private function computeInventoryAnalytics(?int $categoryId, bool $canViewCost): array
    {
        $totalProducts = 0;
        $totalSellableUnits = 0;
        $nearExpiryProducts = 0;
        $expiredUnits = 0;
        $purchaseValue = 0;
        $sellingValue = 0;
        $statusCounts = ['in_stock' => 0, 'low_stock' => 0, 'out_of_stock' => 0, 'near_expiry' => 0, 'expired' => 0];
        $expiryBuckets = ['expired' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0, 'gt90' => 0];
        $movements = ['receipt' => 0, 'sale' => 0, 'return' => 0, 'supplier_return' => 0, 'adjustment' => 0, 'disposal' => 0];
        $fastMovers = [];
        $slowMovers = [];

        $todayStr = business_date();
        $tz = config('pms.timezone', 'Africa/Addis_Ababa');
        $d30 = Carbon::parse($todayStr, $tz)->addDays(30)->toDateString();
        $d60 = Carbon::parse($todayStr, $tz)->addDays(60)->toDateString();
        $d90 = Carbon::parse($todayStr, $tz)->addDays(90)->toDateString();

        if (Schema::hasTable('products')) {
            $hasReorderCol = Schema::hasColumn('products', 'reorder_level');
            $hasProdPriceCol = Schema::hasColumn('products', 'selling_price');
            $prodCols = ['id', 'brand'];
            if ($hasReorderCol) {
                $prodCols[] = 'reorder_level';
            }
            if ($hasProdPriceCol) {
                $prodCols[] = 'selling_price';
            }

            $prodQ = DB::table('products')->where('is_active', true);
            if ($categoryId !== null) {
                $prodQ->where('category_id', $categoryId);
            }
            $products = $prodQ->get($prodCols);
            $totalProducts = $products->count();
            $prodMap = $products->keyBy('id');

            // Latest retail selling price per product
            $priceMap = [];
            if (Schema::hasTable('product_prices')) {
                $ppCol = Schema::hasColumn('product_prices', 'price') ? 'price' : 'selling_price';
                $priceRows = DB::table('product_prices')
                    ->whereNull('unit_id')
                    ->orderByDesc('effective_from')
                    ->orderByDesc('id')
                    ->get(['product_id', $ppCol.' as retail_price']);
                foreach ($priceRows as $pr) {
                    if (! isset($priceMap[$pr->product_id])) {
                        $priceMap[$pr->product_id] = (int) $pr->retail_price;
                    }
                }
            }
            if ($hasProdPriceCol) {
                foreach ($products as $p) {
                    if (! isset($priceMap[$p->id]) && ! empty($p->selling_price)) {
                        $priceMap[$p->id] = (int) $p->selling_price;
                    }
                }
            }

            $sellableByProd = [];
            $nearExpByProd = [];
            $expiredByProd = [];

            if (Schema::hasTable('batches') && $products->isNotEmpty()) {
                $hasQtyCol = Schema::hasColumn('batches', 'quantity_on_hand');
                $hasSellPriceCol = Schema::hasColumn('batches', 'selling_price');

                if ($hasQtyCol) {
                    $bQ = DB::table('batches as b')
                        ->whereIn('b.product_id', $products->pluck('id')->all())
                        ->get(['b.id', 'b.product_id', 'b.expiry_date', 'b.unit_cost', 'b.status', 'b.quantity_on_hand', $hasSellPriceCol ? 'b.selling_price' : DB::raw('NULL as selling_price')]);

                    foreach ($bQ as $b) {
                        $qty = (int) $b->quantity_on_hand;
                        $exp = $b->expiry_date ? (string) $b->expiry_date : null;
                        if ($qty <= 0) {
                            continue;
                        }
                        if ($exp && $exp <= $todayStr) {
                            $expiredUnits += $qty;
                            $expiryBuckets['expired'] += $qty;
                            $expiredByProd[$b->product_id] = true;
                            continue;
                        }
                        if ($b->status !== Batch::STATUS_SELLABLE) {
                            continue;
                        }
                        $totalSellableUnits += $qty;
                        $sellableByProd[$b->product_id] = ($sellableByProd[$b->product_id] ?? 0) + $qty;

                        $unitCost = (int) ($b->unit_cost ?? 0);
                        $unitSell = (int) ($b->selling_price ?? $priceMap[$b->product_id] ?? $unitCost);
                        $purchaseValue += $qty * $unitCost;
                        $sellingValue += $qty * $unitSell;

                        if ($exp) {
                            if ($exp <= $d30) {
                                $expiryBuckets['d30'] += $qty;
                                $nearExpByProd[$b->product_id] = true;
                            } elseif ($exp <= $d60) {
                                $expiryBuckets['d60'] += $qty;
                                $nearExpByProd[$b->product_id] = true;
                            } elseif ($exp <= $d90) {
                                $expiryBuckets['d90'] += $qty;
                                $nearExpByProd[$b->product_id] = true;
                            } else {
                                $expiryBuckets['gt90'] += $qty;
                            }
                        }
                    }
                } elseif (Schema::hasTable('batch_stocks')) {
                    $bQ = DB::table('batches as b')
                        ->join('batch_stocks as bs', 'bs.batch_id', '=', 'b.id')
                        ->whereIn('b.product_id', $products->pluck('id')->all())
                        ->where('bs.status', 'sellable')
                        ->selectRaw('b.id, b.product_id, b.expiry_date, b.unit_cost, SUM(bs.quantity) as qty')
                        ->groupBy('b.id', 'b.product_id', 'b.expiry_date', 'b.unit_cost')
                        ->get();

                    foreach ($bQ as $b) {
                        $qty = (int) $b->qty;
                        $exp = $b->expiry_date ? (string) $b->expiry_date : null;
                        if ($qty <= 0) {
                            continue;
                        }
                        if ($exp && $exp <= $todayStr) {
                            $expiredUnits += $qty;
                            $expiryBuckets['expired'] += $qty;
                            $expiredByProd[$b->product_id] = true;
                            continue;
                        }
                        $totalSellableUnits += $qty;
                        $sellableByProd[$b->product_id] = ($sellableByProd[$b->product_id] ?? 0) + $qty;

                        $unitCost = (int) ($b->unit_cost ?? 0);
                        $unitSell = (int) ($priceMap[$b->product_id] ?? $unitCost);
                        $purchaseValue += $qty * $unitCost;
                        $sellingValue += $qty * $unitSell;

                        if ($exp) {
                            if ($exp <= $d30) {
                                $expiryBuckets['d30'] += $qty;
                                $nearExpByProd[$b->product_id] = true;
                            } elseif ($exp <= $d60) {
                                $expiryBuckets['d60'] += $qty;
                                $nearExpByProd[$b->product_id] = true;
                            } elseif ($exp <= $d90) {
                                $expiryBuckets['d90'] += $qty;
                                $nearExpByProd[$b->product_id] = true;
                            } else {
                                $expiryBuckets['gt90'] += $qty;
                            }
                        }
                    }
                }
            }

            $nearExpiryProducts = count($nearExpByProd);
            foreach ($products as $p) {
                $qty = $sellableByProd[$p->id] ?? 0;
                $reorder = (int) ($p->reorder_level ?? 0);
                if ($qty <= 0) {
                    $statusCounts['out_of_stock']++;
                } elseif ($qty <= $reorder) {
                    $statusCounts['low_stock']++;
                } else {
                    $statusCounts['in_stock']++;
                }
                if (isset($nearExpByProd[$p->id])) {
                    $statusCounts['near_expiry']++;
                }
                if (isset($expiredByProd[$p->id])) {
                    $statusCounts['expired']++;
                }
            }

            // Velocity (Last 30 days)
            if (Schema::hasTable('sale_lines') && Schema::hasTable('sales') && $products->isNotEmpty()) {
                $velCutoff = Carbon::now($tz)->subDays(30)->utc();
                $soldMap = DB::table('sale_lines as sl')
                    ->join('sales as s', 's.id', '=', 'sl.sale_id')
                    ->where('s.status', 'completed')
                    ->where('s.completed_at', '>=', $velCutoff)
                    ->whereIn('sl.product_id', $products->pluck('id')->all())
                    ->selectRaw('sl.product_id, COALESCE(SUM(sl.quantity), 0) as qty')
                    ->groupBy('sl.product_id')
                    ->pluck('qty', 'sl.product_id')
                    ->all();

                $velList = [];
                foreach ($products as $p) {
                    $velList[] = [
                        'product_id' => $p->id,
                        'label' => $p->brand,
                        'qty_sold' => (int) ($soldMap[$p->id] ?? 0),
                        'stock' => (int) ($sellableByProd[$p->id] ?? 0),
                    ];
                }
                usort($velList, fn ($a, $b) => $b['qty_sold'] <=> $a['qty_sold']);
                $fastMovers = array_slice(array_filter($velList, fn ($v) => $v['qty_sold'] > 0), 0, 5);
                $slowMovers = array_slice(array_reverse($velList), 0, 5);
            }
        }

        if (Schema::hasTable('stock_movements')) {
            $mRows = DB::table('stock_movements')
                ->where('created_at', '>=', Carbon::now($tz)->subDays(30)->utc())
                ->selectRaw('type, COALESCE(SUM(ABS(quantity)), 0) as qty')
                ->groupBy('type')
                ->pluck('qty', 'type')
                ->all();

            foreach ($movements as $k => $_) {
                $movements[$k] = (int) ($mRows[$k] ?? 0);
            }
        }

        return [
            'total_products' => $totalProducts,
            'total_sellable_units' => $totalSellableUnits,
            'near_expiry_products' => $nearExpiryProducts,
            'expired_units' => $expiredUnits,
            'purchase_value' => $canViewCost ? $purchaseValue : null,
            'selling_value' => $sellingValue,
            'status_counts' => $statusCounts,
            'expiry_buckets' => $expiryBuckets,
            'movements' => $movements,
            'fast_movers' => $fastMovers,
            'slow_movers' => $slowMovers,
        ];
    }

    /** @param array<string, mixed> $salesStats @return array<string, mixed> */
    private function computeFinanceAnalytics(Carbon $utcStart, Carbon $utcEnd, string $dateFrom, string $dateTo, array $salesStats, bool $canViewCost): array
    {
        $expensesTotal = 0;
        $expensesByCat = [];
        if (Schema::hasTable('expenses')) {
            $hasCat = Schema::hasTable('expense_categories') && Schema::hasColumn('expenses', 'expense_category_id');
            $expQ = DB::table('expenses as e')
                ->where('e.status', 'posted')
                ->whereDate('e.date', '>=', $dateFrom)
                ->whereDate('e.date', '<=', $dateTo);
            if ($hasCat) {
                $expQ->leftJoin('expense_categories as ec', 'ec.id', '=', 'e.expense_category_id');
                $catExpr = "COALESCE(ec.name, e.category, 'Other')";
            } else {
                $catExpr = "COALESCE(e.category, 'Other')";
            }
            $expRows = $expQ->selectRaw("{$catExpr} as cat_name, COALESCE(SUM(e.amount), 0) as total")
                ->groupBy('cat_name')
                ->orderByDesc('total')
                ->get();
            foreach ($expRows as $er) {
                $amt = (int) $er->total;
                $expensesTotal += $amt;
                $expensesByCat[] = ['label' => ucfirst((string) $er->cat_name), 'amount' => $amt];
            }
        }

        $closingVariances = [];
        if (Schema::hasTable('daily_closings')) {
            $closings = DB::table('daily_closings')
                ->whereDate('date', '>=', $dateFrom)
                ->whereDate('date', '<=', $dateTo)
                ->orderBy('date')
                ->get(['date', 'variances_by_method']);
            foreach ($closings as $c) {
                $vars = json_decode((string) $c->variances_by_method, true) ?: [];
                $sumVar = (int) array_sum(array_map('intval', $vars));
                $closingVariances[] = ['date' => (string) $c->date, 'variance' => $sumVar];
            }
        }

        $creditOutstanding = 0;
        if (Schema::hasTable('credit_accounts')) {
            $balCol = Schema::hasColumn('credit_accounts', 'balance') ? 'balance' : (Schema::hasColumn('credit_accounts', 'current_balance') ? 'current_balance' : null);
            if ($balCol !== null) {
                $creditOutstanding = (int) DB::table('credit_accounts')->sum($balCol);
            }
        }

        $cashTotal = 0;
        $otherPayTotal = 0;
        foreach ($salesStats['payment_methods'] ?? [] as $pm) {
            if ($pm['method'] === 'cash') {
                $cashTotal += $pm['amount'];
            } else {
                $otherPayTotal += $pm['amount'];
            }
        }

        return [
            'net_sales' => $salesStats['net_sales'],
            'refunds' => $salesStats['refunds_total'],
            'expenses_total' => $expensesTotal,
            'cogs' => $canViewCost ? ($salesStats['cogs'] ?? 0) : null,
            'gross_profit' => $canViewCost ? ($salesStats['gross_profit'] ?? 0) : null,
            'operating_surplus' => $salesStats['net_sales'] - $expensesTotal,
            'expenses_by_category' => $expensesByCat,
            'cash_total' => $cashTotal,
            'other_payments_total' => $otherPayTotal,
            'closing_variances' => $closingVariances,
            'credit_outstanding' => $creditOutstanding,
        ];
    }

    /** @return array<string, mixed> */
    private function computeComplianceAnalytics(Carbon $utcStart, Carbon $utcEnd, ?int $staffUserId): array
    {
        $rxStatus = ['verified' => 0, 'partial' => 0, 'full' => 0, 'pending' => 0];
        $rxUnitsSold = 0;
        if (Schema::hasTable('prescriptions')) {
            $rxQ = DB::table('prescriptions')->whereBetween('created_at', [$utcStart, $utcEnd]);
            if ($staffUserId !== null) {
                $rxQ->where(function ($q) use ($staffUserId) {
                    $q->where('created_by', $staffUserId);
                    if (Schema::hasColumn('prescriptions', 'verified_by')) {
                        $q->orWhere('verified_by', $staffUserId);
                    }
                    if (Schema::hasTable('dispensing_events') && Schema::hasTable('prescription_lines')) {
                        $q->orWhereExists(function ($sub) use ($staffUserId) {
                            $sub->selectRaw('1')
                                ->from('prescription_lines as pl')
                                ->join('dispensing_events as de', 'de.prescription_line_id', '=', 'pl.id')
                                ->whereColumn('pl.prescription_id', 'prescriptions.id')
                                ->where('de.user_id', $staffUserId);
                        });
                    }
                });
            }
            $rxCounts = $rxQ->selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status')->all();
            $rxStatus['verified'] = (int) ($rxCounts[Prescription::STATUS_VERIFIED] ?? 0);
            $rxStatus['partial'] = (int) ($rxCounts[Prescription::STATUS_PARTIALLY_DISPENSED] ?? 0);
            $rxStatus['full'] = (int) ($rxCounts[Prescription::STATUS_FULLY_DISPENSED] ?? 0);
            $rxStatus['pending'] = (int) (($rxCounts[Prescription::STATUS_PENDING_VERIFICATION] ?? 0) + ($rxCounts[Prescription::STATUS_REGISTERED] ?? 0));
        }

        if (Schema::hasTable('sale_lines') && Schema::hasTable('sales') && Schema::hasTable('products') && Schema::hasColumn('products', 'prescription_required')) {
            $rxUnitsSold = (int) DB::table('sale_lines as sl')
                ->join('sales as s', 's.id', '=', 'sl.sale_id')
                ->join('products as p', 'p.id', '=', 'sl.product_id')
                ->where('s.status', 'completed')
                ->whereBetween('s.completed_at', [$utcStart, $utcEnd])
                ->where('p.prescription_required', true)
                ->when($staffUserId !== null, fn ($q) => $q->where('s.user_id', $staffUserId))
                ->sum('sl.quantity');
        }

        $cdrReceipts = 0;
        $cdrSales = 0;
        if (Schema::hasTable('controlled_drug_register')) {
            $cdrRows = DB::table('controlled_drug_register')
                ->whereBetween('created_at', [$utcStart, $utcEnd])
                ->selectRaw('entry_type, COUNT(*) as cnt')
                ->groupBy('entry_type')
                ->pluck('cnt', 'entry_type')
                ->all();
            $cdrReceipts = (int) ($cdrRows['receipt'] ?? 0);
            $cdrSales = (int) (($cdrRows['sale'] ?? 0) + ($cdrRows['dispense'] ?? 0));
        }

        $recalledBatches = Schema::hasTable('recall_batches') ? (int) DB::table('recall_batches')->count() : 0;
        $openQuarantineQty = Schema::hasTable('quarantine_records')
            ? (int) DB::table('quarantine_records')->where('status', 'open')->sum('quantity')
            : 0;

        $disposalsQty = 0;
        if (Schema::hasTable('disposals')) {
            $disposalsQty = (int) DB::table('disposals')
                ->where('status', 'approved')
                ->whereBetween('created_at', [$utcStart, $utcEnd])
                ->sum('quantity');
        }

        return [
            'rx_status' => $rxStatus,
            'rx_units_sold' => $rxUnitsSold,
            'cdr_receipts' => $cdrReceipts,
            'cdr_sales' => $cdrSales,
            'cdr_total' => $cdrReceipts + $cdrSales,
            'recalled_batches' => $recalledBatches,
            'open_quarantine_qty' => $openQuarantineQty,
            'disposals_qty' => $disposalsQty,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function computeStaffAnalytics(Carbon $utcStart, Carbon $utcEnd, string $dateFrom, string $dateTo, bool $includeProfit): array
    {
        if (! Schema::hasTable('staff')) {
            return [];
        }

        $staffList = Staff::query()->where('status', '!=', Staff::ENDED)->orderBy('name')->get();
        $perf = $this->staffReport->forStaffListRange($staffList, $utcStart, $utcEnd, $dateFrom, $dateTo, $includeProfit);

        $dispenseCounts = [];
        if (Schema::hasTable('dispensing_events') && Schema::hasTable('prescription_lines')) {
            $dispenseCounts = DB::table('dispensing_events as de')
                ->join('prescription_lines as pl', 'pl.id', '=', 'de.prescription_line_id')
                ->whereBetween('de.dispensed_at', [$utcStart, $utcEnd])
                ->selectRaw('de.user_id, COUNT(DISTINCT pl.prescription_id) as cnt')
                ->groupBy('de.user_id')
                ->pluck('cnt', 'de.user_id')
                ->all();
        } elseif (Schema::hasTable('prescriptions') && Schema::hasColumn('prescriptions', 'dispensed_by')) {
            $dispenseCounts = DB::table('prescriptions')
                ->whereNotNull('dispensed_by')
                ->whereBetween('dispensed_at', [$utcStart, $utcEnd])
                ->selectRaw('dispensed_by, COUNT(*) as cnt')
                ->groupBy('dispensed_by')
                ->pluck('cnt', 'dispensed_by')
                ->all();
        }

        $rows = [];
        foreach ($staffList as $s) {
            $m = $perf[$s->id] ?? null;
            if (! $m) {
                continue;
            }
            $rows[] = [
                'staff_id' => $s->id,
                'name' => $s->name,
                'worked_minutes' => $m['worked_minutes'],
                'worked_label' => StaffPerformanceReport::formatDuration($m['worked_minutes']),
                'sales_count' => $m['sales_count'],
                'units_sold' => $m['units_sold'],
                'net_sales' => $m['net_sales'],
                'profit' => $includeProfit ? $m['profit'] : null,
                'dispensed_count' => $s->user_id ? (int) ($dispenseCounts[$s->user_id] ?? 0) : 0,
            ];
        }

        usort($rows, fn ($a, $b) => $b['net_sales'] <=> $a['net_sales']);

        return $rows;
    }

    /**
     * Compute purchasing & supplier analytics for the dashboard purchasing tab.
     *
     * @return array<string, mixed>
     */
    public function computePurchasingAnalytics(Carbon $utcStart, Carbon $utcEnd, string $dateFrom, string $dateTo): array
    {
        $totalReceipts = 0;
        $totalCost = 0;
        $bySupplier = [];
        $receiptTrend = [];
        $recentReceipts = [];
        $pendingConfirmation = 0;
        $postedReceipts = 0;

        if (! Schema::hasTable('stock_receipts')) {
            return compact(
                'totalReceipts', 'totalCost', 'bySupplier',
                'receiptTrend', 'recentReceipts', 'pendingConfirmation', 'postedReceipts'
            );
        }

        $tz = config('pms.timezone', 'Africa/Addis_Ababa');

        // Aggregate by supplier
        $hasCostCol = Schema::hasColumn('stock_receipt_lines', 'unit_cost');
        if ($hasCostCol && Schema::hasTable('stock_receipt_lines')) {
            $supplierRows = DB::table('stock_receipts as sr')
                ->join('stock_receipt_lines as srl', 'srl.stock_receipt_id', '=', 'sr.id')
                ->where('sr.status', 'posted')
                ->whereDate('sr.receipt_date', '>=', $dateFrom)
                ->whereDate('sr.receipt_date', '<=', $dateTo)
                ->selectRaw('COALESCE(sr.supplier_name, \'Unknown\') as supplier,
                    COUNT(DISTINCT sr.id) as receipt_count,
                    COALESCE(SUM(srl.quantity * srl.unit_cost), 0) as total_cost,
                    COALESCE(SUM(srl.quantity), 0) as total_qty')
                ->groupBy('supplier')
                ->orderByDesc('total_cost')
                ->limit(10)
                ->get();

            $palette = ['#0d9488', '#3b82f6', '#8b5cf6', '#f59e0b', '#ec4899', '#10b981', '#6366f1', '#ef4444', '#14b8a6', '#f97316'];
            foreach ($supplierRows as $idx => $row) {
                $cost = (int) $row->total_cost;
                $totalCost += $cost;
                $totalReceipts += (int) $row->receipt_count;
                $bySupplier[] = [
                    'label' => (string) $row->supplier,
                    'value' => round($cost / 100, 2),
                    'display' => number_format($cost / 100, 2).' ETB',
                    'sub' => number_format((int) $row->receipt_count).' receipts · '.number_format((int) $row->total_qty).' units',
                    'color' => $palette[$idx % count($palette)],
                ];
            }
        } else {
            // Fallback: count receipts by supplier without cost
            $supplierRows = DB::table('stock_receipts')
                ->where('status', 'posted')
                ->whereDate('receipt_date', '>=', $dateFrom)
                ->whereDate('receipt_date', '<=', $dateTo)
                ->selectRaw("COALESCE(supplier_name, 'Unknown') as supplier, COUNT(*) as receipt_count")
                ->groupBy('supplier')
                ->orderByDesc('receipt_count')
                ->limit(10)
                ->get();

            $palette = ['#0d9488', '#3b82f6', '#8b5cf6', '#f59e0b', '#ec4899', '#10b981', '#6366f1', '#ef4444'];
            foreach ($supplierRows as $idx => $row) {
                $cnt = (int) $row->receipt_count;
                $totalReceipts += $cnt;
                $bySupplier[] = [
                    'label' => (string) $row->supplier,
                    'value' => $cnt,
                    'display' => number_format($cnt).' receipts',
                    'sub' => '',
                    'color' => $palette[$idx % count($palette)],
                ];
            }
        }

        // Receipt trend grouped by day/week
        $trendRows = DB::table('stock_receipts')
            ->where('status', 'posted')
            ->whereDate('receipt_date', '>=', $dateFrom)
            ->whereDate('receipt_date', '<=', $dateTo)
            ->selectRaw('receipt_date, COUNT(*) as cnt')
            ->groupBy('receipt_date')
            ->orderBy('receipt_date')
            ->get();

        foreach ($trendRows as $row) {
            $local = Carbon::parse((string) $row->receipt_date, $tz);
            $key = $local->format('M d');
            $receiptTrend[$key] = ($receiptTrend[$key] ?? 0) + (int) $row->cnt;
        }

        // Status counts
        $statusCounts = DB::table('stock_receipts')
            ->whereDate('receipt_date', '>=', $dateFrom)
            ->whereDate('receipt_date', '<=', $dateTo)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->all();

        $pendingConfirmation = (int) ($statusCounts['pending_confirmation'] ?? 0);
        $postedReceipts = (int) ($statusCounts['posted'] ?? 0);

        // Recent receipts (last 10)
        $recentReceipts = DB::table('stock_receipts')
            ->where('status', 'posted')
            ->orderByDesc('receipt_date')
            ->limit(10)
            ->get(['id', 'reference', 'supplier_name', 'receipt_date', 'status'])
            ->toArray();

        return compact(
            'totalReceipts', 'totalCost', 'bySupplier',
            'receiptTrend', 'recentReceipts', 'pendingConfirmation', 'postedReceipts'
        );
    }

    /**
     * Compute audit & governance analytics.
     *
     * @return array<string, mixed>
     */
    public function computeAuditAnalytics(Carbon $utcStart, Carbon $utcEnd): array
    {
        $totalEvents = 0;
        $byCategory = [];
        $byUser = [];
        $trendByDay = [];
        $recentEvents = collect();
        $sensitiveCount = 0;
        $approvalStats = ['pending' => 0, 'approved' => 0, 'rejected' => 0];

        if (Schema::hasTable('audit_logs')) {
            $totalEvents = (int) DB::table('audit_logs')
                ->whereBetween('created_at', [$utcStart, $utcEnd])
                ->count();

            // Events by category
            $catCol = Schema::hasColumn('audit_logs', 'event_category') ? 'event_category' : 'action';
            $catRows = DB::table('audit_logs')
                ->whereBetween('created_at', [$utcStart, $utcEnd])
                ->selectRaw("{$catCol} as category, COUNT(*) as cnt")
                ->groupBy('category')
                ->orderByDesc('cnt')
                ->limit(10)
                ->get();

            $palette = ['#4f46e5', '#0d9488', '#f59e0b', '#ef4444', '#8b5cf6', '#10b981', '#3b82f6', '#ec4899', '#14b8a6', '#f97316'];
            foreach ($catRows as $idx => $row) {
                $cnt = (int) $row->cnt;
                $byCategory[] = [
                    'label' => (string) $row->category,
                    'value' => $cnt,
                    'display' => number_format($cnt).' events',
                    'color' => $palette[$idx % count($palette)],
                ];
            }

            // Events by user (top 10)
            $userRows = DB::table('audit_logs as a')
                ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
                ->whereBetween('a.created_at', [$utcStart, $utcEnd])
                ->selectRaw('COALESCE(u.name, \'System\') as user_name, COUNT(*) as cnt')
                ->groupBy('user_name')
                ->orderByDesc('cnt')
                ->limit(10)
                ->get();

            foreach ($userRows as $row) {
                $byUser[] = [
                    'label' => (string) $row->user_name,
                    'value' => (int) $row->cnt,
                    'display' => number_format((int) $row->cnt).' events',
                    'color' => '#4f46e5',
                ];
            }

            // Daily trend
            $tz = config('pms.timezone', 'Africa/Addis_Ababa');
            $trendRows = DB::table('audit_logs')
                ->whereBetween('created_at', [$utcStart, $utcEnd])
                ->selectRaw('DATE(created_at) as day, COUNT(*) as cnt')
                ->groupBy('day')
                ->orderBy('day')
                ->get();

            foreach ($trendRows as $row) {
                $key = Carbon::parse((string) $row->day, $tz)->format('M d');
                $trendByDay[$key] = (int) $row->cnt;
            }

            // Count sensitive actions (auth failures, deletions, approval actions, backup)
            $sensitiveCount = (int) DB::table('audit_logs')
                ->whereBetween('created_at', [$utcStart, $utcEnd])
                ->where(function ($q) {
                    $q->where('action', 'like', 'auth.login.failed%')
                      ->orWhere('action', 'like', '%.deleted%')
                      ->orWhere('action', 'like', 'backup.%')
                      ->orWhere('action', 'like', 'approval.%');
                })
                ->count();

            // Recent events
            $recentEvents = DB::table('audit_logs as a')
                ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
                ->whereBetween('a.created_at', [$utcStart, $utcEnd])
                ->orderByDesc('a.id')
                ->limit(15)
                ->get(['a.action', 'a.created_at', 'a.description', 'u.name as user_name']);
        }

        if (Schema::hasTable('approval_requests')) {
            $apRows = DB::table('approval_requests')
                ->whereBetween('created_at', [$utcStart, $utcEnd])
                ->selectRaw('status, COUNT(*) as cnt')
                ->groupBy('status')
                ->pluck('cnt', 'status')
                ->all();

            $approvalStats = [
                'pending'  => (int) ($apRows['pending'] ?? 0),
                'approved' => (int) ($apRows['approved'] ?? 0),
                'rejected' => (int) ($apRows['rejected'] ?? 0),
            ];
        }

        return compact(
            'totalEvents', 'byCategory', 'byUser',
            'trendByDay', 'recentEvents', 'sensitiveCount', 'approvalStats'
        );
    }

    private function bucketKey(Carbon $local, string $groupBy): string
    {
        return match ($groupBy) {
            'week' => $local->copy()->startOfWeek()->format('Y-m-d'),
            'month' => $local->format('Y-m'),
            default => $local->format('Y-m-d'),
        };
    }

    private function bucketLabel(Carbon $local, string $groupBy): string
    {
        return match ($groupBy) {
            'week' => 'Wk '.$local->copy()->startOfWeek()->format('M d'),
            'month' => $local->format('M Y'),
            default => $local->format('M d'),
        };
    }
}
