<?php

namespace App\Livewire\Inventory\Adjustments;

use App\Actions\Inventory\RecordRecount;
use App\Enums\Role;
use App\Models\AdjustmentRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Stock Adjustments')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $reasonFilter = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    // Recount modal state
    public bool    $showRecountModal      = false;
    public ?int    $selectedAdjustmentId  = null;
    public string  $recountNotes          = '';
    public ?string $errorMessage          = null;
    public ?string $successMessage        = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('stock.adjust.request'), 403);
    }

    public function updatingSearch(): void   { $this->resetPage(); }
    public function updatingStatusFilter(): void  { $this->resetPage(); }
    public function updatingReasonFilter(): void  { $this->resetPage(); }
    public function updatingDateFrom(): void { $this->resetPage(); }
    public function updatingDateTo(): void   { $this->resetPage(); }

    public function resetFilters(): void
    {
        $this->search = $this->statusFilter = $this->reasonFilter = '';
        $this->dateFrom = $this->dateTo = '';
        $this->resetPage();
    }

    public function openRecountModal(int $id): void
    {
        $this->errorMessage        = null;
        $this->selectedAdjustmentId = $id;
        $this->recountNotes        = '';
        $this->showRecountModal    = true;
    }

    public function closeRecountModal(): void
    {
        $this->showRecountModal    = false;
        $this->selectedAdjustmentId = null;
        $this->recountNotes        = '';
        $this->errorMessage        = null;
    }

    public function submitRecount(RecordRecount $action): void
    {
        $this->errorMessage = null;

        if (! $this->selectedAdjustmentId) {
            return;
        }

        try {
            $adj = AdjustmentRequest::findOrFail($this->selectedAdjustmentId);
            $action->execute(Auth::user(), $adj, $this->recountNotes);

            $this->closeRecountModal();
            $this->successMessage = __('catalogue.recount_recorded_success');
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(): View
    {
        // ── Stats ────────────────────────────────────────────────────────────
        $allAdj = AdjustmentRequest::query();

        $stats = [
            'total'           => (clone $allAdj)->count(),
            'pending'         => (clone $allAdj)->where('status', AdjustmentRequest::STATUS_PENDING_APPROVAL)->count(),
            'approved'        => (clone $allAdj)->where('status', AdjustmentRequest::STATUS_APPROVED)->count(),
            'damaged_qty'     => (clone $allAdj)
                ->whereIn('reason_type', [AdjustmentRequest::REASON_DAMAGE])
                ->where('status', AdjustmentRequest::STATUS_APPROVED)
                ->sum(\Illuminate\Support\Facades\DB::raw('ABS(quantity)')),
            'expired_qty'     => (clone $allAdj)
                ->where('reason_type', AdjustmentRequest::REASON_EXPIRY_WRITE_OFF)
                ->where('status', AdjustmentRequest::STATUS_APPROVED)
                ->sum(\Illuminate\Support\Facades\DB::raw('ABS(quantity)')),
            'pending_recount' => (clone $allAdj)
                ->where('status', AdjustmentRequest::STATUS_PENDING_APPROVAL)
                ->where('recount_done', false)
                ->get()
                ->filter(fn ($a) => $a->requiresRecount())
                ->count(),
        ];

        // ── Filtered list ─────────────────────────────────────────────────────
        $query = AdjustmentRequest::query()
            ->with(['batch.product', 'requester', 'secondPerson', 'recounter', 'approvalRequest'])
            ->latest();

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereHas('batch', function ($bq) use ($term) {
                    $bq->where('batch_no', 'like', $term)
                       ->orWhereHas('product', fn ($pq) => $pq->where('brand', 'like', $term)->orWhere('generic_name', 'like', $term));
                })->orWhere('written_reason', 'like', $term)
                  ->orWhere('reference_number', 'like', $term);
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->reasonFilter !== '') {
            // reasonFilter can now be a sub_reason code or a reason_type code
            $query->where(function ($q) {
                $q->where('sub_reason', $this->reasonFilter)
                  ->orWhere('reason_type', $this->reasonFilter);
            });
        }

        if ($this->dateFrom !== '') {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '') {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        $adjustments = $query->paginate(15);

        $allSubReasons = Create::subReasonConfig();

        return view('livewire.inventory.adjustments.index', [
            'adjustments'    => $adjustments,
            'stats'          => $stats,
            'allSubReasons'  => $allSubReasons,
            'reasonOptions'  => collect($allSubReasons)->map(fn ($cfg) => $cfg['label'])->all(),
            'statusOptions'  => [
                AdjustmentRequest::STATUS_PENDING_APPROVAL => __('common.status_pending'),
                AdjustmentRequest::STATUS_APPROVED         => __('approvals.status.approved'),
                AdjustmentRequest::STATUS_REJECTED         => __('approvals.status.rejected'),
                AdjustmentRequest::STATUS_EXPIRED          => __('approvals.status.expired'),
            ],
        ]);
    }
}
