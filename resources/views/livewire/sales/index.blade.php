<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('nav.sales_receipts') }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $isManagerOrOwner ? 'Audit, open, and verify all POS sales receipts stored in the database.' : 'Review your completed POS sales receipts.' }}
            </p>
        </div>
        @if (auth()->user()?->hasPermission('shifts.open'))
            <a href="{{ route('pos.sale') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('nav.pos') }}
            </a>
        @endif
    </div>

    {{-- Summary Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Receipts</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-slate-900">{{ number_format($summary['count']) }}</div>
            <div class="mt-1 text-xs text-slate-400">Stored in database</div>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-800">Completed Sales Total</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-emerald-900">
                {{ number_format($summary['completed_total'] / 100, 2) }} <span class="text-xs font-sans font-semibold text-emerald-700">ETB</span>
            </div>
            <div class="mt-1 text-xs text-emerald-700">Net of voided sales</div>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-rose-800">Voided Receipts</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-rose-900">{{ number_format($summary['voided_count']) }}</div>
            <div class="mt-1 text-xs text-rose-700">Cancelled transactions</div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-800">Reprint Copies</div>
            <div class="mt-1.5 text-2xl font-bold font-mono text-amber-900">{{ number_format($summary['reprints_count']) }}</div>
            <div class="mt-1 text-xs text-amber-700">Duplicate prints logged</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="{{ $isManagerOrOwner ? '' : 'lg:col-span-2' }}">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('common.search') }}</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Receipt #, customer, cashier..." class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('common.status') }}</label>
                <select wire:model.live="status" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none">
                    <option value="">{{ __('common.all') }}</option>
                    <option value="completed">Completed</option>
                    <option value="voided">Voided</option>
                </select>
            </div>
            @if ($isManagerOrOwner)
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Cashier</label>
                    <select wire:model.live="userId" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach ($cashiers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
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

    {{-- Sales Receipts Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">{{ __('dashboard.col_receipt') }}</th>
                        <th class="px-4 py-3 text-left">Date &amp; Time</th>
                        @if ($isManagerOrOwner)
                            <th class="px-4 py-3 text-left">{{ __('dashboard.col_staff') }}</th>
                        @endif
                        <th class="px-4 py-3 text-left">Till</th>
                        <th class="px-4 py-3 text-left">{{ __('dashboard.col_customer') }}</th>
                        <th class="px-4 py-3 text-right">Items</th>
                        <th class="px-4 py-3 text-left">Payment</th>
                        <th class="px-4 py-3 text-right">{{ __('dashboard.col_total') }}</th>
                        <th class="px-4 py-3 text-left">{{ __('common.status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($sales as $sale)
                        <tr wire:key="sale-row-{{ $sale->id }}" class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="text-teal-700 hover:underline">
                                    {{ $sale->receipt_no }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-600 whitespace-nowrap">
                                {{ $sale->completed_at ? local_time($sale->completed_at, 'Y-m-d H:i') : '—' }}
                            </td>
                            @if ($isManagerOrOwner)
                                <td class="px-4 py-3 text-xs font-medium text-slate-700">
                                    {{ $sale->user?->name ?? '—' }}
                                </td>
                            @endif
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $sale->shift?->till?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">
                                {{ $sale->customer?->name ?? 'Walk-in Customer' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs text-slate-600">
                                {{ $sale->lines_count }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ $sale->payments->pluck('method')->unique()->map(fn ($m) => ucwords(str_replace('_', ' ', (string) $m)))->implode(', ') ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                                {{ number_format($sale->total / 100, 2) }} ETB
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $sale->status === 'voided' ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' }}">
                                    {{ ucfirst($sale->status) }}
                                </span>
                                @if ($sale->reprint_count > 0)
                                    <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700">
                                        {{ $sale->reprint_count }}x copy
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-xs">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="rounded-lg bg-teal-50 px-2.5 py-1 font-semibold text-teal-700 hover:bg-teal-100 transition">
                                        Open Receipt
                                    </a>
                                    <a href="{{ route('sales.receipt.pdf', $sale) }}" class="rounded-lg border border-teal-200 bg-white px-2.5 py-1 font-semibold text-teal-700 hover:bg-teal-50 transition">
                                        PDF
                                    </a>
                                    <a href="{{ route('sales.show', $sale) }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        {{ __('common.details') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isManagerOrOwner ? 10 : 9 }}" class="px-6 py-12 text-center text-sm text-slate-400">
                                No sales receipts found matching the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Pagination footer --}}
        <div class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/50 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            {{-- Left: row info + per-page selector --}}
            <div class="flex items-center gap-3 text-xs text-slate-500">
                <span>
                    @if ($sales->total() > 0)
                        Showing {{ $sales->firstItem() }}–{{ $sales->lastItem() }} of {{ number_format($sales->total()) }} receipts
                    @else
                        No receipts found
                    @endif
                </span>
                <span class="text-slate-300">|</span>
                <label class="flex items-center gap-1.5 font-medium text-slate-600">
                    Rows per page:
                    <select wire:model.live="perPage"
                            class="rounded-md border border-slate-300 bg-white py-0.5 pl-2 pr-6 text-xs font-semibold text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </label>
            </div>
            {{-- Right: page links --}}
            @if ($sales->hasPages())
                <div>
                    {{ $sales->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
