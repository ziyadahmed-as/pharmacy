<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ __('prescriptions.new_prescription') }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('prescriptions.subtitle') }}</p>
        </div>
        <a href="{{ route('prescriptions.index') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
            &larr; {{ __('prescriptions.title') }}
        </a>
    </div>

    @if($errorMessage)
        <div class="p-4 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-sm text-rose-800 dark:text-rose-200">
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">

        {{-- 1. Prescriber Information --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-teal-100 dark:bg-teal-900/50 text-teal-700 dark:text-teal-300 text-xs font-bold">1</span>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                        {{ __('prescribers.prescriber_information', ['default' => 'Prescriber Information']) }}
                    </h2>
                </div>
                <button
                    type="button"
                    wire:click="openQuickAddPrescriber"
                    class="text-xs font-semibold text-teal-600 hover:text-teal-700 dark:text-teal-400 dark:hover:text-teal-300 flex items-center gap-1"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    {{ __('prescribers.quick_add_prescriber', ['default' => '+ Quick Add Prescriber']) }}
                </button>
            </div>

            @if($prescriberWarning)
                <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-200 flex items-center gap-2">
                    <svg class="h-4 w-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ $prescriberWarning }}</span>
                </div>
            @endif

            <div class="relative">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                    {{ __('prescribers.search_prescriber', ['default' => 'Search Registered Prescriber (Name or Licence #)']) }}
                </label>
                <div class="relative">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="prescriberSearch"
                        placeholder="{{ __('prescribers.search_placeholder', ['default' => 'Type prescriber name or licence number...']) }}"
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                    />
                    @if($prescriberId)
                        <button
                            type="button"
                            wire:click="clearPrescriber"
                            class="absolute right-2.5 top-2.5 text-xs text-slate-400 hover:text-slate-600"
                            title="Clear selected prescriber"
                        >
                            &times; Clear
                        </button>
                    @endif
                </div>

                @if(!empty($prescriberSearchResults))
                    <div class="absolute z-20 left-0 right-0 mt-1 bg-white dark:bg-slate-800 rounded-lg shadow-lg border border-slate-200 dark:border-slate-700 max-h-56 overflow-y-auto">
                        @foreach($prescriberSearchResults as $p)
                            <button
                                type="button"
                                wire:click="selectPrescriber({{ $p['id'] }})"
                                class="w-full text-left px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-700 text-sm flex items-center justify-between border-b last:border-0 border-slate-100 dark:border-slate-700"
                            >
                                <div>
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $p['name'] }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 font-mono">
                                        {{ $p['licence_number'] ?? 'No licence #' }} {{ !empty($p['facility']) ? '· ' . $p['facility'] : '' }}
                                    </div>
                                </div>
                                @if(!$p['is_active'])
                                    <span class="text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                        Inactive
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                        {{ __('prescriptions.fields.prescriber_name') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="prescriberName"
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                        required
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                        {{ __('prescriptions.fields.prescriber_registration_no') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="prescriberRegNo"
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white font-mono focus:ring-2 focus:ring-teal-500 focus:outline-none"
                        required
                    />
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                        {{ __('prescriptions.fields.prescription_date') }} <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="date"
                        wire:model="prescriptionDate"
                        max="{{ now()->toDateString() }}"
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                        required
                    />
                </div>
            </div>
        </div>

        {{-- 2. Patient Information --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-teal-100 dark:bg-teal-900/50 text-teal-700 dark:text-teal-300 text-xs font-bold">2</span>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                        {{ __('prescriptions.fields.patient') }}
                    </h2>
                </div>
                @if($canRegisterPatient)
                    <button
                        type="button"
                        wire:click="openQuickAddPatient"
                        class="text-xs font-semibold text-teal-600 hover:text-teal-700 dark:text-teal-400 dark:hover:text-teal-300 flex items-center gap-1"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        + Register New Patient
                    </button>
                @endif
            </div>

            {{-- Patient Search Lookup --}}
            <div class="relative">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                    Patient Lookup (Search by Name or Phone)
                </label>
                <div class="relative">
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="patientSearch"
                        placeholder="Search existing patient by name or phone..."
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                    />
                    @if($customerId)
                        <button
                            type="button"
                            wire:click="clearPatient"
                            class="absolute right-2.5 top-2.5 text-xs text-slate-400 hover:text-slate-600"
                        >
                            &times; Clear
                        </button>
                    @endif
                </div>

                @if(!empty($patientSearchResults))
                    <div class="absolute z-20 left-0 right-0 mt-1 bg-white dark:bg-slate-800 rounded-lg shadow-lg border border-slate-200 dark:border-slate-700 max-h-48 overflow-y-auto">
                        @foreach($patientSearchResults as $pt)
                            <button
                                type="button"
                                wire:click="selectPatient({{ $pt['id'] }})"
                                class="w-full text-left px-3 py-2 hover:bg-slate-100 dark:hover:bg-slate-700 text-sm flex items-center justify-between border-b last:border-0 border-slate-100 dark:border-slate-700"
                            >
                                <span class="font-medium text-slate-900 dark:text-white">{{ $pt['name'] }}</span>
                                <span class="text-xs font-mono text-slate-500 dark:text-slate-400">{{ $pt['phone'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                        Patient Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="patientName"
                        placeholder="Enter patient full name"
                        class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                        required
                    />
                    @if($customerFoundName)
                        <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                            ✓ Linked to registered patient: {{ $customerFoundName }}
                        </p>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                        Phone Number
                    </label>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            wire:model="patientPhone"
                            placeholder="+251911..."
                            class="w-full px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white font-mono focus:ring-2 focus:ring-teal-500 focus:outline-none"
                        />
                        <button
                            type="button"
                            wire:click="lookupPatient"
                            class="px-3 py-2 bg-slate-100 dark:bg-slate-700 border border-slate-300 dark:border-slate-600 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600 transition whitespace-nowrap"
                        >
                            Look up
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Prescription Medicines (Stock-Integrated) --}}
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-2">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-teal-100 dark:bg-teal-900/50 text-teal-700 dark:text-teal-300 text-xs font-bold">3</span>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">Prescription Medicines</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Only active products with eligible sellable stock (FEFO) are selectable. Stock is deducted at POS checkout.</p>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="addLine"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-teal-50 text-teal-700 hover:bg-teal-100 dark:bg-teal-950/60 dark:text-teal-300 dark:hover:bg-teal-900/60 transition"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Product
                </button>
            </div>

            <div class="space-y-4">
                @foreach($lines as $i => $line)
                    <div wire:key="rx-line-{{ $line['temp_id'] }}" class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Medicine #{{ $i + 1 }}
                                @if(!empty($line['classification']))
                                    <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $line['classification'] === 'controlled' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' }}">
                                        {{ strtoupper($line['classification']) }}
                                    </span>
                                @endif
                            </span>
                            @if(count($lines) > 1)
                                <button
                                    type="button"
                                    wire:click="removeLine({{ $i }})"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:text-rose-800 dark:text-rose-400"
                                >
                                    &times; Remove Product Line
                                </button>
                            @endif
                        </div>

                        {{-- Product Search + Live Stock / Batch / Expiry --}}
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
                            <div class="relative lg:col-span-6">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    {{ __('prescriptions.fields.product') }} (Stocked Rx / Controlled) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    wire:model.live.debounce.250ms="lines.{{ $i }}.search"
                                    wire:change="searchProduct({{ $i }})"
                                    placeholder="Search brand, generic name, or product code..."
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                />
                                @if(!empty($line['results']))
                                    <div class="absolute z-20 mt-1 w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                                        @foreach($line['results'] as $result)
                                            <button
                                                type="button"
                                                wire:click="selectProduct({{ $i }}, {{ $result['id'] }}, '{{ addslashes($result['label']) }}')"
                                                class="w-full text-left px-3 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-700 text-sm border-b border-slate-100 dark:border-slate-700 last:border-b-0 flex items-center justify-between gap-2"
                                            >
                                                <div>
                                                    <div class="font-semibold text-slate-900 dark:text-white">
                                                        {{ $result['brand'] }}
                                                        <span class="text-xs font-normal text-slate-500 dark:text-slate-400">{{ $result['strength'] }} · {{ $result['generic_name'] }}</span>
                                                    </div>
                                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">
                                                        FEFO Batch: {{ $result['batch_no'] ?? '—' }} · Exp: {{ $result['expiry_date'] ?? '—' }}
                                                    </div>
                                                </div>
                                                <span class="shrink-0 px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                                    {{ $result['available_stock'] }} in stock
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                @elseif(strlen(trim((string) ($line['search'] ?? ''))) >= 2 && empty($line['product_id']))
                                    <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">
                                        No active stocked Rx/controlled medicines match your search.
                                    </p>
                                @endif
                            </div>

                            {{-- Available Stock --}}
                            <div class="lg:col-span-2">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    Available Stock
                                </label>
                                <div class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-semibold {{ ($line['available_stock'] ?? 0) > 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400' }}">
                                    {{ $line['product_id'] ? ($line['available_stock'] . ' units') : '—' }}
                                </div>
                            </div>

                            {{-- FEFO Batch Number --}}
                            <div class="lg:col-span-2">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    Batch # (FEFO)
                                </label>
                                <div class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono text-slate-700 dark:text-slate-300 truncate">
                                    {{ $line['batch_no'] ?: '—' }}
                                </div>
                            </div>

                            {{-- Nearest Expiry Date --}}
                            <div class="lg:col-span-2">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    Expiry Date
                                </label>
                                <div class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono text-slate-700 dark:text-slate-300">
                                    {{ $line['expiry_date'] ?: '—' }}
                                </div>
                            </div>
                        </div>

                        {{-- Multi-batch FEFO Allocation Preview --}}
                        @if(!empty($line['fefo_allocations']) && count($line['fefo_allocations']) > 1)
                            <div class="p-2.5 rounded-lg bg-teal-50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800 text-xs text-teal-800 dark:text-teal-200 flex flex-wrap items-center gap-2">
                                <span class="font-semibold">FEFO Multi-Batch Fulfillment:</span>
                                @foreach($line['fefo_allocations'] as $alloc)
                                    <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-teal-200 dark:border-teal-700 font-mono">
                                        {{ $alloc['batch_no'] }} (Exp {{ $alloc['expiry_date'] ?? 'N/A' }}): {{ $alloc['quantity'] }} units
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        {{-- Clinical Regimen + Quantity --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    {{ __('prescriptions.fields.dose') }} <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    wire:model="lines.{{ $i }}.dose"
                                    placeholder="e.g. 500mg"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    Frequency
                                </label>
                                <input
                                    type="text"
                                    wire:model="lines.{{ $i }}.frequency"
                                    placeholder="e.g. Twice daily (BID)"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    Route
                                </label>
                                <input
                                    type="text"
                                    wire:model="lines.{{ $i }}.route"
                                    placeholder="e.g. Oral, IV, Topical"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    Duration
                                </label>
                                <input
                                    type="text"
                                    wire:model="lines.{{ $i }}.duration"
                                    placeholder="e.g. 7 days"
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                    {{ __('prescriptions.fields.quantity_prescribed') }} <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="number"
                                    wire:model.live.debounce.200ms="lines.{{ $i }}.quantity"
                                    min="1"
                                    @if(($line['available_stock'] ?? 0) > 0) max="{{ $line['available_stock'] }}" @endif
                                    class="w-full px-3 py-2 bg-white dark:bg-slate-800 border {{ !empty($line['stock_error']) ? 'border-rose-500' : 'border-slate-300 dark:border-slate-600' }} rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                />
                                @if(!empty($line['stock_error']))
                                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $line['stock_error'] }}</p>
                                @endif
                            </div>
                        </div>

                        {{-- Instructions / Usage Notes --}}
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                Instructions / Usage Notes
                            </label>
                            <input
                                type="text"
                                wire:model="lines.{{ $i }}.instructions"
                                placeholder="e.g. Take after meals with a full glass of water"
                                class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-lg text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            />
                        </div>
                    </div>
                @endforeach
            </div>

            <button
                type="button"
                wire:click="addLine"
                class="inline-flex items-center gap-1 text-sm font-medium text-teal-600 hover:text-teal-800 dark:text-teal-400 transition"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add Another Product
            </button>
        </div>

        {{-- 4. Prescription Summary & Scan --}}
        @php
            $selectedLines = collect($lines)->filter(fn ($l) => ! empty($l['product_id']));
            $totalUnits = $selectedLines->sum(fn ($l) => (int) ($l['quantity'] ?? 0));
            $hasStockErrors = $selectedLines->contains(fn ($l) => ! empty($l['stock_error']));
        @endphp
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-700 pb-2">
                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-teal-100 dark:bg-teal-900/50 text-teal-700 dark:text-teal-300 text-xs font-bold">4</span>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">
                    Prescription Summary &amp; Attachment
                </h2>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-lg bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 text-sm">
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">Prescriber</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ $prescriberName ?: 'Not entered' }}</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">Patient</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ $patientName ?: 'Not entered' }}</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">Medicines / Units</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ $selectedLines->count() }} items · {{ $totalUnits }} units</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">Stock Readiness</span>
                    @if($selectedLines->isEmpty())
                        <span class="font-semibold text-slate-500">Select medicines</span>
                    @elseif($hasStockErrors)
                        <span class="font-semibold text-rose-600 dark:text-rose-400">Exceeds available stock</span>
                    @else
                        <span class="font-semibold text-emerald-600 dark:text-emerald-400">✓ FEFO Stock Verified</span>
                    @endif
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                    {{ __('prescriptions.fields.scan') }} (optional, image or PDF max 5 MB)
                </label>
                <input
                    type="file"
                    wire:model="scan"
                    accept="image/*,application/pdf"
                    class="block w-full text-sm text-slate-700 dark:text-slate-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 dark:file:bg-teal-950 dark:file:text-teal-300"
                />
                @if($scan)
                    <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">✓ File selected: {{ $scan->getClientOriginalName() }}</p>
                @endif
            </div>
        </div>

        {{-- 5. Actions --}}
        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="{{ route('prescriptions.index') }}" class="px-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                Cancel
            </a>
            <button
                type="button"
                wire:click="save(true)"
                wire:loading.attr="disabled"
                class="px-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
            >
                Save as Draft
            </button>
            <button
                type="submit"
                class="px-5 py-2 rounded-lg text-sm font-medium text-white bg-teal-600 hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 transition shadow-sm"
                wire:loading.attr="disabled"
            >
                <span wire:loading.remove>Register Prescription</span>
                <span wire:loading>Registering...</span>
            </button>
        </div>
    </form>

    {{-- Quick Add Prescriber Modal --}}
    @if($showQuickAddModal)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-700">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ __('prescribers.quick_add_prescriber', ['default' => 'Quick Add Prescriber']) }}
                    </h3>
                    <button type="button" wire:click="$set('showQuickAddModal', false)" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                </div>

                <form wire:submit="saveQuickAddPrescriber" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            {{ __('prescribers.name', ['default' => 'Full Name']) }} <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model="quickAddName"
                            placeholder="Dr. Meron Tadesse"
                            class="mt-1 w-full px-3 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-white focus:ring-teal-500 focus:border-teal-500"
                        />
                        @error('quickAddName') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            {{ __('prescribers.licence_number', ['default' => 'Licence Number']) }}
                        </label>
                        <input
                            type="text"
                            wire:model="quickAddLicence"
                            placeholder="MED-77889"
                            class="mt-1 w-full px-3 py-2 font-mono border border-slate-300 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-white focus:ring-teal-500 focus:border-teal-500"
                        />
                        @error('quickAddLicence') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            {{ __('prescribers.facility', ['default' => 'Facility']) }}
                        </label>
                        <input
                            type="text"
                            wire:model="quickAddFacility"
                            placeholder="St. Paul Hospital"
                            class="mt-1 w-full px-3 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-white focus:ring-teal-500 focus:border-teal-500"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            {{ __('prescribers.phone', ['default' => 'Phone']) }}
                        </label>
                        <input
                            type="text"
                            wire:model="quickAddPhone"
                            placeholder="0911002233"
                            class="mt-1 w-full px-3 py-2 font-mono border border-slate-300 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-white focus:ring-teal-500 focus:border-teal-500"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200 dark:border-slate-700">
                        <button
                            type="button"
                            wire:click="$set('showQuickAddModal', false)"
                            class="px-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                        >
                            {{ __('common.cancel', ['default' => 'Cancel']) }}
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-semibold transition"
                        >
                            {{ __('common.save', ['default' => 'Save & Select']) }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Quick Add Patient Modal --}}
    @if($showQuickAddPatientModal)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-700">
                <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        Register New Patient
                    </h3>
                    <button type="button" wire:click="$set('showQuickAddPatientModal', false)" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                </div>

                <form wire:submit="saveQuickAddPatient" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Patient Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model="quickPatientName"
                            placeholder="Abebe Kebede"
                            class="mt-1 w-full px-3 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-white focus:ring-teal-500 focus:border-teal-500"
                        />
                        @error('quickPatientName') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Phone Number <span class="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            wire:model="quickPatientPhone"
                            placeholder="+251911223344"
                            class="mt-1 w-full px-3 py-2 font-mono border border-slate-300 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-white focus:ring-teal-500 focus:border-teal-500"
                        />
                        @error('quickPatientPhone') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Address (Optional)
                        </label>
                        <input
                            type="text"
                            wire:model="quickPatientAddress"
                            placeholder="Addis Ababa"
                            class="mt-1 w-full px-3 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-white focus:ring-teal-500 focus:border-teal-500"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200 dark:border-slate-700">
                        <button
                            type="button"
                            wire:click="$set('showQuickAddPatientModal', false)"
                            class="px-4 py-2 border border-slate-300 dark:border-slate-600 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-sm font-semibold transition"
                        >
                            Save &amp; Select Patient
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
