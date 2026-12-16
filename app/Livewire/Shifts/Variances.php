<?php

namespace App\Livewire\Shifts;

use App\Actions\Shifts\SettleShiftVariance;
use App\Enums\Role;
use App\Models\StaffShiftVariance;
use App\Models\StaffShiftVarianceSettlement;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Staff Shift Cash Variances, Complete History & Account Balances.
 *
 * Allows Owner & Pharmacy Manager to review complete per-staff variance history,
 * filter by staff, shift, date range, and status, and record authorized settlements
 * or adjustments with full audit references. Staff inspect their own history read-only.
 */
#[Layout('layouts.app')]
#[Title('Shift Cash Variances')]
class Variances extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'type')]
    public string $typeFilter = '';

    #[Url(as: 'staff')]
    public string $staffUserId = '';

    #[Url(as: 'shift')]
    public string $shiftFilter = '';

    #[Url(as: 'from')]
    public string $dateFrom = '';

    #[Url(as: 'to')]
    public string $dateTo = '';

    // Settle / Adjust Modal
    #[Locked]
    public ?int $settleVarianceId = null;

    public string $settlementAmount = '';

    public string $settlementMethod = '';

    public string $referenceNo = '';

    public string $settlementNotes = '';

    #[Locked]
    public string $idempotencyKey = '';

    public ?string $modalError = null;

    // Single Variance Audit Trail Modal
    #[Locked]
    public ?int $historyVarianceId = null;

    // Complete Staff Accountability History Modal
    #[Locked]
    public ?int $inspectStaffUserId = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('shifts.view') || $user->hasPermission('shifts.open'), 403);
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }
    public function updatingTypeFilter(): void { $this->resetPage(); }
    public function updatingStaffUserId(): void { $this->resetPage(); }
    public function updatingShiftFilter(): void { $this->resetPage(); }
    public function updatingDateFrom(): void { $this->resetPage(); }
    public function updatingDateTo(): void { $this->resetPage(); }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'typeFilter', 'staffUserId', 'shiftFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function filterStaff(int $userId): void
    {
        $this->staffUserId = ((string) $this->staffUserId === (string) $userId) ? '' : (string) $userId;
        $this->resetPage();
    }

    public function openStaffHistoryModal(int $userId): void
    {
        $user = Auth::user();
        $canManage = $user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager);
        abort_unless($canManage || $userId === $user->id, 403);

        $this->inspectStaffUserId = $userId;
    }

    public function closeStaffHistoryModal(): void
    {
        $this->inspectStaffUserId = null;
    }

    public function openSettleModal(int $varianceId): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager)), 403);

        $variance = StaffShiftVariance::findOrFail($varianceId);
        abort_unless($variance->isOutstanding(), 422);

        $this->settleVarianceId = $variance->id;
        $this->settlementAmount = number_format($variance->remaining_amount / 100, 2, '.', '');
        $this->settlementMethod = StaffShiftVarianceSettlement::methodsForType($variance->variance_type)[0];
        $this->referenceNo = '';
        $this->settlementNotes = '';
        $this->idempotencyKey = (string) Str::uuid();
        $this->modalError = null;
    }

    public function closeSettleModal(): void
    {
        $this->settleVarianceId = null;
        $this->modalError = null;
        $this->resetValidation();
    }

    public function submitSettlement(SettleShiftVariance $action): void
    {
        $this->modalError = null;
        $user = Auth::user();
        abort_unless($user && ($user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager)), 403);

        $this->validate([
            'settlementAmount' => 'required|numeric|gt:0',
            'settlementMethod' => 'required|string',
            'referenceNo' => 'nullable|string|max:100',
            'settlementNotes' => 'required|string|min:3|max:1000',
        ]);

        try {
            $variance = StaffShiftVariance::findOrFail($this->settleVarianceId);
            $amountSantim = (int) round(((float) $this->settlementAmount) * 100);

            $action->execute(
                authorizer: $user,
                variance: $variance,
                amountSantim: $amountSantim,
                settlementMethod: $this->settlementMethod,
                notes: $this->settlementNotes,
                referenceNo: $this->referenceNo,
                idempotencyKey: $this->idempotencyKey,
            );

            $this->closeSettleModal();
            session()->flash('status', __('shifts.variance_settled_success'));
        } catch (\Throwable $e) {
            $this->modalError = $e->getMessage();
        }
    }

    public function openHistoryModal(int $varianceId): void
    {
        $user = Auth::user();
        $variance = StaffShiftVariance::findOrFail($varianceId);
        $canManage = $user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager);
        abort_unless($canManage || $variance->user_id === $user->id, 403);

        $this->historyVarianceId = $variance->id;
    }

    public function closeHistoryModal(): void
    {
        $this->historyVarianceId = null;
    }

    public function render(): View
    {
        $user = Auth::user();
        $canManage = $user->hasRole(Role::Owner) || $user->hasRole(Role::PharmacyManager);

        if (! Schema::hasTable('staff_shift_variances')) {
            return view('livewire.shifts.variances', [
                'hasTable' => false,
                'canManage' => $canManage,
                'kpis' => ['shortage' => 0, 'shortage_cnt' => 0, 'surplus' => 0, 'surplus_cnt' => 0, 'net' => 0, 'settled_cnt' => 0, 'settled_amt' => 0],
                'staffAccounts' => collect(),
                'variances' => new LengthAwarePaginator([], 0, 15),
                'settleVariance' => null,
                'historyVariance' => null,
                'inspectedStaff' => null,
                'inspectedStaffVariances' => collect(),
            ]);
        }

        $baseScope = StaffShiftVariance::query()
            ->when(! $canManage, fn ($q) => $q->where('user_id', $user->id))
            ->when($canManage && $this->staffUserId !== '', fn ($q) => $q->where('user_id', (int) $this->staffUserId))
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('closed_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('closed_at', '<=', $this->dateTo));

        $kpiRow = (clone $baseScope)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status IN (?, ?) AND variance_type = ? THEN remaining_amount ELSE 0 END), 0) as open_shortage,
                 SUM(CASE WHEN status IN (?, ?) AND variance_type = ? THEN 1 ELSE 0 END) as open_shortage_cnt,
                 COALESCE(SUM(CASE WHEN status IN (?, ?) AND variance_type = ? THEN remaining_amount ELSE 0 END), 0) as open_surplus,
                 SUM(CASE WHEN status IN (?, ?) AND variance_type = ? THEN 1 ELSE 0 END) as open_surplus_cnt,
                 SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as settled_cnt,
                 COALESCE(SUM(settled_amount), 0) as total_settled_amt',
                [
                    StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL, StaffShiftVariance::TYPE_SHORTAGE,
                    StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL, StaffShiftVariance::TYPE_SHORTAGE,
                    StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL, StaffShiftVariance::TYPE_SURPLUS,
                    StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL, StaffShiftVariance::TYPE_SURPLUS,
                    StaffShiftVariance::STATUS_SETTLED, StaffShiftVariance::STATUS_ADJUSTED,
                ]
            )
            ->first();

        $shortage = (int) ($kpiRow->open_shortage ?? 0);
        $surplus = (int) ($kpiRow->open_surplus ?? 0);
        $kpis = [
            'shortage' => $shortage,
            'shortage_cnt' => (int) ($kpiRow->open_shortage_cnt ?? 0),
            'surplus' => $surplus,
            'surplus_cnt' => (int) ($kpiRow->open_surplus_cnt ?? 0),
            'net' => $surplus - $shortage,
            'settled_cnt' => (int) ($kpiRow->settled_cnt ?? 0),
            'settled_amt' => (int) ($kpiRow->total_settled_amt ?? 0),
        ];

        // Complete per-staff accountability summary across ALL variances (open + historical)
        $staffAccounts = $canManage
            ? DB::table('staff_shift_variances as v')
                ->join('users as u', 'u.id', '=', 'v.user_id')
                ->groupBy('u.id', 'u.name', 'u.username')
                ->selectRaw(
                    'u.id, u.name, u.username,
                     COUNT(*) as total_shifts,
                     SUM(CASE WHEN v.status IN (?, ?) AND v.remaining_amount > 0 THEN 1 ELSE 0 END) as open_cases,
                     COALESCE(SUM(CASE WHEN v.status IN (?, ?) AND v.variance_type = ? THEN v.remaining_amount ELSE 0 END), 0) as shortage_santim,
                     COALESCE(SUM(CASE WHEN v.status IN (?, ?) AND v.variance_type = ? THEN v.remaining_amount ELSE 0 END), 0) as surplus_santim,
                     COALESCE(SUM(v.settled_amount), 0) as settled_total_santim',
                    [
                        StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL,
                        StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL, StaffShiftVariance::TYPE_SHORTAGE,
                        StaffShiftVariance::STATUS_OPEN, StaffShiftVariance::STATUS_PARTIAL, StaffShiftVariance::TYPE_SURPLUS,
                    ]
                )
                ->orderByDesc('shortage_santim')
                ->orderBy('u.name')
                ->get()
            : collect();

        $variances = StaffShiftVariance::query()
            ->with(['shift.till:id,name', 'user:id,name,username', 'recordedBy:id,name', 'settledBy:id,name'])
            ->withCount('settlements')
            ->when(! $canManage, fn ($q) => $q->where('user_id', $user->id))
            ->when($canManage && $this->staffUserId !== '', fn ($q) => $q->where('user_id', (int) $this->staffUserId))
            ->when(trim($this->shiftFilter) !== '', fn ($q) => $q->where('shift_id', (int) preg_replace('/\D+/', '', $this->shiftFilter)))
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('closed_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('closed_at', '<=', $this->dateTo))
            ->when($this->typeFilter !== '', fn ($q) => $q->where('variance_type', $this->typeFilter))
            ->when($this->statusFilter === 'outstanding', fn ($q) => $q->outstanding())
            ->when(in_array($this->statusFilter, [
                StaffShiftVariance::STATUS_OPEN,
                StaffShiftVariance::STATUS_PARTIAL,
                StaffShiftVariance::STATUS_SETTLED,
                StaffShiftVariance::STATUS_ADJUSTED,
            ], true), fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('reason', 'like', $term)
                        ->orWhere('shift_id', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('username', 'like', $term));
                });
            })
            ->orderByDesc('closed_at')
            ->orderByDesc('id')
            ->paginate(15);

        $settleVariance = $this->settleVarianceId
            ? StaffShiftVariance::with(['shift.till:id,name', 'user:id,name,username'])->find($this->settleVarianceId)
            : null;

        $historyVariance = $this->historyVarianceId
            ? StaffShiftVariance::with(['shift.till:id,name', 'user:id,name,username', 'recordedBy:id,name', 'settledBy:id,name', 'settlements.settledBy:id,name'])
                ->find($this->historyVarianceId)
            : null;

        $inspectedStaff = $this->inspectStaffUserId ? User::with('staff')->find($this->inspectStaffUserId) : null;
        $inspectedStaffVariances = $inspectedStaff
            ? StaffShiftVariance::with(['shift.till:id,name', 'recordedBy:id,name', 'settledBy:id,name', 'settlements.settledBy:id,name'])
                ->where('user_id', $inspectedStaff->id)
                ->orderByDesc('closed_at')
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('livewire.shifts.variances', [
            'hasTable' => true,
            'canManage' => $canManage,
            'kpis' => $kpis,
            'staffAccounts' => $staffAccounts,
            'variances' => $variances,
            'settleVariance' => $settleVariance,
            'historyVariance' => $historyVariance,
            'inspectedStaff' => $inspectedStaff,
            'inspectedStaffVariances' => $inspectedStaffVariances,
        ]);
    }
}
