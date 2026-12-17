<div class="max-w-4xl mx-auto space-y-6">
    <x-breadcrumbs
        :items="[
            ['label' => __('nav.prescriptions'), 'url' => route('prescriptions.index')],
            ['label' => $prescription->prescription_number]
        ]"
        :back="route('prescriptions.index')"
        :backLabel="__('common.back_to_list')"
    />

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900 dark:text-white font-mono">
                    {{ $prescription->prescription_number }}
                </h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $statusBadgeClass }}">
                    {{ $statusLabel }}
                </span>
            </div>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                {{ __('prescriptions.fields.patient') }}: {{ $prescription->customer?->name ?? __('common.not_set') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($prescription->isDispensable() && !$prescription->isExpiredForDispensing() && auth()->user()?->hasPermission('shifts.open'))
                <button type="button" wire:click="loadIntoPos"
                        class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-semibold transition">
                    Proceed to POS Payment →
                </button>
            @endif
            @if($prescription->isDispensable() && !$prescription->isExpiredForDispensing() && auth()->user()?->hasPermission('prescriptions.dispense'))
                <a href="{{ route('prescriptions.dispense', $prescription) }}" class="px-3 py-1.5 border border-teal-600 text-teal-700 hover:bg-teal-50 rounded-lg text-xs font-semibold transition">
                    {{ __('prescriptions.dispense') }}
                </a>
            @endif
            <a href="{{ route('prescriptions.index') }}" class="px-3 py-1.5 border border-slate-300 dark:border-slate-600 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                &larr; {{ __('prescriptions.title') }}
            </a>
        </div>
    </div>

    @if($successMessage || session('success'))
        <div class="p-4 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $successMessage ?? session('success') }}
        </div>
    @endif

    @if($errorMessage)
        <div class="p-4 rounded-lg bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-sm text-rose-800 dark:text-rose-200">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Suspect / Rejected Alert Banner (FR-4.12) --}}
    @if($prescription->isRejected())
        <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 space-y-1">
            <div class="flex items-center gap-2 font-bold text-sm">
                <svg class="h-5 w-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                {{ __('prescriptions.suspect_prescription_title') }}
            </div>
            <p class="text-xs">
                {{ __('prescriptions.fields.rejection_reason') }}: <span class="font-medium font-mono">{{ $prescription->rejection_reason }}</span>
            </p>
            @if($prescription->rejected_at)
                <p class="text-xs text-rose-600 dark:text-rose-400">
                    Rejected on {{ $prescription->rejected_at->format('Y-m-d H:i') }} by {{ $prescription->rejecter->name ?? 'Staff' }}
                </p>
            @endif
        </div>
    @endif

    {{-- Verification Panel (when pending verification) --}}
    @if($canVerify)
        <div class="bg-amber-50/50 dark:bg-amber-950/30 rounded-xl border border-amber-200 dark:border-amber-800 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-amber-200 dark:border-amber-800 pb-3">
                <h2 class="text-base font-bold text-amber-900 dark:text-amber-200 flex items-center gap-2">
                    <svg class="h-5 w-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ __('prescriptions.verification_checks') }}
                </h2>
                <span class="text-xs text-amber-700 dark:text-amber-300 font-medium">
                    {{ __('prescriptions.all_checks_required') }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                <label class="flex items-center gap-2 cursor-pointer p-2 rounded-lg hover:bg-amber-100/50 dark:hover:bg-amber-900/40">
                    <input type="checkbox" wire:model.live="checkAuthenticity" class="rounded border-amber-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-800 dark:text-slate-200">{{ __('prescriptions.check_authenticity') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer p-2 rounded-lg hover:bg-amber-100/50 dark:hover:bg-amber-900/40">
                    <input type="checkbox" wire:model.live="checkCompleteness" class="rounded border-amber-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-800 dark:text-slate-200">{{ __('prescriptions.check_completeness') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer p-2 rounded-lg hover:bg-amber-100/50 dark:hover:bg-amber-900/40">
                    <input type="checkbox" wire:model.live="checkDrug" class="rounded border-amber-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-800 dark:text-slate-200">{{ __('prescriptions.check_drug') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer p-2 rounded-lg hover:bg-amber-100/50 dark:hover:bg-amber-900/40">
                    <input type="checkbox" wire:model.live="checkDose" class="rounded border-amber-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-800 dark:text-slate-200">{{ __('prescriptions.check_dose') }}</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer p-2 rounded-lg hover:bg-amber-100/50 dark:hover:bg-amber-900/40 md:col-span-2">
                    <input type="checkbox" wire:model.live="checkQuantity" class="rounded border-amber-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-slate-800 dark:text-slate-200">{{ __('prescriptions.check_quantity') }}</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-amber-200 dark:border-amber-800">
                <button
                    type="button"
                    wire:click="openRejectModal"
                    class="px-4 py-2 border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 rounded-lg text-sm font-medium hover:bg-rose-50 dark:hover:bg-rose-950/50 transition"
                >
                    {{ __('prescriptions.reject') }}
                </button>
                <button
                    type="button"
                    wire:click="verify"
                    @disabled(! $this->areAllChecksCompleted())
                    class="px-4 py-2 bg-teal-600 hover:bg-teal-700 disabled:bg-slate-300 dark:disabled:bg-slate-700 text-white rounded-lg text-sm font-medium transition shadow-sm"
                >
                    {{ __('prescriptions.verify') }}
                </button>
            </div>
        </div>
    @endif

    {{-- Prescription Details --}}
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-2 mb-4">
            Prescription Details
        </h2>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('prescriptions.fields.prescription_number') }}</dt>
                <dd class="mt-1 text-sm font-mono text-slate-900 dark:text-white">{{ $prescription->prescription_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('prescriptions.fields.prescription_date') }}</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-white">{{ $prescription->prescription_date->format('Y-m-d') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('prescriptions.fields.prescriber_name') }}</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-white flex items-center gap-2">
                    <span>{{ $prescription->prescriber_name }}</span>
                    @if($prescription->prescriber)
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium {{ $prescription->prescriber->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' }}">
                            {{ $prescription->prescriber->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        @if($prescription->prescriber->facility)
                            <span class="text-xs text-slate-500">({{ $prescription->prescriber->facility }})</span>
                        @endif
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('prescriptions.fields.prescriber_registration_no') }}</dt>
                <dd class="mt-1 text-sm font-mono text-slate-900 dark:text-white">
                    {{ $prescription->prescriber_registration_no ?: ($prescription->prescriber?->licence_number ?? '—') }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('prescriptions.fields.patient') }}</dt>
                <dd class="mt-1 text-sm text-slate-900 dark:text-white">
                    @if ($prescription->customer)
                        <a href="{{ route('customers.show', $prescription->customer) }}" class="text-teal-600 hover:text-teal-800 dark:text-teal-400">
                            {{ $prescription->customer->name }}
                        </a>
                        <span class="text-slate-500 dark:text-slate-400 font-mono text-xs ml-2">{{ $prescription->customer->phone }}</span>
                    @else
                        <span class="text-slate-400 italic">{{ __('common.not_set') }}</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('prescriptions.fields.scan') }}</dt>
                <dd class="mt-1 text-sm">
                    @if($prescription->scan_path)
                        <a href="{{ route('prescriptions.scan', $prescription) }}" target="_blank" class="inline-flex items-center gap-1 text-teal-600 hover:text-teal-800 dark:text-teal-400 font-medium text-xs">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            View Scan
                        </a>
                    @else
                        <span class="text-slate-400 text-xs">No scan uploaded</span>
                    @endif
                </dd>
            </div>

            @if($prescription->verified_by)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">{{ __('prescriptions.fields.verified_by') }}</dt>
                    <dd class="mt-1 text-sm text-slate-900 dark:text-white">
                        {{ $prescription->verifier->name ?? 'Staff' }} &bull;
                        <span class="text-xs text-slate-500">{{ $prescription->verified_at?->format('Y-m-d H:i') }}</span>
                    </dd>
                </div>
            @endif

            @if($prescription->rejected_by)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">{{ __('prescriptions.fields.rejected_by') }}</dt>
                    <dd class="mt-1 text-sm text-slate-900 dark:text-white">
                        {{ $prescription->rejecter->name ?? 'Staff' }} &bull;
                        <span class="text-xs text-slate-500">{{ $prescription->rejected_at?->format('Y-m-d H:i') }}</span>
                    </dd>
                    <dd class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-mono">
                        {{ __('prescriptions.fields.rejection_reason') }}: {{ $prescription->rejection_reason }}
                    </dd>
                </div>
            @endif

            @if($prescription->cancellation_reason)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Cancellation Reason</dt>
                    <dd class="mt-1 text-sm text-slate-900 dark:text-white">{{ $prescription->cancellation_reason }}</dd>
                </div>
            @endif
            @if($prescription->replacedBy)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Replaced By</dt>
                    <dd class="mt-1 text-sm">
                        <a href="{{ route('prescriptions.show', $prescription->replacedBy) }}" class="text-teal-600 hover:text-teal-800 dark:text-teal-400 font-mono">
                            {{ $prescription->replacedBy->prescription_number }}
                        </a>
                    </dd>
                </div>
            @endif
        </dl>
    </div>

    {{-- Patient Health Information (A1, E1, E2, AC-26) --}}
    @if(auth()->user()?->hasPermission('customers.health.view'))
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-700 pb-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900 dark:text-white flex items-center gap-2">
                        <span>{{ __('prescriptions.health_fields_title') }}</span>
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('prescriptions.health_fields_subtitle') }}
                    </p>
                </div>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                    🔒 Access Audited
                </span>
            </div>

            @if(!$prescription->customer?->consent_given)
                <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300">
                    {{ __('prescriptions.patient_consent_not_given') }}
                </div>
            @elseif(!$viewingHealth)
                <div class="flex items-center justify-between p-4 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                    <p class="text-xs text-slate-600 dark:text-slate-400">
                        {{ __('prescriptions.click_to_view_health_warning') }}
                    </p>
                    <button
                        type="button"
                        wire:click="viewHealthFields"
                        class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-medium transition shadow-sm"
                    >
                        {{ __('prescriptions.view_health_data') }}
                    </button>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ __('prescriptions.allergies') }}
                        </h3>
                        <p class="text-sm font-medium text-slate-900 dark:text-white whitespace-pre-line">
                            {{ $healthFields['allergies'] ?? __('prescriptions.no_allergies_recorded') }}
                        </p>
                    </div>
                    <div class="p-4 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                            {{ __('prescriptions.chronic_conditions') }}
                        </h3>
                        <p class="text-sm font-medium text-slate-900 dark:text-white whitespace-pre-line">
                            {{ $healthFields['chronic_conditions'] ?? __('prescriptions.no_conditions_recorded') }}
                        </p>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Product Lines --}}
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Prescription Lines</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-left text-sm">
                <thead class="bg-slate-50 dark:bg-slate-900 text-slate-600 dark:text-slate-300 font-medium">
                    <tr>
                        <th class="px-6 py-3.5">{{ __('prescriptions.fields.product') }}</th>
                        <th class="px-6 py-3.5">{{ __('prescriptions.fields.dose') }} &amp; Regimen</th>
                        <th class="px-6 py-3.5">FEFO Batch / Expiry</th>
                        <th class="px-6 py-3.5 text-right">{{ __('prescriptions.fields.quantity_prescribed') }}</th>
                        <th class="px-6 py-3.5 text-right">{{ __('prescriptions.fields.quantity_dispensed') }}</th>
                        <th class="px-6 py-3.5 text-right">Remaining</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @foreach($prescription->lines as $line)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition">
                            <td class="px-6 py-4">
                                <span class="font-medium text-slate-900 dark:text-white">{{ $line->product->brand }}</span>
                                <span class="text-slate-500 dark:text-slate-400 text-xs block">{{ $line->product->generic_name }} {{ $line->product->strength }}</span>
                                @if(!empty($line->instructions))
                                    <span class="text-xs text-teal-700 dark:text-teal-400 block mt-0.5">{{ $line->instructions }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-slate-700 dark:text-slate-300 text-xs space-y-0.5">
                                <div class="font-medium text-sm text-slate-800 dark:text-slate-200">{{ $line->dose }}</div>
                                @if(!empty($line->frequency) || !empty($line->route) || !empty($line->duration))
                                    <div class="text-slate-500 dark:text-slate-400">
                                        {{ collect([$line->frequency, $line->route, $line->duration])->filter()->implode(' · ') }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-slate-600 dark:text-slate-400">
                                @if(!empty($line->suggested_batch_no))
                                    <div>{{ $line->suggested_batch_no }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $line->suggested_expiry_date?->format('Y-m-d') ?? '—' }}</div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-mono text-slate-900 dark:text-white">{{ $line->quantity_prescribed }}</td>
                            <td class="px-6 py-4 text-right font-mono {{ $line->quantity_dispensed > 0 ? 'text-teal-600 dark:text-teal-400' : 'text-slate-400' }}">
                                {{ $line->quantity_dispensed }}
                            </td>
                            <td class="px-6 py-4 text-right font-mono font-semibold {{ $line->remainingQuantity() > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                {{ $line->remainingQuantity() }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Dispensing Events / History --}}
    @php
        $hasDispensingEvents = $prescription->lines->some(fn($l) => $l->dispensingEvents->isNotEmpty());
    @endphp
    @if($hasDispensingEvents)
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ __('prescriptions.dispensing_history') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-left text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-900 text-slate-600 dark:text-slate-300 font-medium text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3">{{ __('prescriptions.fields.dispensed_at') }}</th>
                            <th class="px-6 py-3">{{ __('prescriptions.fields.product') }}</th>
                            <th class="px-6 py-3">{{ __('prescriptions.fields.batch') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('prescriptions.fields.quantity') }}</th>
                            <th class="px-6 py-3">{{ __('prescriptions.fields.dispensed_by') }}</th>
                            <th class="px-6 py-3">{{ __('prescriptions.fields.receipt') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @foreach($prescription->lines as $line)
                            @foreach($line->dispensingEvents as $event)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition">
                                    <td class="px-6 py-3.5 text-xs text-slate-700 dark:text-slate-300">
                                        {{ $event->dispensed_at?->format('Y-m-d H:i') }}
                                    </td>
                                    <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-white text-xs">
                                        {{ $line->product->brand }}
                                    </td>
                                    <td class="px-6 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-400">
                                        {{ $event->batch?->batch_no ?? '—' }}
                                    </td>
                                    <td class="px-6 py-3.5 text-right font-mono font-semibold text-xs text-teal-600 dark:text-teal-400">
                                        {{ $event->quantity }}
                                    </td>
                                    <td class="px-6 py-3.5 text-xs text-slate-700 dark:text-slate-300">
                                        {{ $event->user?->name ?? 'Staff' }}
                                    </td>
                                    <td class="px-6 py-3.5 text-xs font-mono">
                                        @if($event->sale)
                                            <a href="{{ route('sales.show', $event->sale) }}" class="text-teal-600 hover:text-teal-800 dark:text-teal-400">
                                                {{ $event->sale->receipt_number }}
                                            </a>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Paginated Prescription Purchase / Linked Sales History --}}
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900 dark:text-white">Prescription Purchase History</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">POS sales receipts linked to this prescription</p>
            </div>
            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                Rows:
                <select wire:model.live="salesPerPage"
                        class="rounded-md border border-slate-300 bg-white py-0.5 pl-2 pr-6 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </label>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 dark:bg-slate-900 text-slate-600 dark:text-slate-300 font-medium text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-3">Receipt #</th>
                        <th class="px-6 py-3">Date / Time</th>
                        <th class="px-6 py-3">Cashier</th>
                        <th class="px-6 py-3 text-right">Items</th>
                        <th class="px-6 py-3 text-right">Total (ETB)</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                    @forelse ($linkedSales as $sale)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/50 transition">
                            <td class="px-6 py-3 font-mono font-semibold text-slate-900 dark:text-white">{{ $sale->receipt_no }}</td>
                            <td class="px-6 py-3 font-mono text-xs text-slate-600 dark:text-slate-400">
                                {{ ($sale->completed_at ?? $sale->created_at)?->format('Y-m-d H:i') }}
                            </td>
                            <td class="px-6 py-3 text-xs text-slate-700 dark:text-slate-300">{{ $sale->user?->name ?? '—' }}</td>
                            <td class="px-6 py-3 text-right font-mono text-xs text-slate-600 dark:text-slate-400">{{ $sale->lines_count }}</td>
                            <td class="px-6 py-3 text-right font-mono font-semibold text-slate-900 dark:text-white">{{ number_format($sale->total / 100, 2) }}</td>
                            <td class="px-6 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $sale->status === 'voided' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ ucfirst($sale->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right whitespace-nowrap text-xs">
                                <a href="{{ route('sales.show', $sale) }}" class="font-semibold text-teal-600 hover:underline dark:text-teal-400">
                                    {{ __('common.details') }} &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-6 text-center text-xs text-slate-400">No sales recorded for this prescription yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($linkedSales->hasPages())
            <div class="border-t border-slate-200 dark:border-slate-700 px-6 py-3">
                {{ $linkedSales->links() }}
            </div>
        @endif
    </div>

    {{-- Status History --}}
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6">
        <h2 class="text-base font-semibold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-2 mb-4">
            Status History
        </h2>
        <ol class="relative border-l border-slate-200 dark:border-slate-700 ml-3 space-y-4">
            @foreach($prescription->statusHistory as $entry)
                <li class="ml-6">
                    <span class="absolute -left-3 flex h-6 w-6 items-center justify-center rounded-full bg-teal-100 dark:bg-teal-950 ring-8 ring-white dark:ring-slate-800">
                        <svg class="h-3 w-3 text-teal-600 dark:text-teal-400" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </span>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-1">
                        <p class="text-sm font-medium text-slate-900 dark:text-white">
                            @if($entry->from_status)
                                <span class="text-slate-500">{{ $entry->from_status }}</span>
                                <span class="text-slate-400 mx-1">&rarr;</span>
                            @endif
                            <span class="font-semibold">{{ $entry->to_status }}</span>
                        </p>
                        <span class="text-xs text-slate-500 dark:text-slate-400 sm:ml-2">
                            by {{ $entry->user->name ?? 'System' }}
                            @if($entry->role_used) ({{ $entry->role_used }}) @endif
                            &bull; {{ $entry->created_at->format('Y-m-d H:i') }}
                        </span>
                    </div>
                    @if($entry->notes)
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $entry->notes }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Rejection Modal --}}
    @if($showRejectModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-700">
                <h3 class="text-lg font-bold text-rose-600 dark:text-rose-400">
                    {{ __('prescriptions.reject_modal_title') }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    This will mark the prescription as rejected and record a suspect prescription log entry.
                </p>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                        {{ __('prescriptions.reject_reason_label') }} *
                    </label>
                    <textarea
                        wire:model="rejectionReason"
                        rows="3"
                        placeholder="State reason for suspecting or rejecting prescription..."
                        class="w-full px-3 py-2 text-sm bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-rose-500"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        wire:click="closeRejectModal"
                        class="px-4 py-2 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 rounded-lg text-sm hover:bg-slate-50 transition"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="reject"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-sm font-medium transition"
                    >
                        {{ __('prescriptions.reject') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
