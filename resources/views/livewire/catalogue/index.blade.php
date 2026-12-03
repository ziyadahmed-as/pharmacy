<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('catalogue.title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('catalogue.subtitle') }}</p>
        </div>
        @if ($canManage || $canEditBasic)
            <div class="flex flex-wrap items-center gap-2.5">
                @if ($canManage)
                    <a href="{{ route('catalogue.categories') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 hover:text-slate-900 transition">
                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        {{ __('catalogue.manage_categories') }}
                    </a>
                    <a href="{{ route('catalogue.import') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 hover:text-slate-900 transition">
                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        {{ __('catalogue.import_title') }}
                    </a>
                @endif
                <a href="{{ route('catalogue.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('catalogue.add_product') }}
                </a>
            </div>
        @endif
    </div>

    @if (session()->has('message'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            <svg class="h-5 w-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
            {{ session('message') }}
        </div>
    @endif

    {{-- Manager & Owner Inventory & Expiry Executive Summary --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 {{ $canViewCost ? 'lg:grid-cols-6' : 'lg:grid-cols-4' }} gap-3">
        <button type="button" wire:click="$set('expiryFilter', 'all')" class="rounded-xl border border-slate-200 bg-white p-3.5 text-left shadow-xs hover:border-teal-300 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ __('catalogue.active_products_kpi') }}</div>
            <div class="mt-1 text-2xl font-extrabold font-mono text-slate-900">{{ number_format($summary['active_products']) }}</div>
        </button>

        <button type="button" wire:click="$set('sortBy', 'lowest_stock')" class="rounded-xl border border-teal-200 bg-teal-50/70 p-3.5 text-left shadow-xs hover:bg-teal-50 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-teal-700">{{ __('catalogue.total_left_units_kpi') }}</div>
            <div class="mt-1 text-2xl font-extrabold font-mono text-teal-900">{{ number_format($summary['total_left_units']) }}</div>
        </button>

        <button type="button" wire:click="$set('expiryFilter', 'expiring_90')" class="rounded-xl border border-amber-200 bg-amber-50/80 p-3.5 text-left shadow-xs hover:bg-amber-100/70 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-amber-800">{{ __('catalogue.expiring_90_units_kpi') }}</div>
            <div class="mt-1 text-2xl font-extrabold font-mono text-amber-900">{{ number_format($summary['expiring_90_units']) }}</div>
        </button>

        <button type="button" wire:click="$set('expiryFilter', 'expired')" class="rounded-xl border border-rose-200 bg-rose-50/80 p-3.5 text-left shadow-xs hover:bg-rose-100/70 transition">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-rose-700">{{ __('catalogue.card_expired_quarantine') }}</div>
            <div class="mt-1 text-2xl font-extrabold font-mono text-rose-900">{{ number_format($summary['expired_quarantine_units']) }}</div>
        </button>

        @if ($canViewCost)
            <div class="rounded-xl border border-indigo-200 bg-indigo-50/80 p-3.5 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">{{ __('catalogue.card_total_stock_value') }}</div>
                <div class="mt-1 text-xl font-extrabold font-mono text-indigo-900">{{ number_format(($summary['total_stock_value'] ?? 0) / 100, 2) }} <span class="text-xs font-semibold">ETB</span></div>
            </div>

            <div class="rounded-xl border border-orange-200 bg-orange-50/80 p-3.5 shadow-xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-orange-800">{{ __('catalogue.at_risk_value_kpi') }}</div>
                <div class="mt-1 text-xl font-extrabold font-mono text-orange-900">{{ number_format(($summary['at_risk_value'] ?? 0) / 100, 2) }} <span class="text-xs font-semibold">ETB</span></div>
            </div>
        @endif
    </div>

    {{-- Filters & Search Card --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('common.search') }}</label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('catalogue.search_placeholder') }}" class="block w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3 text-sm placeholder:text-slate-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('catalogue.expiry_stock_filter') }}</label>
                <select wire:model.live="expiryFilter" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="all">{{ __('catalogue.filter_all_products') }}</option>
                    <option value="expiring_30">{{ __('catalogue.filter_expiring_30') }}</option>
                    <option value="expiring_60">{{ __('catalogue.filter_expiring_60') }}</option>
                    <option value="expiring_90">{{ __('catalogue.filter_expiring_90') }}</option>
                    <option value="expired">{{ __('catalogue.filter_expired') }}</option>
                    <option value="low_stock">{{ __('catalogue.card_low_stock') }}</option>
                    <option value="out_of_stock">{{ __('catalogue.filter_out_of_stock') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('catalogue.sort_by') }}</label>
                <select wire:model.live="sortBy" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="nearest_expiry">{{ __('catalogue.sort_nearest_expiry') }}</option>
                    <option value="lowest_stock">{{ __('catalogue.sort_lowest_qty') }}</option>
                    <option value="highest_stock">{{ __('catalogue.sort_highest_stock') }}</option>
                    <option value="brand_asc">{{ __('catalogue.sort_brand_az') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('catalogue.classification') }}</label>
                <select wire:model.live="classification" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">{{ __('common.all') }}</option>
                    <option value="rx">Rx</option>
                    <option value="otc">OTC</option>
                    <option value="controlled">{{ __('catalogue.controlled') }}</option>
                    <option value="non_drug">{{ __('catalogue.non_drug') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('catalogue.category') }}</label>
                <select wire:model.live="categoryId" class="block w-full rounded-lg border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Products Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-3 py-3.5 text-left w-12">{{ __('catalogue.image') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('catalogue.product_name') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('catalogue.category') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('catalogue.classification') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.left_qty') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('catalogue.next_sell_fefo') }}</th>
                        @if ($canViewCost)
                            <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.buying_price') }}</th>
                        @endif
                        <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.selling_price') }}</th>
                        @if ($canViewCost)
                            <th scope="col" class="px-4 py-3.5 text-right">{{ __('catalogue.stock_value') }}</th>
                        @endif
                        <th scope="col" class="px-4 py-3.5 text-left">{{ __('common.status') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-right">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 bg-white">
                    @forelse ($products as $p)
                        @php
                            $meta = $productStockMeta[$p->id] ?? [
                                'sellable_qty' => $availableQty[$p->id] ?? 0,
                                'quarantine_qty' => 0,
                                'expired_qty' => 0,
                                'sellable_batches_count' => 0,
                                'next_batch' => null,
                                'stock_value' => null,
                                'batches' => [],
                            ];
                            $leftQty = (int) $meta['sellable_qty'];
                            $next = $meta['next_batch'];
                            $isLow = $p->reorder_level > 0 && $leftQty > 0 && $leftQty <= $p->reorder_level;
                            $isExpanded = $expandedProductId === $p->id;
                        @endphp
                        <tr wire:key="prod-{{ $p->id }}" class="hover:bg-slate-50/70 transition {{ ! $p->is_active ? 'bg-slate-50/40 opacity-75' : '' }}">
                            {{-- Thumbnail --}}
                            <td class="px-3 py-3.5">
                                <img src="{{ \App\Services\ProductImageService::thumbnailUrl($p->thumbnail_path ?? null) }}"
                                     alt="{{ $p->brand }}"
                                     class="h-9 w-9 rounded-lg object-cover border border-slate-200 bg-slate-50">
                            </td>

                            {{-- Product & Generic --}}
                            <td class="px-4 py-3.5 font-semibold text-slate-900">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <a href="{{ route('catalogue.show', $p) }}" class="text-teal-700 hover:text-teal-900 transition">
                                        {{ $p->brand }}
                                    </a>
                                    @if ($p->product_code)
                                        <span class="font-mono text-[10px] font-semibold bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded">{{ $p->product_code }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-600 font-normal mt-0.5">{{ $p->generic_name }}</div>
                                <div class="text-[11px] text-slate-400 font-normal mt-0.5">
                                    {{ $p->strength }} {{ $p->dosage_form }} @if($p->pack_size) ({{ $p->pack_size }}) @endif
                                    @if ($p->barcode)
                                        <span class="ml-1 font-mono text-slate-400">&bull; {{ $p->barcode }}</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Category --}}
                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                {{ $p->category?->name ?? '—' }}
                            </td>

                            {{-- Classification --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                    @if($p->classification === 'rx') bg-blue-50 text-blue-700 ring-1 ring-blue-600/20
                                    @elseif($p->classification === 'controlled') bg-rose-50 text-rose-700 ring-1 ring-rose-600/20
                                    @elseif($p->classification === 'otc') bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20
                                    @else bg-slate-100 text-slate-700 ring-1 ring-slate-500/20 @endif">
                                    {{ strtoupper($p->classification) }}
                                </span>
                            </td>

                            {{-- Left Quantity (Sellable, Quarantine, Expired) --}}
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="font-bold font-mono text-sm {{ $leftQty === 0 ? 'text-rose-600' : ($isLow ? 'text-amber-700' : 'text-slate-900') }}">
                                    {{ number_format($leftQty) }}
                                    <span class="text-[11px] font-normal text-slate-400">{{ $p->unit }}</span>
                                </div>
                                @if ($leftQty === 0)
                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700">{{ __('catalogue.out_of_stock') }}</span>
                                @elseif ($isLow)
                                    <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">{{ __('catalogue.card_low_stock') }}</span>
                                @endif
                                @if ($meta['quarantine_qty'] > 0)
                                    <div class="text-[10px] font-medium text-amber-700 mt-0.5">
                                        {{ __('catalogue.quarantined_units') }}: {{ number_format($meta['quarantine_qty']) }}
                                    </div>
                                @endif
                                @if ($meta['expired_qty'] > 0)
                                    <div class="text-[10px] font-bold text-rose-600 mt-0.5">
                                        {{ __('catalogue.expired_units') }}: {{ number_format($meta['expired_qty']) }}
                                    </div>
                                @endif
                            </td>

                            {{-- Next to Sell (FEFO) & Expiry Date --}}
                            <td class="px-4 py-3.5">
                                @if ($next)
                                    @php
                                        $badgeCls = match ($next['colour']) {
                                            'green'  => 'bg-emerald-100 text-emerald-800',
                                            'yellow' => 'bg-yellow-100 text-yellow-800',
                                            'orange' => 'bg-orange-100 text-orange-800',
                                            'red'    => 'bg-rose-100 text-rose-700',
                                            default  => 'bg-slate-100 text-slate-600',
                                        };
                                    @endphp
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-mono text-xs font-semibold text-slate-800">{{ $next['expiry_date'] }}</span>
                                        @if ($next['days_left'] !== null)
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold {{ $badgeCls }}">
                                                {{ $next['days_left'] }}d
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                                        <span class="font-mono">{{ $next['batch_no'] }}</span>
                                        <span>&bull;</span>
                                        <span class="font-semibold text-teal-700">{{ number_format($next['qty']) }} {{ $p->unit }}</span>
                                        @if ($meta['sellable_batches_count'] > 1)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                {{ __('catalogue.more_batches', ['count' => $meta['sellable_batches_count'] - 1]) }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">—</span>
                                @endif
                            </td>

                            {{-- Buying Price (Manager & Owner only) --}}
                            @if ($canViewCost)
                                <td class="px-4 py-3.5 text-right font-mono text-xs text-slate-700 whitespace-nowrap">
                                    @if ($next && $next['unit_cost'])
                                        {{ number_format($next['unit_cost'] / 100, 2) }} <span class="text-[10px] text-slate-400">ETB</span>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            @endif

                            {{-- Selling Price --}}
                            <td class="px-4 py-3.5 text-right font-semibold text-slate-900 whitespace-nowrap">
                                @if ($p->latestPrice)
                                    {{ number_format($p->latestPrice->price / 100, 2) }} <span class="text-xs font-normal text-slate-500">ETB</span>
                                @else
                                    <span class="text-slate-400 text-xs italic">{{ __('catalogue.no_price_set') }}</span>
                                @endif
                            </td>

                            {{-- Manager & Owner Left Stock Value --}}
                            @if ($canViewCost)
                                <td class="px-4 py-3.5 text-right font-mono text-xs whitespace-nowrap">
                                    @if (($meta['stock_value'] ?? 0) > 0)
                                        <div class="font-bold text-slate-900">{{ number_format($meta['stock_value'] / 100, 2) }} <span class="text-[10px] font-normal text-slate-500">ETB</span></div>
                                        @if ($next && $next['unit_cost'])
                                            <div class="text-[10px] text-slate-400">{{ __('catalogue.unit_cost') }}: {{ number_format($next['unit_cost'] / 100, 2) }}</div>
                                        @endif
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            @endif

                            {{-- Active Status --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($p->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800">{{ __('common.active') }}</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-full bg-slate-100 text-slate-600">{{ __('common.inactive') }}</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-4 py-3.5 text-right space-x-2 text-xs font-medium whitespace-nowrap">
                                @if (! empty($meta['batches']))
                                    <button type="button" wire:click="toggleBatches({{ $p->id }})" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-teal-50 hover:text-teal-800 hover:border-teal-200 transition">
                                        <span>{{ $isExpanded ? __('catalogue.hide_batches') : __('catalogue.view_batches') }} ({{ count($meta['batches']) }})</span>
                                    </button>
                                @endif
                                <a href="{{ route('catalogue.show', $p) }}" class="text-slate-600 hover:text-slate-900 transition">{{ __('common.view') }}</a>
                                @if ($canManage || $canEditBasic)
                                    <a href="{{ route('catalogue.edit', $p) }}" class="text-teal-700 hover:text-teal-900 font-semibold transition">{{ __('common.edit') }}</a>
                                @endif
                                @if ($canManage)
                                    @if ($p->is_active)
                                        <button type="button" wire:click="deactivate({{ $p->id }})" wire:confirm="{{ __('catalogue.confirm_deactivate') }}" class="text-rose-600 hover:text-rose-800 transition">
                                            {{ __('catalogue.deactivate') }}
                                        </button>
                                    @else
                                        <button type="button" wire:click="reactivate({{ $p->id }})" class="text-emerald-600 hover:text-emerald-800 transition">
                                            {{ __('catalogue.reactivate') }}
                                        </button>
                                    @endif
                                @endif
                            </td>
                        </tr>

                        {{-- Expandable FEFO Batch Breakdown Row --}}
                        @if ($isExpanded && ! empty($meta['batches']))
                            <tr wire:key="prod-batches-{{ $p->id }}" class="bg-slate-50/90">
                                <td colspan="{{ $canViewCost ? 11 : 9 }}" class="px-6 py-4">
                                    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-xs">
                                        <div class="flex items-center justify-between px-4 py-2.5 bg-slate-50 border-b border-slate-200">
                                            <div class="text-xs font-bold text-slate-800">
                                                {{ $p->brand }} — {{ __('catalogue.fefo_queue_title') }}
                                            </div>
                                            @if ($canManage || $canEditBasic)
                                                <a href="{{ route('inventory.receive', ['product_id' => $p->id]) }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                                                    + {{ __('catalogue.receive_stock') }}
                                                </a>
                                            @endif
                                        </div>
                                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                                            <thead class="bg-slate-50/60 text-slate-500 uppercase tracking-wider font-semibold">
                                                <tr>
                                                    <th class="px-4 py-2 text-left">{{ __('catalogue.selling_order') }}</th>
                                                    <th class="px-4 py-2 text-left">{{ __('catalogue.batch_no') }}</th>
                                                    <th class="px-4 py-2 text-left">{{ __('catalogue.expiry_date') }}</th>
                                                    <th class="px-4 py-2 text-center">{{ __('catalogue.days_left') }}</th>
                                                    <th class="px-4 py-2 text-right">{{ __('catalogue.left_qty') }}</th>
                                                    <th class="px-4 py-2 text-right">{{ __('catalogue.quarantined_units') }}</th>
                                                    <th class="px-4 py-2 text-left">{{ __('common.status') }}</th>
                                                    @if ($canViewCost)
                                                        <th class="px-4 py-2 text-right">{{ __('catalogue.unit_cost') }}</th>
                                                        <th class="px-4 py-2 text-right">{{ __('catalogue.stock_value') }}</th>
                                                    @endif
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($meta['batches'] as $b)
                                                    @php
                                                        $bBadge = match ($b['colour']) {
                                                            'green'  => 'bg-emerald-100 text-emerald-800',
                                                            'yellow' => 'bg-yellow-100 text-yellow-800',
                                                            'orange' => 'bg-orange-100 text-orange-800',
                                                            'red'    => 'bg-rose-100 text-rose-700',
                                                            default  => 'bg-slate-100 text-slate-600',
                                                        };
                                                    @endphp
                                                    <tr class="hover:bg-slate-50/70">
                                                        <td class="px-4 py-2 whitespace-nowrap">
                                                            @if ($b['fefo_rank'] === 1)
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800">#1 {{ __('catalogue.fefo_next_badge') }}</span>
                                                            @elseif ($b['fefo_rank'])
                                                                <span class="font-mono text-slate-500 font-semibold">#{{ $b['fefo_rank'] }}</span>
                                                            @else
                                                                <span class="text-slate-300">—</span>
                                                            @endif
                                                        </td>
                                                        <td class="px-4 py-2 font-mono font-semibold text-slate-800">{{ $b['batch_no'] }}</td>
                                                        <td class="px-4 py-2 font-mono text-slate-700">{{ $b['expiry_date'] ?? '—' }}</td>
                                                        <td class="px-4 py-2 text-center">
                                                            @if ($b['days_left'] !== null)
                                                                <span class="inline-flex items-center rounded px-2 py-0.5 text-[10px] font-bold {{ $bBadge }}">{{ $b['days_left'] }}d</span>
                                                            @else
                                                                —
                                                            @endif
                                                        </td>
                                                        <td class="px-4 py-2 text-right font-mono font-bold text-slate-900">{{ number_format($b['qty']) }}</td>
                                                        <td class="px-4 py-2 text-right font-mono text-amber-700">{{ $b['quarantine'] > 0 ? number_format($b['quarantine']) : '—' }}</td>
                                                        <td class="px-4 py-2">
                                                            <span @class([
                                                                'inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold',
                                                                'bg-emerald-50 text-emerald-800' => $b['status'] === 'SELLABLE',
                                                                'bg-amber-100 text-amber-800' => $b['status'] === 'QUARANTINED',
                                                                'bg-rose-100 text-rose-800' => in_array($b['status'], ['RECALLED', 'EXPIRED'], true),
                                                                'bg-slate-100 text-slate-500' => $b['status'] === 'DEPLETED',
                                                            ])>{{ $b['status'] }}</span>
                                                        </td>
                                                        @if ($canViewCost)
                                                            <td class="px-4 py-2 text-right font-mono text-slate-600">{{ $b['unit_cost'] !== null ? number_format($b['unit_cost'] / 100, 2) . ' ETB' : '—' }}</td>
                                                            <td class="px-4 py-2 text-right font-mono font-semibold text-slate-900">{{ $b['value'] !== null ? number_format($b['value'] / 100, 2) . ' ETB' : '—' }}</td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ $canViewCost ? 11 : 9 }}" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="h-10 w-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                                    <p class="mt-2 text-sm font-medium text-slate-500">{{ __('catalogue.no_products_found') }}</p>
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
