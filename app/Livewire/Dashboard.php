<?php

namespace App\Livewire;

use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\BatchStock;
use App\Models\DispensingEvent;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\RosterEntry;
use App\Models\Sale;
use App\Models\SalesTarget;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\StockAlert;
use App\Models\StockReceipt;
use App\Models\Till;
use App\Models\User;
use App\Services\ActingRole;
use App\Services\AuditLogQuery;
use App\Services\CurrentShift;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

/**
 * Role-aware Dashboard cooperating with user activity, cash shifts, sales, clinical queues, inventory, and system status.
 */
class Dashboard extends Component
{
    public function render()
    {
        $user = Auth::user()->load('roles');

        $pendingApprovals = ($user->hasPermission('approvals.process') && Schema::hasTable('approval_requests'))
            ? ApprovalRequest::query()->decidableBy($user)->count()
            : 0;

        $stats = [];
        $activeShift = null;
        $activeShiftStats = null;
        $recentSales = collect();
        $recentAudits = collect();

        if ($user->canAccessBusinessData()) {
            // 1. Core Inventory Stats
            $stats['products_count'] = Schema::hasTable('products') ? Product::where('is_active', true)->count() : 0;
            $stats['active_alerts_count'] = Schema::hasTable('stock_alerts') ? StockAlert::where('status', 'active')->count() : 0;
            $stats['critical_alerts_count'] = Schema::hasTable('stock_alerts') ? StockAlert::where('status', 'active')
                ->whereIn('type', ['critical_stock', 'expired'])->count() : 0;
            $stats['quarantine_quantity'] = (Schema::hasTable('batches') && Schema::hasColumn('batches', 'quarantine_qty'))
                ? (int) \App\Models\Batch::sum('quarantine_qty')
                : (Schema::hasTable('batch_stocks')
                    ? (int) \App\Models\BatchStock::where('status', 'quarantine')->sum('quantity')
                    : 0);
            $stats['pending_receipts_count'] = Schema::hasTable('stock_receipts') ? StockReceipt::where('status', 'pending_confirmation')->count() : 0;

            // 1b. Live Batch Stock & Valuation KPIs (synchronized with Product Management)
            $stats['total_left_units'] = 0;
            $stats['expiring_90_units'] = 0;
            $stats['expired_quarantine_units'] = 0;
            $stats['total_stock_value'] = null;
            $stats['expiring_90_value'] = null;
            $canViewCost = $user->hasPermission('cost.view');

            if (Schema::hasTable('batches') && Schema::hasTable('products')) {
                $todayStr = now()->toDateString();
                $cutoff90Str = now()->addDays(90)->toDateString();

                if (Schema::hasColumn('batches', 'quantity_on_hand')) {
                    $agg = \Illuminate\Support\Facades\DB::table('batches as b')
                        ->join('products as p', 'p.id', '=', 'b.product_id')
                        ->where('p.is_active', true)
                        ->selectRaw(
                            'COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date > ? THEN b.quantity_on_hand ELSE 0 END), 0) as total_left_units,
                             COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date > ? AND b.expiry_date <= ? THEN b.quantity_on_hand ELSE 0 END), 0) as expiring_90_units,
                             COALESCE(SUM(CASE WHEN b.expiry_date <= ? THEN b.quantity_on_hand + b.quarantine_qty ELSE b.quarantine_qty END), 0) as expired_quarantine_units',
                            [\App\Models\Batch::STATUS_SELLABLE, $todayStr, \App\Models\Batch::STATUS_SELLABLE, $todayStr, $cutoff90Str, $todayStr]
                        )
                        ->first();
                    $stats['total_left_units'] = (int) ($agg->total_left_units ?? 0);
                    $stats['expiring_90_units'] = (int) ($agg->expiring_90_units ?? 0);
                    $stats['expired_quarantine_units'] = (int) ($agg->expired_quarantine_units ?? 0);

                    if ($canViewCost) {
                        $val = \Illuminate\Support\Facades\DB::table('batches as b')
                            ->join('products as p', 'p.id', '=', 'b.product_id')
                            ->where('p.is_active', true)
                            ->selectRaw(
                                'COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date > ? THEN b.quantity_on_hand * COALESCE(b.unit_cost, 0) ELSE 0 END), 0) as total_stock_value,
                                 COALESCE(SUM(CASE WHEN b.status = ? AND b.expiry_date > ? AND b.expiry_date <= ? THEN b.quantity_on_hand * COALESCE(b.unit_cost, 0) ELSE 0 END), 0) as expiring_90_value',
                                [\App\Models\Batch::STATUS_SELLABLE, $todayStr, \App\Models\Batch::STATUS_SELLABLE, $todayStr, $cutoff90Str]
                            )
                            ->first();
                        $stats['total_stock_value'] = (int) ($val->total_stock_value ?? 0);
                        $stats['expiring_90_value'] = (int) ($val->expiring_90_value ?? 0);
                    }
                } elseif (Schema::hasTable('batch_stocks')) {
                    $agg = \Illuminate\Support\Facades\DB::table('batches as b')
                        ->join('products as p', 'p.id', '=', 'b.product_id')
                        ->join('batch_stocks as bs', 'bs.batch_id', '=', 'b.id')
                        ->where('p.is_active', true)
                        ->selectRaw(
                            "COALESCE(SUM(CASE WHEN bs.status = 'sellable' AND b.expiry_date > ? THEN bs.quantity ELSE 0 END), 0) as total_left_units,
                             COALESCE(SUM(CASE WHEN bs.status = 'sellable' AND b.expiry_date > ? AND b.expiry_date <= ? THEN bs.quantity ELSE 0 END), 0) as expiring_90_units,
                             COALESCE(SUM(CASE WHEN b.expiry_date <= ? OR bs.status = 'quarantine' THEN bs.quantity ELSE 0 END), 0) as expired_quarantine_units",
                            [$todayStr, $todayStr, $cutoff90Str, $todayStr]
                        )
                        ->first();
                    $stats['total_left_units'] = (int) ($agg->total_left_units ?? 0);
                    $stats['expiring_90_units'] = (int) ($agg->expiring_90_units ?? 0);
                    $stats['expired_quarantine_units'] = (int) ($agg->expired_quarantine_units ?? 0);

                    if ($canViewCost) {
                        $val = \Illuminate\Support\Facades\DB::table('batches as b')
                            ->join('products as p', 'p.id', '=', 'b.product_id')
                            ->join('batch_stocks as bs', 'bs.batch_id', '=', 'b.id')
                            ->where('p.is_active', true)
                            ->selectRaw(
                                "COALESCE(SUM(CASE WHEN bs.status = 'sellable' AND b.expiry_date > ? THEN bs.quantity * COALESCE(b.unit_cost, 0) ELSE 0 END), 0) as total_stock_value,
                                 COALESCE(SUM(CASE WHEN bs.status = 'sellable' AND b.expiry_date > ? AND b.expiry_date <= ? THEN bs.quantity * COALESCE(b.unit_cost, 0) ELSE 0 END), 0) as expiring_90_value",
                                [$todayStr, $todayStr, $cutoff90Str]
                            )
                            ->first();
                        $stats['total_stock_value'] = (int) ($val->total_stock_value ?? 0);
                        $stats['expiring_90_value'] = (int) ($val->expiring_90_value ?? 0);
                    }
                }
            }

