@php
    $fmtEtb = fn (int|float $santim): string => number_format($santim / 100, 2).' ETB';
    $methodLabel = fn (string $method): string => match ($method) {
        'cash_repayment' => __('shifts.variance_method_cash_repayment'),
        'payroll_deduction' => __('shifts.variance_method_payroll_deduction'),
        'surplus_deposit' => __('shifts.variance_method_surplus_deposit'),
        'receipt_correction' => __('shifts.variance_method_receipt_correction'),
        default => __('shifts.variance_method_management_adjustment'),
    };
@endphp

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('shifts.variances_title') }}</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ __('shifts.variances_subtitle') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('shifts.open') }}" class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                {{ __('nav.open_shift') }}
            </a>
            <a href="{{ route('closing.day') }}" class="rounded-xl bg-teal-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-teal-700 transition">
                {{ __('dashboard.action_daily_closing') }}
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if (! $hasTable)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-900">
            Database table <code>staff_shift_variances</code> is not yet migrated. Please run <code>php artisan migrate</code>.
        </div>
    @else
        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs border-l-4 border-l-rose-600">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Outstanding Shortages</div>
                <div class="mt-1.5 text-lg font-bold font-mono text-rose-700 tabular-nums">{{ $fmtEtb($kpis['shortage']) }}</div>
                <div class="mt-1 text-[11px] text-slate-500">{{ number_format($kpis['shortage_cnt']) }} unsettled shortage(s)</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs border-l-4 border-l-amber-500">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Outstanding Surpluses</div>
                <div class="mt-1.5 text-lg font-bold font-mono text-amber-700 tabular-nums">{{ $fmtEtb($kpis['surplus']) }}</div>
                <div class="mt-1 text-[11px] text-slate-500">{{ number_format($kpis['surplus_cnt']) }} unsettled surplus(es)</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs border-l-4 border-l-slate-700">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Net Outstanding Balance</div>
                <div class="mt-1.5 text-lg font-bold font-mono {{ $kpis['net'] < 0 ? 'text-rose-700' : ($kpis['net'] > 0 ? 'text-amber-700' : 'text-emerald-700') }} tabular-nums">
                    {{ $kpis['net'] > 0 ? '+' : '' }}{{ $fmtEtb($kpis['net']) }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500">Shortages negative · surpluses positive</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs border-l-4 border-l-emerald-600">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Settled / Adjusted</div>
                <div class="mt-1.5 text-lg font-bold font-mono text-emerald-700 tabular-nums">{{ $fmtEtb($kpis['settled_amt']) }}</div>
                <div class="mt-1 text-[11px] text-slate-500">{{ number_format($kpis['settled_cnt']) }} resolved shift(s)</div>
            </div>
        </div>

        {{-- Per-Staff Complete Accountability Summary (Owner / PM) --}}
        @if ($canManage && $staffAccounts->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Staff Accountability &amp; Variance History</h2>
                        <p class="text-xs text-slate-500">Every staff member with closed-shift variances; open a staff member's full history or filter the ledger below</p>
                    </div>
                    @if ($staffUserId !== '')
                        <button type="button" wire:click="$set('staffUserId', '')" class="text-xs font-semibold text-teal-700 hover:underline">
                            Show All Staff
                        </button>
                    @endif
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($staffAccounts as $sa)
                        @php
                            $net = (int) $sa->surplus_santim - (int) $sa->shortage_santim;
                            $isSelected = (string) $staffUserId === (string) $sa->id;
                        @endphp
                        <div class="rounded-xl border p-3.5 transition {{ $isSelected ? 'border-teal-600 bg-teal-50/50 ring-1 ring-teal-500' : 'border-slate-200 bg-slate-50/50' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-semibold text-sm text-slate-900 truncate">{{ $sa->name }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">{{ '@'.$sa->username }} · {{ $sa->total_shifts }} shift(s)</div>
                                </div>
                                @if ((int) $sa->open_cases > 0)
                                    <span class="shrink-0 rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-800">
                                        {{ $sa->open_cases }} open
                                    </span>
                                @else
                                    <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">
                                        Clear
                                    </span>
                                @endif
                            </div>
                            <div class="mt-2 flex items-center justify-between text-[11px] font-mono tabular-nums">
                                <span class="text-rose-700">Open Short: {{ $fmtEtb((int) $sa->shortage_santim) }}</span>
                                <span class="text-amber-700">Open Surp: {{ $fmtEtb((int) $sa->surplus_santim) }}</span>
                            </div>
                            <div class="mt-2 pt-2 border-t border-slate-200/70 flex items-center justify-between text-[11px]">
                                <span class="font-mono font-bold {{ $net < 0 ? 'text-rose-700' : ($net > 0 ? 'text-amber-700' : 'text-emerald-700') }}">
                                    Net: {{ $net > 0 ? '+' : '' }}{{ $fmtEtb($net) }}
                                </span>
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="filterStaff({{ $sa->id }})" class="font-semibold text-slate-600 hover:text-teal-700">
                                        {{ $isSelected ? 'Unfilter' : 'Filter' }}
                                    </button>
                                    <button type="button" wire:click="openStaffHistoryModal({{ $sa->id }})" class="font-semibold text-indigo-600 hover:underline">
                                        Full History &rarr;
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Filters & Complete Historical Ledger Table --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5">
                    @if ($canManage)
                        <select wire:model.live="staffUserId" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-800">
                            <option value="">All Staff Members</option>
                            @foreach ($staffAccounts as $sa)
                                <option value="{{ $sa->id }}">{{ $sa->name }} ({{ '@'.$sa->username }})</option>
                            @endforeach
                        </select>
                    @endif

                    <input type="text"
                           wire:model.live.debounce.300ms="shiftFilter"
                           placeholder="Shift # (e.g. 12)"
                           class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-900">

                    <select wire:model.live="statusFilter" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-800">
                        <option value="">All Statuses (Complete History)</option>
                        <option value="outstanding">Outstanding Only (Open &amp; Partial)</option>
                        <option value="open">Outstanding (Unsettled)</option>
                        <option value="partially_settled">Partially Settled</option>
                        <option value="settled">Fully Settled</option>
                        <option value="adjusted">Adjusted (Authorized)</option>
                    </select>

                    <select wire:model.live="typeFilter" class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-800">
                        <option value="">All Types</option>
                        <option value="shortage">Shortage</option>
                        <option value="surplus">Surplus</option>
                    </select>

                    <input type="date" wire:model.live="dateFrom" title="Closed from date" class="rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-800">
                    <input type="date" wire:model.live="dateTo" title="Closed to date" class="rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-800">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Search staff name, username, shift #, or closing reason..."
                           class="w-full sm:w-80 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs text-slate-900 focus:border-teal-600 focus:bg-white">

                    @if ($search !== '' || $statusFilter !== '' || $typeFilter !== '' || $staffUserId !== '' || $shiftFilter !== '' || $dateFrom !== '' || $dateTo !== '')
                        <button type="button" wire:click="resetFilters" class="text-xs font-semibold text-rose-600 hover:underline">
                            Clear All Filters
                        </button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] font-semibold">
                        <tr>
                            <th class="px-4 py-3">Shift &amp; Closed At</th>
                            <th class="px-3 py-3">Responsible Staff</th>
                            <th class="px-3 py-3 text-right">Expected Cash</th>
                            <th class="px-3 py-3 text-right">Counted Cash</th>
                            <th class="px-3 py-3">Type</th>
                            <th class="px-3 py-3 text-right">Variance</th>
                            <th class="px-3 py-3 text-right">Settled</th>
                            <th class="px-3 py-3 text-right">Remaining</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($variances as $var)
                            <tr wire:key="var-row-{{ $var->id }}" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <a href="{{ route('shifts.summary', $var->shift_id) }}" class="font-mono font-bold text-teal-700 hover:underline">
                                        Shift #{{ $var->shift_id }}
                                    </a>
                                    <span class="text-[11px] text-slate-400">· {{ $var->shift?->till?->name ?? '—' }}</span>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $var->closed_at?->format('Y-m-d H:i') }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <button type="button" wire:click="openStaffHistoryModal({{ $var->user_id }})" class="text-left group">
                                        <div class="font-semibold text-slate-900 group-hover:text-teal-700">{{ $var->user?->name ?? '—' }}</div>
                                        <div class="text-[11px] font-mono text-slate-400">{{ '@'.($var->user?->username ?? '—') }} · #{{ $var->user_id }}</div>
                                    </button>
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-slate-700 tabular-nums">
                                    {{ $var->expectedCashEtb() }} ETB
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-slate-700 tabular-nums">
                                    {{ $var->countedCashEtb() }} ETB
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $var->isShortage() ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $var->variance_type }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-slate-900 tabular-nums">
                                    {{ $var->signed_variance > 0 ? '+' : '-' }}{{ $var->originalEtb() }} ETB
                                </td>
                                <td class="px-3 py-3 text-right font-mono text-emerald-700 tabular-nums">
                                    {{ $var->settledEtb() }} ETB
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-bold tabular-nums {{ $var->remaining_amount > 0 ? ($var->isShortage() ? 'text-rose-700' : 'text-amber-700') : 'text-slate-400' }}">
                                    {{ $var->remainingEtb() }} ETB
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span @class([
                                        'inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold',
                                        'bg-rose-100 text-rose-800' => $var->status === 'open',
                                        'bg-amber-100 text-amber-800' => $var->status === 'partially_settled',
                                        'bg-emerald-100 text-emerald-800' => $var->status === 'settled',
                                        'bg-indigo-100 text-indigo-800' => $var->status === 'adjusted',
                                    ])>
                                        {{ $var->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" wire:click="openHistoryModal({{ $var->id }})" class="text-indigo-600 hover:underline font-semibold">
                                            Audit ({{ $var->settlements_count }})
                                        </button>
                                        @if ($canManage && $var->isOutstanding())
                                            <button type="button"
                                                    wire:click="openSettleModal({{ $var->id }})"
                                                    class="rounded-lg bg-teal-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-teal-700 transition">
                                                Settle
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-10 text-center text-slate-400">
                                    No shift cash variances match the selected filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($variances->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $variances->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Settle / Adjust Variance Modal --}}
    @if ($settleVariance)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Settle Shift #{{ $settleVariance->shift_id }} Variance</h3>
                        <p class="text-xs text-slate-500">
                            Staff: <strong>{{ $settleVariance->user?->name }}</strong> ({{ '@'.$settleVariance->user?->username }}) ·
                            Remaining: <strong class="font-mono text-rose-700">{{ $settleVariance->remainingEtb() }} ETB</strong>
                        </p>
                    </div>
                    <button type="button" wire:click="closeSettleModal" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <div class="p-6 space-y-4 text-xs">
                    @if ($modalError)
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-rose-800 font-semibold">
                            {{ $modalError }}
                        </div>
                    @endif

                    <div class="grid grid-cols-3 gap-2 rounded-xl bg-slate-50 border border-slate-200 p-3 font-mono">
                        <div><span class="text-slate-400 block font-sans">Original</span><strong>{{ $settleVariance->originalEtb() }} ETB</strong></div>
                        <div><span class="text-slate-400 block font-sans">Settled</span><strong class="text-emerald-700">{{ $settleVariance->settledEtb() }} ETB</strong></div>
                        <div><span class="text-slate-400 block font-sans">Remaining</span><strong class="text-rose-700">{{ $settleVariance->remainingEtb() }} ETB</strong></div>
                    </div>

                    <div>
                        <label class="form-label">Settlement Amount (ETB) *</label>
                        <input type="number" step="0.01" min="0.01" wire:model="settlementAmount" class="form-input font-mono">
                        @error('settlementAmount') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Resolution / Settlement Method *</label>
                        <select wire:model="settlementMethod" class="form-select">
                            @foreach (\App\Models\StaffShiftVarianceSettlement::methodsForType($settleVariance->variance_type) as $m)
                                <option value="{{ $m }}">{{ $methodLabel($m) }}</option>
                            @endforeach
                        </select>
                        @error('settlementMethod') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Reference # (Receipt / Payroll Ref)</label>
                        <input type="text" wire:model="referenceNo" placeholder="Optional external receipt or payroll reference" class="form-input">
                        @error('referenceNo') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="form-label">Settlement / Authorization Notes *</label>
                        <textarea wire:model="settlementNotes" rows="3" placeholder="Explain how the variance was resolved or authorized..." class="form-textarea"></textarea>
                        @error('settlementNotes') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-2">
                    <button type="button" wire:click="closeSettleModal" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700">
                        Cancel
                    </button>
                    <button type="button" wire:click="submitSettlement" wire:loading.attr="disabled" class="rounded-xl bg-teal-600 px-4 py-2 text-xs font-bold text-white hover:bg-teal-700 disabled:opacity-50">
                        Confirm Settlement
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Single Shift Variance Audit Trail Modal --}}
    @if ($historyVariance)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden max-h-[85vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Shift #{{ $historyVariance->shift_id }} Variance Audit Trail</h3>
                        <p class="text-xs text-slate-500">
                            Staff: <strong>{{ $historyVariance->user?->name }}</strong> ({{ '@'.$historyVariance->user?->username }}) ·
                            Closed: {{ $historyVariance->closed_at?->format('Y-m-d H:i') }} by {{ $historyVariance->recordedBy?->name }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeHistoryModal" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <div class="p-6 overflow-y-auto space-y-4 text-xs">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-1.5">
                        <div class="grid grid-cols-3 gap-2 font-mono">
                            <div><span class="text-slate-400 font-sans block">Expected Cash</span><strong>{{ $historyVariance->expectedCashEtb() }} ETB</strong></div>
                            <div><span class="text-slate-400 font-sans block">Actual Counted Cash</span><strong>{{ $historyVariance->countedCashEtb() }} ETB</strong></div>
                            <div><span class="text-slate-400 font-sans block">Original {{ ucfirst($historyVariance->variance_type) }}</span><strong>{{ $historyVariance->signed_variance > 0 ? '+' : '-' }}{{ $historyVariance->originalEtb() }} ETB</strong></div>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-slate-200">
                            <span class="text-slate-600 font-semibold">Status: {{ $historyVariance->statusLabel() }}</span>
                            <span class="font-mono font-bold text-rose-700">Remaining: {{ $historyVariance->remainingEtb() }} ETB</span>
                        </div>
                        <div class="text-slate-600"><strong>Closing Reason:</strong> {{ $historyVariance->reason }}</div>
                    </div>

                    <div>
                        <h4 class="font-bold uppercase tracking-wider text-slate-500 mb-2">Settlement &amp; Authorization Entries</h4>
                        @if ($historyVariance->settlements->isNotEmpty())
                            <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                                @foreach ($historyVariance->settlements as $st)
                                    <div class="p-3 bg-white space-y-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-semibold text-slate-900">{{ $methodLabel($st->settlement_method) }}</span>
                                            <span class="font-mono font-bold text-emerald-700">{{ number_format($st->amount / 100, 2) }} ETB</span>
                                        </div>
                                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                                            <span>Authorized by: <strong>{{ $st->settledBy?->name }}</strong> · {{ $st->settled_at?->format('Y-m-d H:i') }}</span>
                                            <span class="font-mono">Bal: {{ number_format($st->balance_before / 100, 2) }} &rarr; {{ number_format($st->balance_after / 100, 2) }} ETB</span>
                                        </div>
                                        <div class="flex flex-wrap gap-3 text-[11px] font-mono text-slate-500">
                                            <span>Audit Ref: <strong>{{ $st->audit_reference ?? ('VAR-SET-'.$st->id) }}</strong></span>
                                            @if ($st->reference_no)
                                                <span>Ext Ref: {{ $st->reference_no }}</span>
                                            @endif
                                        </div>
                                        <div class="text-slate-600">{{ $st->notes }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-slate-400 italic">No settlements recorded yet. Full original balance remains outstanding.</p>
                        @endif
                    </div>
                </div>

                <div class="px-6 py-3 border-t border-slate-100 bg-slate-50 flex justify-end">
                    <button type="button" wire:click="closeHistoryModal" class="rounded-xl border border-slate-300 bg-white px-4 py-1.5 text-xs font-semibold text-slate-700">
                        {{ __('common.close') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Complete Per-Staff Accountability History Modal --}}
    @if ($inspectedStaff)
        @php
            $staffSummary = $inspectedStaff->outstandingVarianceSummary();
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
            <div class="w-full max-w-3xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden max-h-[88vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ $inspectedStaff->name }} — Complete Shift Variance History</h3>
                        <p class="text-xs text-slate-500 font-mono">Account: {{ '@'.$inspectedStaff->username }} (User #{{ $inspectedStaff->id }})</p>
                    </div>
                    <button type="button" wire:click="closeStaffHistoryModal" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <div class="p-6 overflow-y-auto space-y-5 text-xs">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 font-mono">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <span class="text-[11px] font-sans text-slate-500 block">Shifts w/ Variance</span>
                            <strong class="text-sm text-slate-900">{{ $inspectedStaffVariances->count() }}</strong>
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50/50 p-3">
                            <span class="text-[11px] font-sans text-rose-700 block">Open Shortages</span>
                            <strong class="text-sm text-rose-700">{{ $fmtEtb($staffSummary['shortage_santim']) }}</strong>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3">
                            <span class="text-[11px] font-sans text-amber-700 block">Open Surpluses</span>
                            <strong class="text-sm text-amber-700">{{ $fmtEtb($staffSummary['surplus_santim']) }}</strong>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                            <span class="text-[11px] font-sans text-slate-500 block">Net Open Balance</span>
                            <strong class="text-sm {{ $staffSummary['net_signed_santim'] < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ $staffSummary['net_signed_santim'] > 0 ? '+' : '' }}{{ $fmtEtb($staffSummary['net_signed_santim']) }}
                            </strong>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach ($inspectedStaffVariances as $sv)
                            <div class="rounded-xl border border-slate-200 p-4 space-y-2 bg-white">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <a href="{{ route('shifts.summary', $sv->shift_id) }}" class="font-mono font-bold text-teal-700 hover:underline">
                                            Shift #{{ $sv->shift_id }}
                                        </a>
                                        <span class="text-slate-400">· {{ $sv->shift?->till?->name ?? '—' }} · Closed {{ $sv->closed_at?->format('Y-m-d H:i') }}</span>
                                    </div>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold bg-slate-100 text-slate-800">
                                        {{ $sv->statusLabel() }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[11px] font-mono bg-slate-50 rounded-lg p-2.5">
                                    <div><span class="font-sans text-slate-400 block">Expected Cash</span>{{ $sv->expectedCashEtb() }}</div>
                                    <div><span class="font-sans text-slate-400 block">Counted Cash</span>{{ $sv->countedCashEtb() }}</div>
                                    <div><span class="font-sans text-slate-400 block">Variance</span><strong class="{{ $sv->isShortage() ? 'text-rose-700' : 'text-amber-700' }}">{{ $sv->signed_variance > 0 ? '+' : '-' }}{{ $sv->originalEtb() }}</strong></div>
                                    <div><span class="font-sans text-slate-400 block">Settled</span><span class="text-emerald-700">{{ $sv->settledEtb() }}</span></div>
                                    <div><span class="font-sans text-slate-400 block">Remaining</span><strong class="{{ $sv->remaining_amount > 0 ? 'text-rose-700' : 'text-slate-500' }}">{{ $sv->remainingEtb() }}</strong></div>
                                </div>
                                <div class="text-slate-600"><strong>Reason:</strong> {{ $sv->reason }}</div>
                                @if ($sv->settlements->isNotEmpty())
                                    <div class="pt-2 border-t border-slate-100 space-y-1">
                                        @foreach ($sv->settlements as $st)
                                            <div class="flex flex-wrap items-center justify-between text-[11px] text-slate-600">
                                                <span>
                                                    <span class="font-mono font-semibold text-slate-800">{{ $st->audit_reference ?? ('VAR-SET-'.$st->id) }}</span>
                                                    · {{ $methodLabel($st->settlement_method) }}
                                                    · Auth: <strong>{{ $st->settledBy?->name }}</strong>
                                                    ({{ $st->settled_at?->format('Y-m-d H:i') }})
                                                </span>
                                                <span class="font-mono font-bold text-emerald-700">{{ number_format($st->amount / 100, 2) }} ETB</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="px-6 py-3 border-t border-slate-100 bg-slate-50 flex justify-end">
                    <button type="button" wire:click="closeStaffHistoryModal" class="rounded-xl border border-slate-300 bg-white px-4 py-1.5 text-xs font-semibold text-slate-700">
                        {{ __('common.close') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
