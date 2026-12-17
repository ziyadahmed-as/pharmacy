<div class="space-y-6">
    {{-- Header with Till & Shift details --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('sales.pos_title') }}</h1>
            <p class="text-sm text-slate-500">{{ __('sales.pos_subtitle') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            @if ($currentShift)
                <div class="inline-flex items-center gap-2 rounded-xl bg-teal-50 border border-teal-200 px-3.5 py-1.5 text-xs font-semibold text-teal-800 shadow-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-teal-500 animate-pulse"></span>
                    <span>{{ $currentShift->till->name }}</span>
                    <span class="text-teal-600 font-mono">({{ $currentShift->openingFloatEtb() }} ETB)</span>
                </div>
            @endif
            <button
                type="button"
                wire:click="openHeldSalesModal"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm">
                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ __('sales.held_sales_button') }}</span>
                @if ($heldSalesCount > 0)
                    <span class="rounded-full bg-amber-100 text-amber-800 px-1.5 py-0.2 text-[10px] font-bold">{{ $heldSalesCount }}</span>
                @endif
            </button>
            <a href="{{ route('shifts.open') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm">
                {{ __('shifts.active_shift_title') }}
            </a>
        </div>
    </div>

    {{-- Error / Warning alerts --}}
    @if ($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 shadow-sm flex items-start gap-3">
            <svg class="h-5 w-5 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="text-sm font-medium text-rose-800 flex-1">{{ $errorMessage }}</div>
            <button wire:click="$set('errorMessage', null)" class="text-rose-400 hover:text-rose-600">✕</button>
        </div>
    @endif

    {{-- A3: Prescription / Controlled warning banner --}}
    {{-- ══════════════════════════════════════════════════════════════════
         A3: Prescription Item Detected — blocking popup with actions
    ══════════════════════════════════════════════════════════════════ --}}
    @if ($warningMessage && $pendingRxProductId)
        <div class="rounded-2xl border-2 border-amber-300 bg-amber-50 shadow-lg overflow-hidden">
            <div class="flex items-center gap-3 border-b border-amber-200 bg-amber-100 px-5 py-3">
                <svg class="h-5 w-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span class="font-bold text-sm text-amber-900">Prescription Item Detected</span>
                <button wire:click="dismissRxWarning" class="ml-auto text-amber-500 hover:text-amber-700 transition" title="Cancel">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="px-5 py-4 space-y-3">
                <p class="text-sm text-amber-900">
                    @if ($warningMessage)
                        {{ $warningMessage }}
                    @else
                        <span class="font-bold">"{{ $pendingRxBrand }}"</span>
                        is a prescription/controlled item and cannot be sold at the OTC till.
                    @endif
                </p>
                <p class="text-xs text-amber-700">Hand over to Prescription Dispensing (UC-21).</p>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button type="button" wire:click="dispensePendingRx"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        Dispense Prescription
                    </button>
                    <button type="button" wire:click="dismissRxWarning"
                            class="rounded-xl border border-amber-300 bg-white px-4 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-50 transition">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    @elseif ($warningMessage)
        {{-- Generic warning (non-blocking) --}}
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 shadow-sm flex items-start gap-3">
            <svg class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div class="text-sm text-amber-900 flex-1">{{ $warningMessage }}</div>
            <button wire:click="$set('warningMessage', null)" class="text-amber-500 hover:text-amber-700">✕</button>
        </div>
    @endif

    {{-- Resumed cart warnings (A1) --}}
    @if (!empty($resumeWarnings))
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 shadow-sm space-y-2">
            <div class="flex items-center gap-2 text-sm font-bold text-amber-900">
                <svg class="h-5 w-5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>{{ __('sales.resumed_items_require_attention') }}</span>
                <button type="button" wire:click="$set('resumeWarnings', [])" class="ml-auto text-amber-500 hover:text-amber-700">✕</button>
            </div>
            <ul class="list-disc list-inside text-xs text-amber-800 space-y-1">
                @foreach ($resumeWarnings as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('pos_warnings'))
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 shadow-sm">
            <div class="flex items-center gap-2 text-sm font-bold text-amber-900 mb-2">
                <svg class="h-4 w-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                Stock Notices
            </div>
            <ul class="list-disc list-inside text-xs text-amber-800 space-y-1">
                @foreach (session('pos_warnings') as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-800 shadow-sm flex items-center justify-between">
            <span>{{ session('status') }}</span>
            @if ($lastCompletedSaleId)
                <div class="flex items-center gap-3 ml-3">
                    <a href="{{ route('sales.receipt', $lastCompletedSaleId) }}" target="_blank" class="underline text-emerald-900 font-bold">
                        {{ __('sales.view_print_receipt') }} ({{ $lastCompletedReceiptNo }})
                    </a>
                    <a href="{{ route('sales.receipt.pdf', $lastCompletedSaleId) }}" class="rounded-lg border border-emerald-300 bg-white px-2.5 py-1 text-xs font-bold text-emerald-800 hover:bg-emerald-100 transition">
                        {{ __('sales.download_pdf') }}
                    </a>
                </div>
            @endif
        </div>
    @endif

    {{-- Main POS Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- LEFT COLUMN: Scan, Search & Cart (8 cols) --}}
        <div class="lg:col-span-8 space-y-4">

            {{-- Keyboard-first Scan & Search Bar --}}
            <div class="relative bg-white rounded-2xl border border-slate-200 p-3 shadow-sm">
                <form wire:submit.prevent="submitScan" class="relative">
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="search"
                                autofocus
                                placeholder="{{ __('sales.search_or_scan_placeholder') }}"
                                class="w-full rounded-xl border border-slate-300 pl-10 pr-20 py-2.5 text-sm focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition"
                            />
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2">
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-mono text-slate-500 border border-slate-200">Enter ↵</span>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Autocomplete Dropdown --}}
                @if (!empty($searchResults))
                    <div class="absolute left-0 right-0 top-full mt-1 z-30 bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden divide-y divide-slate-100">
                        @foreach ($searchResults as $res)
                            <button
                                type="button"
                                wire:click="addProduct({{ $res['id'] }})"
                                class="w-full text-left p-3 hover:bg-teal-50/70 transition flex items-center justify-between group">
                                <div class="min-w-0 flex-1">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-sm text-slate-900 group-hover:text-teal-700">{{ $res['brand'] }}</span>
                                            @if ($res['strength'])
                                                <span class="text-xs text-slate-500 font-medium">({{ $res['strength'] }})</span>
                                            @endif
                                            <span @class([
                                                'text-xs px-2 py-0.5 rounded-full font-semibold',
                                                'bg-emerald-50 text-emerald-700' => in_array($res['classification'], ['otc', 'non_drug']),
                                                'bg-amber-100 text-amber-800' => in_array($res['classification'], ['rx', 'controlled']),
                                            ])>
                                                {{ strtoupper($res['classification']) }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-slate-500 truncate">
                                            {{ $res['generic_name'] }} • {{ $res['dosage_form'] }}
                                            @if ($res['barcode'])
                                                • <span class="font-mono text-slate-400">{{ $res['barcode'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right ml-4 shrink-0">
                                    <div class="text-sm font-bold text-teal-700">{{ $res['price_etb'] }} ETB</div>
                                    <div class="text-xs text-slate-500">
                                        {{ __('sales.stock') }}: <span class="font-semibold text-slate-700">{{ $res['total_stock'] }}</span>
                                        • Exp: {{ $res['earliest_expiry'] }}
                                    </div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ============================================================ --}}
            {{-- Product-browse panel: nearest-expiry-first (UC-13)           --}}
            {{-- ============================================================ --}}
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden" wire:key="browse-panel">

                {{-- Panel header --}}
                <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/60 space-y-2.5">
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2 min-w-0">
                            <button type="button" wire:click="toggleBrowse"
                                class="p-1 rounded-md text-slate-400 hover:text-teal-700 hover:bg-slate-100 transition shrink-0">
                                <svg class="h-4 w-4 transform transition-transform {{ $browseOpen ? 'rotate-90' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700">{{ __('sales.browse_products') }}</span>
                            <span class="text-[11px] font-medium text-slate-400">{{ __('sales.sorted_nearest_expiry') }}</span>
                        </div>

                        @if ($browseOpen && $browseProducts->total() > 0)
                            <span class="text-[11px] font-medium text-slate-500 tabular-nums">
                                {{ __('sales.showing_items', [
                                    'from' => $browseProducts->firstItem(),
                                    'to' => $browseProducts->lastItem(),
                                    'total' => $browseProducts->total(),
                                ]) }}
                            </span>
                        @endif
                    </div>

                    @if ($browseOpen)
                        {{-- Filters bar: Search, Category, Classification, Attribute --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                            <div class="relative lg:col-span-4">
                                <input type="text"
                                    wire:model.live.debounce.300ms="browseSearch"
                                    placeholder="{{ __('sales.browse_search_placeholder') }}"
                                    class="w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-7 pr-3 text-xs placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2 text-slate-400">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                </div>
                            </div>

                            <div class="lg:col-span-3">
                                <select wire:model.live="browseCategoryId"
                                    aria-label="{{ __('sales.col_category') }}"
                                    class="w-full rounded-lg border border-slate-300 bg-white py-1.5 px-2.5 text-xs text-slate-700 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition">
                                    <option value="">{{ __('sales.all_categories') }}</option>
                                    @foreach ($browseCategories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="lg:col-span-2">
                                <select wire:model.live="browseClassification"
                                    aria-label="{{ __('sales.col_classification') }}"
                                    class="w-full rounded-lg border border-slate-300 bg-white py-1.5 px-2.5 text-xs text-slate-700 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition">
                                    <option value="">{{ __('sales.all_classifications') }}</option>
                                    <option value="otc">OTC</option>
                                    <option value="rx">RX</option>
                                    <option value="controlled">CONTROLLED</option>
                                    <option value="non_drug">NON_DRUG</option>
                                </select>
                            </div>

                            <div class="lg:col-span-3 flex items-center gap-1.5">
                                <select wire:model.live="browseAttribute"
                                    aria-label="{{ __('sales.all_attributes') }}"
                                    class="w-full rounded-lg border border-slate-300 bg-white py-1.5 px-2.5 text-xs text-slate-700 focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition">
                                    <option value="">{{ __('sales.all_attributes') }}</option>
                                    <option value="in_stock">{{ __('sales.attr_in_stock') }}</option>
                                    <option value="rx_required">{{ __('sales.attr_rx_required') }}</option>
                                    <option value="cold_chain">{{ __('sales.attr_cold_chain') }}</option>
                                    <option value="loose_allowed">{{ __('sales.attr_loose_allowed') }}</option>
                                    @foreach ($browseDosageForms as $form)
                                        <option value="form:{{ $form }}">{{ __('sales.attr_form_prefix', ['form' => ucfirst($form)]) }}</option>
                                    @endforeach
                                </select>

                                @if ($browseSearch !== '' || $browseCategoryId !== '' || $browseClassification !== '' || $browseAttribute !== '')
                                    <button type="button" wire:click="resetBrowseFilters"
                                        class="shrink-0 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 transition">
                                        {{ __('sales.clear_filters') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @if ($browseOpen && $browseProducts->count() > 0)
                    {{-- Clean Product Table (no product images; paginated at 10 per page) --}}
                    <div class="overflow-x-auto"
                         wire:loading.class="opacity-60"
                         wire:target="browseSearch,browseCategoryId,browseClassification,browseAttribute,browsePage,resetBrowseFilters">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/80 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-2.5">{{ __('sales.col_product') }}</th>
                                    <th scope="col" class="px-3 py-2.5">{{ __('sales.col_category') }}</th>
                                    <th scope="col" class="px-3 py-2.5">{{ __('sales.col_classification') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('sales.col_stock') }}</th>
                                    <th scope="col" class="px-3 py-2.5">{{ __('sales.col_expiry') }}</th>
                                    <th scope="col" class="px-3 py-2.5 text-right">{{ __('sales.col_price') }}</th>
                                    <th scope="col" class="px-4 py-2.5 text-right">{{ __('sales.col_action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($browseProducts as $bp)
                                    @php
                                        $totalSellable = (int) ($bp->total_sellable ?? 0);
                                        $hasStock      = $totalSellable > 0;
                                        $minExpiry     = $bp->min_expiry ?? null;
                                        $daysLeft      = $minExpiry
                                            ? (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($minExpiry)->startOfDay(), false)
                                            : null;
                                        $colour        = \App\Services\NearestExpiryQuery::expiryColour($daysLeft);
                                        $badgeClass    = match ($colour) {
                                            'green'  => 'bg-emerald-100 text-emerald-800',
                                            'yellow' => 'bg-yellow-100 text-yellow-800',
                                            'orange' => 'bg-orange-100 text-orange-800',
                                            'red'    => 'bg-rose-100 text-rose-700',
                                            default  => 'bg-slate-100 text-slate-500',
                                        };
                                        $latestPrice = $bp->latestPrice;
                                        $priceEtb    = $latestPrice ? number_format($latestPrice->price / 100, 2) : null;
                                    @endphp
                                    <tr wire:key="browse-row-{{ $bp->id }}" class="{{ $hasStock ? 'hover:bg-teal-50/40 transition-colors' : 'bg-slate-50/60 opacity-60' }}">
                                        <td class="px-4 py-2.5">
                                            <div class="font-semibold text-slate-900">{{ $bp->brand }}</div>
                                            <div class="text-[11px] text-slate-500 truncate max-w-xs">
                                                {{ $bp->generic_name }}@if ($bp->strength) · {{ $bp->strength }}@endif @if ($bp->dosage_form) {{ $bp->dosage_form }}@endif
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">
                                            {{ $bp->category?->name ?? '—' }}
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">
                                            <span @class([
                                                'inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-semibold',
                                                'bg-blue-50 text-blue-700' => $bp->classification === 'rx',
                                                'bg-rose-50 text-rose-700' => $bp->classification === 'controlled',
                                                'bg-emerald-50 text-emerald-700' => $bp->classification === 'otc',
                                                'bg-slate-100 text-slate-600' => $bp->classification === 'non_drug',
                                            ])>{{ strtoupper($bp->classification) }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap text-right tabular-nums font-medium {{ $hasStock ? 'text-slate-700' : 'text-slate-400' }}">
                                            @if ($hasStock)
                                                {{ number_format($totalSellable) }} {{ $bp->unit }}
                                            @else
                                                {{ __('catalogue.out_of_stock') }}
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">
                                            @if ($minExpiry && $hasStock)
                                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $badgeClass }}">
                                                    {{ $minExpiry }} · {{ $daysLeft !== null ? $daysLeft . 'd' : '' }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap text-right tabular-nums">
                                            @if ($priceEtb)
                                                <span class="font-bold text-teal-700">{{ $priceEtb }} ETB</span>
                                            @else
                                                <span class="text-slate-400 italic">{{ __('catalogue.no_price_set') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2.5 whitespace-nowrap text-right">
                                            <button type="button"
                                                wire:click="{{ $hasStock ? 'addProduct(' . $bp->id . ')' : '' }}"
                                                @disabled(!$hasStock)
                                                class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold transition
                                                    {{ $hasStock
                                                        ? 'bg-teal-600 text-white hover:bg-teal-700 cursor-pointer'
                                                        : 'bg-slate-200 text-slate-400 cursor-not-allowed' }}">
                                                + {{ __('sales.add_to_cart') }}
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination (10 per page) --}}
                    @if ($browseProducts->hasPages())
                        <div class="px-4 py-2.5 border-t border-slate-100 bg-slate-50/40 text-xs">
                            {{ $browseProducts->links() }}
                        </div>
                    @endif

                @elseif ($browseOpen)
                    <div class="px-4 py-8 text-center text-xs text-slate-400">
                        {{ __('sales.no_browse_products') }}
                    </div>
                @endif
            </div>

            {{-- Cart Items Table --}}
            {{-- Prescription pre-load notice --}}
            @if ($selectedPrescriptionId && !empty($cart) && collect($cart)->contains(fn($l) => !empty($l['rx_linked'])))
                <div class="rounded-2xl border border-teal-200 bg-teal-50 px-5 py-3.5 shadow-sm flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex items-center gap-2 flex-1">
                        <svg class="h-5 w-5 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <p class="text-xs font-bold text-teal-800">Prescription loaded — all medicines are in the cart.</p>
                            <p class="text-[10px] text-teal-600">Review quantities, add payment, then click Complete Sale.</p>
                        </div>
                    </div>
                    <button wire:click="setExactCash"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-4 py-2 text-xs font-bold text-white hover:bg-teal-700 transition shrink-0">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        Quick Pay (Exact Cash)
                    </button>
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <span>{{ __('sales.cart_items') }}</span>
                        <span class="rounded-full bg-teal-100 text-teal-800 px-2 py-0.5 text-xs font-semibold">{{ count($cart) }}</span>
                    </h2>
                    @if (!empty($cart))
                        <div class="flex items-center gap-2">
                            {{-- A4 Hold button --}}
                            <button
                                type="button"
                                wire:click="openHoldModal"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ __('sales.hold_cart') }}
                            </button>
                            <button
                                type="button"
                                wire:click="$set('cart', [])"
                                class="text-xs font-semibold text-rose-600 hover:text-rose-700 px-2 py-1">
                                {{ __('sales.clear_cart') }}
                            </button>
                        </div>
                    @endif
                </div>

                @if (empty($cart))
                    <div class="p-12 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-900">{{ __('sales.empty_cart_title') }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ __('sales.empty_cart_hint') }}</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-100">
                                <tr>
                                    <th class="px-4 py-2.5">{{ __('sales.product') }}</th>
                                    <th class="px-3 py-2.5">{{ __('sales.batch_expiry') }}</th>
                                    <th class="px-3 py-2.5 text-center">{{ __('sales.unit') }}</th>
                                    <th class="px-3 py-2.5 text-center">{{ __('sales.quantity') }}</th>
                                    <th class="px-3 py-2.5 text-right">{{ __('sales.price') }}</th>
                                    <th class="px-4 py-2.5 text-right">{{ __('sales.subtotal') }}</th>
                                    <th class="px-2 py-2.5 text-center"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($cart as $line)
                                    <tr wire:key="cart-line-{{ $line['temp_id'] }}" class="hover:bg-slate-50/50">
                                        {{-- Product --}}
                                        <td class="px-4 py-3">
                                            <div>
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-bold text-slate-900">{{ $line['brand'] }}</span>
                                                    @if (!empty($line['classification']))
                                                        <span @class([
                                                            'text-[10px] px-1.5 py-0.5 rounded font-bold',
                                                            'bg-emerald-50 text-emerald-700' => $line['classification'] === 'otc',
                                                            'bg-indigo-100 text-indigo-700' => $line['classification'] === 'rx',
                                                            'bg-rose-100 text-rose-700' => $line['classification'] === 'controlled',
                                                            'bg-slate-100 text-slate-600' => $line['classification'] === 'non_drug',
                                                        ])>
                                                            {{ strtoupper($line['classification']) }}
                                                        </span>
                                                    @endif
                                                    @if (!empty($line['rx_linked']))
                                                        <span class="bg-teal-100 text-teal-700 text-[10px] px-1.5 py-0.5 rounded font-bold">
                                                            ✓ Rx Linked
                                                        </span>
                                                    @endif
                                                    @if (!empty($line['sold_out']))
                                                        <span class="bg-rose-100 text-rose-800 text-[10px] px-1.5 py-0.5 rounded font-bold">{{ __('sales.sold_out_badge') }}</span>
                                                    @elseif (!empty($line['insufficient_stock']))
                                                        <span class="bg-amber-100 text-amber-800 text-[10px] px-1.5 py-0.5 rounded font-bold">{{ __('sales.insufficient_badge') }}</span>
                                                    @endif
                                                    @if (!empty($line['price_changed']))
                                                        <span class="bg-blue-100 text-blue-800 text-[10px] px-1.5 py-0.5 rounded font-bold">{{ __('sales.price_changed_badge') }}</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-slate-500">
                                                    {{ $line['generic_name'] }}@if (!empty($line['strength'])) · {{ $line['strength'] }}@endif
                                                </div>
                                                @if (!empty($line['rx_linked']) && !empty($line['quantity_prescribed']))
                                                    @php
                                                        $rxBuyingBase = (int) $line['quantity'] * max(1, (int) ($line['unit_factor'] ?? 1));
                                                        $rxRemainingAfter = max(0, (int) $line['quantity_prescribed'] - $rxBuyingBase);
                                                    @endphp
                                                    <div class="text-[10px] text-teal-700 font-medium mt-0.5 tabular-nums">
                                                        Prescribed: {{ $line['quantity_prescribed'] }} · Buying: {{ $rxBuyingBase }} · Remaining: {{ $rxRemainingAfter }}
                                                    </div>
                                                @endif
                                                @if (!empty($line['stock_warning']))
                                                    <div class="text-[11px] text-rose-600 font-medium">{{ $line['stock_warning'] }}</div>
                                                @endif
                                            </div>
                                        </td>

                                        {{-- Batch & FEFO --}}
                                        <td class="px-3 py-3 whitespace-nowrap">
                                            @if (empty($line['is_fefo_override']) && !empty($line['fefo_allocations']) && count($line['fefo_allocations']) > 1)
                                                <div class="space-y-1">
                                                    @foreach ($line['fefo_allocations'] as $alloc)
                                                        <div class="text-[11px] leading-tight">
                                                            <span class="font-mono px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium">{{ $alloc['batch_no'] }}</span>
                                                            <span class="font-semibold text-slate-700">×{{ $alloc['quantity'] }}</span>
                                                            <span class="text-slate-500">· Exp {{ $alloc['expiry'] }}</span>
                                                            @if (!empty($alloc['supplier']) && $alloc['supplier'] !== '—')
                                                                <span class="text-slate-400">· {{ $alloc['supplier'] }}</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="flex items-center gap-1.5">
                                                    <span @class([
                                                        'font-mono text-xs px-2 py-0.5 rounded font-medium',
                                                        'bg-emerald-50 text-emerald-800 border border-emerald-200' => ! $line['is_fefo_override'],
                                                        'bg-amber-50 text-amber-800 border border-amber-200' => $line['is_fefo_override'],
                                                    ])>
                                                        {{ $line['batch_no'] }}
                                                    </span>
                                                    @if ($line['is_fefo_override'])
                                                        <span class="text-[10px] bg-amber-200 text-amber-900 px-1 rounded font-bold" title="{{ $line['override_reason'] }}">OVERRIDE</span>
                                                    @endif
                                                </div>
                                                <div class="text-[11px] text-slate-500 mt-0.5">
                                                    Exp: {{ $line['expiry_date'] }}
                                                    @if (!empty($line['supplier_name']) && $line['supplier_name'] !== '—')
                                                        · Sup: {{ $line['supplier_name'] }}
                                                    @endif
                                                    @if (count($line['available_batches']) > 1)
                                                        • <button type="button" wire:click="openBatchOverride('{{ $line['temp_id'] }}')" class="text-teal-600 hover:underline font-semibold">{{ __('sales.change_batch') }}</button>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>

                                        {{-- Unit Selector --}}
                                        <td class="px-3 py-3 text-center whitespace-nowrap">
                                            @if (!empty($line['available_units']))
                                                <select
                                                    wire:change="changeUnit('{{ $line['temp_id'] }}', $event.target.value ? parseInt($event.target.value) : null)"
                                                    class="rounded-lg border-slate-300 py-1 px-2 text-xs focus:border-teal-500 focus:ring-teal-200">
                                                    <option value="">{{ $line['unit_name'] }} (Base)</option>
                                                    @foreach ($line['available_units'] as $u)
                                                        <option value="{{ $u['id'] }}" @selected($line['unit_id'] === $u['id'])>
                                                            {{ $u['name'] }} (x{{ $u['factor'] }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <span class="text-xs text-slate-600 font-medium">{{ $line['unit_name'] }}</span>
                                            @endif
                                        </td>

                                        {{-- Quantity --}}
                                        <td class="px-3 py-3 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white shadow-sm">
                                                <button
                                                    type="button"
                                                    wire:click="updateQuantity('{{ $line['temp_id'] }}', -1)"
                                                    class="px-2 py-1 text-slate-600 hover:bg-slate-100 rounded-l-lg transition">
                                                    -
                                                </button>
                                                <span class="px-3 py-1 text-xs font-bold font-mono text-slate-900">{{ $line['quantity'] }}</span>
                                                <button
                                                    type="button"
                                                    wire:click="updateQuantity('{{ $line['temp_id'] }}', 1)"
                                                    class="px-2 py-1 text-slate-600 hover:bg-slate-100 rounded-r-lg transition">
                                                    +
                                                </button>
                                            </div>
                                        </td>

                                        {{-- Unit Price --}}
                                        <td class="px-3 py-3 text-right whitespace-nowrap text-xs font-mono text-slate-700">
                                            <div>{{ number_format($line['unit_price'] / 100, 2) }}</div>
                                            @if (!empty($line['price_changed']))
                                                <div class="text-[10px] text-slate-400 line-through">{{ number_format($line['old_price'] / 100, 2) }}</div>
                                            @endif
                                        </td>

                                        {{-- Subtotal --}}
                                        <td class="px-4 py-3 text-right whitespace-nowrap text-sm font-bold font-mono text-slate-900">
                                            {{ number_format($line['subtotal'] / 100, 2) }}
                                        </td>

                                        {{-- Remove --}}
                                        <td class="px-2 py-3 text-center whitespace-nowrap">
                                            <button
                                                type="button"
                                                wire:click="removeLine('{{ $line['temp_id'] }}')"
                                                class="text-slate-400 hover:text-rose-600 transition p-1">
                                                ✕
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>

        {{-- RIGHT COLUMN: Payment Panel & Checkout (4 cols) --}}
        <div class="lg:col-span-4 space-y-4">

            {{-- + New Prescription button (always visible) --}}
            <button type="button" wire:click="openRxDrawer"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-teal-300 bg-teal-50 py-2.5 text-sm font-semibold text-teal-700 hover:border-teal-400 hover:bg-teal-100 transition">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                + Prescriptions
            </button>

            {{-- ══ PRESCRIPTION PANEL ══════════════════════════════════════ --}}
            @if ($cartRequiresPrescription || $dispensablePrescriptions->isNotEmpty() || $selectedPrescriptionId)
                <div class="rounded-2xl border {{ $prescriptionStatusClass ?? ($cartRequiresPrescription ? 'border-amber-300 bg-amber-50/80' : 'border-slate-200 bg-white') }} p-4 shadow-sm space-y-2.5">

                    {{-- Header --}}
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider {{ $selectedPrescriptionId ? 'text-emerald-800' : ($cartRequiresPrescription ? 'text-amber-900' : 'text-slate-600') }}">
                            @if ($selectedPrescriptionId)
                                ✓ Prescription Linked
                            @elseif ($cartRequiresPrescription)
                                Prescription Required
                            @else
                                Link Prescription
                            @endif
                        </span>
                        @if ($selectedPrescriptionId)
                            <button type="button" wire:click="$set('selectedPrescriptionId', null)"
                                    class="text-[10px] font-semibold text-slate-500 hover:text-rose-700 transition">
                                ✕ Unlink
                            </button>
                        @endif
                    </div>

                    {{-- Prescription select dropdown --}}
                    <select wire:model.live="selectedPrescriptionId"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-teal-600 focus:outline-none">
                        <option value="">— Select prescription —</option>
                        @foreach ($dispensablePrescriptions as $rx)
                            <option value="{{ $rx->id }}">
                                {{ $rx->prescription_number }}
                                @if ($rx->customer) — {{ $rx->customer->name }} @endif
                                @if ($rx->lines->isNotEmpty())
                                    ({{ $rx->lines->map(fn($l) => ($l->product?->brand ?? 'Item').' ×'.$l->remainingQuantity())->implode(', ') }})
                                @endif
                            </option>
                        @endforeach
                    </select>

                    {{-- Selected prescription details --}}
                    @if ($selectedPrescription)
                        <div class="rounded-xl bg-white border border-emerald-200 p-3 text-xs space-y-2">
                            {{-- Prescription header --}}
                            <div class="flex items-center justify-between">
                                <span class="font-mono font-bold text-teal-700">{{ $selectedPrescription->prescription_number }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold
                                    @if(in_array($selectedPrescription->status,['verified','registered'])) bg-emerald-50 text-emerald-700
                                    @elseif($selectedPrescription->status==='partially_dispensed') bg-blue-50 text-blue-700
                                    @else bg-slate-100 text-slate-600 @endif">
                                    {{ ucwords(str_replace('_',' ',$selectedPrescription->status)) }}
                                </span>
                            </div>

                            {{-- Patient & prescriber --}}
                            <div class="text-slate-600 space-y-0.5">
                                @if ($selectedPrescription->customer)
                                    <div>Patient: <strong class="text-slate-800">{{ $selectedPrescription->customer->name }}</strong></div>
                                @endif
                                <div>Dr: {{ $selectedPrescription->doctor_name ?: $selectedPrescription->prescriber_name }}
                                    <span class="font-mono text-slate-400">({{ $selectedPrescription->prescriber_registration_no }})</span>
                                </div>
                                @if ($selectedPrescription->hospital_name)
                                    <div class="text-slate-400">{{ $selectedPrescription->hospital_name }}</div>
                                @endif
                            </div>

                            {{-- Medicine lines with remaining qty --}}
                            @if ($selectedPrescription->lines->isNotEmpty())
                                <div class="border-t border-slate-100 pt-2 space-y-1">
                                    @foreach ($selectedPrescription->lines as $rxLine)
                                        <div class="flex items-center justify-between">
                                            <span class="truncate font-medium text-slate-800">{{ $rxLine->product?->brand }}</span>
                                            <span class="font-mono shrink-0 ml-2 {{ $rxLine->remainingQuantity() <= 0 ? 'text-slate-400 line-through' : 'text-teal-700 font-bold' }}">
                                                {{ $rxLine->remainingQuantity() }} / {{ $rxLine->quantity_prescribed }} rem
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-slate-400 italic text-[10px]">No medicine lines — add medicines to the prescription first.</p>
                            @endif

                            {{-- Load into cart button --}}
                            @if ($selectedPrescription->lines->some(fn($l) => $l->remainingQuantity() > 0))
                                <button type="button" wire:click="loadSelectedPrescriptionItems"
                                        class="w-full py-1.5 px-2.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold transition text-[11px]">
                                    ↓ Load Rx Medicines into Cart
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            {{-- Customer & Credit Panel (UC-26) --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-500">
                    <span>{{ __('credits.customer') }}</span>
                    @if ($selectedCustomer)
                        <button type="button" wire:click="clearCustomer" class="text-rose-500 hover:text-rose-700 font-semibold lowercase text-[11px]">✕ remove</button>
                    @endif
                </div>

                @if (! $selectedCustomer)
                    <div class="relative">
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="customerSearch"
                            placeholder="{{ __('credits.select_customer') }}..."
                            class="w-full rounded-xl border-slate-300 text-xs py-2 px-3 focus:border-teal-500 focus:ring-teal-200"
                        />
                        @if (!empty($customerSearchResults))
                            <div class="absolute z-20 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-48 overflow-y-auto divide-y divide-slate-100 text-xs">
                                @foreach ($customerSearchResults as $res)
                                    <button
                                        type="button"
                                        wire:click="selectCustomer({{ $res['id'] }})"
                                        class="w-full text-left p-2.5 hover:bg-teal-50 transition flex items-center justify-between">
                                        <div>
                                            <div class="font-bold text-slate-900">{{ $res['name'] }}</div>
                                            <div class="text-[10px] text-slate-500">{{ $res['phone'] }}</div>
                                        </div>
                                        @if ($res['has_credit'])
                                            <span class="rounded-full bg-teal-100 text-teal-800 px-2 py-0.5 text-[10px] font-bold">
                                                Credit: {{ number_format($res['available_credit'] / 100, 2) }} ETB
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-900">{{ $selectedCustomer->name }}</span>
                            <span class="text-slate-500 font-mono text-[11px]">{{ $selectedCustomer->phone }}</span>
                        </div>

                        @if ($selectedCustomer->creditAccount)
                            <div class="pt-2 border-t border-slate-200/80 space-y-1">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-teal-700">{{ __('credits.credit_details') }}</div>
                                <div class="grid grid-cols-3 gap-1 text-[11px]">
                                    <div class="bg-white rounded p-1.5 border border-slate-200 text-center">
                                        <div class="text-slate-400 text-[9px]">{{ __('credits.credit_limit') }}</div>
                                        <div class="font-bold font-mono">{{ $selectedCustomer->creditAccount->limitEtb() }}</div>
                                    </div>
                                    <div class="bg-white rounded p-1.5 border border-slate-200 text-center">
                                        <div class="text-slate-400 text-[9px]">{{ __('credits.balance_outstanding') }}</div>
                                        <div class="font-bold font-mono text-rose-600">{{ $selectedCustomer->creditAccount->balanceEtb() }}</div>
                                    </div>
                                    <div class="bg-white rounded p-1.5 border border-slate-200 text-center">
                                        <div class="text-slate-400 text-[9px]">{{ __('credits.available_credit') }}</div>
                                        <div class="font-bold font-mono text-emerald-600">{{ $selectedCustomer->creditAccount->availableCreditEtb() }}</div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="text-[11px] text-slate-500 italic">{{ __('credits.no_credit_account') }}</div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-5">
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center justify-between">
                    <span>{{ __('sales.payment_summary') }}</span>
                    <span class="text-xs font-normal text-slate-500">ETB</span>
                </h2>

                {{-- Totals Breakdown --}}
                <div class="space-y-2 text-sm">
                    @if ($selectedPrescription || $selectedCustomer)
                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3 py-2 text-xs space-y-0.5 mb-2">
                            @if ($selectedCustomer)
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Customer:</span>
                                    <span class="font-semibold text-slate-800">{{ $selectedCustomer->name }}</span>
                                </div>
                            @endif
                            @if ($selectedPrescription)
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Prescription:</span>
                                    <span class="font-mono font-bold text-teal-700">{{ $selectedPrescription->prescription_number }} ({{ $selectedPrescription->prescription_date?->format('Y-m-d') }})</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>Items / Units</span>
                        <span class="font-semibold text-slate-700 tabular-nums">{{ count($cart) }} items · {{ collect($cart)->sum('quantity') }} units</span>
                    </div>

                    <div class="flex items-center justify-between text-slate-600">
                        <span>{{ __('sales.total_payable') }}</span>
                        <span class="text-xl font-extrabold text-slate-900 font-mono">{{ number_format($cartTotalSantim / 100, 2) }}</span>
                    </div>

                    <div class="flex items-center justify-between text-slate-600">
                        <span>{{ __('sales.total_paid') }}</span>
                        <span class="font-bold text-emerald-700 font-mono">{{ number_format($totalPaidSantim / 100, 2) }}</span>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="font-bold text-slate-800">{{ __('sales.balance_due') }}</span>
                        <span @class([
                            'text-lg font-extrabold font-mono',
                            'text-rose-600' => $balanceSantim > 0,
                            'text-emerald-600' => $balanceSantim === 0,
                            'text-amber-600' => $balanceSantim < 0,
                        ])>
                            {{ number_format($balanceSantim / 100, 2) }}
                        </span>
                    </div>
                </div>

                {{-- Quick Exact Cash Button --}}
                @if ($cartTotalSantim > 0)
                    <div class="flex gap-2">
                        <button
                            type="button"
                            wire:click="setExactCash"
                            class="flex-1 rounded-xl bg-teal-50 border border-teal-200 px-3 py-2 text-xs font-bold text-teal-800 hover:bg-teal-100 transition shadow-sm">
                            {{ __('sales.exact_cash') }} ({{ number_format($cartTotalSantim / 100, 2) }})
                        </button>
                    </div>

                    {{-- Denomination Chips --}}
                    <div class="grid grid-cols-4 gap-1.5 pt-1">
                        @foreach ([50, 100, 200, 500] as $denom)
                            <button
                                type="button"
                                wire:click="addCashDenomination({{ $denom }})"
                                class="rounded-lg border border-slate-200 bg-slate-50 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 transition">
                                +{{ $denom }}
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Tenders Recorded List --}}
                @if (!empty($payments))
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('sales.payments') }}</div>
                        <div class="space-y-1.5">
                            @foreach ($payments as $idx => $p)
                                <div class="flex items-center justify-between bg-slate-50 rounded-xl px-3 py-2 text-xs border border-slate-200">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900">{{ $this->paymentMethodLabel($p['method']) }}</div>
                                        @if ($p['reference'])
                                            <div class="text-[10px] text-slate-500 font-mono truncate">Ref: {{ $p['reference'] }}</div>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold font-mono text-slate-900">{{ number_format($p['amount'] / 100, 2) }}</span>
                                        <button type="button" wire:click="removePayment({{ $idx }})" class="text-slate-400 hover:text-rose-600">✕</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Add Payment Form --}}
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="text-xs font-bold text-slate-800">{{ __('sales.add_payment_tender') }}</div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[11px] font-medium text-slate-600">{{ __('sales.method') }}</label>
                            <select
                                wire:model="selectedPaymentMethod"
                                class="w-full rounded-xl border-slate-300 text-xs py-2 focus:border-teal-500 focus:ring-teal-200">
                                @foreach ($activeMethods as $m)
                                    <option value="{{ $m }}">{{ $this->paymentMethodLabel($m) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-[11px] font-medium text-slate-600">{{ __('sales.amount') }} (ETB)</label>
                            <input
                                type="number"
                                step="0.01"
                                wire:model="paymentAmountInput"
                                class="w-full rounded-xl border-slate-300 text-xs py-2 font-mono text-right focus:border-teal-500 focus:ring-teal-200"
                            />
                        </div>
                    </div>

                    @if ($selectedPaymentMethod !== 'cash')
                        <div>
                            <label class="text-[11px] font-medium text-slate-600">{{ __('sales.reference_hint') }}</label>
                            <input
                                type="text"
                                wire:model="paymentReferenceInput"
                                placeholder="{{ __('sales.reference_placeholder') }}"
                                class="w-full rounded-xl border-slate-300 text-xs py-2 font-mono focus:border-teal-500 focus:ring-teal-200"
                            />
                        </div>
                    @endif

                    <button
                        type="button"
                        wire:click="addPayment"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 transition shadow-sm">
                        + {{ __('sales.add_payment_button') }}
                    </button>
                </div>

                {{-- Complete Sale Submit Button --}}
                <div class="pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        wire:click="submitSale"
                        wire:loading.attr="disabled"
                        @disabled(empty($cart) || $balanceSantim !== 0)
                        class="w-full rounded-xl bg-teal-600 py-3 text-sm font-bold text-white hover:bg-teal-700 transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                        <span wire:loading.remove wire:target="submitSale">{{ __('sales.complete_sale_button') }}</span>
                        <span wire:loading wire:target="submitSale">{{ __('sales.processing_sale') }}...</span>
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </button>
                </div>
            </div>
        </div>

    </div>

    {{-- A2: Manual Batch Override Modal --}}
    @if ($overrideModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">{{ __('sales.batch_override_title') }}</h3>
                    <button wire:click="$set('overrideModalOpen', false)" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ __('sales.select_batch') }}</label>
                        @php
                            $targetLine = collect($cart)->firstWhere('temp_id', $overrideCartTempId);
                        @endphp
                        @if ($targetLine)
                            <select
                                wire:model="overrideSelectedBatchId"
                                class="w-full rounded-xl border-slate-300 text-xs py-2 focus:border-teal-500 focus:ring-teal-200">
                                @foreach ($targetLine['available_batches'] as $b)
                                    <option value="{{ $b['id'] }}">
                                        {{ $b['batch_no'] }} (Exp: {{ $b['expiry'] }} • Stock: {{ $b['stock'] }})
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('sales.override_reason_label') }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model="overrideReason"
                            placeholder="{{ __('sales.override_reason_placeholder') }}"
                            class="w-full rounded-xl border-slate-300 text-xs py-2 focus:border-teal-500 focus:ring-teal-200"
                        />
                        @error('overrideReason')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        wire:click="$set('overrideModalOpen', false)"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        {{ __('common.cancel') }}
                    </button>
                    <button
                        type="button"
                        wire:click="saveBatchOverride"
                        class="rounded-xl bg-teal-600 px-4 py-2 text-xs font-bold text-white hover:bg-teal-700 shadow-sm">
                        {{ __('sales.apply_override') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Hold Sale Modal (UC-14) --}}
    @if ($holdModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('sales.hold_sale_title') }}</h3>
                        <p class="text-xs text-slate-500">{{ __('sales.hold_sale_subtitle') }}</p>
                    </div>
                    <button wire:click="$set('holdModalOpen', false)" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('sales.hold_reference_label') }}
                        </label>
                        <input
                            type="text"
                            wire:model="holdReferenceInput"
                            placeholder="{{ __('sales.hold_reference_placeholder') }}"
                            class="w-full rounded-xl border-slate-300 text-xs py-2 focus:border-teal-500 focus:ring-teal-200"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        wire:click="$set('holdModalOpen', false)"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        {{ __('common.cancel') }}
                    </button>
                    <button
                        type="button"
                        wire:click="confirmHold"
                        class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700 shadow-sm">
                        {{ __('sales.confirm_hold_button') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Held Sales List Modal (UC-14) --}}
    @if ($heldSalesModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('sales.held_sales_modal_title') }}</h3>
                        <p class="text-xs text-slate-500">{{ __('sales.user_single_shift_notice') }}</p>
                    </div>
                    <button wire:click="$set('heldSalesModalOpen', false)" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                @if ($heldSales->isEmpty())
                    <div class="py-12 text-center text-sm text-slate-500">
                        {{ __('sales.no_held_sales_found') }}
                    </div>
                @else
                    <div class="overflow-y-auto max-h-80 divide-y divide-slate-100">
                        @foreach ($heldSales as $held)
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-sm text-slate-900">{{ $held->reference ?: '#' . $held->id }}</span>
                                        <span class="text-xs font-mono font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-full border border-teal-200">
                                            {{ $held->totalEtb() }} ETB
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        {{ $held->itemsCount() }} {{ __('sales.cart_items') }} • {{ __('sales.held_at') }}: {{ $held->held_at->diffForHumans() }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        wire:click="resumeSale({{ $held->id }})"
                                        class="rounded-xl bg-teal-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-teal-700 transition shadow-sm">
                                        {{ __('sales.resume_sale_button') }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="discardSale({{ $held->id }})"
                                        wire:confirm="{{ __('sales.discard_confirm') }}"
                                        class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                                        {{ __('sales.discard_sale_button') }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="flex items-center justify-end pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        wire:click="$set('heldSalesModalOpen', false)"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        {{ __('common.close') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════
         Rx Drawer — Inline Prescription Quick-Create (INSIDE root div)
    ══════════════════════════════════════════════════════════════════ --}}
    @if ($rxDrawerOpen)
    {{-- Backdrop --}}
    <div class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm"
         wire:click="closeRxDrawer" aria-hidden="true"></div>

    {{-- Drawer panel --}}
    <div class="fixed inset-y-0 right-0 z-50 flex w-full max-w-lg flex-col bg-white shadow-2xl"
         role="dialog" aria-modal="true" aria-label="New Prescription">

        {{-- Drawer header --}}
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-6 py-4 shrink-0">
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-100 text-teal-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">New Prescription</h2>
                    @if ($pendingRxBrand)
                        <p class="text-xs text-teal-700 font-medium">For: {{ $pendingRxBrand }}</p>
                    @else
                        <p class="text-xs text-slate-500">Record prescriber details and attach the prescription document</p>
                    @endif
                </div>
            </div>
            <button type="button" wire:click="closeRxDrawer"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Scrollable form body --}}
        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">

            @error('rxPrescriberName')
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 font-medium" role="alert">
                    {{ $message }}
                </div>
            @enderror

            {{-- ── PRESCRIBER ── --}}
            <fieldset class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 space-y-4">
                <legend class="px-1 text-xs font-bold uppercase tracking-wider text-slate-600">Prescriber Information</legend>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Doctor Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model="rxPrescriberName"
                               placeholder="Dr. Full Name"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Licence / Reg. No. <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model="rxPrescriberRegNo"
                               placeholder="e.g. MED-12345"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm font-mono focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Prescription Date <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" wire:model="rxPrescriptionDate"
                               max="{{ now()->toDateString() }}"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Hospital / Clinic
                        </label>
                        <input type="text" wire:model="rxHospitalName"
                               placeholder="e.g. Black Lion Hospital"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    </div>
                </div>
            </fieldset>

            {{-- ── PATIENT ── --}}
            <fieldset class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                <legend class="px-1 text-xs font-bold uppercase tracking-wider text-slate-600">Patient (optional)</legend>

                <div class="relative">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Search Patient</label>
                    <input type="text" wire:model.live.debounce.300ms="rxPatientSearch"
                           placeholder="Search by name or phone…"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @if (! empty($rxPatientSearchResults))
                        <div class="absolute z-10 left-0 right-0 mt-1 rounded-xl border border-slate-200 bg-white shadow-lg max-h-40 overflow-y-auto">
                            @foreach ($rxPatientSearchResults as $pt)
                                <button type="button" wire:click="rxSelectPatient({{ $pt['id'] }})"
                                        class="w-full text-left px-3 py-2 text-xs hover:bg-slate-50 transition flex items-center justify-between border-b border-slate-100 last:border-0">
                                    <span class="font-medium text-slate-800">{{ $pt['name'] }}</span>
                                    <span class="font-mono text-slate-500">{{ $pt['phone'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($rxPatientCustomerId)
                    <div class="flex items-center gap-2 rounded-xl bg-teal-50 border border-teal-200 px-3 py-2">
                        <svg class="h-4 w-4 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span class="text-xs font-semibold text-teal-800">{{ $rxPatientName }}</span>
                        <span class="text-xs text-teal-600 font-mono ml-auto">{{ $rxPatientPhone }}</span>
                    </div>
                @endif
            </fieldset>

            {{-- ── MEDICINES ── --}}
            <fieldset class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                <legend class="px-1 text-xs font-bold uppercase tracking-wider text-slate-600">Prescribed Medicines</legend>

                @if ($pendingRxBrand)
                    <p class="text-xs text-teal-700 font-medium flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Detected: <strong>{{ $pendingRxBrand }}</strong> — pre-filled below
                    </p>
                @endif

                @foreach ($rxMedicineLines as $mi => $ml)
                    <div wire:key="rxline-{{ $ml['temp_id'] ?? $mi }}" class="rounded-xl border border-slate-200 bg-white p-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Medicine {{ $mi + 1 }}</span>
                            @if (count($rxMedicineLines) > 1)
                                <button type="button" wire:click="rxRemoveMedicineLine({{ $mi }})"
                                        class="text-[10px] font-semibold text-rose-500 hover:text-rose-700 transition">
                                    ✕ Remove
                                </button>
                            @endif
                        </div>

                        {{-- Product search --}}
                        <div class="relative">
                            <input type="text"
                                   wire:model.live.debounce.250ms="rxMedicineLines.{{ $mi }}.search"
                                   placeholder="Search medicine by brand or generic…"
                                   class="w-full rounded-xl border border-slate-300 py-1.5 px-3 text-xs focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            @if (! empty($ml['results']))
                                <div class="absolute z-20 left-0 right-0 mt-1 rounded-xl border border-slate-200 bg-white shadow-lg max-h-44 overflow-y-auto">
                                    @foreach ($ml['results'] as $res)
                                        <button type="button"
                                                wire:click="rxSelectMedicine({{ $mi }}, {{ $res['id'] }}, '{{ addslashes($res['label']) }}')"
                                                class="w-full text-left px-3 py-2 text-xs hover:bg-slate-50 transition border-b border-slate-100 last:border-0 flex items-center justify-between gap-2">
                                            <span class="font-medium text-slate-800">{{ $res['label'] }}</span>
                                            <span class="text-[10px] text-slate-500 shrink-0">
                                                {{ strtoupper($res['classification'] ?? '') }}
                                                · Stock: {{ $res['available_stock'] ?? 0 }}
                                                @if (!empty($res['price_etb'])) · {{ $res['price_etb'] }} ETB @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if (! empty($ml['product_id']))
                            <div class="flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5 text-teal-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span class="text-[11px] font-semibold text-teal-700">{{ $ml['product_name'] }}</span>
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-0.5">Dose</label>
                                <input type="text"
                                       wire:model="rxMedicineLines.{{ $mi }}.dose"
                                       placeholder="e.g. 500mg"
                                       class="w-full rounded-lg border border-slate-300 py-1.5 px-2 text-xs focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-500/20 transition">
                            </div>
                            <div>
                                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-600 mb-0.5">
                                    Qty Prescribed <span class="text-rose-500">*</span>
                                </label>
                                <input type="number"
                                       wire:model.live.debounce.300ms="rxMedicineLines.{{ $mi }}.quantity"
                                       min="1"
                                       class="w-full rounded-lg border border-slate-300 py-1.5 px-2 text-xs font-mono focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-500/20 transition">
                            </div>
                        </div>
                    </div>
                @endforeach

                <button type="button" wire:click="rxAddMedicineLine"
                        class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl border border-dashed border-teal-300 bg-teal-50/50 py-2 text-xs font-semibold text-teal-700 hover:border-teal-400 hover:bg-teal-100 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Add Another Medicine
                </button>
            </fieldset>

            {{-- ── PRESCRIPTION DOCUMENT ── --}}
            <fieldset class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 space-y-3">
                <legend class="px-1 text-xs font-bold uppercase tracking-wider text-slate-600">Prescription Document</legend>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Upload Image / Scan
                        <span class="ml-1 font-normal normal-case text-slate-400">(optional — JPG, PNG, PDF · Max 5 MB)</span>
                    </label>
                    <input type="file" wire:model="rxScan"
                           accept="image/jpeg,image/png,image/webp,application/pdf"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 transition cursor-pointer">
                    @error('rxScan') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                </div>

                @if ($rxScan)
                    @php
                        $rxExt = strtolower($rxScan->getClientOriginalExtension());
                        $rxIsImg = in_array($rxExt, ['jpg','jpeg','png','webp']);
                    @endphp
                    <div class="flex items-center gap-3 rounded-xl border border-teal-200 bg-teal-50 px-3 py-2">
                        @if ($rxIsImg)
                            <img src="{{ $rxScan->temporaryUrl() }}" alt="Preview"
                                 class="h-12 w-12 rounded-lg object-cover ring-1 ring-teal-200 shrink-0">
                        @else
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-slate-100 shrink-0">
                                <svg class="h-6 w-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-teal-800 truncate">{{ $rxScan->getClientOriginalName() }}</p>
                            <p class="text-[11px] text-teal-600">{{ number_format($rxScan->getSize() / 1024, 1) }} KB · {{ strtoupper($rxExt) }}</p>
                        </div>
                        <svg class="h-4 w-4 text-teal-500 shrink-0 ml-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                @endif
            </fieldset>

        </div>

        {{-- Drawer footer actions --}}
        <div class="border-t border-slate-200 bg-white px-6 py-4 shrink-0 flex items-center justify-between gap-3">
            <button type="button" wire:click="closeRxDrawer"
                    class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                Cancel
            </button>
            <button type="button" wire:click="saveRxAndDispense" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition disabled:opacity-60">
                <svg wire:loading.remove wire:target="saveRxAndDispense" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <svg wire:loading wire:target="saveRxAndDispense" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Register &amp; Add to Cart
            </button>
        </div>
    </div>
    @endif

</div>{{-- end Livewire root --}}
