<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('catalogue.stock_on_hand_title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('catalogue.stock_on_hand_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            @if ($canExport)
                <a href="{{ route('inventory.stock.export', ['format' => 'csv']) }}?{{ $exportQuery }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    {{ __('common.export_csv') }}
                </a>
                <a href="{{ route('inventory.stock.export', ['format' => 'pdf']) }}?{{ $exportQuery }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    {{ __('common.export_pdf') }}
                </a>
            @endif
            <a href="{{ route('inventory.ledger') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ __('catalogue.view_ledger') }}
            </a>
            @if ($canReceiveStock)
                <a href="{{ route('inventory.receive') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('nav.receive_stock') }}
                </a>
            @endif
        </div>
    </div>

    <!-- Stock Summary Strip -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 {{ $canViewCost ? 'lg:grid-cols-5' : 'lg:grid-cols-4' }}">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active SKUs</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 font-mono">{{ number_format($stockSummary['sku_count']) }}</div>
            <div class="mt-1 text-xs text-slate-400">Products in current view</div>
        </div>
        <div class="rounded-xl border border-teal-200 bg-teal-50/50 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-teal-800">{{ __('catalogue.sellable_stock') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-teal-900 font-mono">{{ number_format($stockSummary['sellable_units']) }}</div>
            <div class="mt-1 text-xs text-teal-700">Counter-ready units</div>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-800">Stock Alerts</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-900 font-mono">{{ number_format($stockSummary['low_or_out_count']) }}</div>
            <div class="mt-1 text-xs text-amber-700">{{ number_format($stockSummary['expiring_count']) }} expiring / expired</div>
        </div>
        <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-4 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wider text-rose-800">{{ __('catalogue.quarantine_stock') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-rose-900 font-mono">{{ number_format($stockSummary['quarantine_units']) }}</div>
            <div class="mt-1 text-xs text-rose-700">Isolated / non-sellable units</div>
        </div>
        @if ($canViewCost)
            <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 shadow-xs">
                <div class="text-xs font-semibold uppercase tracking-wider text-indigo-800">{{ __('catalogue.valuation') }}</div>
                <div class="mt-1.5 text-2xl font-bold text-indigo-950 font-mono">
                    {{ number_format(($stockSummary['total_valuation'] ?? 0) / 100, 2) }} <span class="text-xs font-sans font-semibold text-indigo-700">ETB</span>
                </div>
                <div class="mt-1 text-xs text-indigo-700">At batch buying price</div>
            </div>
        @endif
    </div>

    <!-- Filters & Search -->
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('common.search') }}</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('catalogue.search_stock_placeholder') }}" class="block w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('catalogue.filter_status') }}</label>
                <select wire:model.live="filter" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">{{ __('common.all') }}</option>
                    <option value="low_stock">{{ __('catalogue.filter_low_stock') }}</option>
                    <option value="near_expiry">{{ __('catalogue.filter_near_expiry') }}</option>
                    <option value="expired">{{ __('catalogue.filter_expired') }}</option>
                    <option value="quarantine">{{ __('catalogue.filter_quarantine') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('catalogue.category') }}</label>
                <select wire:model.live="category_id" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('locations.locations') }}</label>
                <select wire:model.live="location_id" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->code }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if ($hasActiveFilters)
            <div class="flex justify-end pt-1">
                <button type="button" wire:click="resetFilters" class="text-xs font-semibold text-teal-700 hover:text-teal-900 transition">
                    {{ __('common.clear_filter') }} &times;
                </button>
            </div>
        @endif
    </div>

    <!-- Products with Stocks Table -->
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-10 px-3 py-3.5"></th>
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('catalogue.product_name') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('catalogue.category') }} / {{ __('catalogue.barcode') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.sellable_stock') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.quarantine_stock') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('catalogue.nearest_expiry') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.reorder_level') }}</th>
                        @if ($canViewCost)
                            <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.valuation') }}</th>
                        @endif
                        <th scope="col" class="px-4 py-3.5 text-right">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($products as $p)
                        @php
                            $m = $productMetrics[$p->id] ?? [
                                'total_sellable' => 0,
                                'total_quarantine' => 0,
                                'total_valuation' => 0,
                                'has_near_expiry' => false,
                                'has_expired' => false,
                                'nearest_expiry' => null,
                                'active_batches' => 0,
                            ];
                            $isExpanded   = isset($expanded[$p->id]);
                            $isLow        = $p->reorder_level > 0 && $m['total_sellable'] <= $p->reorder_level;
                            $hasStock     = $m['total_sellable'] > 0;
                            $minExpiry    = $m['nearest_expiry'] ?? ($p->min_expiry ?? null);
                            $daysLeft     = $minExpiry ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($minExpiry)->startOfDay(), false) : null;
                            $expiryColour = \App\Services\NearestExpiryQuery::expiryColour($daysLeft);
                            $colourMap    = [
                                'green'  => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                'yellow' => 'bg-yellow-50 text-yellow-800 ring-1 ring-yellow-600/20',
                                'orange' => 'bg-orange-50 text-orange-800 ring-1 ring-orange-600/20',
                                'red'    => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                                'slate'  => 'bg-slate-100 text-slate-600',
                            ];
                            $expiryClass = $colourMap[$expiryColour] ?? $colourMap['slate'];
                            $unitLabel = $p->unit ?: 'units';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition {{ ! $hasStock ? 'bg-slate-50/40' : ($isLow ? 'bg-amber-50/40' : '') }}">
                            <td class="px-3 py-3.5 text-center">
                                @if ($p->batches->isNotEmpty())
                                    <button type="button" wire:click="toggleExpand({{ $p->id }})" class="p-1 rounded-md text-slate-400 hover:text-teal-700 hover:bg-slate-100 focus:outline-none transition" title="Toggle batch breakdown">
                                        <svg class="h-4 w-4 transform transition-transform {{ $isExpanded ? 'rotate-90 text-teal-700' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('catalogue.show', $p) }}" class="{{ $hasStock ? 'text-teal-700 hover:text-teal-900' : 'text-slate-600 hover:text-slate-900' }} transition font-bold">{{ $p->brand }}</a>
                                    @if (! $hasStock)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">{{ __('catalogue.out_of_stock') }}</span>
                                    @elseif ($isLow)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 ring-1 ring-amber-600/20">Low Stock</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">In Stock</span>
                                    @endif
                                    @if ($m['has_expired'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-rose-600/20" title="{{ __('catalogue.filter_expired') }}">Expired</span>
                                    @elseif ($m['has_near_expiry'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20" title="{{ __('catalogue.filter_near_expiry') }}">Near Expiry</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ collect([$p->generic_name, $p->dosage_form, $p->strength])->filter()->implode(' · ') }}
                                    @if ($p->batches->isNotEmpty())
                                        <span class="ml-1.5 text-slate-400">· {{ $p->batches->count() }} {{ $p->batches->count() === 1 ? 'batch' : 'batches' }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                    {{ $p->category?->name ?? 'Uncategorized' }}
                                </span>
                                <div class="mt-1 font-mono text-[11px] text-slate-400">
                                    {{ $p->barcode ?: ($p->sku ?: 'No barcode') }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <span class="font-mono text-sm font-bold {{ $hasStock ? 'text-slate-900' : 'text-slate-400' }}">
                                    {{ number_format($m['total_sellable']) }}
                                </span>
                                <span class="ml-1 text-xs text-slate-400">{{ $unitLabel }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                @if ($m['total_quarantine'] > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-rose-600/20 font-mono">
                                        {{ number_format($m['total_quarantine']) }}
                                    </span>
                                @else
                                    <span class="text-slate-300 font-mono text-xs">0</span>
                                @endif
                            </td>
                            {{-- Nearest expiry + days-left badge --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($minExpiry && $hasStock)
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-mono font-medium text-slate-700">{{ $minExpiry }}</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $expiryClass }}">
                                            {{ $daysLeft !== null ? $daysLeft . 'd' : '-' }}
                                        </span>
                                    </div>
                                @else
                                    <span class="text-slate-300 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right text-xs font-mono text-slate-600 whitespace-nowrap">
                                {{ $p->reorder_level ? number_format($p->reorder_level) . ' ' . $unitLabel : '—' }}
                            </td>
                            @if ($canViewCost)
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-slate-800 whitespace-nowrap">
                                    {{ $m['total_valuation'] !== null ? number_format($m['total_valuation'] / 100, 2) . ' ETB' : '—' }}
                                </td>
                            @endif
                            <td class="px-4 py-3.5 text-right whitespace-nowrap text-xs">
                                <div class="inline-flex items-center gap-2">
                                    @if ($p->batches->isNotEmpty())
                                        <button type="button" wire:click="toggleExpand({{ $p->id }})" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-semibold text-slate-600 hover:bg-slate-50 transition">
                                            {{ $isExpanded ? 'Hide' : 'Batches' }}
                                        </button>
                                    @endif
                                    <a href="{{ route('inventory.ledger', ['product_id' => $p->id]) }}" class="rounded-lg bg-teal-50 px-2.5 py-1 text-teal-700 hover:bg-teal-100 font-semibold transition">
                                        {{ __('catalogue.ledger') }}
                                    </a>
                                </div>
                            </td>
                        </tr>

                        <!-- Expanded Batches Sub-table -->
                        @if ($isExpanded)
                            <tr class="bg-slate-50/75">
                                <td colspan="{{ $canViewCost ? 9 : 8 }}" class="px-6 py-4">
                                    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs">
                                        <div class="px-4 py-2.5 bg-slate-100/70 border-b border-slate-200 text-xs font-semibold text-slate-600 flex items-center justify-between">
                                            <span>{{ __('catalogue.batches_for_product', ['brand' => $p->brand]) }}</span>
                                            <span class="text-slate-400 font-medium">{{ $p->batches->count() }} {{ __('catalogue.batches_count') }}</span>
                                        </div>
                                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                                            <thead class="bg-slate-50/75 text-slate-400 uppercase tracking-wider font-semibold">
                                                <tr>
                                                    <th class="px-4 py-2 text-left">{{ __('catalogue.batch_no') }}</th>
                                                    <th class="px-4 py-2 text-left">{{ __('catalogue.expiry_date') }}</th>
                                                    <th class="px-4 py-2 text-left">{{ __('catalogue.location') }}</th>
                                                    <th class="px-4 py-2 text-left">{{ __('common.status') }}</th>
                                                    <th class="px-4 py-2 text-left">{{ __('catalogue.batch_status') }}</th>
                                                    <th class="px-4 py-2 text-right">{{ __('catalogue.quantity') }}</th>
                                                    @if ($canViewCost)
                                                        <th class="px-4 py-2 text-right">{{ __('catalogue.unit_cost') }}</th>
                                                        <th class="px-4 py-2 text-right">{{ __('catalogue.valuation') }}</th>
                                                    @endif
                                                    <th class="px-4 py-2 text-center">{{ __('common.actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($p->batches as $batch)
                                                    @php
                                                        $today = now()->format('Y-m-d');
                                                        $nearExpiryWindows = setting('inventory.near_expiry_alert_days', [90, 60, 30]);
                                                        $nearThreshold = now()->addDays((int) max(is_array($nearExpiryWindows) ? $nearExpiryWindows : [90]))->format('Y-m-d');
                                                        $bExp = $batch->expiry_date?->format('Y-m-d');
                                                        $isExpired = $bExp && $bExp <= $today;
                                                        $isNear = $bExp && $bExp > $today && $bExp <= $nearThreshold;
                                                    @endphp
                                                    @forelse ($batch->stocks as $stock)
                                                        <tr class="hover:bg-slate-50/70 transition">
                                                            <td class="px-4 py-2 font-mono font-semibold text-slate-900">
                                                                {{ $batch->batch_no }}
                                                                @if ($batch->delivery_note_no)
                                                                    <div class="text-[10px] text-slate-400 font-normal">DN: {{ $batch->delivery_note_no }}</div>
                                                                @endif
                                                            </td>
                                                            <td class="px-4 py-2 whitespace-nowrap">
                                                                <span class="font-medium text-slate-700">{{ $bExp ?? '-' }}</span>
                                                                @if ($isExpired)
                                                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">Expired</span>
                                                                @elseif ($isNear)
                                                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700">Near Expiry</span>
                                                                @endif
                                                            </td>
                                                            <td class="px-4 py-2 text-slate-700 font-medium">{{ $stock->location?->name ?? ($stock->location?->code ?? '-') }}</td>
                                                            {{-- BatchStock status (sellable / quarantine) --}}
                                                            <td class="px-4 py-2">
                                                                @if ($stock->status === 'sellable')
                                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">Sellable</span>
                                                                @else
                                                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800">Quarantine</span>
                                                                @endif
                                                            </td>
                                                            {{-- Batch lifecycle status (SELLABLE / QUARANTINED / RECALLED / DEPLETED) --}}
                                                            <td class="px-4 py-2">
                                                                @php $bs = $batch->status ?? 'SELLABLE'; @endphp
                                                                <span @class([
                                                                    'inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold',
                                                                    'bg-emerald-50 text-emerald-800'  => $bs === 'SELLABLE',
                                                                    'bg-amber-100 text-amber-800'     => $bs === 'QUARANTINED',
                                                                    'bg-rose-100 text-rose-800'       => $bs === 'RECALLED',
                                                                    'bg-slate-100 text-slate-500'     => $bs === 'DEPLETED',
                                                                ])>{{ $bs }}</span>
                                                            </td>
                                                            <td class="px-4 py-2 text-right font-bold text-slate-900">
                                                                {{ number_format($stock->quantity) }}
                                                            </td>
                                                            @if ($canViewCost)
                                                                <td class="px-4 py-2 text-right font-mono text-slate-600">
                                                                    @if ($editingBatchId === $batch->id)
                                                                        <div class="inline-flex items-center gap-1">
                                                                            <input type="number" step="0.01" min="0" wire:model="editingUnitCost" class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs text-right">
                                                                            <button type="button" wire:click="saveBatchCost" class="rounded-md bg-teal-600 px-2 py-1 text-[11px] font-semibold text-white hover:bg-teal-700">{{ __('common.save') }}</button>
                                                                            <button type="button" wire:click="cancelEditCost" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-50">{{ __('common.cancel') }}</button>
                                                                        </div>
                                                                    @else
                                                                        {{ $batch->unit_cost !== null ? number_format($batch->unit_cost / 100, 2) . ' ETB' : '-' }}
                                                                    @endif
                                                                </td>
                                                                <td class="px-4 py-2 text-right font-mono font-semibold text-slate-900">
                                                                    {{ $batch->unit_cost !== null ? number_format(($stock->quantity * $batch->unit_cost) / 100, 2) . ' ETB' : '-' }}
                                                                </td>
                                                            @endif
                                                            <td class="px-4 py-2 text-center space-x-2 whitespace-nowrap">
                                                                @if ($canViewCost && $editingBatchId !== $batch->id)
                                                                    <button type="button" wire:click="startEditCost({{ $batch->id }}, {{ $batch->unit_cost ?? 'null' }})" class="text-sky-700 hover:text-sky-900 font-semibold transition">
                                                                        {{ __('common.edit') }}
                                                                    </button>
                                                                @endif
                                                                <a href="{{ route('inventory.ledger', ['batch_id' => $batch->id]) }}" class="text-teal-700 hover:text-teal-900 font-semibold transition">
                                                                    {{ __('catalogue.ledger') }}
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr class="hover:bg-slate-50/70 text-slate-400">
                                                            <td class="px-4 py-2 font-mono">{{ $batch->batch_no }}</td>
                                                            <td class="px-4 py-2">{{ $bExp ?? '-' }}</td>
                                                            <td class="px-4 py-2">-</td>
                                                            <td class="px-4 py-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-600">No stock</span></td>
                                                            <td class="px-4 py-2">
                                                                @php $bs = $batch->status ?? 'SELLABLE'; @endphp
                                                                <span @class([
                                                                    'inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold',
                                                                    'bg-slate-100 text-slate-500' => $bs === 'DEPLETED',
                                                                    'bg-amber-100 text-amber-800' => $bs === 'QUARANTINED',
                                                                    'bg-rose-100 text-rose-800'   => $bs === 'RECALLED',
                                                                    'bg-emerald-50 text-emerald-800' => $bs === 'SELLABLE',
                                                                ])>{{ $bs }}</span>
                                                            </td>
                                                            <td class="px-4 py-2 text-right">0</td>
                                                            @if ($canViewCost)
                                                                <td class="px-4 py-2 text-right font-mono">{{ $batch->unit_cost !== null ? number_format($batch->unit_cost / 100, 2) . ' ETB' : '-' }}</td>
                                                                <td class="px-4 py-2 text-right font-mono">0.00 ETB</td>
                                                            @endif
                                                            <td class="px-4 py-2 text-center">
                                                                <a href="{{ route('inventory.ledger', ['batch_id' => $batch->id]) }}" class="text-teal-700 hover:text-teal-900 font-semibold transition">
                                                                    {{ __('catalogue.ledger') }}
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ $canViewCost ? 9 : 8 }}" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="h-10 w-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <p class="mt-2 text-sm font-medium text-slate-500">{{ __('catalogue.no_stock_found') }}</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