            // 2. Active Cash Shift for current user
            if ($user->hasPermission('shifts.open') && Schema::hasTable('shifts')) {
                $activeShift = CurrentShift::forUser($user);
                if ($activeShift && Schema::hasTable('sales')) {
                    $activeShiftStats = [
                        'sales_count' => $activeShift->sales()->where('status', 'completed')->count(),
                        'sales_total' => (int) $activeShift->sales()->where('status', 'completed')->sum('total'),
                    ];
                }
            }

            // 2b. Sales Target Progress for current staff or pharmacy
            $salesTargetProgress = null;
            if (Schema::hasTable('sales_targets')) {
                $currentPeriod = now()->format('Y-m');
                $staff = Schema::hasTable('staff') ? Staff::where('user_id', $user->id)->first() : null;

                $target = null;
                if ($staff) {
                    $target = SalesTarget::where('staff_id', $staff->id)
                        ->where('period', $currentPeriod)
                        ->first();
                }

                if (! $target && $user->hasAnyRole(['owner', 'pharmacy_manager'])) {
                    $target = SalesTarget::whereNull('staff_id')
                        ->where('period', $currentPeriod)
                        ->first();
                }

                if ($target) {
                    $startOfMonth = now()->startOfMonth();
                    $endOfMonth = now()->endOfMonth();

                    $achievedQuery = Sale::where('status', 'completed')
                        ->whereBetween('completed_at', [$startOfMonth, $endOfMonth]);

                    if ($target->staff_id !== null) {
                        $achievedQuery->where('user_id', $user->id);
                    }

                    $achievedSantim = (int) $achievedQuery->sum('total');
                    $targetSantim = $target->amount;
                    $percentage = $targetSantim > 0 ? round(($achievedSantim / $targetSantim) * 100, 1) : 0.0;

                    $salesTargetProgress = [
                        'target' => $target,
                        'target_amount' => $targetSantim,
                        'achieved_amount' => $achievedSantim,
                        'remaining_amount' => max(0, $targetSantim - $achievedSantim),
                        'percentage' => $percentage,
                        'is_personal' => $target->staff_id !== null,
                        'period_label' => now()->format('F Y'),
                    ];
                }
            }

