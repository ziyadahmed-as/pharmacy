<?php

namespace App\Livewire\Credits;

use App\Actions\Credits\RecordCreditPayment;
use App\Enums\Role;
use App\Models\CreditAccount;
use App\Models\CreditPayment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Single credit account view with statement and collection form.
 *
 * @uc UC-26
 */
class Show extends Component
{
    use WithPagination;
    #[Locked]
    public int $accountId;

    #[Locked]
    public CreditAccount $account;

    public string $paymentAmount = '';

    public string $paymentMethod = 'cash';

    public string $paymentReference = '';

    public string $paymentNotes = '';

    public string $successMessage = '';

    public string $errorMessage = '';

    public function mount(CreditAccount $account): void
    {
        abort_unless(
            auth()->user()?->hasAnyRole([Role::PharmacyManager, Role::Owner]),
            403
        );
        $this->accountId = $account->id;
        $this->account = $account->load('customer');
    }

    public function recordPayment(RecordCreditPayment $action): void
    {
        $user = Auth::user();
        abort_unless($user && $user->canAccessBusinessData() && $user->hasAnyRole([Role::PharmacyManager, Role::Owner]), 403);

        $this->successMessage = '';
        $this->errorMessage = '';

        $this->validate([
            'paymentAmount' => 'required|numeric|min:0.01|max:100000000',
            'paymentMethod' => 'required|string|in:cash,mobile_money,telebirr,cbe_birr,card,bank_transfer',
            'paymentReference' => 'nullable|string|max:120',
            'paymentNotes' => 'nullable|string|max:1000',
        ]);

        try {
            $account = CreditAccount::findOrFail($this->accountId);
            $amountSantim = (int) round((float) $this->paymentAmount * 100);

            $action->execute(
                actor: $user,
                account: $account,
                amountSantim: $amountSantim,
                method: $this->paymentMethod,
                reference: $this->paymentReference ?: null,
                notes: $this->paymentNotes ?: null
            );

            $this->account = CreditAccount::with('customer')->findOrFail($this->accountId);
            $this->paymentAmount = '';
            $this->paymentReference = '';
            $this->paymentNotes = '';
            $this->successMessage = __('credits.payment_recorded_successfully');
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            Log::error('Credit payment recording failed', ['account_id' => $this->accountId, 'exception' => $e->getMessage()]);
            $this->errorMessage = __('common.error');
        }
    }

    public function render()
    {
        $transactions = CreditPayment::where('credit_account_id', $this->accountId)
            ->orderBy('created_at', 'desc')
            ->paginate(25);

        return view('livewire.credits.show', [
            'transactions' => $transactions,
        ])->layout('layouts.app');
    }
}
