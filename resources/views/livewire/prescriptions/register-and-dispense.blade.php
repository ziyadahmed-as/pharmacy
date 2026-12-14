<div class="max-w-5xl mx-auto space-y-6 pb-12">

    {{-- ══════════════════ PAGE HEADER ════════════════════════════════════ --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-teal-600 mb-1">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <span>EXPRESS DISPENSING</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">New Prescription & Direct Dispense</h1>
            <p class="mt-0.5 text-sm text-slate-500">Register the prescription, add medicines, then proceed directly to payment.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('prescriptions.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Prescriptions
            </a>
            <a href="{{ route('prescriptions.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm">
                Register Only
            </a>
        </div>
    </div>

    {{-- Error / Info banners --}}
    @if ($errorMessage)
        <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-sm" role="alert">
            <svg class="h-4 w-4 mt-0.5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="flex-1 font-medium">{{ $errorMessage }}</div>
            <button wire:click="$set('errorMessage', null)" class="text-rose-400 hover:text-rose-600">✕</button>
        </div>
    @endif
    @if ($infoMessage)
        <div class="flex items-start gap-3 rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-800 shadow-sm">
            <svg class="h-4 w-4 mt-0.5 shrink-0 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="flex-1 font-medium">{{ $infoMessage }}</div>
            <button wire:click="$set('infoMessage', null)" class="text-teal-500 hover:text-teal-700">✕</button>
        </div>
    @endif

    <form wire:submit.prevent="saveAndDispense" class="space-y-5" novalidate>

        {{-- ══ STEP 1: PRESCRIBER ════════════════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700 shrink-0">1</span>
                <h2 class="text-sm font-bold text-slate-800">Prescriber Details</h2>
            </div>
            <div class="p-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">

                {{-- Prescriber search --}}
                <div class="sm:col-span-2 lg:col-span-4 relative">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Search Registered Prescriber
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                        </svg>
                        <input type="text"
                               wire:model.live.debounce.300ms="prescriberSearch"
                               placeholder="Search by name, licence number, hospital…"
                               class="w-full rounded-xl border border-slate-300 py-2 pl-9 pr-10 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @if ($prescriberId)
                            <button type="button" wire:click="clearPrescriber"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 hover:text-slate-700">
                                ✕ Clear
                            </button>
                        @endif
                    </div>
                    @if ($prescriberWarning)
                        <p class="mt-1 text-xs text-amber-700 font-medium">{{ $prescriberWarning }}</p>
                    @endif
                    @if (!empty($prescriberSearchResults))
                        <div class="absolute z-30 left-0 right-0 mt-1 rounded-xl border border-slate-200 bg-white shadow-xl max-h-56 overflow-y-auto">
                            @foreach ($prescriberSearchResults as $p)
                                <button type="button" wire:click="selectPrescriber({{ $p['id'] }})"
                                        class="w-full text-left px-4 py-2.5 hover:bg-slate-50 transition text-sm border-b border-slate-100 last:border-0 flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-900">{{ $p['name'] }}</span>
                                    <span class="text-xs text-slate-500">{{ $p['licence_number'] ?? 'No licence #' }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Doctor Name --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Doctor Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="prescriberName" placeholder="Dr. Full Name"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('prescriberName')<p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>@enderror
                </div>

                {{-- Reg No --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Licence / Reg. No. <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model="prescriberRegNo" placeholder="e.g. MED-12345"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm font-mono focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('prescriberRegNo')<p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>@enderror
                </div>

                {{-- Date --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Prescription Date <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" wire:model="prescriptionDate" max="{{ now()->toDateString() }}"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('prescriptionDate')<p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>@enderror
                </div>

                {{-- Hospital --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Hospital / Clinic
                    </label>
                    <input type="text" wire:model="hospitalName" placeholder="e.g. Black Lion Hospital"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                </div>
            </div>
        </section>

        {{-- ══ STEP 2: PATIENT ══════════════════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700 shrink-0">2</span>
                <h2 class="text-sm font-bold text-slate-800">Patient <span class="font-normal text-slate-400">(optional)</span></h2>
            </div>
            <div class="p-5 grid gap-4 sm:grid-cols-3">

                {{-- Patient search --}}
                <div class="sm:col-span-3 relative">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Search Existing Patient
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                        </svg>
                        <input type="text"
                               wire:model.live.debounce.300ms="patientSearch"
                               placeholder="Search by name or phone…"
                               class="w-full rounded-xl border border-slate-300 py-2 pl-9 pr-10 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @if ($customerId)
                            <button type="button" wire:click="clearPatient"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 hover:text-slate-700">
                                ✕ Clear
                            </button>
                        @endif
                    </div>
                    @if (!empty($patientSearchResults))
                        <div class="absolute z-30 left-0 right-0 mt-1 rounded-xl border border-slate-200 bg-white shadow-xl max-h-52 overflow-y-auto">
                            @foreach ($patientSearchResults as $pt)
                                <button type="button" wire:click="selectPatient({{ $pt['id'] }})"
                                        class="w-full text-left px-4 py-2.5 hover:bg-slate-50 transition text-sm border-b border-slate-100 last:border-0 flex items-center justify-between gap-2">
                                    <span class="font-semibold text-slate-900">{{ $pt['name'] }}</span>
                                    <span class="text-xs text-slate-500">{{ $pt['phone'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Patient Name</label>
                    <input type="text" wire:model="patientName" placeholder="Full name"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Phone</label>
                    <input type="text" wire:model="patientPhone" placeholder="+251 9…"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm font-mono focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                </div>

                @if ($customerId)
                    <div class="sm:col-span-3 flex items-center gap-2 rounded-xl border border-teal-200 bg-teal-50 px-4 py-2.5">
                        <svg class="h-4 w-4 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span class="text-xs font-semibold text-teal-800">Patient linked — ID #{{ $customerId }}</span>
                    </div>
                @endif
            </div>
        </section>

        {{-- ══ STEP 3: MEDICINES ═════════════════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700 shrink-0">3</span>
                    <h2 class="text-sm font-bold text-slate-800">
                        Medicines
                        @if ($lineCount > 0)
                            <span class="ml-2 inline-flex items-center rounded-full bg-teal-100 px-2 py-0.5 text-xs font-bold text-teal-800">
                                {{ $lineCount }} {{ $lineCount === 1 ? 'item' : 'items' }}
                            </span>
                        @endif
                    </h2>
                </div>
                <button type="button" wire:click="addLine"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-teal-700 transition shadow-sm">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Medicine
                </button>
            </div>

            {{-- Column headers --}}
            <div class="hidden lg:grid grid-cols-12 gap-2 px-5 py-2.5 bg-slate-50/40 border-b border-slate-100 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                <div class="col-span-4">Medicine · Strength · Form</div>
                <div class="col-span-2 text-center">Qty &amp; Unit</div>
                <div class="col-span-2">Dose / Frequency</div>
                <div class="col-span-2">FEFO Stock · Batch · Supplier</div>
                <div class="col-span-1 text-right">Subtotal</div>
                <div class="col-span-1"></div>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($lines as $idx => $line)
                    <div class="p-4 lg:p-5 space-y-3 lg:space-y-0 lg:grid lg:grid-cols-12 lg:gap-3 lg:items-start"
                         wire:key="line-{{ $line['temp_id'] }}">

                        {{-- Medicine search / name ──────────────────────────── --}}
                        <div class="lg:col-span-4 relative">
                            <label class="lg:hidden block text-xs font-semibold text-slate-600 mb-1">Medicine</label>
                            <div class="relative">
                                <svg class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                </svg>
                                <input type="text"
                                       wire:model.live.debounce.300ms="lines.{{ $idx }}.search"
                                       placeholder="Search medicine by brand or generic…"
                                       autocomplete="off"
                                       class="w-full rounded-xl border {{ $line['stock_error'] ? 'border-rose-400' : 'border-slate-300' }} py-2 pl-8 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            </div>

                            {{-- Selected medicine attributes --}}
                            @if (!empty($line['product_id']))
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                    @if (!empty($line['classification']))
                                        <span @class([
                                            'px-1.5 py-0.5 rounded-full font-bold uppercase text-[10px]',
                                            'bg-emerald-100 text-emerald-800' => $line['classification'] === 'otc',
                                            'bg-amber-100 text-amber-800' => $line['classification'] === 'rx',
                                            'bg-rose-100 text-rose-800' => $line['classification'] === 'controlled',
                                        ])>{{ strtoupper($line['classification']) }}</span>
                                    @endif
                                    @if (!empty($line['strength']))
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-700 font-medium">{{ $line['strength'] }}</span>
                                    @endif
                                    @if (!empty($line['dosage_form']))
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-600">{{ $line['dosage_form'] }}</span>
                                    @endif
                                    <span class="text-slate-500 font-medium">
                                        @ {{ $line['unit_price_etb'] ?? '0.00' }} ETB / {{ $line['unit_name'] ?? 'unit' }}
                                    </span>
                                </div>
                            @endif

                            {{-- Autocomplete dropdown --}}
                            @if (!empty($line['results']))
                                <div class="absolute z-30 left-0 right-0 mt-1 rounded-xl border border-slate-200 bg-white shadow-2xl max-h-72 overflow-y-auto">
                                    @foreach ($line['results'] as $res)
                                        <button type="button"
                                                wire:click="selectProduct({{ $idx }}, {{ $res['id'] }}, '{{ addslashes($res['label']) }}')"
                                                class="w-full text-left px-3 py-2.5 hover:bg-teal-50 transition border-b border-slate-100 last:border-0">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <span class="font-semibold text-sm text-slate-900">{{ $res['brand'] }}</span>
                                                    @if ($res['strength'])
                                                        <span class="text-xs text-slate-500 ml-1">{{ $res['strength'] }}</span>
                                                    @endif
                                                    <span @class([
                                                        'ml-1.5 text-[10px] px-1.5 py-0.5 rounded-full font-semibold',
                                                        'bg-emerald-100 text-emerald-800' => $res['classification'] === 'otc',
                                                        'bg-amber-100 text-amber-800' => $res['classification'] === 'rx',
                                                        'bg-red-100 text-red-800'     => $res['classification'] === 'controlled',
                                                    ])>{{ strtoupper($res['classification']) }}</span>
                                                    <div class="text-xs text-slate-500 mt-0.5">{{ $res['generic_name'] }} · {{ $res['dosage_form'] }}</div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <div class="text-xs font-semibold {{ $res['available_stock'] > 0 ? 'text-teal-700' : 'text-rose-600' }}">
                                                        Stock: {{ $res['available_stock'] }}
                                                    </div>
                                                    @if ($res['price_etb'])
                                                        <div class="text-xs text-slate-500">{{ $res['price_etb'] }} ETB</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Stock / FEFO info below the input --}}
                            @if ($line['product_id'])
                                @if ($line['stock_error'])
                                    <p class="mt-1 text-[10px] font-semibold text-rose-600">⚠ {{ $line['stock_error'] }}</p>
                                @elseif (!empty($line['fefo_allocations']))
                                    <div class="mt-1.5 rounded-lg bg-slate-50 border border-slate-100 px-2.5 py-1.5 space-y-0.5">
                                        @foreach ($line['fefo_allocations'] as $alloc)
                                            <p class="text-[10px] text-slate-600">
                                                FEFO: <span class="font-mono font-semibold text-slate-800">{{ $alloc['batch_no'] }}</span>
                                                · Exp: {{ $alloc['expiry_date'] ?? '—' }}
                                                · Sup: {{ $alloc['supplier_name'] ?? '—' }}
                                                @if (!empty($alloc['unit_cost_etb']))
                                                    · Cost: {{ $alloc['unit_cost_etb'] }} ETB
                                                @endif
                                                · <span class="font-bold text-teal-700">{{ $alloc['quantity'] }}</span> units
                                            </p>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>

                        {{-- Quantity & Unit ───────────────────────────────────── --}}
                        <div class="lg:col-span-2 space-y-1.5">
                            <label class="lg:hidden block text-xs font-semibold text-slate-600 mb-1">Qty &amp; Unit</label>
                            <input type="number"
                                   wire:model.live.debounce.400ms="lines.{{ $idx }}.quantity"
                                   min="1"
                                   class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm text-center font-semibold focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            @if (!empty($line['available_units']))
                                <select wire:model.live="lines.{{ $idx }}.unit_id"
                                        class="w-full rounded-lg border border-slate-300 py-1 px-2 text-xs text-slate-700 focus:border-teal-600 focus:outline-none">
                                    <option value="">{{ $line['unit_name'] }} (Base)</option>
                                    @foreach ($line['available_units'] as $u)
                                        <option value="{{ $u['id'] }}">{{ $u['name'] }} (×{{ $u['factor'] }})</option>
                                    @endforeach
                                </select>
                            @elseif (!empty($line['product_id']))
                                <div class="text-center text-[11px] text-slate-500 font-medium">{{ $line['unit_name'] ?? 'unit' }}</div>
                            @endif
                        </div>

                        {{-- Dose / Frequency ─────────────────────────────────── --}}
                        <div class="lg:col-span-2 space-y-1.5">
                            <label class="lg:hidden block text-xs font-semibold text-slate-600 mb-1">Dose / Frequency</label>
                            <input type="text"
                                   wire:model.blur="lines.{{ $idx }}.dose"
                                   placeholder="Dose (e.g. 500 mg)"
                                   class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            <input type="text"
                                   wire:model.blur="lines.{{ $idx }}.frequency"
                                   placeholder="Frequency (e.g. twice daily)"
                                   class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        </div>

                        {{-- Stock · Batch · Expiry ───────────────────────────── --}}
                        <div class="lg:col-span-2 text-xs space-y-0.5 pt-1">
                            @if ($line['product_id'])
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span @class([
                                        'inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold',
                                        'bg-emerald-100 text-emerald-800' => $line['available_stock'] > 0,
                                        'bg-rose-100 text-rose-800'       => $line['available_stock'] <= 0,
                                    ])>{{ $line['available_stock'] }} in stock</span>
                                </div>
                                @if ($line['batch_no'])
                                    <p class="text-slate-500 font-mono text-[10px]">{{ $line['batch_no'] }}</p>
                                @endif
                                @if ($line['expiry_date'])
                                    <p class="text-slate-500 text-[10px]">Exp: {{ $line['expiry_date'] }}</p>
                                @endif
                                @if ($line['supplier_name'])
                                    <p class="text-slate-500 text-[10px]">Supplier: {{ $line['supplier_name'] }}</p>
                                @endif
                                @if (!empty($line['unit_cost_etb']))
                                    <p class="text-slate-500 text-[10px]">Cost: {{ $line['unit_cost_etb'] }} ETB</p>
                                @endif
                            @else
                                <p class="text-slate-400 text-[10px]">— select a medicine —</p>
                            @endif
                        </div>

                        {{-- Subtotal ──────────────────────────────────────────── --}}
                        <div class="lg:col-span-1 text-right pt-1">
                            <label class="lg:hidden block text-xs font-semibold text-slate-600 mb-1">Subtotal</label>
                            <span class="text-sm font-bold text-teal-700 tabular-nums">
                                {{ $line['subtotal_etb'] ?? '0.00' }}
                                <span class="text-[10px] text-teal-500">ETB</span>
                            </span>
                        </div>

                        {{-- Remove ─────────────────────────────────────────────── --}}
                        <div class="lg:col-span-1 flex justify-end pt-1">
                            @if (count($lines) > 1)
                                <button type="button"
                                        wire:click="removeLine('{{ $line['temp_id'] }}')"
                                        class="inline-flex items-center justify-center h-7 w-7 rounded-lg border border-rose-200 bg-rose-50 text-rose-500 hover:bg-rose-100 transition"
                                        title="Remove this medicine">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Footer add-row button --}}
            <div class="border-t border-slate-100 px-5 py-3">
                <button type="button" wire:click="addLine"
                        class="inline-flex items-center gap-2 text-sm font-semibold text-teal-600 hover:text-teal-800 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add another medicine
                </button>
            </div>
        </section>

        {{-- ══ STEP 4: SCAN UPLOAD ══════════════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3.5 flex items-center gap-3">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700 shrink-0">4</span>
                <h2 class="text-sm font-bold text-slate-800">Prescription Scan <span class="font-normal text-slate-400">(optional)</span></h2>
            </div>
            <div class="p-5">
                <input type="file" wire:model="scan"
                       accept="image/jpeg,image/png,image/webp,application/pdf"
                       class="block text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 transition cursor-pointer">
                @error('scan')<p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>@enderror
                @if ($scan)
                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-teal-200 bg-teal-50 p-3 text-xs text-teal-800">
                        <svg class="h-4 w-4 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        {{ $scan->getClientOriginalName() }} ({{ number_format($scan->getSize() / 1024, 1) }} KB)
                    </div>
                @endif
            </div>
        </section>

        {{-- ══ SUMMARY FOOTER ══════════════════════════════════════════════ --}}
        <div class="sticky bottom-4 z-20">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xl px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                {{-- Totals --}}
                <div class="flex flex-wrap items-center gap-6">
                    <div class="text-sm">
                        <span class="text-slate-500">Medicines:</span>
                        <span class="ml-1 font-bold text-slate-900">{{ $lineCount }}</span>
                    </div>
                    <div class="text-sm">
                        <span class="text-slate-500">Total Qty:</span>
                        <span class="ml-1 font-bold text-slate-900">{{ $totalQuantity }}</span>
                    </div>
                    <div class="text-sm">
                        <span class="text-slate-500">Grand Total:</span>
                        <span class="ml-1 text-xl font-bold text-teal-700">{{ $grandTotalEtb }} ETB</span>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex items-center gap-3">
                    <a href="{{ route('prescriptions.index') }}"
                       class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        Cancel
                    </a>

                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="saveAndDispense"
                            @if ($lineCount === 0) disabled @endif
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-teal-700 disabled:opacity-50 disabled:cursor-not-allowed transition">
                        <span wire:loading.remove wire:target="saveAndDispense">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </span>
                        <span wire:loading wire:target="saveAndDispense">
                            <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                        </span>
                        <span wire:loading.remove wire:target="saveAndDispense">Save &amp; Proceed to Payment</span>
                        <span wire:loading wire:target="saveAndDispense">Saving…</span>
                    </button>
                </div>
            </div>
        </div>

    </form>

</div>
