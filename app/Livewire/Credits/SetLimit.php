<?php

namespace App\Livewire\Credits;

use App\Actions\Credits\SetCreditLimit;
use App\Enums\Role;
use App\Models\CreditAccount;
use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Set or edit credit limit for a customer.
 *
 * @uc UC-26
 */
class SetLimit extends Component
{
    #[Locked]
    public int $customerId;

    #[Locked]
    public Customer $customer;

    public string $limitEtb = '';

    public string $notes = '';

    public string $successMessage = '';

    public string $errorMessage = '';

    public function mount(Customer $customer): void
    {
        abort_unless(
            auth()->user()?->hasAnyRole([Role::PharmacyManager, Role::Owner]),
            403
        );
        $this->customerId = $customer->id;
        $this->customer = $customer;

        $existing = CreditAccount::where('customer_id', $customer->id)->first();
        if ($existing) {
            $this->limitEtb = number_format($existing->credit_limit / 100, 2, '.', '');
            $this->notes = $existing->notes ?? '';
        }
    }

    public function saveLimit(SetCreditLimit $action): void
    {
        $user = Auth::user();
        abort_unless($user && $user->canAccessBusinessData() && $user->hasAnyRole([Role::PharmacyManager, Role::Owner]), 403);

        $this->successMessage = '';
        $this->errorMessage = '';

        $this->validate([
            'limitEtb' => 'required|numeric|min:0.01|max:100000000',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $customer = Customer::findOrFail($this->customerId);
            $limitSantim = (int) round((float) $this->limitEtb * 100);

            $action->execute(
                actor: $user,
                customer: $customer,
                limitSantim: $limitSantim,
                notes: $this->notes ?: null
            );

            $this->customer = $customer;
            $this->successMessage = __('credits.limit_saved_successfully');
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            Log::error('Credit limit update failed', ['customer_id' => $this->customerId, 'exception' => $e->getMessage()]);
            $this->errorMessage = __('common.error');
        }
    }

    public function render()
    {
        $account = CreditAccount::where('customer_id', $this->customerId)->first();

        return view('livewire.credits.set-limit', [
            'account' => $account,
        ])->layout('layouts.app');
    }
}
