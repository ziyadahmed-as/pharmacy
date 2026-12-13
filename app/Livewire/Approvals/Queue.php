<?php

namespace App\Livewire\Approvals;

use App\Enums\Role;
use App\Models\ApprovalRequest;
use App\Models\StockReceipt;
use App\Models\Stocktake;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Queue extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'pending';

    #[Url]
    public string $type = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', ApprovalRequest::class);
        if ($this->tab === 'pending' && ! Auth::user()->hasPermission('approvals.process')) {
            $this->tab = 'mine';
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['pending', 'mine'], true) ? $tab : 'mine';
        $this->resetPage();
    }

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();
        Gate::authorize('viewAny', ApprovalRequest::class);

        $canProcess = $user->hasPermission('approvals.process');
        $hasApprovalsTable = Schema::hasTable('approval_requests');

        if ($hasApprovalsTable) {
            $query = $this->tab === 'pending' && $canProcess
                ? ApprovalRequest::query()->decidableBy($user)
                : ApprovalRequest::query()->where('initiator_id', $user->id);

            $query->when($this->type !== '', fn ($q) => $q->where('type', $this->type))->with('initiator')->latest('id');

            $requests = $query->paginate(15);
            $types = ApprovalRequest::query()->distinct()->pluck('type');
            $pendingCount = $canProcess ? ApprovalRequest::query()->decidableBy($user)->count() : 0;
            $mineCount = ApprovalRequest::query()->where('initiator_id', $user->id)->count();
        } else {
            $requests = new LengthAwarePaginator([], 0, 15);
            $types = collect();
            $pendingCount = 0;
            $mineCount = 0;
        }

        $pendingReceipts = ($user->hasPermission('stock.receipt.confirm') && Schema::hasTable('stock_receipts'))
            ? StockReceipt::query()
                ->where('status', 'pending_confirmation')
                ->with(['creator', 'lines'])
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();

        $reviewStocktakes = ($user->hasAnyRole([Role::PharmacyManager->value, Role::Owner->value]) && Schema::hasTable('stocktakes'))
            ? Stocktake::query()
                ->where('status', Stocktake::STATUS_REVIEW)
                ->with('createdBy')
                ->latest('id')
                ->limit(10)
                ->get()
            : collect();

        return view('livewire.approvals.queue', [
            'requests' => $requests,
            'types' => $types,
            'canProcess' => $canProcess,
            'pendingCount' => $pendingCount,
            'mineCount' => $mineCount,
            'pendingReceipts' => $pendingReceipts,
            'reviewStocktakes' => $reviewStocktakes,
        ])->layout('layouts.app', ['title' => __('nav.approvals')]);
    }
}
