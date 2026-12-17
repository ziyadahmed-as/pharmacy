<?php

namespace App\Livewire;

use App\Actions\Catalogue\DeactivateProduct;
use App\Actions\Catalogue\ReactivateProduct;
use App\Models\ApprovalRequest;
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
use App\Enums\Role;
use App\Models\User;
use App\Services\ActingRole;
use App\Services\CurrentShift;
use App\Services\PrescriptionDashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Role-aware Dashboard cooperating with user activity, cash shifts, sales, clinical queues, inventory, and system status.
 */
class Dashboard extends Component
{
    use WithPagination;

    public string $productSearch = '';

    public string $rxSearch = '';

    public string $rxStatus = '';

    public string $rxCreator = '';

    public int $rxPerPage = 10;

    public function updating(string $property): void
    {
        if (in_array($property, ['rxSearch', 'rxStatus', 'rxCreator', 'rxPerPage'], true)) {
            $this->resetPage('rxPage');
        }
    }

    public function clearRxFilters(): void
    {
        $this->reset(['rxSearch', 'rxStatus', 'rxCreator']);
        $this->resetPage('rxPage');
    }

    public function mount(): void
    {
        $user = Auth::user();
        if ($user && $user->isSystemAdmin()) {
            $this->redirect(route('users.index'), navigate: true);
        }
    }

