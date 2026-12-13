<?php

namespace App\Livewire\Credits;

use App\Enums\Role;
use App\Models\CreditAccount;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Credit accounts list (PM/Owner only).
 *
 * @uc UC-26
 */
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(
            auth()->user()?->hasAnyRole([Role::PharmacyManager, Role::Owner]),
            403
        );
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $accounts = CreditAccount::with('customer')
            ->when($this->search, function ($q) {
                $q->whereHas('customer', function ($cq) {
                    $cq->where('name', 'like', "%{$this->search}%")
                        ->orWhere('phone', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(20);

        return view('livewire.credits.index', [
            'accounts' => $accounts,
        ])->layout('layouts.app');
    }
}
