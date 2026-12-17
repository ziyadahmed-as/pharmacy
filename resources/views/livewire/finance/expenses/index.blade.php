<div class="space-y-6"
     x-data
     @focus-expense-form.window="
        $nextTick(() => {
            const el = document.getElementById('register-expense-amount');
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el.focus();
            }
        })
     ">
    {{-- Page Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ __('expense.title') }}
            </h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ __('expense.subtitle') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @can('settings.finance.manage')
                <a href="{{ route('settings.expense-categories') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    {{ __('expense.manage_categories') }}
                </a>
            @endcan

            @can('finance.expense.record')
                <button
                    type="button"
                    wire:click="toggleCreateForm"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 transition"
                >
                    @if ($showCreateForm)
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                        </svg>
                        {{ __('expense.hide_form') }}
                    @else
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        {{ __('expense.show_form') }}
                    @endif
                </button>
            @endcan
        </div>
    </div>

    {{-- Feedback Banners --}}
    @if ($successMessage)
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-900/30 dark:text-emerald-200">
            <svg class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm font-medium">{{ $successMessage }}</p>
        </div>
    @endif

    @if ($errorMessage)
        <div class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800 dark:border-rose-800/60 dark:bg-rose-900/30 dark:text-rose-200">
            <svg class="h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm font-medium">{{ $errorMessage }}</p>
        </div>
    @endif

    {{-- Dashboard KPI Summary Strip --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('expense.kpi_posted_filtered') }}
                </p>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-teal-50 text-teal-600 dark:bg-teal-900/30 dark:text-teal-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 font-mono text-xl font-bold tracking-tight text-slate-900 tabular-nums dark:text-slate-100">
                {{ number_format($filteredPostedTotal / 100, 2) }} <span class="text-xs font-medium text-slate-400">{{ $currency }}</span>
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('expense.entries_count', ['count' => number_format($filteredPostedCount)]) }}
            </p>
        </div>

        <div class="card p-5">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('expense.kpi_this_month') }}
                </p>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 font-mono text-xl font-bold tracking-tight text-slate-900 tabular-nums dark:text-slate-100">
                {{ number_format($thisMonthTotal / 100, 2) }} <span class="text-xs font-medium text-slate-400">{{ $currency }}</span>
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ now()->format('M Y') }}
            </p>
        </div>

        <div class="card p-5">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('expense.kpi_pending_approval') }}
                </p>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $pendingCount > 0 ? 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }}">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 font-mono text-xl font-bold tracking-tight {{ $pendingCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-slate-100' }} tabular-nums">
                {{ number_format($pendingCount) }}
                <span class="ml-1 text-xs font-medium text-slate-400">({{ number_format($pendingTotal / 100, 2) }} {{ $currency }})</span>
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ __('expense.awaiting_owner') }}
            </p>
        </div>

        <div class="card p-5">
            <div class="flex items-start justify-between gap-2">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    {{ __('expense.kpi_approval_policy') }}
                </p>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-base font-bold tracking-tight text-slate-900 dark:text-slate-100">
                @if ($isOwnerUser)
                    {{ __('expense.immediate_posting') }}
                @elseif ($approvalLimitSantim !== null)
                    {{ __('expense.owner_limit_label', ['limit' => number_format($approvalLimitSantim / 100, 2).' '.$currency]) }}
                @else
                    {{ __('expense.owner_approval_always') }}
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                {{ $actingRoleLabel }}
            </p>
        </div>
    </div>

    {{-- Inline Dashboard Form: Register Operating Expense --}}
    @can('finance.expense.record')
        @if ($showCreateForm)
            <div id="register-expense-form" class="card overflow-hidden">
                <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700/60">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600 dark:bg-teal-900/30 dark:text-teal-400">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">
                                {{ __('expense.new_expense') }}
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ __('expense.register_expense_desc') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($willRequireApproval)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 dark:border-amber-700/50 dark:bg-amber-900/30 dark:text-amber-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                {{ $approvalLimitSantim === null ? __('expense.will_require_approval_always') : __('expense.will_require_approval') }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-200 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-800 dark:border-teal-700/50 dark:bg-teal-900/30 dark:text-teal-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span>
                                {{ __('expense.will_post_immediately') }}
                            </span>
                        @endif
                    </div>
                </div>

                <form wire:submit="saveExpense" class="p-5">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                        {{-- Category --}}
                        <div class="md:col-span-4">
                            <label for="register-expense-category" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                {{ __('expense.category') }} <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="register-expense-category"
                                wire:model="category"
                                class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                @foreach ($activeCategoryOptions as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Amount --}}
                        <div class="md:col-span-4">
                            <label for="register-expense-amount" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                {{ __('expense.amount_etb') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative mt-1.5">
                                <input
                                    id="register-expense-amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    wire:model.live.debounce.200ms="amount"
                                    placeholder="0.00"
                                    class="block w-full rounded-xl border-slate-300 pr-14 font-mono text-sm font-semibold tabular-nums focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                />
                                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs font-semibold text-slate-400">
                                    {{ $currency }}
                                </span>
                            </div>
                            @error('amount')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Date --}}
                        <div class="md:col-span-4">
                            <label for="register-expense-date" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                {{ __('expense.date') }} <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="register-expense-date"
                                type="date"
                                wire:model="date"
                                class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            />
                            @error('date')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Description --}}
                        <div class="md:col-span-7">
                            <label for="register-expense-description" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                {{ __('expense.description') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                id="register-expense-description"
                                wire:model="description"
                                rows="2"
                                placeholder="{{ __('expense.description_placeholder') }}"
                                class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            ></textarea>
                            @error('description')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Proof Upload --}}
                        <div class="md:col-span-5">
                            <label for="register-expense-proof" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                {{ __('expense.proof') }}
                            </label>
                            <div class="mt-1.5 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-2.5 dark:border-slate-700 dark:bg-slate-800/60">
                                <input
                                    id="register-expense-proof"
                                    type="file"
                                    wire:model="proofFile"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    class="block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-teal-700 hover:file:bg-teal-100 dark:text-slate-400 dark:file:bg-teal-900/40 dark:file:text-teal-300"
                                />
                                <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-slate-400">
                                    <span>{{ __('expense.proof_hint') }}</span>
                                    <span wire:loading wire:target="proofFile" class="font-semibold text-teal-600 dark:text-teal-400">
                                        {{ __('expense.uploading') }}
                                    </span>
                                    @if ($proofFile)
                                        <button type="button" wire:click="removeProof" class="font-semibold text-rose-600 hover:underline dark:text-rose-400">
                                            {{ __('expense.remove_file') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                            @error('proofFile')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Form Footer --}}
                    <div class="mt-5 flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-100 pt-4 dark:border-slate-700/60">
                        <button
                            type="button"
                            wire:click="openCreateModal"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            {{ __('expense.clear') }}
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="saveExpense,proofFile"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 disabled:opacity-50 transition"
                        >
                            <svg wire:loading.remove wire:target="saveExpense" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span wire:loading.remove wire:target="saveExpense">{{ __('expense.submit') }}</span>
                            <span wire:loading wire:target="saveExpense">{{ __('expense.saving') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif
    @endcan

    {{-- Filters --}}
    <div class="card p-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex-1">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('expense.description') }}..."
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
            </div>
            <div class="w-full sm:w-48">
                <select
                    wire:model.live="categoryFilter"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                    <option value="">{{ __('expense.filter_category') }}</option>
                    @foreach ($allCategoryOptions as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full sm:w-44">
                <select
                    wire:model.live="statusFilter"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                >
                    <option value="">{{ __('expense.filter_status') }}</option>
                    <option value="posted">{{ __('expense.status_posted') }}</option>
                    <option value="pending_approval">{{ __('expense.status_pending_approval') }}</option>
                    <option value="rejected">{{ __('expense.status_rejected') }}</option>
                </select>
            </div>
            <div class="w-full sm:w-36">
                <input
                    type="date"
                    wire:model.live="fromDate"
                    title="{{ __('expense.filter_from') }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
            </div>
            <div class="w-full sm:w-36">
                <input
                    type="date"
                    wire:model.live="toDate"
                    title="{{ __('expense.filter_to') }}"
                    class="w-full rounded-xl border-slate-300 text-sm focus:border-teal-500 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
            </div>
            @if ($search !== '' || $categoryFilter !== '' || $statusFilter !== '' || $fromDate !== '' || $toDate !== '')
                <button
                    type="button"
                    wire:click="resetFilters"
                    class="shrink-0 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                >
                    {{ __('expense.reset_filters') }}
                </button>
            @endif
        </div>
    </div>

    {{-- Expenses Table --}}
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                <thead class="bg-slate-50/90 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">{{ __('expense.date') }}</th>
                        <th class="px-4 py-3">{{ __('expense.category') }}</th>
                        <th class="px-4 py-3">{{ __('expense.description') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('expense.amount') }}</th>
                        <th class="px-4 py-3">{{ __('expense.recorded_by') }}</th>
                        <th class="px-4 py-3">{{ __('expense.status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('expense.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse ($expenses as $expense)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600 tabular-nums dark:text-slate-300">
                                {{ $expense->date->format('Y-m-d') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    {{ $expense->categoryLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                <div class="font-medium">{{ $expense->description }}</div>
                                @if ($expense->reversal_of_id)
                                    <div class="mt-0.5 text-xs text-rose-600 dark:text-rose-400">
                                        {{ __('expense.reversal') }}: {{ $expense->reversal_reason }}
                                    </div>
                                @elseif ($expense->reversals->isNotEmpty())
                                    <div class="mt-0.5 text-xs text-amber-600 dark:text-amber-400">
                                        {{ __('expense.reversed') }}
                                    </div>
                                @endif
                                @if ($expense->proof_path)
                                    <div class="mt-1">
                                        <a
                                            href="{{ route('finance.expenses.proof', $expense) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-teal-600 hover:underline dark:text-teal-400"
                                        >
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                            </svg>
                                            {{ __('expense.view_proof') }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right font-mono font-semibold tabular-nums {{ $expense->amount < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' }}">
                                {{ $expense->formattedAmount() }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-400">
                                <div class="font-medium text-slate-700 dark:text-slate-300">{{ $expense->creator?->name }}</div>
                                @if ($expense->approver && $expense->approved_by !== $expense->created_by)
                                    <div class="text-[11px] text-slate-400">{{ __('expense.approved_by') }}: {{ $expense->approver->name }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                @if ($expense->isPosted())
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        {{ $expense->statusLabel() }}
                                    </span>
                                @elseif ($expense->isPendingApproval())
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                        {{ $expense->statusLabel() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">
                                        {{ $expense->statusLabel() }}
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                @can('finance.expense.record')
                                    @if ($expense->isPosted() && ! $expense->isReversal() && $expense->reversals->isEmpty())
                                        <button
                                            type="button"
                                            wire:click="openReverseModal({{ $expense->id }})"
                                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:text-rose-300 dark:hover:bg-rose-950/40 transition"
                                        >
                                            {{ __('expense.reverse') }}
                                        </button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                {{ __('expense.no_expenses') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $expenses->links() }}
    </div>

    {{-- Reversal Modal --}}
    @if ($showReverseModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm">
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="card w-full max-w-md p-6 shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-800">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">
                            {{ __('expense.reverse_modal_title') }}
                        </h3>
                        <button
                            type="button"
                            wire:click="closeReverseModal"
                            class="text-slate-400 hover:text-slate-500"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                        {{ __('expense.reverse_modal_desc') }}
                    </p>

                    <form wire:submit="confirmReverse" class="mt-4 space-y-4">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                {{ __('expense.reversal_reason') }} *
                            </label>
                            <textarea
                                wire:model="reversalReason"
                                rows="3"
                                class="mt-1.5 block w-full rounded-xl border-slate-300 text-sm focus:border-rose-500 focus:ring-rose-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            ></textarea>
                            @error('reversalReason')
                                <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4 dark:border-slate-800">
                            <button
                                type="button"
                                wire:click="closeReverseModal"
                                class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                            >
                                {{ __('expense.cancel') }}
                            </button>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-500 disabled:opacity-50"
                            >
                                {{ __('expense.confirm_reversal') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
