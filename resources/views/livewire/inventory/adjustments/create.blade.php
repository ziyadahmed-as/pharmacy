<div class="max-w-4xl mx-auto space-y-6 pb-12">

    {{-- ══════════════════ HEADER ═════════════════════════════════════════════ --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-amber-600 mb-1">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                STOCK ADJUSTMENT REQUEST
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('catalogue.request_stock_adjustment') }}</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ __('catalogue.adjustments_subtitle') }}</p>
        </div>
        <a href="{{ route('inventory.adjustments.index') }}" wire:navigate
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm">
            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            {{ __('common.back_to_list') }}
        </a>
    </div>

    {{-- Error banner --}}
    @if ($errorMessage || $errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-sm" role="alert">
            <div class="flex items-start gap-2">
                <svg class="h-4 w-4 mt-0.5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    @if ($errorMessage)
                        <p class="font-semibold">{{ $errorMessage }}</p>
                    @endif
                    @if ($errors->any())
                        <ul class="list-disc list-inside space-y-0.5 text-xs text-rose-700 mt-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <form wire:submit.prevent="submit" class="space-y-5" novalidate>

        {{-- ══ STEP 1 — ADJUSTMENT CATEGORY ═══════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700 shrink-0">1</span>
                <h2 class="text-sm font-bold text-slate-800">Adjustment Category</h2>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach ($subReasonCfg as $code => $cfg)
                        @php
                            $isSelected = $sub_reason === $code;
                            $colors = [
                                'rose'   => ['border' => 'border-rose-400',   'bg' => 'bg-rose-50',   'text' => 'text-rose-800',   'icon' => 'text-rose-500'],
                                'orange' => ['border' => 'border-orange-400', 'bg' => 'bg-orange-50', 'text' => 'text-orange-800', 'icon' => 'text-orange-500'],
                                'amber'  => ['border' => 'border-amber-400',  'bg' => 'bg-amber-50',  'text' => 'text-amber-800',  'icon' => 'text-amber-500'],
                                'red'    => ['border' => 'border-red-400',    'bg' => 'bg-red-50',    'text' => 'text-red-800',    'icon' => 'text-red-500'],
                                'blue'   => ['border' => 'border-blue-400',   'bg' => 'bg-blue-50',   'text' => 'text-blue-800',   'icon' => 'text-blue-500'],
                                'purple' => ['border' => 'border-purple-400', 'bg' => 'bg-purple-50', 'text' => 'text-purple-800', 'icon' => 'text-purple-500'],
                                'slate'  => ['border' => 'border-slate-400',  'bg' => 'bg-slate-50',  'text' => 'text-slate-800',  'icon' => 'text-slate-500'],
                                'teal'   => ['border' => 'border-teal-400',   'bg' => 'bg-teal-50',   'text' => 'text-teal-800',   'icon' => 'text-teal-500'],
                            ][$cfg['color']];
                        @endphp
                        <button type="button"
                                wire:click="$set('sub_reason', '{{ $code }}')"
                                @class([
                                    'relative flex flex-col items-start gap-1.5 rounded-xl border-2 p-3 text-left transition cursor-pointer',
                                    'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/50' => ! $isSelected,
                                    $colors['border'] . ' ' . $colors['bg']                                   => $isSelected,
                                ])>
                            <div class="flex items-center gap-2 w-full">
                                <svg class="h-4 w-4 shrink-0 {{ $isSelected ? $colors['icon'] : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $cfg['icon'] }}"/>
                                </svg>
                                @if ($isSelected)
                                    <span class="ml-auto h-4 w-4 rounded-full {{ str_replace('text-', 'bg-', $colors['icon']) }} shrink-0 flex items-center justify-center">
                                        <svg class="h-2.5 w-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </span>
                                @endif
                            </div>
                            <span class="text-xs font-bold {{ $isSelected ? $colors['text'] : 'text-slate-700' }} leading-tight">{{ $cfg['label'] }}</span>
                            @if ($cfg['direction'] === 'add')
                                <span class="text-[10px] font-semibold text-teal-700 bg-teal-100 px-1.5 py-0.5 rounded">+ Adds Stock</span>
                            @elseif ($cfg['direction'] === 'both')
                                <span class="text-[10px] font-semibold text-blue-700 bg-blue-100 px-1.5 py-0.5 rounded">+/− Both</span>
                            @else
                                <span class="text-[10px] font-semibold text-rose-700 bg-rose-100 px-1.5 py-0.5 rounded">− Deducts Stock</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                @if (isset($subReasonCfg[$sub_reason]))
                    <p class="mt-3 text-xs text-slate-500 italic">{{ $subReasonCfg[$sub_reason]['description'] }}</p>
                @endif
            </div>
        </section>

        {{-- ══ STEP 2 — PRODUCT & BATCH ════════════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700 shrink-0">2</span>
                <h2 class="text-sm font-bold text-slate-800">Select Product &amp; Batch</h2>
            </div>
            <div class="p-5 space-y-4">

                {{-- Stock Product Selection --}}
                <div class="space-y-3">
                    <div class="relative">
                        <div class="flex items-center justify-between mb-1">
                            <label for="product_search" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Filter Stock Products
                            </label>
                            @if ($product_id || $product_search !== '')
                                <button type="button" wire:click="clearSelectedProduct" class="text-xs font-semibold text-teal-700 hover:underline">
                                    Clear Selection
                                </button>
                            @endif
                        </div>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                            </svg>
                            <input id="product_search"
                                   type="text"
                                   wire:model.live.debounce.250ms="product_search"
                                   placeholder="Search stocked products by brand, generic name, code, or barcode…"
                                   class="w-full rounded-xl border border-slate-300 py-2.5 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        </div>
                        @if ($this->matchingProducts->isNotEmpty())
                            <div class="absolute z-30 left-0 right-0 mt-1 max-h-60 overflow-auto rounded-xl border border-slate-200 bg-white shadow-xl">
                                @foreach ($this->matchingProducts as $prod)
                                    <button type="button" wire:click="selectProduct({{ $prod->id }})"
                                            class="flex w-full items-center justify-between px-4 py-2.5 text-left text-sm hover:bg-teal-50 transition border-b border-slate-100 last:border-0">
                                        <div>
                                            <p class="font-semibold text-slate-900">{{ $prod->brand }} {{ $prod->strength }}</p>
                                            <p class="text-xs text-slate-500">{{ $prod->generic_name }} · {{ $prod->dosage_form }}</p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                                Stock: {{ number_format((int) ($prod->sellable_stock ?? 0)) }} {{ $prod->unit }}
                                            </span>
                                            @if ($prod->classification === 'controlled')
                                                <span class="inline-flex items-center rounded-full bg-purple-50 border border-purple-200 px-2 py-0.5 text-xs font-bold text-purple-700">Controlled</span>
                                            @endif
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div>
                        <label for="product_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Product from Stock <span class="text-rose-500">*</span>
                        </label>
                        @if ($this->stockedProducts->isNotEmpty())
                            <select id="product_id"
                                    wire:model.live="product_id"
                                    class="block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                                <option value="">— Select Product from Stock —</option>
                                @foreach ($this->stockedProducts as $prod)
                                    <option value="{{ $prod->id }}">
                                        {{ trim($prod->brand . ' ' . ($prod->strength ?? '')) }}
                                        ({{ $prod->generic_name }})
                                        — In Stock: {{ number_format((int) ($prod->sellable_stock ?? 0)) }} {{ $prod->unit }}
                                        @if ($prod->classification === 'controlled') [Controlled] @endif
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <div class="rounded-xl border border-dashed border-amber-300 bg-amber-50/70 px-4 py-3 text-sm text-amber-800">
                                {{ $this->isAddition ? 'No stocked batches found in inventory yet.' : 'No products with available sellable stock found.' }}
                                @if (auth()->user()?->hasPermission('stock.receive'))
                                    <a href="{{ route('inventory.receive') }}" class="ml-1 font-semibold underline hover:text-amber-950">Receive Stock &rarr;</a>
                                @endif
                            </div>
                        @endif
                        @error('product_id') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Batch selector --}}
                @if ($product_id)
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Batch <span class="text-rose-500">*</span>
                        </label>
                        <select wire:model.live="batch_id"
                                class="block w-full rounded-xl border border-slate-300 py-2.5 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                            <option value="">— Select Batch —</option>
                            @foreach ($this->availableBatches as $b)
                                @php
                                    $sellable = $b->sellableStockQuantity();
                                @endphp
                                <option value="{{ $b->id }}">
                                    {{ $b->batch_no }}
                                    · Exp: {{ $b->expiry_date->format('Y-m-d') }}
                                    · Stock: {{ $sellable }}
                                    {{ $b->supplier_name ? '· Supplier: '.$b->supplier_name : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('batch_id') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                    </div>
                @endif

                {{-- Batch info card --}}
                @if ($this->selectedBatch)
                    @php $b = $this->selectedBatch; @endphp
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Available Stock</span>
                            <span class="text-xl font-extrabold text-slate-900">{{ $b->sellableStockQuantity() }}</span>
                            <span class="text-xs text-slate-500 ml-1">units</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Batch No.</span>
                            <span class="text-sm font-mono font-bold text-slate-800">{{ $b->batch_no }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Expiry Date</span>
                            @php $isExpired = $b->expiry_date->isPast(); @endphp
                            <span @class(['text-sm font-bold', 'text-rose-700' => $isExpired, 'text-slate-800' => !$isExpired])>
                                {{ $b->expiry_date->format('M d, Y') }}
                                @if ($isExpired) <span class="text-[10px] ml-1">(EXPIRED)</span> @endif
                            </span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Supplier</span>
                            <span class="text-sm font-semibold text-slate-700">{{ $b->supplier_name ?: '—' }}</span>
                        </div>
                        @if ($canViewCost && $b->unit_cost)
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Unit Cost</span>
                                <span class="text-sm font-bold text-slate-800">{{ number_format($b->unit_cost / 100, 2) }} ETB</span>
                            </div>
                        @endif
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Classification</span>
                            <span @class(['text-sm font-bold', 'text-purple-700' => $this->isControlled, 'text-slate-700' => !$this->isControlled])>
                                {{ ucfirst($b->product->classification ?? 'General') }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- ══ STEP 3 — QUANTITY & DETAILS ════════════════════════════════════ --}}
        @if ($this->selectedBatch)
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700 shrink-0">3</span>
                <h2 class="text-sm font-bold text-slate-800">Quantity &amp; Details</h2>
            </div>
            <div class="p-5 space-y-4">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    {{-- Quantity --}}
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ $this->isAddition ? 'Quantity to Add' : 'Quantity to Remove' }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            @if ($this->isAddition)
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-teal-600 font-bold text-sm">+</span>
                            @else
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-rose-600 font-bold text-sm">−</span>
                            @endif
                            <input type="number" min="1"
                                   wire:model.live.debounce.400ms="quantity"
                                   placeholder="Enter quantity"
                                   class="w-full rounded-xl border border-slate-300 py-2.5 pl-8 pr-3 text-sm font-semibold focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        </div>
                        @error('quantity') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                    </div>

                    {{-- Reference number --}}
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Reference Number <span class="text-slate-400 font-normal">(optional)</span>
                        </label>
                        <input type="text" wire:model="reference_number"
                               placeholder="e.g. Report #, Incident ID"
                               class="w-full rounded-xl border border-slate-300 py-2.5 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('reference_number') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Projected balance / impact card --}}
                @if ($quantity && $this->projectedStock !== null)
                    @php
                        $ok = $this->projectedStock >= 0;
                        $pct = $this->selectedBatch->sellableStockQuantity() > 0
                            ? round(abs($this->signedQuantity) / $this->selectedBatch->sellableStockQuantity() * 100)
                            : 0;
                    @endphp
                    <div @class([
                        'rounded-xl p-4 border grid grid-cols-1 sm:grid-cols-3 gap-4',
                        'bg-rose-50 border-rose-200' => ! $ok,
                        'bg-teal-50 border-teal-200' => $ok && $this->isAddition,
                        'bg-slate-50 border-slate-200' => $ok && ! $this->isAddition,
                    ])>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">Before</p>
                            <p class="text-xl font-extrabold text-slate-800">{{ $this->selectedBatch->sellableStockQuantity() }}</p>
                        </div>
                        <div class="flex items-center justify-center">
                            <div class="text-center">
                                <p class="text-[10px] font-bold uppercase tracking-wider {{ $this->isAddition ? 'text-teal-600' : 'text-rose-600' }} mb-0.5">
                                    Change
                                </p>
                                <p class="text-xl font-extrabold {{ $this->isAddition ? 'text-teal-700' : 'text-rose-700' }}">
                                    {{ $this->signedQuantity > 0 ? '+' : '' }}{{ $this->signedQuantity }}
                                </p>
                                @if ($pct > 0 && !$this->isAddition)
                                    <p class="text-[10px] text-slate-500">{{ $pct }}% of batch</p>
                                @endif
                            </div>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">After</p>
                            <p @class(['text-xl font-extrabold', 'text-rose-700' => !$ok, 'text-slate-800' => $ok])>
                                {{ $this->projectedStock }}
                            </p>
                            @if (!$ok)
                                <p class="text-xs font-semibold text-rose-700 mt-0.5">Cannot go negative</p>
                            @endif
                        </div>
                    </div>

                    @if ($this->requiresRecountEstimated)
                        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3">
                            <svg class="h-4 w-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <p class="text-xs text-amber-800 font-medium">
                                {{ __('catalogue.recount_required_before_approval') }}
                                (Policy BR-07 — high-value threshold)
                            </p>
                        </div>
                    @endif
                @endif

                {{-- Written reason --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Description / Justification <span class="text-rose-500">*</span>
                    </label>
                    <textarea wire:model="written_reason" rows="3"
                              placeholder="Describe the reason in detail (e.g., 5 bottles of Amoxicillin 500 mg dropped from shelf during stocktake on 15 Dec 2026, packaging broken and product contaminated)…"
                              class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"></textarea>
                    @error('written_reason') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                </div>

            </div>
        </section>

        {{-- ══ STEP 4 — EVIDENCE UPLOAD ════════════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-700 shrink-0">4</span>
                <h2 class="text-sm font-bold text-slate-800">Supporting Evidence <span class="text-slate-400 text-xs font-normal">(optional)</span></h2>
            </div>
            <div class="p-5">
                <p class="text-xs text-slate-500 mb-3">Upload a photograph of the damaged/expired products or any supporting document (JPG, PNG, PDF — max 5 MB).</p>
                <input type="file" wire:model="photo"
                       accept="image/jpeg,image/png,image/webp,application/pdf"
                       class="block text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100 transition cursor-pointer">
                @error('photo') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                @if ($photo)
                    <div class="mt-3 flex items-center gap-2 rounded-xl border border-teal-200 bg-teal-50 px-4 py-2.5 text-xs text-teal-800">
                        <svg class="h-4 w-4 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        {{ $photo->getClientOriginalName() }} ({{ number_format($photo->getSize() / 1024, 1) }} KB) — ready to upload
                    </div>
                @endif
            </div>
        </section>

        {{-- ══ STEP 5 — CONTROLLED DRUG WITNESS ═══════════════════════════════ --}}
        @if ($this->isControlled)
        <section class="rounded-2xl border border-purple-200 bg-purple-50/60 shadow-sm overflow-hidden">
            <div class="border-b border-purple-100 bg-purple-100/50 px-6 py-3.5 flex items-center gap-3">
                <svg class="h-5 w-5 text-purple-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <h2 class="text-sm font-bold text-purple-900">Mandatory Witness — Controlled Drug (UC-22)</h2>
            </div>
            <div class="p-5">
                <p class="text-xs text-purple-700 mb-3">This product is a controlled substance. Any stock adjustment requires a second named staff member as a witness per regulatory policy.</p>
                <select wire:model="second_person_id"
                        class="block w-full rounded-xl border border-purple-300 py-2.5 px-3 text-sm focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-500/20">
                    <option value="">— Select Witness Staff Member —</option>
                    @foreach ($this->witnessUsers as $witness)
                        <option value="{{ $witness->id }}">{{ $witness->name }}</option>
                    @endforeach
                </select>
                @error('second_person_id') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
            </div>
        </section>
        @endif

        {{-- ══ SUBMIT FOOTER ════════════════════════════════════════════════════ --}}
        <div class="sticky bottom-4 z-20">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xl px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="text-xs text-slate-500">
                    This request will be submitted for approval.
                    @if ($this->requiresRecountEstimated)
                        <span class="text-amber-700 font-semibold">A physical recount will also be required before approval.</span>
                    @endif
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('inventory.adjustments.index') }}" wire:navigate
                       class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Cancel
                    </a>
                    <button type="submit"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-amber-700 disabled:opacity-50 disabled:cursor-not-allowed transition">
                        <svg wire:loading.remove class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <svg wire:loading class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <span wire:loading.remove>Submit Adjustment Request</span>
                        <span wire:loading>Submitting…</span>
                    </button>
                </div>
            </div>
        </div>

        @endif {{-- end @if selectedBatch --}}
    </form>
</div>
