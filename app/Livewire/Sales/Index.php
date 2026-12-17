<?php

namespace App\Livewire\Sales;

use App\Enums\Role;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Sales & Receipts History — allows Owner and Pharmacy Manager to open and check
 * all receipts generated during POS sales, and Staff to view their own sales.
 */
#[Layout('layouts.app')]
#[Title('Sales Receipts')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $userId = '';

    #[Url]
    public string $fromDate = '';

    #[Url]
    public string $toDate = '';

    public int $perPage = 10;

    public function mount(): void
    {
        $user = Auth::user();
        abort_unless($user && ! $user->isSystemAdmin() && ($user->hasPermission('shifts.view') || $user->hasPermission('shifts.open')), 403);
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status', 'userId', 'fromDate', 'toDate', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'userId', 'fromDate', 'toDate']);
        $this->resetPage();
    }

    public function render(): View
    {
        /** @var User $viewer */
        $viewer = Auth::user();
        abort_unless(! $viewer->isSystemAdmin() && ($viewer->hasPermission('shifts.view') || $viewer->hasPermission('shifts.open')), 403);

        $isManagerOrOwner = $viewer->hasAnyRole([Role::Owner->value, Role::PharmacyManager->value]);

        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        if (! Schema::hasTable('sales')) {
            return view('livewire.sales.index', [
                'sales' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage),
                'summary' => ['count' => 0, 'completed_total' => 0, 'voided_count' => 0, 'reprints_count' => 0],
                'cashiers' => collect(),
                'isManagerOrOwner' => $isManagerOrOwner,
                'hasActiveFilters' => false,
            ]);
        }

        $query = Sale::query()
            ->with(['user', 'customer', 'shift.till', 'payments'])
            ->withCount('lines');

        if (! $isManagerOrOwner) {
            $query->where('user_id', $viewer->id);
        } elseif ($this->userId !== '') {
            $query->where('user_id', (int) $this->userId);
        }

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('receipt_no', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$term}%")->orWhere('username', 'like', "%{$term}%"));
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->fromDate !== '') {
            $query->whereDate('completed_at', '>=', $this->fromDate);
        }

        if ($this->toDate !== '') {
            $query->whereDate('completed_at', '<=', $this->toDate);
        }

        $summaryBase = clone $query;
        $summary = [
            'count' => (clone $summaryBase)->count(),
            'completed_total' => (int) (clone $summaryBase)->where('status', 'completed')->sum('total'),
            'voided_count' => (clone $summaryBase)->where('status', 'voided')->count(),
            'reprints_count' => (int) (clone $summaryBase)->sum('reprint_count'),
        ];

        $sales = $query->orderByDesc('completed_at')->orderByDesc('id')->paginate($this->perPage);

        $cashiers = $isManagerOrOwner && Schema::hasTable('users')
            ? User::orderBy('name')->get(['id', 'name'])
            : collect();

        $hasActiveFilters = trim($this->search) !== ''
            || $this->status !== ''
            || $this->userId !== ''
            || $this->fromDate !== ''
            || $this->toDate !== '';

        return view('livewire.sales.index', [
            'sales' => $sales,
            'summary' => $summary,
            'cashiers' => $cashiers,
            'isManagerOrOwner' => $isManagerOrOwner,
            'hasActiveFilters' => $hasActiveFilters,
        ]);
    }
}
