<div class="mx-auto max-w-4xl space-y-6">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $staffId ? __('staff.edit_title') : __('staff.add') }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $staffId ? 'Update the employee\'s profile and employment information.' : 'Add a new employee to the staff registry.' }}
            </p>
        </div>
        <a href="{{ $staffId ? route('staff.show', $staffId) : route('staff.index') }}"
           class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-xs hover:bg-slate-50 transition">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            {{ __('common.cancel') }}
        </a>
    </div>

    @if (session('status'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6" novalidate>

        {{-- ═══ PERSONAL INFORMATION ═══ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">
                    <svg class="inline h-4 w-4 mr-1.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    {{ __('staff.personal') }}
                </h2>
            </div>
            <div class="p-6 space-y-5">

                {{-- Profile photo --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">
                        {{ __('staff.photo') }}
                    </label>
                    <div class="flex items-start gap-4">
                        @if ($photo)
                            <img src="{{ $photo->temporaryUrl() }}" alt="Preview"
                                 class="h-20 w-20 rounded-2xl object-cover ring-1 ring-slate-200 shadow-sm">
                        @elseif ($staffId && \App\Models\Staff::find($staffId)?->photo_path)
                            <img src="{{ route('staff.photo', $staffId) }}" alt="Current photo"
                                 class="h-20 w-20 rounded-2xl object-cover ring-1 ring-slate-200 shadow-sm">
                        @else
                            <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-teal-100 text-2xl font-bold text-teal-700 ring-1 ring-slate-200">
                                {{ strtoupper(mb_substr($form->name ?: '?', 0, 1)) }}
                            </div>
                        @endif
                        <div class="flex-1">
                            <input type="file" wire:model="photo" accept="image/png,image/jpeg,image/webp"
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 transition">
                            <p class="mt-1.5 text-xs text-slate-400">{{ __('staff.photo_help') }}</p>
                            @error('photo') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {{-- Full name --}}
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="f-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('common.name') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="f-name" type="text" wire:model="form.name"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                               placeholder="Full name as it appears on official documents">
                        @error('form.name') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Phone --}}
                    <div>
                        <label for="f-phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.phone') }}</label>
                        <input id="f-phone" type="tel" wire:model="form.phone"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('form.phone') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Address --}}
                    <div class="sm:col-span-2">
                        <label for="f-address" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.address') }}</label>
                        <input id="f-address" type="text" wire:model="form.address"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('form.address') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- National ID --}}
                    <div>
                        <label for="f-id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.id_number') }}</label>
                        <input id="f-id" type="text" autocomplete="off" wire:model="form.id_number"
                               placeholder="{{ $staffId ? __('staff.id_number_keep') : '' }}"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        <p class="mt-1 text-xs text-slate-400">Encrypted at rest and masked in audit logs.</p>
                        @error('form.id_number') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Emergency contact --}}
                    <div>
                        <label for="f-ec-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.emergency_name') }}</label>
                        <input id="f-ec-name" type="text" wire:model="form.emergency_contact_name"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('form.emergency_contact_name') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-ec-phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.emergency_phone') }}</label>
                        <input id="f-ec-phone" type="tel" wire:model="form.emergency_contact_phone"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('form.emergency_contact_phone') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- ═══ EMPLOYMENT INFORMATION ═══ --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">
                    <svg class="inline h-4 w-4 mr-1.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                    {{ __('staff.employment') }}
                </h2>
            </div>
            <div class="p-6">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

                    {{-- Job title --}}
                    <div>
                        <label for="f-title" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.title') }}</label>
                        <input id="f-title" type="text" wire:model="form.title"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                               placeholder="e.g. Pharmacist, Pharmacy Technician">
                        @error('form.title') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Department --}}
                    <div>
                        <label for="f-dept" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.department') }}</label>
                        <input id="f-dept" type="text" wire:model="form.department"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                               placeholder="e.g. Dispensary, Administration">
                        @error('form.department') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Employee number --}}
                    <div>
                        <label for="f-empno" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.employee_number') }}</label>
                        <input id="f-empno" type="text" wire:model="form.employee_number"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                               placeholder="e.g. EMP-001">
                        @error('form.employee_number') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Employment type --}}
                    <div>
                        <label for="f-emptype" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.employment_type') }}</label>
                        <select id="f-emptype" wire:model="form.employment_type"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            <option value="">— Select —</option>
                            @foreach (['full_time','part_time','contract','casual','intern'] as $etype)
                                <option value="{{ $etype }}">{{ __('staff.employment_types.'.$etype) }}</option>
                            @endforeach
                        </select>
                        @error('form.employment_type') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Hire date --}}
                    <div>
                        <label for="f-hire" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('staff.hire_date') }}</label>
                        <input id="f-hire" type="date" wire:model="form.hire_date"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('form.hire_date') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>

                    {{-- Employment status --}}
                    <div>
                        <label for="f-status" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('common.status') }} <span class="text-rose-500">*</span></label>
                        <select id="f-status" wire:model="form.status"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            <option value="active">{{ __('staff.status.active') }}</option>
                            <option value="on_leave">{{ __('staff.status.on_leave') }}</option>
                        </select>
                        @error('form.status') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </section>

        {{-- ═══ ACTIONS ═══ --}}
        <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-6 py-4 shadow-sm">
            <a href="{{ $staffId ? route('staff.show', $staffId) : route('staff.index') }}"
               class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 transition">
                {{ __('common.cancel') }}
            </a>
            <button type="submit" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition disabled:opacity-60">
                <svg wire:loading class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                {{ __('common.save') }}
            </button>
        </div>

    </form>
</div>
