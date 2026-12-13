<div class="mx-auto max-w-5xl space-y-6">

    {{-- ======================================================================
         Page header
    ====================================================================== --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $user ? __('users.edit_account') : __('users.create') }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $user
                    ? __('users.edit_account_subtitle', ['name' => $user->username])
                    : __('users.create_subtitle') }}
            </p>
        </div>
        <a href="{{ $user ? route('users.show', $user) : route('users.index') }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-slate-900 transition">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            {{ __('common.cancel') }}
        </a>
    </div>

    {{-- Flash status --}}
    @if (session('status'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="alert">
            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            {{ session('status') }}
        </div>
    @endif

    {{-- ======================================================================
         Section navigation
    ====================================================================== --}}
    <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="{{ __('users.form_sections') }}">

        @php
            $sections = [
                ['key' => 'personal',     'label' => __('users.section.personal')],
                ['key' => 'employment',   'label' => __('users.section.employment')],
                ['key' => 'education',    'label' => __('users.section.education')],
                ['key' => 'licence',      'label' => __('users.section.licence')],
                ['key' => 'credentials',  'label' => __('users.section.credentials')],
                ['key' => 'roles',        'label' => __('users.section.roles')],
            ];
        @endphp

        @foreach ($sections as $sec)
            <button
                type="button"
                role="tab"
                wire:click="$set('activeSection', '{{ $sec['key'] }}')"
                aria-selected="{{ $activeSection === $sec['key'] ? 'true' : 'false' }}"
                class="shrink-0 rounded-full px-4 py-1.5 text-xs font-semibold transition
                       {{ $activeSection === $sec['key']
                           ? 'bg-teal-600 text-white shadow-sm'
                           : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}"
            >
                {{ $sec['label'] }}
            </button>
        @endforeach
    </div>

    {{-- ======================================================================
         Form
    ====================================================================== --}}
    <form wire:submit.prevent="save" novalidate>

        {{-- ================================================================
             1 · PERSONAL INFORMATION
        ================================================================ --}}
        @if ($activeSection === 'personal')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 pb-3 border-b border-slate-100">
                {{ __('users.section.personal') }}
            </h2>

            {{-- Profile photo --}}
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-2">
                    {{ __('users.profile_photo') }}
                </label>
                <div class="flex items-center gap-4">
                    @if ($profilePhoto)
                        <img src="{{ $profilePhoto->temporaryUrl() }}" alt="{{ __('common.preview') }}"
                             class="h-16 w-16 rounded-xl object-cover ring-1 ring-slate-200">
                    @elseif ($user && $user->profile_photo_path)
                        <img src="{{ route('users.photo', $user) }}" alt="{{ $user->name }}"
                             class="h-16 w-16 rounded-xl object-cover ring-1 ring-slate-200">
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-xl bg-teal-100 ring-1 ring-slate-200">
                            <span class="text-xl font-bold text-teal-700">
                                {{ strtoupper(mb_substr($firstName ?: '?', 0, 1)) }}
                            </span>
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <input type="file" wire:model="profilePhoto" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-xs text-slate-500
                                      file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0
                                      file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700
                                      hover:file:bg-teal-100 transition">
                        <p class="mt-1 text-xs text-slate-400">{{ __('users.photo_help') }}</p>
                    </div>
                </div>
                @error('profilePhoto')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Name row: first / middle / last --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="f-firstName" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.first_name') }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="f-firstName" type="text" wire:model="firstName" autocomplete="given-name"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('firstName')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="f-middleName" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.middle_name') }}
                    </label>
                    <input id="f-middleName" type="text" wire:model="middleName" autocomplete="additional-name"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('middleName')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="f-lastName" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.last_name') }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="f-lastName" type="text" wire:model="lastName" autocomplete="family-name"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('lastName')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Gender / DOB --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-gender" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.gender') }}
                    </label>
                    <select id="f-gender" wire:model="gender"
                            class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                   focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        <option value="">— {{ __('common.select') }} —</option>
                        <option value="male">{{ __('users.gender_male') }}</option>
                        <option value="female">{{ __('users.gender_female') }}</option>
                        <option value="other">{{ __('users.gender_other') }}</option>
                    </select>
                    @error('gender')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="f-dob" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.date_of_birth') }}
                    </label>
                    <input id="f-dob" type="date" wire:model="dateOfBirth"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('dateOfBirth')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Phone / Email --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.phone') }}
                    </label>
                    <input id="f-phone" type="tel" wire:model="phone" autocomplete="tel"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('phone')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="f-email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('common.email') }}
                    </label>
                    <input id="f-email" type="email" wire:model="email" autocomplete="email"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Address --}}
            <div>
                <label for="f-address" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.address') }}
                </label>
                <textarea id="f-address" wire:model="address" rows="2"
                          class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"></textarea>
                @error('address')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Emergency contact --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-ecName" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.emergency_contact_name') }}
                    </label>
                    <input id="f-ecName" type="text" wire:model="emergencyContactName"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('emergencyContactName')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="f-ecPhone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.emergency_contact_phone') }}
                    </label>
                    <input id="f-ecPhone" type="tel" wire:model="emergencyContactPhone"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('emergencyContactPhone')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Navigation --}}
            <div class="flex justify-end pt-2">
                <button type="button" wire:click="$set('activeSection','employment')"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                    {{ __('common.next') }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

        </div>
        @endif

        {{-- ================================================================
             2 · EMPLOYMENT
        ================================================================ --}}
        @if ($activeSection === 'employment')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 pb-3 border-b border-slate-100">
                {{ __('users.section.employment') }}
            </h2>

            {{-- Link-or-create toggle (create mode only, when unlinked staff records exist) --}}
            @if (! $userId && $availableStaff->isNotEmpty())
            <div class="flex flex-col gap-3 sm:flex-row">
                <label class="flex items-center gap-2.5 cursor-pointer rounded-xl border px-4 py-3 text-sm font-medium transition
                              {{ $createNewStaff ? 'border-teal-500 bg-teal-50/50 text-teal-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <input type="radio" wire:model.live="createNewStaff" value="1"
                           class="h-4 w-4 border-slate-300 text-teal-600 focus:ring-teal-500">
                    {{ __('users.create_new_staff') }}
                </label>
                <label class="flex items-center gap-2.5 cursor-pointer rounded-xl border px-4 py-3 text-sm font-medium transition
                              {{ ! $createNewStaff ? 'border-teal-500 bg-teal-50/50 text-teal-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <input type="radio" wire:model.live="createNewStaff" value="0"
                           class="h-4 w-4 border-slate-300 text-teal-600 focus:ring-teal-500">
                    {{ __('users.link_existing_staff') }}
                </label>
            </div>
            @endif

            {{-- Link existing staff --}}
            @if (! $createNewStaff)
            <div>
                <label for="f-staffId" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.pick_staff') }}
                </label>
                <select id="f-staffId" wire:model="staffId"
                        class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                               focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">— {{ __('users.no_staff_link') }} —</option>
                    @foreach ($availableStaff as $s)
                        <option value="{{ $s->id }}">
                            {{ $s->name }}@if ($s->title) · {{ $s->title }}@endif
                            @if ($s->department) ({{ $s->department }})@endif
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-400">{{ __('users.staff_link_help') }}</p>
                @error('staffId')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>
            @endif

            {{-- Create new staff sub-form --}}
            @if ($createNewStaff)
            <div class="rounded-xl border border-teal-200 bg-teal-50/40 p-5 space-y-4">
                <p class="text-xs font-semibold text-teal-700">{{ __('users.new_staff_note') }}</p>

                {{-- Name / Title --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f-staffName" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('common.name') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="f-staffName" type="text" wire:model="staffName"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('staffName')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="f-staffTitle" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('staff.title') }}
                        </label>
                        <input id="f-staffTitle" type="text" wire:model="staffTitle"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('staffTitle')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Department / Employee Number --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f-staffDept" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('staff.department') }}
                        </label>
                        <input id="f-staffDept" type="text" wire:model="staffDepartment"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('staffDepartment')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="f-empNum" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('staff.employee_number') }}
                        </label>
                        <input id="f-empNum" type="text" wire:model="employeeNumber"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('employeeNumber')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Employment type / Phone --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f-empType" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('staff.employment_type') }}
                        </label>
                        <select id="f-empType" wire:model="employmentType"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                       focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            <option value="full_time">{{ __('staff.employment_types.full_time') }}</option>
                            <option value="part_time">{{ __('staff.employment_types.part_time') }}</option>
                            <option value="contract">{{ __('staff.employment_types.contract') }}</option>
                            <option value="casual">{{ __('staff.employment_types.casual') }}</option>
                            <option value="intern">{{ __('staff.employment_types.intern') }}</option>
                        </select>
                        @error('employmentType')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="f-staffPhone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('staff.phone') }}
                        </label>
                        <input id="f-staffPhone" type="tel" wire:model="staffPhone"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('staffPhone')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- National ID / Passport (create mode) --}}
                <div>
                    <label for="f-staffIdNum" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('staff.id_number') }}
                    </label>
                    <input id="f-staffIdNum" type="text" wire:model="staffIdNumber" autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition sm:max-w-sm">
                    @error('staffIdNumber')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Hire date / Status --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f-hireDate" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('staff.hire_date') }}
                        </label>
                        <input id="f-hireDate" type="date" wire:model="staffHireDate"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('staffHireDate')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="f-staffStatus" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('common.status') }}
                        </label>
                        <select id="f-staffStatus" wire:model="staffStatus"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                       focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            <option value="active">{{ __('staff.status.active') }}</option>
                            <option value="on_leave">{{ __('staff.status.on_leave') }}</option>
                        </select>
                        @error('staffStatus')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            @endif

            {{-- Navigation --}}
            <div class="flex items-center justify-between pt-2">
                <button type="button" wire:click="$set('activeSection','personal')"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    {{ __('common.previous') }}
                </button>
                <button type="button" wire:click="$set('activeSection','education')"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                    {{ __('common.next') }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

        </div>
        @endif

        {{-- ================================================================
             3 · EDUCATION
        ================================================================ --}}
        @if ($activeSection === 'education')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 pb-3 border-b border-slate-100">
                    {{ __('users.section.education') }}
                </h2>
                @if (! $userId)
                    <p class="mt-3 text-sm text-slate-500">
                        {{ __('users.education_intro') }}
                    </p>
                @else
                    <p class="mt-3 text-sm text-slate-500">
                        {{ __('users.education_edit_note') }}
                    </p>
                @endif
            </div>

            @if (! $userId)

            <div class="space-y-5">
                @foreach ($educations as $idx => $edu)
                    <div wire:key="edu-row-{{ $idx }}" class="rounded-xl border border-slate-200 bg-slate-50/60 p-5 space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-200/70 pb-2.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-600">
                                {{ __('users.section.education') }} #{{ $idx + 1 }}
                            </span>
                            @if (count($educations) > 1)
                                <button type="button" wire:click="removeEducation({{ $idx }})"
                                        class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline">
                                    {{ __('users.remove_education_row') }}
                                </button>
                            @endif
                        </div>

                        {{-- Education level --}}
                        <div>
                            <label for="f-eduLevel-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.edu_level') }}
                            </label>
                            <select id="f-eduLevel-{{ $idx }}" wire:model="educations.{{ $idx }}.education_level"
                                    class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                           focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                <option value="">— {{ __('users.edu_level_none') }} —</option>
                                <option value="bachelor">{{ __('users.edu_levels.bachelor') }}</option>
                                <option value="master">{{ __('users.edu_levels.master') }}</option>
                                <option value="phd">{{ __('users.edu_levels.phd') }}</option>
                                <option value="diploma">{{ __('users.edu_levels.diploma') }}</option>
                                <option value="certificate">{{ __('users.edu_levels.certificate') }}</option>
                                <option value="other">{{ __('users.edu_levels.other') }}</option>
                            </select>
                            @error("educations.{$idx}.education_level")
                                <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Qualification title --}}
                        <div>
                            <label for="f-eduTitle-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.edu_qualification_title') }}
                                @if (! empty($edu['education_level']) || ! empty($edu['files'])) <span class="text-rose-500">*</span> @endif
                            </label>
                            <input id="f-eduTitle-{{ $idx }}" type="text" wire:model="educations.{{ $idx }}.qualification_title"
                                   placeholder="{{ __('users.edu_qualification_title_placeholder') }}"
                                   class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                          focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            @error("educations.{$idx}.qualification_title")
                                <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Field of study / Graduation year --}}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="f-eduField-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    {{ __('users.edu_field_of_study') }}
                                </label>
                                <input id="f-eduField-{{ $idx }}" type="text" wire:model="educations.{{ $idx }}.field_of_study"
                                       class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                              focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                @error("educations.{$idx}.field_of_study")
                                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="f-eduYear-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    {{ __('users.edu_graduation_year') }}
                                </label>
                                <input id="f-eduYear-{{ $idx }}" type="number" wire:model="educations.{{ $idx }}.graduation_year"
                                       min="1950" max="{{ date('Y') }}" placeholder="{{ date('Y') }}"
                                       class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                              focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                @error("educations.{$idx}.graduation_year")
                                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Institution name --}}
                        <div>
                            <label for="f-eduInst-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.edu_institution_name') }}
                                @if (! empty($edu['education_level']) || ! empty($edu['files'])) <span class="text-rose-500">*</span> @endif
                            </label>
                            <input id="f-eduInst-{{ $idx }}" type="text" wire:model="educations.{{ $idx }}.institution_name"
                                   class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                          focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            @error("educations.{$idx}.institution_name")
                                <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Country / Certificate reference --}}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="f-eduCountry-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    {{ __('users.edu_institution_country') }}
                                </label>
                                <input id="f-eduCountry-{{ $idx }}" type="text" wire:model="educations.{{ $idx }}.institution_country"
                                       class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                              focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                @error("educations.{$idx}.institution_country")
                                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="f-eduRef-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                    {{ __('users.edu_certificate_reference') }}
                                </label>
                                <input id="f-eduRef-{{ $idx }}" type="text" wire:model="educations.{{ $idx }}.certificate_reference"
                                       class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                              focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                @error("educations.{$idx}.certificate_reference")
                                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Upload ALL Educational Documents (multiple files supported) --}}
                        <div>
                            <label for="f-eduFile-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.edu_documents') }}
                            </label>
                            <input id="f-eduFile-{{ $idx }}" type="file" wire:model="educations.{{ $idx }}.files"
                                   multiple accept=".pdf,.png,.jpg,.jpeg"
                                   class="block w-full text-xs text-slate-500
                                          file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0
                                          file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700
                                          hover:file:bg-teal-100 transition">
                            <p class="mt-1 text-xs text-slate-400">{{ __('users.edu_document_help') }}</p>
                            @if (! empty($edu['files']))
                                <ul class="mt-2 space-y-1">
                                    @foreach ($edu['files'] as $fIdx => $f)
                                        <li class="flex items-center justify-between rounded-lg border border-teal-200 bg-white px-3 py-1.5 text-xs text-slate-700">
                                            <span class="truncate font-medium">{{ $f->getClientOriginalName() }}</span>
                                            <button type="button" wire:click="removeEducationFile({{ $idx }}, {{ $fIdx }})"
                                                    class="ml-3 shrink-0 text-rose-600 hover:text-rose-700 font-semibold">
                                                {{ __('common.remove') }}
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @error("educations.{$idx}.files")
                                <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                            @enderror
                            @error("educations.{$idx}.files.*")
                                <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label for="f-eduNotes-{{ $idx }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('common.notes') }}
                            </label>
                            <textarea id="f-eduNotes-{{ $idx }}" wire:model="educations.{{ $idx }}.notes" rows="2"
                                      class="w-full rounded-xl border border-slate-300 bg-white py-2 px-3 text-sm
                                             focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"></textarea>
                            @error("educations.{$idx}.notes")
                                <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @endforeach

                <button type="button" wire:click="addEducation"
                        class="inline-flex items-center gap-2 rounded-xl border border-teal-300 bg-teal-50 px-4 py-2 text-xs font-semibold text-teal-800 hover:bg-teal-100 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    {{ __('users.add_education_row') }}
                </button>
            </div>

            @endif {{-- end create-mode only --}}

            {{-- Navigation --}}
            <div class="flex items-center justify-between pt-2">
                <button type="button" wire:click="$set('activeSection','employment')"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    {{ __('common.previous') }}
                </button>
                <button type="button" wire:click="$set('activeSection','licence')"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                    {{ __('common.next') }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

        </div>
        @endif

        {{-- ================================================================
             4 · PROFESSIONAL LICENCE
        ================================================================ --}}
        @if ($activeSection === 'licence')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 pb-3 border-b border-slate-100">
                {{ __('users.section.licence') }}
            </h2>

            @if (! $userId)

            {{-- Important notice --}}
            <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
                <svg class="h-5 w-5 shrink-0 text-amber-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
                <p class="text-sm font-medium text-amber-800">
                    {{ __('users.licence_number_warning') }}
                </p>
            </div>

            {{-- Licence type --}}
            <div>
                <label for="f-licType" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.lic_type') }}
                </label>
                <select id="f-licType" wire:model="licType"
                        class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                               focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">— {{ __('users.lic_type_none') }} —</option>
                    <option value="pharmacist_licence">{{ __('users.lic_types.pharmacist_licence') }}</option>
                    <option value="pharmacy_technician_licence">{{ __('users.lic_types.pharmacy_technician_licence') }}</option>
                    <option value="other">{{ __('users.lic_types.other') }}</option>
                </select>
                @error('licType')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Licence number / Issuing body --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-licNum" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.lic_number') }}
                        @if ($licType) <span class="text-rose-500">*</span> @endif
                    </label>
                    <input id="f-licNum" type="text" wire:model="licNumber"
                           placeholder="{{ __('users.lic_number_placeholder') }}"
                           autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 font-mono text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('licNumber')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="f-licBody" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.lic_issuing_body') }}
                        @if ($licType) <span class="text-rose-500">*</span> @endif
                    </label>
                    <input id="f-licBody" type="text" wire:model="licIssuingBody"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('licIssuingBody')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Registration authority --}}
            <div>
                <label for="f-licRegAuth" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.lic_registration_authority') }}
                </label>
                <input id="f-licRegAuth" type="text" wire:model="licRegistrationAuthority"
                       class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                              focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                @error('licRegistrationAuthority')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Issue date / Expiry date --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-licIssued" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.lic_issued_at') }}
                    </label>
                    <input id="f-licIssued" type="date" wire:model="licIssuedAt"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('licIssuedAt')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="f-licExpires" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.lic_expires_at') }}
                        @if ($licType) <span class="text-rose-500">*</span> @endif
                    </label>
                    <input id="f-licExpires" type="date" wire:model="licExpiresAt"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    @error('licExpiresAt')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Category --}}
            <div>
                <label for="f-licCat" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.lic_category') }}
                </label>
                <input id="f-licCat" type="text" wire:model="licCategory"
                       class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                              focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                @error('licCategory')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Licence document --}}
            <div>
                <label for="f-licFile" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.lic_document') }}
                </label>
                <input id="f-licFile" type="file" wire:model="licFile"
                       accept=".pdf,.png,.jpg,.jpeg"
                       class="block w-full text-xs text-slate-500
                              file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0
                              file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700
                              hover:file:bg-teal-100 transition">
                <p class="mt-1 text-xs text-slate-400">{{ __('users.lic_document_help') }}</p>
                @error('licFile')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Notes --}}
            <div>
                <label for="f-licNotes" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('common.notes') }}
                </label>
                <textarea id="f-licNotes" wire:model="licNotes" rows="2"
                          class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"></textarea>
                @error('licNotes')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @else
            {{-- Edit mode: licence management on the Show page --}}
            <div class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-6 text-center">
                <p class="text-sm text-slate-500">{{ __('users.licence_edit_note') }}</p>
                @if ($user && $user->staff)
                    <a href="{{ route('staff.show', $user->staff) }}"
                       class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-teal-600 hover:text-teal-700 transition">
                        {{ __('users.manage_licences_link') }}
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                @endif
            </div>
            @endif

            {{-- Navigation --}}
            <div class="flex items-center justify-between pt-2">
                <button type="button" wire:click="$set('activeSection','education')"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    {{ __('common.previous') }}
                </button>
                <button type="button" wire:click="$set('activeSection','credentials')"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                    {{ __('common.next') }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

        </div>
        @endif

        {{-- ================================================================
             5 · ACCOUNT & CREDENTIALS
        ================================================================ --}}
        @if ($activeSection === 'credentials')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 pb-3 border-b border-slate-100">
                {{ __('users.section.credentials') }}
            </h2>

            {{-- Username --}}
            <div>
                <label for="f-username" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.username') }} <span class="text-rose-500">*</span>
                </label>
                <input id="f-username" type="text" wire:model="username" autocomplete="off"
                       class="w-full rounded-xl border border-slate-300 py-2 px-3 font-mono text-sm
                              focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                <p class="mt-1 text-xs text-slate-400">{{ __('users.username_help') }}</p>
                @error('username')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password (create mode only) --}}
            @if (! $userId)

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 space-y-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">
                    {{ __('users.password_section') }}
                </h3>

                {{-- Generate password toggle --}}
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" wire:model.live="generatePassword"
                           class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500 transition">
                    <span class="text-sm font-medium text-slate-700">{{ __('users.generate_password') }}</span>
                    <span class="text-xs text-slate-400">{{ __('users.generate_password_help') }}</span>
                </label>

                @if (! $generatePassword)
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f-password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('users.password') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="f-password" type="password" wire:model="password" autocomplete="new-password"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 font-mono text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('password')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="f-passconf" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('users.password_confirmation') }} <span class="text-rose-500">*</span>
                        </label>
                        <input id="f-passconf" type="password" wire:model="passwordConfirmation" autocomplete="new-password"
                               class="w-full rounded-xl border border-slate-300 py-2 px-3 font-mono text-sm
                                      focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        @error('passwordConfirmation')
                            <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                @else
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                            {{ __('users.generated_password') }}
                        </label>
                        <div class="flex items-center gap-2 rounded-xl border border-teal-300 bg-teal-50 py-2 px-3">
                            <span class="flex-1 font-mono text-sm text-teal-800 select-all">{{ $password }}</span>
                            <span class="text-xs text-teal-500">{{ __('users.copy_before_save') }}</span>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            @endif {{-- end create-mode password --}}

            {{-- Must change password --}}
            <label class="flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" wire:model="mustChangePassword"
                       class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500 transition">
                <span class="text-sm font-medium text-slate-700">{{ __('users.must_change_password') }}</span>
            </label>

            {{-- Account status --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-acctStatus" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('common.status') }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="f-acctStatus" wire:model="accountStatus"
                            class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                   focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        <option value="active">{{ __('users.status.active') }}</option>
                        <option value="pending_approval">{{ __('users.status.pending_approval') }}</option>
                        <option value="deactivated">{{ __('users.status.deactivated') }}</option>
                    </select>
                    @error('accountStatus')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Account expiry --}}
                <div>
                    <label for="f-expires" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('users.expires_at') }}
                    </label>
                    <input id="f-expires" type="date" wire:model="expiresAt"
                           class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                  focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <p class="mt-1 text-xs text-slate-400">{{ __('users.expires_at_help') }}</p>
                    @error('expiresAt')
                        <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Locale --}}
            <div>
                <label for="f-locale" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.locale') }}
                </label>
                <select id="f-locale" wire:model="locale"
                        class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                               focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition sm:max-w-xs">
                    <option value="">{{ __('users.locale_default') }}</option>
                    <option value="en">English</option>
                    <option value="am">አማርኛ (Amharic)</option>
                </select>
                @error('locale')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Notes --}}
            <div>
                <label for="f-notes" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('users.notes') }}
                </label>
                <textarea id="f-notes" wire:model="notes" rows="3"
                          class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm
                                 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"></textarea>
                @error('notes')
                    <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Navigation --}}
            <div class="flex items-center justify-between pt-2">
                <button type="button" wire:click="$set('activeSection','licence')"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    {{ __('common.previous') }}
                </button>
                <button type="button" wire:click="$set('activeSection','roles')"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                    {{ __('common.next') }}
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>

        </div>
        @endif

        {{-- ================================================================
             6 · ROLE ASSIGNMENT
        ================================================================ --}}
        @if ($activeSection === 'roles')
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">

            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700 pb-3 border-b border-slate-100">
                    {{ __('users.section.roles') }}
                </h2>
                <p class="mt-3 text-sm text-slate-500">{{ __('users.roles_intro') }}</p>
            </div>

            {{-- PM restriction notice --}}
            @if (! Auth::user()->hasPermission('users.manage.all'))
            <div class="flex gap-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                <svg class="h-4 w-4 shrink-0 mt-0.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                {{ __('users.roles_pm_restriction') }}
            </div>
            @endif

            <fieldset>
                <legend class="sr-only">{{ __('users.select_roles') }}</legend>
                <div class="space-y-3">
                    @foreach ($businessRoles as $role)
                        @if ($role->value !== 'system_admin')
                        @php
                            $isChecked   = in_array($role->value, $selectedRoles, true);
                            $isPmForbidden = ! Auth::user()->hasPermission('users.manage.all')
                                           && in_array($role->value, ['owner', 'pharmacy_manager'], true);
                        @endphp
                        <label
                            wire:key="role-{{ $role->value }}"
                            class="flex items-start gap-3 rounded-xl border p-4 cursor-pointer transition
                                   {{ $isPmForbidden ? 'opacity-50 cursor-not-allowed border-slate-200 bg-slate-50' : '' }}
                                   {{ $isChecked && ! $isPmForbidden ? 'border-teal-400 bg-teal-50/60 ring-1 ring-teal-500/20' : '' }}
                                   {{ ! $isChecked && ! $isPmForbidden ? 'border-slate-200 hover:border-teal-300 hover:bg-teal-50/40' : '' }}"
                        >
                            <input
                                type="checkbox"
                                wire:model.live="selectedRoles"
                                value="{{ $role->value }}"
                                {{ $isPmForbidden ? 'disabled' : '' }}
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500 transition"
                            >
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-800">{{ $role->label() }}</p>
                                <p class="mt-0.5 text-xs font-mono text-slate-400">{{ $role->code() }}</p>
                                @if ($isPmForbidden)
                                    <p class="mt-1 text-xs text-slate-400 italic">{{ __('users.roles_pm_cannot_assign') }}</p>
                                @endif
                            </div>
                        </label>
                        @endif
                    @endforeach
                </div>
            </fieldset>

            @error('selectedRoles')
                <p class="text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
            @enderror
            @error('selectedRoles.*')
                <p class="text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
            @enderror

            {{-- Navigation + Submit --}}
            <div class="flex items-center justify-between pt-2">
                <button type="button" wire:click="$set('activeSection','credentials')"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    {{ __('common.previous') }}
                </button>

                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="save"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-7 py-2.5 text-sm font-semibold text-white shadow-sm
                           hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2
                           transition disabled:opacity-60"
                >
                    <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    {{ $userId ? __('common.save') : __('users.create_account_btn') }}
                </button>
            </div>

        </div>
        @endif

    </form>

</div>