    public function deactivateProduct(int $productId, DeactivateProduct $action): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission('catalogue.manage'), 403);

        $product = Product::findOrFail($productId);
        $action->execute($product, 'Deactivated via dashboard', $user);
        session()->flash('product_status', __('catalogue.product_deactivated_success'));
    }

    public function reactivateProduct(int $productId, ReactivateProduct $action): void
    {
        $user = Auth::user();
        abort_unless($user && $user->hasPermission('catalogue.manage'), 403);

        $product = Product::findOrFail($productId);
        $action->execute($product, 'Reactivated via dashboard', $user);
        session()->flash('product_status', __('catalogue.product_reactivated_success'));
    }

    public function render()
    {
        $user = Auth::user()->load('roles');

        if ($user->isSystemAdmin()) {
            $this->redirect(route('users.index'), navigate: true);
        }

        $pendingApprovals = ($user->hasPermission('approvals.process') && Schema::hasTable('approval_requests'))
            ? ApprovalRequest::query()->decidableBy($user)->count()
            : 0;

        $stats = [];
        $activeShift = null;
        $activeShiftStats = null;
        $recentSales = collect();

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

            // 1c. Live Stock Out / Low Stock Alerts (< 10 sellable unexpired units per active product)
            $stats['stock_out_alerts_count'] = 0;
            $stats['stock_out_zero_count'] = 0;
            $stats['stock_out_summary'] = '';
            if ($user->hasAnyRole(['owner', 'pharmacy_manager']) && Schema::hasTable('products')) {
                $todayStr = now()->toDateString();
                $activeProducts = Product::where('is_active', true)->get(['id', 'brand']);
                $sellableByProduct = collect();

                if (Schema::hasTable('batches')) {
                    if (Schema::hasColumn('batches', 'quantity_on_hand')) {
                        $sellableByProduct = \Illuminate\Support\Facades\DB::table('batches')
                            ->where('status', \App\Models\Batch::STATUS_SELLABLE)
                            ->where('expiry_date', '>', $todayStr)
                            ->groupBy('product_id')
                            ->selectRaw('product_id, COALESCE(SUM(quantity_on_hand), 0) as qty')
                            ->pluck('qty', 'product_id');
                    } elseif (Schema::hasTable('batch_stocks')) {
                        $sellableByProduct = \Illuminate\Support\Facades\DB::table('batches as b')
                            ->join('batch_stocks as bs', 'bs.batch_id', '=', 'b.id')
                            ->where('bs.status', 'sellable')
                            ->where('b.expiry_date', '>', $todayStr)
                            ->groupBy('b.product_id')
                            ->selectRaw('b.product_id, COALESCE(SUM(bs.quantity), 0) as qty')
                            ->pluck('qty', 'b.product_id');
                    }
                }

                $lowItems = [];
                foreach ($activeProducts as $prod) {
                    $qty = (int) ($sellableByProduct[$prod->id] ?? 0);
                    if ($qty < 10) {
                        $stats['stock_out_alerts_count']++;
                        if ($qty <= 0) {
                            $stats['stock_out_zero_count']++;
                        }
                        $lowItems[] = ['brand' => $prod->brand, 'qty' => $qty];
                    }
                }

                if ($lowItems !== []) {
                    usort($lowItems, fn ($a, $b) => $a['qty'] <=> $b['qty']);
                    $preview = array_slice($lowItems, 0, 2);
                    $stats['stock_out_summary'] = collect($preview)
                        ->map(fn ($i) => $i['brand'].' ('.$i['qty'].')')
                        ->implode(', ')
                        .(count($lowItems) > 2 ? ' +'.(count($lowItems) - 2).' more' : '');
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

            // 3. Clinical & Prescription Activities (creator-scoped for Pharmacy Staff)
            if ($user->hasPermission('prescriptions.view') && Schema::hasTable('prescriptions')) {
                $stats['pending_verification_count'] = Prescription::visibleTo($user)
                    ->where('status', Prescription::STATUS_PENDING_VERIFICATION)
                    ->count();
                $stats['ready_dispense_count'] = Prescription::visibleTo($user)
                    ->whereIn('status', [
                        Prescription::STATUS_VERIFIED,
                        Prescription::STATUS_PARTIALLY_DISPENSED,
                    ])
                    ->count();
                $stats['today_dispensed_count'] = Schema::hasTable('dispensing_events')
                    ? DispensingEvent::whereDate('dispensed_at', business_date())
                        ->when(! $user->hasAnyRole([Role::Owner->value, Role::PharmacyManager->value]), fn ($q) => $q->where('user_id', $user->id))
                        ->count()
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

        $managedProducts = ($user->canAccessBusinessData() && $user->hasPermission('catalogue.manage') && Schema::hasTable('products'))
            ? Product::query()
                ->with(['category', 'latestPrice'])
                ->when(Schema::hasTable('batch_stocks'), fn ($q) => $q->withSum(
                    ['batchStocks as sellable_stock' => fn ($sq) => $sq->where('batch_stocks.status', 'sellable')],
                    'batch_stocks.quantity'
                ))
                ->when(trim($this->productSearch) !== '', function ($q) {
                    $term = '%'.trim($this->productSearch).'%';
                    $q->where(fn ($sub) => $sub
                        ->where('brand', 'like', $term)
                        ->orWhere('generic_name', 'like', $term)
                        ->orWhere('product_code', 'like', $term)
                        ->orWhere('barcode', 'like', $term));
                })
                ->orderByDesc('updated_at')
                ->take(8)
                ->get()
            : collect();

        $canViewRxList = $user->canAccessBusinessData()
            && $user->hasPermission('prescriptions.view')
            && Schema::hasTable('prescriptions');
        $canFilterRxCreator = $user->hasAnyRole([Role::Owner->value, Role::PharmacyManager->value]);

        $prescriptions = $canViewRxList
            ? app(PrescriptionDashboardService::class)->paginatedPrescriptions(
                search: $this->rxSearch,
                statusFilter: $this->rxStatus,
                perPage: $this->rxPerPage,
                viewer: $user,
                createdBy: ($canFilterRxCreator && $this->rxCreator !== '') ? (int) $this->rxCreator : null,
                pageName: 'rxPage',
            )
            : null;

        $rxCreators = ($canViewRxList && $canFilterRxCreator && Schema::hasTable('users'))
            ? User::whereHas('roles', fn ($q) => $q->whereIn('slug', [
                Role::Owner->value,
                Role::PharmacyManager->value,
                Role::PharmacyStaff->value,
            ]))->orderBy('name')->get(['id', 'name'])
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
            'onDutyToday' => $onDutyToday,
            'tills' => $tills,
            'managedProducts' => $managedProducts,
            'prescriptions' => $prescriptions,
            'rxCreators' => $rxCreators,
            'canFilterRxCreator' => $canFilterRxCreator,
            'handlesControlledDrugs' => (bool) setting('pharmacy.handles_controlled_drugs', true),
        ])->layout('layouts.app', ['title' => __('nav.dashboard')]);
    }
}
