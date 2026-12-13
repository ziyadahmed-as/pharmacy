<div class="space-y-6">

    {{-- ══════════════════ HEADER ═════════════════════════════════════════════ --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('catalogue.stock_adjustments_title') }}</h1>
            <p class="text-sm text-slate-500 mt-0.5">{{ __('catalogue.stock_adjustments_subtitle') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('inventory.stock') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm">
                Stock On Hand
            </a>
            <a href="{{ route('inventory.adjustments.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-amber-700 transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                {{ __('catalogue.new_adjustment_request') }}
            </a>
        </div>
    </div>

    {{-- Flash messages --}}
    @if ($successMessage || session('success'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
            <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            {{ $successMessage ?? session('success') }}
        </div>
    @endif
    @if ($errorMessage)
        <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm">
            <svg class="h-4 w-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ $errorMessage }}
        </div>
    @endif

    {{-- ══ STATS DASHBOARD ══════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @php
            $statCards = [
                ['label' => 'Total Adjustments', 'value' => $stats['total'],       'color' => 'slate', 'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
                ['label' => 'Pending Approval', 'value' => $stats['pending'],      'color' => 'amber', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Approved',          'value' => $stats['approved'],     'color' => 'teal',  'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                ['label' => 'Damaged (units)',   'value' => $stats['damaged_qty'],  'color' => 'rose',  'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z'],
                ['label' => 'Expired (units)',   'value' => $stats['expired_qty'],  'color' => 'orange','icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['label' => 'Needs Recount',     'value' => $stats['pending_recount'], 'color' => 'purple', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            ];
            $colorMap = [
                'slate'  => ['bg' => 'bg-slate-50',  'text' => 'text-slate-700',  'num' => 'text-slate-900',  'icon' => 'text-slate-500'],
                'amber'  => ['bg' => 'bg-amber-50',  'text' => 'text-amber-700',  'num' => 'text-amber-900',  'icon' => 'text-amber-500'],
                'teal'   => ['bg' => 'bg-teal-50',   'text' => 'text-teal-700',   'num' => 'text-teal-900',   'icon' => 'text-teal-500'],
                'rose'   => ['bg' => 'bg-rose-50',   'text' => 'text-rose-700',   'num' => 'text-rose-900',   'icon' => 'text-rose-500'],
                'orange' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-700', 'num' => 'text-orange-900', 'icon' => 'text-orange-500'],
                'purple' => ['bg' => 'bg-purple-50', 'text' => 'text-purple-700', 'num' => 'text-purple-900', 'icon' => 'text-purple-500'],
            ];
        @endphp
        @foreach ($statCards as $card)
            @php $c = $colorMap[$card['color']]; @endphp
            <div class="rounded-2xl border border-slate-200 {{ $c['bg'] }} p-4 shadow-sm">
                <div class="flex items-center justify-between mb-2">
                    <svg class="h-4 w-4 {{ $c['icon'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
                    </svg>
                </div>
                <p class="text-2xl font-extrabold {{ $c['num'] }}">{{ number_format($card['value']) }}</p>
                <p class="text-[11px] font-semibold {{ $c['text'] }} mt-0.5">{{ $card['label'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- ══ FILTERS ══════════════════════════════════════════════════════════ --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1">Search</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                    </svg>
                    <input type="text" wire:model.live.debounce.300ms="search"
                           placeholder="Product, batch, reason, reference…"
                           class="w-full pl-9 pr-3 py-2 text-sm border border-slate-300 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-400">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Category</label>
                <select wire:model.live="reasonFilter"
                        class="w-full py-2 px-3 text-sm border border-slate-300 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-400">
                    <option value="">All Categories</option>
                    @foreach ($reasonOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status</label>
                <select wire:model.live="statusFilter"
                        class="w-full py-2 px-3 text-sm border border-slate-300 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-400">
                    <option value="">All Statuses</option>
                    @foreach ($statusOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Date From</label>
                    <input type="date" wire:model.live="dateFrom"
                           class="w-full py-2 px-3 text-sm border border-slate-300 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-500/30">
                </div>
                <button type="button" wire:click="resetFilters"
                        class="mb-0 inline-flex items-center justify-center h-9 w-9 rounded-xl border border-slate-300 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-700 transition shrink-0"
                        title="Reset filters">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- ══ ADJUSTMENTS TABLE ═══════════════════════════════════════════════════ --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm text-left">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3">Date &amp; User</th>
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3">Batch · Expiry · Supplier</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3 text-right">Before</th>
                        <th class="px-5 py-3 text-right">Change</th>
                        <th class="px-5 py-3">Recount</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($adjustments as $adj)
                        @php
                            $isAdd = $adj->quantity > 0;
                            $subLabel = $adj->subReasonLabel();
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">

                            {{-- Date & User --}}
                            <td class="px-5 py-4 text-xs text-slate-500 whitespace-nowrap">
                                <span class="font-semibold text-slate-700">{{ $adj->created_at->format('Y-m-d') }}</span>
                                <span class="block text-slate-400">{{ $adj->created_at->format('H:i') }} · {{ $adj->requester?->name ?? 'Staff' }}</span>
                                @if ($adj->reference_number)
                                    <span class="font-mono text-[10px] text-slate-400">Ref: {{ $adj->reference_number }}</span>
                                @endif
                            </td>

                            {{-- Product --}}
                            <td class="px-5 py-4">
                                <span class="font-semibold text-slate-900">{{ $adj->batch->product->brand }}</span>
                                <span class="block text-xs text-slate-500">{{ $adj->batch->product->generic_name }}</span>
                                @if ($adj->batch->product->classification === 'controlled')
                                    <span class="inline-flex mt-0.5 rounded-full bg-purple-50 border border-purple-200 px-1.5 py-0.5 text-[10px] font-bold text-purple-700">Controlled</span>
                                @endif
                            </td>

                            {{-- Batch --}}
                            <td class="px-5 py-4 text-xs whitespace-nowrap">
                                <span class="font-mono font-semibold text-slate-700">{{ $adj->batch->batch_no }}</span>
                                <span class="block text-slate-400">Exp: {{ $adj->batch->expiry_date?->format('Y-m-d') }}</span>
                                @if ($adj->batch->supplier_name)
                                    <span class="block text-slate-400">{{ $adj->batch->supplier_name }}</span>
                                @endif
                            </td>

                            {{-- Category --}}
                            <td class="px-5 py-4 text-xs">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 font-semibold
                                    {{ $isAdd
                                        ? 'bg-teal-50 text-teal-800 border border-teal-200'
                                        : 'bg-rose-50 text-rose-800 border border-rose-200' }}">
                                    {{ $subLabel }}
                                </span>
                                <p class="mt-1 text-slate-500 max-w-[180px] truncate" title="{{ $adj->written_reason }}">
                                    {{ $adj->written_reason }}
                                </p>
                                @if ($adj->photo_path)
                                    <span class="inline-flex items-center gap-1 mt-0.5 text-[10px] text-slate-400">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        Photo attached
                                    </span>
                                @endif
                            </td>

                            {{-- Before (approximate from quantity + current stock — ledger gives real balance) --}}
                            <td class="px-5 py-4 text-right font-mono text-xs text-slate-500 whitespace-nowrap">
                                —
                            </td>

                            {{-- Change --}}
                            <td class="px-5 py-4 text-right font-mono font-bold text-sm whitespace-nowrap
                                {{ $isAdd ? 'text-teal-700' : 'text-rose-700' }}">
                                {{ $isAdd ? '+' : '' }}{{ $adj->quantity }}
                            </td>

                            {{-- Recount --}}
                            <td class="px-5 py-4 text-xs whitespace-nowrap">
                                @if ($adj->recount_done)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold">
                                        ✓ {{ __('catalogue.recount_done_badge') }}
                                    </span>
                                    <span class="block text-[10px] text-slate-400 mt-0.5">by {{ $adj->recounter?->name ?? 'Staff' }}</span>
                                @elseif ($adj->requiresRecount())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 text-amber-900 border border-amber-200 px-2 py-0.5 text-[10px] font-bold">
                                        ⚠ {{ __('catalogue.recount_needed_badge') }}
                                    </span>
                                @else
                                    <span class="text-[10px] text-slate-400">{{ __('catalogue.recount_not_required') }}</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4 text-xs whitespace-nowrap">
                                @if ($adj->isPending())
                                    <span class="inline-flex rounded-full bg-amber-100 border border-amber-200 text-amber-800 px-2.5 py-0.5 text-[10px] font-bold">
                                        Pending
                                    </span>
                                @elseif ($adj->isApproved())
                                    <span class="inline-flex rounded-full bg-emerald-100 border border-emerald-200 text-emerald-800 px-2.5 py-0.5 text-[10px] font-bold">
                                        Approved
                                    </span>
                                @elseif ($adj->isRejected())
                                    <span class="inline-flex rounded-full bg-rose-100 border border-rose-200 text-rose-800 px-2.5 py-0.5 text-[10px] font-bold">
                                        Rejected
                                    </span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 border border-slate-200 text-slate-700 px-2.5 py-0.5 text-[10px] font-bold">
                                        Expired
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-5 py-4 text-right text-xs whitespace-nowrap space-x-2">
                                @if ($adj->isPending() && ! $adj->recount_done && $adj->requiresRecount())
                                    <button type="button" wire:click="openRecountModal({{ $adj->id }})"
                                            class="inline-flex items-center gap-1 rounded-lg bg-amber-600 hover:bg-amber-700 text-white px-2.5 py-1 text-xs font-semibold transition">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                                        Record Recount
                                    </button>
                                @endif
                                @if ($adj->approval_request_id)
                                    <a href="{{ route('approvals.show', $adj->approval_request_id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100 px-2.5 py-1 text-xs font-semibold transition">
                                        Approval →
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <p class="text-sm font-semibold text-slate-700">{{ __('catalogue.no_adjustments_found') }}</p>
                                <p class="text-xs text-slate-500 mt-1">Use the button above to submit a new stock adjustment request.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($adjustments->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $adjustments->links() }}
            </div>
        @endif
    </div>

    {{-- ══ RECOUNT MODAL ════════════════════════════════════════════════════ --}}
    @if ($showRecountModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4 border border-slate-200">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100">
                        <svg class="h-5 w-5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('catalogue.record_recount_title') }}</h3>
                        <p class="text-xs text-slate-500">{{ __('catalogue.record_recount_desc') }}</p>
                    </div>
                </div>

                @if ($errorMessage)
                    <p class="text-xs text-rose-700 font-medium bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">{{ $errorMessage }}</p>
                @endif

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('catalogue.recount_notes_label') }}</label>
                    <textarea wire:model="recountNotes" rows="3"
                              placeholder="State recount observations, independent counter details, or verification notes…"
                              class="w-full px-3 py-2 text-sm border border-slate-300 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-amber-500/30"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeRecountModal"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        {{ __('common.cancel') }}
                    </button>
                    <button type="button" wire:click="submitRecount"
                            wire:loading.attr="disabled"
                            class="rounded-xl bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 text-sm font-bold transition disabled:opacity-50">
                        {{ __('common.confirm') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