            // 3. Clinical & Prescription Activities
            if ($user->hasPermission('prescriptions.view') && Schema::hasTable('prescriptions')) {
                $stats['pending_verification_count'] = Prescription::where('status', Prescription::STATUS_PENDING_VERIFICATION)->count();
                $stats['ready_dispense_count'] = Prescription::whereIn('status', [
                    Prescription::STATUS_VERIFIED,
                    Prescription::STATUS_PARTIALLY_DISPENSED,
                ])->count();
                $stats['today_dispensed_count'] = Schema::hasTable('dispensing_events')
                    ? DispensingEvent::whereDate('dispensed_at', business_date())->count()
                    : 0;
            }

            // 4. Management & Store Totals (Owner & PM only - staff never see store margins/costs)
            if ($user->hasAnyRole(['owner', 'pharmacy_manager'])) {
                if (Schema::hasTable('sales')) {
                    $stats['today_sales_revenue'] = (int) Sale::whereDate('completed_at', business_date())
                        ->where('status', 'completed')
                        ->sum('total');
                    $stats['today_sales_count'] = Sale::whereDate('completed_at', business_date())
                        ->where('status', 'completed')
                        ->count();

                    // Recent sales store-wide
                    $recentSales = Sale::with(['user', 'customer'])
                        ->latest('completed_at')
                        ->take(5)
                        ->get();
                } else {
                    $stats['today_sales_revenue'] = 0;
                    $stats['today_sales_count'] = 0;
                }

                $stats['open_shifts_count'] = Schema::hasTable('shifts') ? Shift::where('status', 'open')->count() : 0;
            } elseif ($user->hasPermission('shifts.open') && Schema::hasTable('sales')) {
                // For Pharmacy Staff: recent transactions by this user
                $recentSales = Sale::with(['customer'])
                    ->where('user_id', $user->id)
                    ->latest('completed_at')
                    ->take(5)
                    ->get();
            }
        } else {
            // System Administrator (Technical & Security metrics only — zero business data)
            $stats['total_users'] = Schema::hasTable('users') ? User::count() : 0;
            $stats['active_users'] = Schema::hasTable('users') ? User::where('account_status', User::STATUS_ACTIVE)->count() : 0;

            if (Schema::hasTable('audit_logs')) {
                $stats['today_audits'] = AuditLog::whereDate('created_at', business_date())->count();
                $stats['failed_logins_today'] = AuditLog::where('action', 'auth.login.failed')
                    ->whereDate('created_at', business_date())
                    ->count();

                $recentAudits = AuditLog::with('user')
                    ->where(function ($q) {
                        foreach (AuditLogQuery::TECHNICAL_PREFIXES as $prefix) {
                            $q->orWhere('action', 'like', $prefix.'%');
                        }
                    })
                    ->orderByDesc('id')
                    ->take(6)
                    ->get();
            } else {
                $stats['today_audits'] = 0;
                $stats['failed_logins_today'] = 0;
            }
        }

        $onDutyToday = ($user->canAccessBusinessData() && Schema::hasTable('roster_entries'))
            ? RosterEntry::with(['staff.user', 'till'])
                ->whereDate('date', business_date())
                ->orderBy('start_time')
                ->get()
            : collect();

        $tills = ($user->canAccessBusinessData()
            && ($user->hasPermission('shifts.open') || $user->hasPermission('tills.manage'))
            && Schema::hasTable('tills'))
            ? Till::with(['activeShift.user'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();

        return view('livewire.dashboard', [
            'user' => $user,
            'actingRole' => ActingRole::for($user),
            'pendingApprovals' => $pendingApprovals,
            'stats' => $stats,
            'activeShift' => $activeShift,
            'activeShiftStats' => $activeShiftStats,
            'salesTargetProgress' => $salesTargetProgress ?? null,
            'recentSales' => $recentSales,
            'recentAudits' => $recentAudits,
            'onDutyToday' => $onDutyToday,
            'tills' => $tills,
            'handlesControlledDrugs' => (bool) setting('pharmacy.handles_controlled_drugs', true),
        ])->layout('layouts.app', ['title' => __('nav.dashboard')]);
    }
}
