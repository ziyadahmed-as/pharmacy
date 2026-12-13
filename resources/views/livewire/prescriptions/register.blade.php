<div class="max-w-3xl mx-auto space-y-6">

    {{-- Page header --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('prescriptions.new_prescription') }}</h1>
            <p class="mt-1 text-sm text-slate-500">Record the prescriber details and attach the prescription document.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            {{-- Express Dispense shortcut --}}
            <a href="{{ route('prescriptions.create.dispense') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-teal-700 transition">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Register &amp; Dispense Now
            </a>
            <a href="{{ route('prescriptions.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition shadow-sm">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                {{ __('prescriptions.title') }}
            </a>
        </div>
    </div>

    @if ($errorMessage)
        <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <svg class="h-4 w-4 mt-0.5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            {{ $errorMessage }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-5" novalidate>

        {{-- ═══ 1. PRESCRIBER INFORMATION ═══════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700">1</span>
                    <h2 class="text-sm font-bold text-slate-800">Prescriber Information</h2>
                </div>
                <button type="button" wire:click="openQuickAddPrescriber"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-teal-600 hover:text-teal-800 transition">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Quick Add Prescriber
                </button>
            </div>

            <div class="p-6 space-y-5">

                @if ($prescriberWarning)
                    <div class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                        <svg class="h-4 w-4 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        {{ $prescriberWarning }}
                    </div>
                @endif

                {{-- Search registered prescriber --}}
                <div class="relative">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">
                        Search Registered Prescriber
                    </label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                        </svg>
                        <input type="text"
                               wire:model.live.debounce.250ms="prescriberSearch"
                               placeholder="Search by name, licence number, hospital or phone…"
                               class="w-full rounded-xl border border-slate-300 py-2 pl-9 pr-10 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @if ($prescriberId)
                            <button type="button" wire:click="clearPrescriber"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 hover:text-slate-700 transition">
                                ✕ Clear
                            </button>
                        @endif
                    </div>

                    @if (! empty($prescriberSearchResults))
                        <div class="absolute z-20 left-0 right-0 mt-1 rounded-xl border border-slate-200 bg-white shadow-xl max-h-56 overflow-y-auto">
                            @foreach ($prescriberSearchResults as $p)
                                <button type="button" wire:click="selectPrescriber({{ $p['id'] }})"
                                        class="w-full text-left px-4 py-2.5 hover:bg-slate-50 transition text-sm border-b border-slate-100 last:border-0 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-slate-900">{{ $p['name'] }}</span>
                                        <span class="ml-2 text-xs text-slate-500">
                                            {{ $p['licence_number'] ?? 'No licence #' }}
                                            {{ ! empty($p['facility']) ? ' · ' . $p['facility'] : '' }}
                                        </span>
                                    </div>
                                    @if (! $p['is_active'])
                                        <span class="shrink-0 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Inactive</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Doctor Name + Registration No + Date --}}
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="f-doc-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Doctor Name <span class="text-rose-500">*</span>
                        </label>
                        <input id="f-doc-name" type="text" wire:model="prescriberName"
                               placeholder="Dr. Full Name"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('prescriberName') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-reg-no" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Licence / Reg. No. <span class="text-rose-500">*</span>
                        </label>
                        <input id="f-reg-no" type="text" wire:model="prescriberRegNo"
                               placeholder="e.g. MED-12345"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm font-mono focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('prescriberRegNo') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-rx-date" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Prescription Date <span class="text-rose-500">*</span>
                        </label>
                        <input id="f-rx-date" type="date" wire:model="prescriptionDate"
                               max="{{ now()->toDateString() }}"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('prescriptionDate') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Hospital / Clinic name --}}
                <div>
                    <label for="f-hospital" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Hospital / Clinic Name
                    </label>
                    <input id="f-hospital" type="text" wire:model="hospitalName"
                           placeholder="e.g. Black Lion Hospital, Addis Ababa Clinic"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('hospitalName') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                </div>

            </div>
        </section>

        {{-- ═══ 2. PRESCRIPTION DOCUMENT ════════════════════════════════════ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-4 flex items-center gap-3">
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700">2</span>
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Prescription Document</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Upload a photo or scan of the prescription. Accepted: JPG, PNG, PDF — max 5 MB.</p>
                </div>
            </div>

            <div class="p-6 space-y-4">

                {{-- Upload area --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">
                        Prescription Image / Scan
                        <span class="ml-1 font-normal normal-case text-slate-400">(optional but strongly recommended)</span>
                    </label>

                    <div class="relative">
                        <input type="file" wire:model="scan"
                               accept="image/jpeg,image/png,image/webp,application/pdf"
                               class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 transition cursor-pointer">
                    </div>

                    @error('scan')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror

                    {{-- File preview --}}
                    @if ($scan)
                        <div class="mt-3 flex items-start gap-3 rounded-xl border border-teal-200 bg-teal-50 p-3">
                            @php
                                $ext = strtolower($scan->getClientOriginalExtension());
                                $isImage = in_array($ext, ['jpg','jpeg','png','webp']);
                            @endphp
                            @if ($isImage)
                                <img src="{{ $scan->temporaryUrl() }}" alt="Preview"
                                     class="h-24 w-24 rounded-xl object-cover ring-1 ring-teal-200 shrink-0 shadow-sm">
                            @else
                                <div class="flex h-24 w-24 items-center justify-center rounded-xl bg-slate-100 ring-1 ring-slate-200 shrink-0">
                                    <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-teal-800 truncate">{{ $scan->getClientOriginalName() }}</p>
                                <p class="text-xs text-teal-600 mt-0.5">
                                    {{ number_format($scan->getSize() / 1024, 1) }} KB · {{ strtoupper($ext) }}
                                </p>
                                <p class="mt-1.5 text-xs text-emerald-700 font-medium">✓ Ready to upload</p>
                            </div>
                        </div>
                    @else
                        <div class="mt-3 flex items-center gap-2 text-xs text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span>No document selected. Take a clear photo of the prescription paper.</span>
                        </div>
                    @endif
                </div>

            </div>
        </section>

        {{-- ═══ FORM ACTIONS ══════════════════════════════════════════════ --}}
        <div class="flex flex-wrap items-center justify-end gap-3 rounded-2xl border border-slate-200 bg-white px-6 py-4 shadow-sm">
            <a href="{{ route('prescriptions.index') }}"
               class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                Cancel
            </a>
            <button type="button" wire:click="save(true)" wire:loading.attr="disabled"
                    class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition disabled:opacity-60">
                <span wire:loading.remove wire:target="save">Save as Draft</span>
                <span wire:loading wire:target="save" class="flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    Saving…
                </span>
            </button>
            <button type="submit" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition disabled:opacity-60">
                <svg wire:loading.remove wire:target="save" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Register Prescription
            </button>
        </div>

    </form>

    {{-- ═══ QUICK ADD PRESCRIBER MODAL ════════════════════════════════════ --}}
    @if ($showQuickAddModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
             role="dialog" aria-modal="true" wire:click.self="$set('showQuickAddModal', false)">
            <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">Quick Add Prescriber</h3>
                    <button type="button" wire:click="$set('showQuickAddModal', false)"
                            class="text-slate-400 hover:text-slate-700 transition">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <form wire:submit="saveQuickAddPrescriber" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Doctor Full Name <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model="quickAddName"
                               placeholder="Dr. Meron Tadesse"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('quickAddName') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Licence / Reg. No. <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model="quickAddLicence"
                               placeholder="MED-12345"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm font-mono focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('quickAddLicence') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Hospital / Clinic
                        </label>
                        <input type="text" wire:model="quickAddFacility"
                               placeholder="Black Lion Hospital"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Phone
                        </label>
                        <input type="tel" wire:model="quickAddPhone"
                               placeholder="+251911…"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm font-mono focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    </div>

                    {{-- Prescription document upload inside quick-add --}}
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            Prescription Document
                            <span class="ml-1 font-normal normal-case text-slate-400">(optional — image or PDF, max 5 MB)</span>
                        </label>
                        <input type="file" wire:model="scan"
                               accept="image/jpeg,image/png,image/webp,application/pdf"
                               class="block w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 transition cursor-pointer">
                        @error('scan')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                        @if ($scan)
                            @php $ext = strtolower($scan->getClientOriginalExtension()); $isImg = in_array($ext,['jpg','jpeg','png','webp']); @endphp
                            <div class="mt-2 flex items-center gap-2 rounded-xl border border-teal-200 bg-teal-50 px-3 py-2">
                                @if ($isImg)
                                    <img src="{{ $scan->temporaryUrl() }}" alt="Preview"
                                         class="h-10 w-10 rounded-lg object-cover ring-1 ring-teal-200 shrink-0">
                                @else
                                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 shrink-0">
                                        <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-teal-800 truncate">{{ $scan->getClientOriginalName() }}</p>
                                    <p class="text-[11px] text-teal-600">{{ number_format($scan->getSize() / 1024, 1) }} KB · {{ strtoupper($ext) }}</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-3 pt-2 border-t border-slate-100">                        <button type="button" wire:click="$set('showQuickAddModal', false)"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                                class="rounded-xl bg-teal-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition disabled:opacity-60">
                            Save Prescriber
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
