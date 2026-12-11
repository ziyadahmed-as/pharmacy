<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('nav.stock_receipts') }}</h1>
            <p class="mt-1 text-sm text-slate-500">Review, open, and verify all stock addition receipts stored in the database.</p>
        </div>
        @if ($canReceive)
            <a href="{{ route('inventory.receive') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('nav.receive_stock') }}
            </a>
        @endif
    </div>

    {{-- Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Stock Receipts</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-slate-900">{{ number_format($summary['total']) }}</div>
            <div class="mt-1 text-xs text-slate-400">Stored in database</div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-800">Pending Confirmation</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-amber-900">{{ number_format($summary['pending']) }}</div>
            <div class="mt-1 text-xs text-amber-700">Awaiting manager/owner check</div>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Posted / Confirmed</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-emerald-900">{{ number_format($summary['posted']) }}</div>
            <div class="mt-1 text-xs text-emerald-700">Added to inventory</div>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-rose-800">Rejected</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-rose-900">{{ number_format($summary['rejected']) }}</div>
            <div class="mt-1 text-xs text-rose-700">Not posted to stock</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('common.search') }}</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Reference, supplier, delivery note..." class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('common.status') }}</label>
                <select wire:model.live="status" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none">
                    <option value="">{{ __('common.all') }}</option>
                    <option value="pending_confirmation">Pending Confirmation</option>
                    <option value="posted">Posted</option>
                    <option value="rejected">Rejected</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('reports.from_date') }}</label>
                <input type="date" wire:model.live="fromDate" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('reports.to_date') }}</label>
                <input type="date" wire:model.live="toDate" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none">
            </div>
        </div>
        @if ($hasActiveFilters)
            <div class="flex justify-end pt-1">
                <button type="button" wire:click="resetFilters" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                    {{ __('common.clear_filter') }} &times;
                </button>
            </div>
        @endif
    </div>

    {{-- Stock Receipts Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Reference</th>
                        <th class="px-4 py-3 text-left">{{ __('catalogue.receipt_date') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('catalogue.supplier_name') }}</th>
                        <th class="px-4 py-3 text-left">Delivery Note</th>
                        <th class="px-4 py-3 text-right">Items / Units</th>
                        <th class="px-4 py-3 text-left">Submitted By</th>
                        <th class="px-4 py-3 text-left">Checked By</th>
                        @if ($canViewCost)
                            <th class="px-4 py-3 text-right">{{ __('catalogue.total_cost') }}</th>
                        @endif
                        <th class="px-4 py-3 text-left">{{ __('common.status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($receipts as $rec)
                        @php
                            $totalUnits = $rec->lines->sum('quantity');
                            $totalCostSantim = $canViewCost
                                ? $rec->lines->sum(fn ($l) => (int) ($l->quantity * ($l->unit_cost ?? 0)))
                                : 0;
                        @endphp
                        <tr wire:key="rec-row-{{ $rec->id }}" class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                <a href="{{ route('inventory.receipts.show', $rec) }}" class="text-teal-700 hover:underline">
                                    {{ $rec->reference }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-600 whitespace-nowrap">
                                {{ $rec->receipt_date?->format('Y-m-d') ?? $rec->created_at?->format('Y-m-d') }}
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-800">
                                {{ $rec->supplier_name ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-500">
                                {{ $rec->delivery_note_no ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-right text-xs font-mono text-slate-700 whitespace-nowrap">
                                {{ $rec->lines->count() }} / {{ number_format($totalUnits) }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $rec->creator?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if ($rec->confirmer)
                                    <div>{{ $rec->confirmer->name }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">{{ $rec->confirmed_at?->format('Y-m-d H:i') }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            @if ($canViewCost)
                                <td class="px-4 py-3 text-right font-mono font-semibold text-slate-800 whitespace-nowrap">
                                    {{ $totalCostSantim > 0 ? number_format($totalCostSantim / 100, 2) . ' ETB' : '—' }}
                                </td>
                            @endif
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span @class([
                                    'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold ring-1',
                                    'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $rec->status === 'posted',
                                    'bg-amber-50 text-amber-800 ring-amber-600/20' => $rec->status === 'pending_confirmation',
                                    'bg-rose-50 text-rose-700 ring-rose-600/20' => $rec->status === 'rejected',
                                    'bg-slate-100 text-slate-700 ring-slate-500/20' => ! in_array($rec->status, ['posted', 'pending_confirmation', 'rejected'], true),
                                ])>
                                    {{ str($rec->status)->replace('_', ' ')->title() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-xs">
                                <a href="{{ route('inventory.receipts.show', $rec) }}" class="rounded-lg bg-teal-50 px-2.5 py-1 font-semibold text-teal-700 hover:bg-teal-100 transition">
                                    Open &amp; Check
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canViewCost ? 10 : 9 }}" class="px-6 py-12 text-center text-sm text-slate-400">
                                No stock receipts found matching the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($receipts->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $receipts->links() }}
            </div>
        @endif
    </div>
</div>
