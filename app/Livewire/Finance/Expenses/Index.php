<?php

namespace App\Livewire\Finance\Expenses;

use App\Actions\Finance\RecordExpense;
use App\Enums\Role;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ActingRole;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Operating Expenses')]
class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $categoryFilter = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $fromDate = '';

    #[Url]
    public string $toDate = '';

    // Register Expense Dashboard Form & Modal state
    public bool $showCreateForm = true;

    public bool $showCreateModal = false;

    public string $category = Expense::CATEGORY_RENT;

    public string $amount = '';

    public string $date = '';

    public string $description = '';

    public $proofFile = null;

    // Reverse Modal state
    public bool $showReverseModal = false;

    #[Locked]
    public ?int $reversingExpenseId = null;

    public string $reversalReason = '';

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public function mount(): void
    {
        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('finance.expense.view'), 403);

        $this->date = now()->toDateString();
        $this->category = $this->defaultCategoryCode();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingFromDate(): void
    {
        $this->resetPage();
    }

    public function updatingToDate(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetCreateForm();
        $this->showCreateForm = true;
        $this->dispatch('focus-expense-form');
    }

    public function closeCreateModal(): void
    {
        $this->showCreateForm = false;
        $this->showCreateModal = false;
        $this->resetCreateForm();
    }

    public function toggleCreateForm(): void
    {
        $this->showCreateForm = ! $this->showCreateForm;
        $this->resetErrorBag();
        if ($this->showCreateForm) {
            $this->dispatch('focus-expense-form');
        }
    }

    public function removeProof(): void
    {
        $this->proofFile = null;
        $this->resetErrorBag('proofFile');
    }

    public function openReverseModal(int $id): void
    {
        $this->errorMessage = null;
        $this->reversingExpenseId = $id;
        $this->reversalReason = '';
        $this->showReverseModal = true;
    }

    public function closeReverseModal(): void
    {
        $this->showReverseModal = false;
        $this->reversingExpenseId = null;
        $this->reversalReason = '';
    }

    public function saveExpense(RecordExpense $action): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('finance.expense.record'), 403);

        $allowedCategoryCodes = Schema::hasTable('expense_categories')
            ? ExpenseCategory::where('is_active', true)->pluck('code')->all()
            : [];
        if (empty($allowedCategoryCodes)) {
            $allowedCategoryCodes = Expense::CATEGORIES;
        }

        $this->validate([
            'category' => ['required', 'string', 'in:'.implode(',', $allowedCategoryCodes)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'min:2', 'max:1000'],
            'proofFile' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ]);

        $proofPath = null;
        if ($this->proofFile) {
            $proofPath = $this->proofFile->store('expenses/proofs', 'private');
        }

        $minorAmount = (int) round(((float) $this->amount) * 100);

        try {
            $expense = $action->execute($user, [
                'category' => $this->category,
                'amount' => $minorAmount,
                'date' => $this->date,
                'description' => $this->description,
                'proof_path' => $proofPath,
            ]);

            $this->successMessage = $expense->isPendingApproval()
                ? __('expense.expense_pending_approval')
                : __('expense.expense_recorded');

            $this->resetCreateForm();
            $this->showCreateModal = false;
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function confirmReverse(RecordExpense $action): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $user = Auth::user();
        abort_if(! $user || $user->hasRole(Role::SystemAdmin), 403);
        abort_unless($user->hasPermission('finance.expense.record'), 403);

        $this->validate([
            'reversalReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            /** @var Expense $expense */
            $expense = Expense::findOrFail($this->reversingExpenseId);
            $action->reverse($user, $expense, $this->reversalReason);

            $this->successMessage = __('expense.expense_reversed');
            $this->closeReverseModal();
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->categoryFilter = '';
        $this->statusFilter = '';
        $this->fromDate = '';
        $this->toDate = '';
        $this->resetPage();
    }

    private function resetCreateForm(): void
    {
        $this->category = $this->defaultCategoryCode();
        $this->amount = '';
        $this->date = now()->toDateString();
        $this->description = '';
        $this->proofFile = null;
        $this->resetErrorBag(['category', 'amount', 'date', 'description', 'proofFile']);
    }

    private function defaultCategoryCode(): string
    {
        if (Schema::hasTable('expense_categories')) {
            $activeCodes = ExpenseCategory::where('is_active', true)->orderBy('id')->pluck('code')->all();
            if (in_array(Expense::CATEGORY_RENT, $activeCodes, true)) {
                return Expense::CATEGORY_RENT;
            }
            if (! empty($activeCodes)) {
                return (string) $activeCodes[0];
            }
        }

        return Expense::CATEGORY_RENT;
    }

    /**
     * @return array<string, string>
     */
    private function buildCategoryOptions(bool $activeOnly): array
    {
        $options = [];
        $useTranslatedBuiltIns = app()->getLocale() !== 'en';

        if (Schema::hasTable('expense_categories')) {
            $cats = ExpenseCategory::query()
                ->when($activeOnly, fn ($q) => $q->where('is_active', true))
                ->orderBy('id')
                ->get();

            foreach ($cats as $cat) {
                $tKey = 'expense.category_'.$cat->code;
                $translated = __($tKey);
                $options[$cat->code] = ($useTranslatedBuiltIns && $translated !== $tKey)
                    ? $translated
                    : $cat->name;
            }
        }

        if (empty($options)) {
            foreach (Expense::CATEGORIES as $code) {
                $tKey = 'expense.category_'.$code;
                $translated = __($tKey);
                $options[$code] = $translated !== $tKey ? $translated : ucfirst($code);
            }
        }

        return $options;
    }

    public function render(): View
    {
        $query = Expense::with(['creator', 'approver', 'reversals', 'reversedExpense', 'expenseCategory']);

        if ($this->categoryFilter !== '') {
            $query->where(function ($q) {
                $q->where('category', $this->categoryFilter)
                    ->orWhereHas('expenseCategory', fn ($cQ) => $cQ->where('code', $this->categoryFilter));
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->fromDate !== '') {
            $query->where('date', '>=', $this->fromDate);
        }

        if ($this->toDate !== '') {
            $query->where('date', '<=', $this->toDate);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term) {
                $q->where('description', 'like', $term)
                    ->orWhere('reversal_reason', 'like', $term)
                    ->orWhereHas('creator', function ($uq) use ($term) {
                        $uq->where('name', 'like', $term);
                    });
            });
        }

        $filteredPostedQuery = (clone $query)->where('status', Expense::STATUS_POSTED);
        $filteredPostedTotal = (int) $filteredPostedQuery->sum('amount');
        $filteredPostedCount = (int) $filteredPostedQuery->count();

        $thisMonthTotal = (int) Expense::posted()
            ->forPeriod(now()->startOfMonth()->toDateString(), now()->toDateString())
            ->sum('amount');

        $pendingQuery = Expense::where('status', Expense::STATUS_PENDING_APPROVAL);
        $pendingCount = (int) $pendingQuery->count();
        $pendingTotal = (int) $pendingQuery->sum('amount');

        $expenses = $query->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(15);

        $activeCategoryOptions = $this->buildCategoryOptions(activeOnly: true);
        $allCategoryOptions = $this->buildCategoryOptions(activeOnly: false);

        $user = Auth::user();
        $isOwnerUser = $user?->hasRole(Role::Owner) ?? false;
        $rawLimit = setting('finance.expense_approval_limit');
        $approvalLimitSantim = ($rawLimit !== null && $rawLimit !== '') ? (int) $rawLimit : null;

        $enteredMinor = is_numeric($this->amount) ? (int) round(((float) $this->amount) * 100) : 0;
        $willRequireApproval = false;
        if (! $isOwnerUser && $user?->hasRole(Role::PharmacyManager)) {
            $willRequireApproval = $approvalLimitSantim === null || $enteredMinor > $approvalLimitSantim;
        }

        return view('livewire.finance.expenses.index', [
            'expenses' => $expenses,
            'categories' => array_keys($activeCategoryOptions),
            'activeCategoryOptions' => $activeCategoryOptions,
            'allCategoryOptions' => $allCategoryOptions,
            'statuses' => Expense::STATUSES,
            'filteredPostedTotal' => $filteredPostedTotal,
            'filteredPostedCount' => $filteredPostedCount,
            'thisMonthTotal' => $thisMonthTotal,
            'pendingCount' => $pendingCount,
            'pendingTotal' => $pendingTotal,
            'isOwnerUser' => $isOwnerUser,
            'approvalLimitSantim' => $approvalLimitSantim,
            'willRequireApproval' => $willRequireApproval,
            'actingRoleLabel' => $user ? (ActingRole::for($user)?->label() ?? '') : '',
            'currency' => setting('profile.currency', 'ETB'),
        ]);
    }
}
