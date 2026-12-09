<?php

namespace App\Livewire\Inventory;

use App\Models\StockReceipt;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Stock Receipts History — allows Owner and Pharmacy Manager to open, check,
 * confirm, or audit all stock receipts generated when adding inventory.
 */
#[Layout('layouts.app')]
#[Title('Stock Receipts')]
class ReceiptsIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $fromDate = '';

    #[Url]
    public string $toDate = '';

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && ! $user->isSystemAdmin()
            && ($user->hasPermission('stock.receive') || $user->hasPermission('stock.view') || $user->hasPermission('stock.receipt.confirm')),
            403
        );
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status', 'fromDate', 'toDate'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    public function render(): View
    {
        $viewer = Auth::user();
        abort_unless(
            $viewer && ! $viewer->isSystemAdmin()
            && ($viewer->hasPermission('stock.receive') || $viewer->hasPermission('stock.view') || $viewer->hasPermission('stock.receipt.confirm')),
            403
        );

        $canViewCost = $viewer->hasPermission('cost.view');
        $canReceive = $viewer->hasPermission('stock.receive');

        if (! Schema::hasTable('stock_receipts')) {
            return view('livewire.inventory.receipts-index', [
                'receipts' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20),
                'summary' => ['total' => 0, 'pending' => 0, 'posted' => 0, 'rejected' => 0],
                'canViewCost' => $canViewCost,
                'canReceive' => $canReceive,
                'hasActiveFilters' => false,
            ]);
        }

        $query = StockReceipt::query()
            ->with(['creator', 'confirmer', 'lines']);

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('reference', 'like', "%{$term}%")
                    ->orWhere('supplier_name', 'like', "%{$term}%")
                    ->orWhere('delivery_note_no', 'like', "%{$term}%")
                    ->orWhereHas('creator', fn ($uq) => $uq->where('name', 'like', "%{$term}%"));
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->fromDate !== '') {
            $query->whereDate('receipt_date', '>=', $this->fromDate);
        }

        if ($this->toDate !== '') {
            $query->whereDate('receipt_date', '<=', $this->toDate);
        }

        $summaryBase = clone $query;
        $summary = [
            'total' => (clone $summaryBase)->count(),
            'pending' => (clone $summaryBase)->whereIn('status', ['draft', 'pending_confirmation'])->count(),
            'posted' => (clone $summaryBase)->where('status', 'posted')->count(),
            'rejected' => (clone $summaryBase)->where('status', 'rejected')->count(),
        ];

        $receipts = $query->orderByDesc('receipt_date')->orderByDesc('id')->paginate(20);

        $hasActiveFilters = trim($this->search) !== ''
            || $this->status !== ''
            || $this->fromDate !== ''
            || $this->toDate !== '';

        return view('livewire.inventory.receipts-index', [
            'receipts' => $receipts,
            'summary' => $summary,
            'canViewCost' => $canViewCost,
            'canReceive' => $canReceive,
            'hasActiveFilters' => $hasActiveFilters,
        ]);
    }
}
