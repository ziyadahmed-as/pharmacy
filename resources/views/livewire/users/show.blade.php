<div class="space-y-6">

    {{-- ═══════════════════════════════════════════════════════════════════════
         BREADCRUMB
    ══════════════════════════════════════════════════════════════════════════ --}}
    <x-breadcrumbs
        :items="[
            ['label' => __('nav.users'), 'url' => route('users.index')],
            ['label' => $user->username],
        ]"
        :back="route('users.index')"
        :backLabel="__('common.back_to_list')"
    />

    {{-- ═══════════════════════════════════════════════════════════════════════
         PROFILE HEADER CARD
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div class="card p-5 flex flex-col gap-5 sm:flex-row sm:items-start">

        {{-- Avatar 80×80 --}}
        <div class="shrink-0">
            <div class="relative h-20 w-20">
                <img
                    src="{{ route('users.photo', $user) }}"
                    alt="{{ $user->name }}"
                    class="h-20 w-20 rounded-2xl object-cover ring-2 ring-white shadow-md"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'"
                >
                <div
                    class="hidden h-20 w-20 items-center justify-center rounded-2xl bg-teal-100 text-2xl font-bold text-teal-700 ring-2 ring-white shadow-md"
                    style="display: none;"
                    aria-hidden="true"
                >
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}{{ strtoupper(mb_substr(strstr($user->name, ' ') ?: ' ', 1, 1)) }}
                </div>
            </div>
        </div>

        {{-- Identity block --}}
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900">{{ $user->name }}</h1>

                @php
                    $hdrStatusClasses = match ($user->status) {
                        'active'           => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                        'locked'           => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                        'pending_approval' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                        'suspended'        => 'bg-orange-50 text-orange-700 ring-1 ring-orange-600/20',
                        default            => 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20',
                    };
                @endphp
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $hdrStatusClasses }}">
                    {{ __('users.status.'.$user->status) }}
                </span>
            </div>

            <p class="mt-0.5 font-mono text-sm text-slate-500">{{ $user->username }}</p>

            <div class="mt-1.5 flex flex-wrap gap-1.5">
                @foreach (collect($user->roleEnums()) as $r)
                    <span class="inline-flex items-center rounded px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-700 ring-1 ring-slate-300/60">
                        {{ $r->label() }}
                    </span>
                @endforeach
            </div>

            <p class="mt-2 text-xs text-slate-400">
                {{ __('users.created_at') }}: {{ $user->created_at->format('d M Y') }}
            </p>
        </div>

        {{-- Action buttons --}}
        @if ($canManage || $canRecover)
            <div class="flex shrink-0 flex-wrap gap-2">
                @if ($canManage)
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        {{ __('common.edit') }}
                    </a>
                    <a href="{{ \Illuminate\Support\Facades\Route::has('users.roles') ? route('users.roles') : route('users.edit', $user) }}" class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        {{ __('users.manage_roles') }}
                    </a>
                @endif
                @if ($canRecover && in_array($user->status, ['active', 'locked']))
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                        {{ __('users.reset_password') }}
                    </a>
                @endif
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB BAR  (10 tabs)
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div class="border-b border-slate-200">
        <nav class="-mb-px flex gap-0 overflow-x-auto" aria-label="{{ __('users.profile_tabs') }}">
            @php
                $tabs = [
                    ['key' => 'overview',    'label' => __('users.tab.overview')],
                    ['key' => 'personal',    'label' => __('users.tab.personal')],
                    ['key' => 'employment',  'label' => __('users.tab.employment')],
                    ['key' => 'education',   'label' => __('users.tab.education') . ' (' . $user->educations->count() . ')'],
                    ['key' => 'licence',     'label' => __('users.tab.licence')],
                    ['key' => 'account',     'label' => __('users.tab.account')],
                    ['key' => 'roles',       'label' => __('users.tab.roles')],
                    ['key' => 'documents',   'label' => __('users.tab.documents') . ' (' . $user->documents->count() . ')'],
                    ['key' => 'security',    'label' => __('users.tab.security')],
                    ['key' => 'history',     'label' => __('users.tab.history')],
                ];
            @endphp
            @foreach ($tabs as $tab)
                <button
                    type="button"
                    wire:click="$set('activeTab', '{{ $tab['key'] }}')"
                    class="whitespace-nowrap border-b-2 px-4 py-3 text-sm transition
                        {{ $activeTab === $tab['key']
                            ? 'border-teal-600 font-semibold text-teal-700'
                            : 'border-transparent font-medium text-slate-500 hover:border-slate-300 hover:text-slate-700' }}"
                    aria-current="{{ $activeTab === $tab['key'] ? 'page' : 'false' }}"
                >
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </nav>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: OVERVIEW
    ══════════════════════════════════════════════════════════════════════════ --}}
    @if ($activeTab === 'overview')
        <div class="grid gap-6 lg:grid-cols-2">

            {{-- Personal summary --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.personal_summary') }}</h2>
                </div>
                <dl class="divide-y divide-slate-100">
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.name') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->name ?: '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.email') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->email ?: '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.phone') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->phone ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.gender') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->gender ? __('users.gender.'.$user->gender) : '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.dob') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->date_of_birth?->format('d M Y') ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.address') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->address ?? '—' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Account summary --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.account_summary') }}</h2>
                </div>
                <dl class="divide-y divide-slate-100">
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.username') }}</dt>
                        <dd class="flex-1 font-mono text-sm font-semibold text-slate-900">{{ $user->username }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.status') }}</dt>
                        <dd class="flex-1 text-sm">
                            @php
                                $acctSC = match ($user->status) {
                                    'active'           => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                    'locked'           => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                                    'pending_approval' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                    'suspended'        => 'bg-orange-50 text-orange-700 ring-1 ring-orange-600/20',
                                    default            => 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20',
                                };
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $acctSC }}">
                                {{ __('users.status.'.$user->status) }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.roles') }}</dt>
                        <dd class="flex-1 flex flex-wrap gap-1">
                            @forelse (collect($user->roleEnums()) as $r)
                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-700 ring-1 ring-slate-300/60">{{ $r->label() }}</span>
                            @empty
                                <span class="text-xs text-slate-400">—</span>
                            @endforelse
                        </dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.last_login') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->last_login_at ? local_time($user->last_login_at, 'Y-m-d H:i') : __('users.never') }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.created_at') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $user->created_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.two_factor') }}</dt>
                        <dd class="flex-1 text-sm">
                            @if ($user->two_factor_enabled)
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-teal-50 text-teal-700 ring-1 ring-teal-600/20">{{ __('common.enabled') }}</span>
                            @else
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-500">{{ __('common.disabled') }}</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Recent activity + education summary + licence --}}
        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Recent activity --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.recent_activity') }}</h2>
                </div>
                @if ($auditLogs->isNotEmpty())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($auditLogs->take(5) as $log)
                            <li class="flex items-center justify-between gap-4 px-5 py-3" wire:key="ov-al-{{ $log->id }}">
                                <span class="font-mono text-xs text-slate-700">{{ $log->action }}</span>
                                <span class="text-xs text-slate-400 whitespace-nowrap">{{ $log->created_at ? local_time($log->created_at, 'Y-m-d H:i') : '—' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-5 py-8 text-center text-sm italic text-slate-400">{{ __('users.no_audit_logs') }}</p>
                @endif
            </div>

            {{-- Education + Licence summary --}}
            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.education') }}</h2>
                    </div>
                    <div class="px-5 py-4">
                        @if ($user->educations->isNotEmpty())
                            <p class="text-2xl font-bold text-slate-800">{{ $user->educations->count() }}</p>
                            <p class="text-xs text-slate-500">{{ __('users.education_records') }}</p>
                            <button type="button" wire:click="$set('activeTab','education')" class="mt-2 text-xs font-semibold text-teal-700 hover:text-teal-800">{{ __('common.view_all') }} &rarr;</button>
                        @else
                            <p class="text-sm italic text-slate-400">{{ __('users.no_education') }}</p>
                        @endif
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.licence') }}</h2>
                    </div>
                    <div class="px-5 py-4">
                        @if ($user->staff && $user->staff->licences->isNotEmpty())
                            @php $latestLicence = $user->staff->licences->sortByDesc('issued_at')->first(); @endphp
                            @php
                                $licExpired = $latestLicence->expires_at && $latestLicence->expires_at->isPast();
                                $licSoon    = !$licExpired && $latestLicence->expires_at && $latestLicence->expires_at->diffInDays(now()) <= 30;
                            @endphp
                            <p class="text-xs text-slate-500">{{ $latestLicence->licence_type ?? __('users.licence') }}</p>
                            @if ($licExpired)
                                <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-rose-600/20">{{ __('users.licence_expired') }}</span>
                            @elseif ($licSoon)
                                <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20">{{ __('users.licence_expiring_soon') }}</span>
                            @else
                                <span class="mt-1 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">{{ __('users.licence_valid') }}</span>
                            @endif
                            <button type="button" wire:click="$set('activeTab','licence')" class="mt-2 block text-xs font-semibold text-teal-700 hover:text-teal-800">{{ __('common.view_all') }} &rarr;</button>
                        @else
                            <p class="text-sm italic text-slate-400">{{ __('users.no_licence') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: PERSONAL
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'personal')
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.personal') }}</h2>
            </div>
            <dl class="divide-y divide-slate-100">
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.name') }}</dt>
                    <dd class="flex-1 text-sm font-medium text-slate-800">{{ $user->name ?: '—' }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.email') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->email ?: '—' }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.phone') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->phone ?? '—' }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.gender') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->gender ? __('users.gender.'.$user->gender) : '—' }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.dob') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->date_of_birth?->format('d M Y') ?? '—' }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.address') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800 whitespace-pre-wrap">{{ $user->address ?? '—' }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.locale') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->locale ?? app()->getLocale() }}</dd>
                </div>
                @if ($user->notes)
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.notes') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800 whitespace-pre-wrap">{{ $user->notes }}</dd>
                    </div>
                @endif
            </dl>
        </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: EMPLOYMENT
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'employment')
        @if ($user->staff)
            @php $staff = $user->staff; @endphp
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.employment') }}</h2>
                    <a href="{{ route('staff.show', $staff) }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">
                        {{ __('users.view_staff_record') }} &rarr;
                    </a>
                </div>
                <dl class="divide-y divide-slate-100">
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.staff_id') }}</dt>
                        <dd class="flex-1 font-mono text-sm font-semibold text-slate-800">
                            <a href="{{ route('staff.show', $staff) }}" class="text-teal-700 hover:underline">{{ $staff->id }}</a>
                        </dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.title') }}</dt>
                        <dd class="flex-1 text-sm font-medium text-slate-800">{{ $staff->title ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.department') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $staff->department ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.employee_number') }}</dt>
                        <dd class="flex-1 font-mono text-sm text-slate-800">{{ $staff->employee_number ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.employment_type') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $staff->employment_type ? __('staff.employment_type.'.$staff->employment_type) : '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.hire_date') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ $staff->hire_date?->toDateString() ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.status') }}</dt>
                        <dd class="flex-1 text-sm">
                            @php
                                $staffStatusClass = match ($staff->status ?? 'unknown') {
                                    'active'   => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                    'on_leave' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                    default    => 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20',
                                };
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $staffStatusClass }}">
                                {{ __('staff.status.'.($staff->status ?? 'unknown')) }}
                            </span>
                        </dd>
                    </div>
                    @if ($staff->end_date)
                        <div class="flex items-start gap-4 px-4 py-3">
                            <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.end_date') }}</dt>
                            <dd class="flex-1 text-sm text-slate-800">{{ $staff->end_date->toDateString() }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($staff->emergency_contact_name)
                    <div class="border-t border-slate-100 px-5 py-4">
                        <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('staff.emergency_contact') }}</h3>
                        <dl class="divide-y divide-slate-100">
                            <div class="flex items-start gap-4 py-2">
                                <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.emergency_name') }}</dt>
                                <dd class="flex-1 text-sm text-slate-800">{{ $staff->emergency_contact_name }}</dd>
                            </div>
                            <div class="flex items-start gap-4 py-2">
                                <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('staff.emergency_phone') }}</dt>
                                <dd class="flex-1 text-sm text-slate-800">{{ $staff->emergency_contact_phone ?? '—' }}</dd>
                            </div>
                        </dl>
                    </div>
                @endif
            </div>
        @else
            <div class="flex flex-col items-center gap-3 py-16 text-slate-400">
                <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.25" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <p class="text-sm italic">{{ __('users.no_staff_record') }}</p>
                @if ($canManage)
                    <a href="{{ route('users.edit', $user) }}" class="text-xs font-semibold text-teal-700 hover:underline">{{ __('users.link_staff_record') }}</a>
                @endif
            </div>
        @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: EDUCATION
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'education')
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.education') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Educational qualifications and certificates</p>
                </div>
                @if ($canEdit)
                    <button type="button" wire:click="openEduModal()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        {{ __('users.add_education') }}
                    </button>
                @endif
            </div>

            @if ($user->educations->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3 text-left">{{ __('users.edu_level') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('users.edu_qualification') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('users.edu_institution') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('users.edu_year') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('common.status') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('users.edu_document') }}</th>
                                @if ($canEdit)
                                    <th class="px-5 py-3 text-right">{{ __('common.actions') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($user->educations as $edu)
                                <tr wire:key="edu-{{ $edu->id }}" class="hover:bg-slate-50/60">
                                    {{-- Level --}}
                                    <td class="px-5 py-3">
                                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                            {{ \App\Models\UserEducation::LEVEL_LABELS[$edu->education_level] ?? ucfirst($edu->education_level) }}
                                        </span>
                                    </td>
                                    {{-- Qualification --}}
                                    <td class="px-5 py-3">
                                        <div class="font-medium text-slate-800">{{ $edu->qualification_title }}</div>
                                        @if ($edu->field_of_study)
                                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $edu->field_of_study }}</div>
                                        @endif
                                    </td>
                                    {{-- Institution --}}
                                    <td class="px-5 py-3 text-slate-600">
                                        {{ $edu->institution_name }}
                                        @if ($edu->institution_country)
                                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $edu->institution_country }}</div>
                                        @endif
                                    </td>
                                    {{-- Year --}}
                                    <td class="px-5 py-3 text-slate-600">
                                        {{ $edu->graduation_year ?: '—' }}
                                    </td>
                                    {{-- Status --}}
                                    <td class="px-5 py-3">
                                        @php
                                            $vs = $edu->verification_status ?? 'pending';
                                            $vsClass = match ($vs) {
                                                'verified' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                                'rejected' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                                                default    => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $vsClass }}">
                                            {{ ucfirst(str_replace('_', ' ', $vs)) }}
                                        </span>
                                        @if ($edu->verifiedBy && $vs === 'verified')
                                            <div class="mt-0.5 text-[10px] text-slate-400">by {{ $edu->verifiedBy->name }}</div>
                                        @endif
                                    </td>
                                    {{-- Document --}}
                                    <td class="px-5 py-3">
                                        @if ($edu->file_path)
                                            <a href="{{ route('users.education.show', [$user, $edu]) }}"
                                               target="_blank"
                                               class="inline-flex items-center gap-1 text-teal-700 hover:text-teal-900 font-medium hover:underline">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                </svg>
                                                View
                                            </a>
                                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $edu->formattedSize() }}</div>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    {{-- Actions --}}
                                    @if ($canEdit)
                                        <td class="px-5 py-3 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" wire:click="openEduModal({{ $edu->id }})"
                                                        class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-600 hover:bg-slate-50 transition">
                                                    Edit
                                                </button>
                                                @if ($edu->verification_status === 'pending' && $canManage)
                                                    <button type="button" wire:click="verifyEducation({{ $edu->id }}, 'verified')"
                                                            class="rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-medium text-emerald-700 hover:bg-emerald-100 transition">
                                                        Verify
                                                    </button>
                                                    <button type="button" wire:click="verifyEducation({{ $edu->id }}, 'rejected')"
                                                            class="rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] font-medium text-rose-700 hover:bg-rose-100 transition">
                                                        Reject
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex flex-col items-center gap-3 py-14 text-slate-400">
                    <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.25" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
                    </svg>
                    <p class="text-sm italic">{{ __('users.no_education') }}</p>
                    @if ($canEdit)
                        <button type="button" wire:click="openEduModal()"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-teal-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            {{ __('users.add_education') }}
                        </button>
                    @endif
                </div>
            @endif
        </div>

        {{-- Education Add/Edit Modal --}}
        @if ($eduModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
                 wire:click.self="closeEduModal" role="dialog" aria-modal="true">
                <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl ring-1 ring-slate-200 max-h-[90vh] overflow-y-auto">
                    <div class="border-b border-slate-100 px-6 py-4 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">
                            {{ $eduEditId ? __('users.edit_education') : __('users.add_education') }}
                        </h3>
                        <button type="button" wire:click="closeEduModal" class="text-slate-400 hover:text-slate-700 transition">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    <div class="p-6 space-y-4">
                        @error('eduSave') <p class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 font-medium">{{ $message }}</p> @enderror

                        {{-- Level --}}
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.edu_level') }} <span class="text-rose-500">*</span>
                            </label>
                            <select wire:model="eduForm_level"
                                    class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                <option value="">— Select level —</option>
                                @foreach (\App\Models\UserEducation::LEVEL_LABELS as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                            @error('eduForm_level') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                        </div>

                        {{-- Qualification title --}}
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.edu_qualification_title') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" wire:model="eduForm_qualificationTitle"
                                   placeholder="e.g. Bachelor of Pharmacy"
                                   class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            @error('eduForm_qualificationTitle') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            {{-- Field of study --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('users.edu_field_of_study') }}</label>
                                <input type="text" wire:model="eduForm_fieldOfStudy"
                                       class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            </div>
                            {{-- Graduation year --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('users.edu_graduation_year') }}</label>
                                <input type="number" wire:model="eduForm_graduationYear"
                                       min="1950" max="{{ date('Y') }}" placeholder="{{ date('Y') }}"
                                       class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                @error('eduForm_graduationYear') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        {{-- Institution --}}
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.edu_institution_name') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" wire:model="eduForm_institutionName"
                                   class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            @error('eduForm_institutionName') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            {{-- Country --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('users.edu_institution_country') }}</label>
                                <input type="text" wire:model="eduForm_institutionCountry"
                                       class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            </div>
                            {{-- Certificate reference --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('users.edu_certificate_reference') }}</label>
                                <input type="text" wire:model="eduForm_certificateReference"
                                       class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            </div>
                        </div>

                        {{-- Certificate uploads (multiple allowed) --}}
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('users.edu_documents') }}</label>
                            <input type="file" wire:model="eduForm_files" multiple accept=".pdf,.png,.jpg,.jpeg"
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 transition">
                            <p class="mt-1 text-xs text-slate-400">{{ __('users.edu_document_help') }}</p>
                            @if (! empty($eduForm_files))
                                <ul class="mt-2 space-y-1 text-xs text-teal-700 font-medium">
                                    @foreach ($eduForm_files as $ef)
                                        <li>• {{ $ef->getClientOriginalName() }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @error('eduForm_files') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                            @error('eduForm_files.*') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                        </div>

                        {{-- Notes --}}
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">{{ __('users.notes') }}</label>
                            <textarea wire:model="eduForm_notes" rows="2"
                                      class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"></textarea>
                        </div>
                    </div>
                    <div class="border-t border-slate-100 px-6 py-4 flex items-center justify-end gap-3">
                        <button type="button" wire:click="closeEduModal"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            {{ __('common.cancel') }}
                        </button>
                        <button type="button" wire:click="saveEducation" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition disabled:opacity-60">
                            <svg wire:loading wire:target="saveEducation" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            {{ __('common.save') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: LICENCE
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'licence')
        @if (! $user->staff)
            <div class="flex flex-col items-center gap-3 rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm text-slate-400">
                <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.25" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-sm font-medium">{{ __('users.licence_requires_staff') }}</p>
                @if ($canManage)
                    <a href="{{ route('users.edit', $user) }}" class="text-xs font-semibold text-teal-700 hover:underline">{{ __('users.link_staff_record') }}</a>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.licence') }}</h2>
                    @if ($canManage)
                        <a href="{{ route('staff.show', $user->staff) }}#licences" class="btn btn-primary btn-sm inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            {{ __('users.add_licence') }}
                        </a>
                    @endif
                </div>

                @if ($user->staff->licences->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left">{{ __('users.licence_type') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('users.licence_number') }}</th>
                                    <th class="hidden px-5 py-3 text-left md:table-cell">{{ __('users.issuing_body') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('users.issued_at') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('users.expires_at') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('common.status') }}</th>
                                    <th class="hidden px-5 py-3 text-left lg:table-cell">{{ __('users.doc_document') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($user->staff->licences as $lic)
                                    @php
                                        $licIsExpired = $lic->expires_at && $lic->expires_at->isPast();
                                        $licIsSoon    = !$licIsExpired && $lic->expires_at && $lic->expires_at->diffInDays(now()) <= 30;
                                    @endphp
                                    <tr wire:key="lic-{{ $lic->id }}" class="hover:bg-slate-50/60">
                                        <td class="px-5 py-3 font-medium text-slate-700">{{ $lic->licence_type ?? '—' }}</td>
                                        <td class="px-5 py-3 font-mono text-slate-700">{{ $lic->licence_number ?? '—' }}</td>
                                        <td class="hidden px-5 py-3 text-slate-600 md:table-cell">{{ $lic->issuing_body ?? '—' }}</td>
                                        <td class="px-5 py-3 text-slate-500">{{ $lic->issued_at?->toDateString() ?? '—' }}</td>
                                        <td class="px-5 py-3">
                                            @if ($lic->expires_at)
                                                <span class="{{ $licIsExpired ? 'font-semibold text-rose-600' : ($licIsSoon ? 'font-semibold text-amber-600' : 'text-slate-500') }}">
                                                    {{ $lic->expires_at->toDateString() }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">{{ __('users.no_expiry') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">
                                            @if ($licIsExpired)
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-rose-600/20">{{ __('users.licence_expired') }}</span>
                                            @elseif ($licIsSoon)
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20">{{ __('users.licence_expiring_soon') }}</span>
                                            @else
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">{{ __('users.licence_valid') }}</span>
                                            @endif
                                        </td>
                                        <td class="hidden px-5 py-3 lg:table-cell">
                                            @if ($lic->file_path ?? null)
                                                <a href="{{ route('staff.licences.show', [$user->staff, $lic]) }}" class="text-teal-700 hover:underline font-medium">{{ __('common.view') }}</a>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="flex flex-col items-center gap-3 py-14 text-slate-400">
                        <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.25" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="text-sm italic">{{ __('users.no_licence') }}</p>
                    </div>
                @endif
            </div>
        @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: ACCOUNT
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'account')
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.account') }}</h2>
            </div>
            <dl class="divide-y divide-slate-100">
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.username') }}</dt>
                    <dd class="flex-1 font-mono text-sm font-semibold text-slate-900">{{ $user->username }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.email') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->email ?: '—' }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('common.status') }}</dt>
                    <dd class="flex-1">
                        @php
                            $acctSC2 = match ($user->status) {
                                'active'           => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                'locked'           => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                                'pending_approval' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                'suspended'        => 'bg-orange-50 text-orange-700 ring-1 ring-orange-600/20',
                                default            => 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20',
                            };
                        @endphp
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $acctSC2 }}">
                            {{ __('users.status.'.$user->status) }}
                        </span>
                    </dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.is_active') }}</dt>
                    <dd class="flex-1 text-sm">
                        @if ($user->is_active)
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20">{{ __('common.yes') }}</span>
                        @else
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-500">{{ __('common.no') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.two_factor') }}</dt>
                    <dd class="flex-1 text-sm">
                        @if ($user->two_factor_enabled)
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-teal-50 text-teal-700 ring-1 ring-teal-600/20">{{ __('common.enabled') }}</span>
                        @else
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-500">{{ __('common.disabled') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.must_change_password') }}</dt>
                    <dd class="flex-1 text-sm">
                        @if ($user->must_change_password)
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20">{{ __('common.yes') }}</span>
                        @else
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-500">{{ __('common.no') }}</span>
                        @endif
                    </dd>
                </div>
                @if ($user->expires_at)
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.expires_at') }}</dt>
                        <dd class="flex-1 text-sm {{ $user->expires_at->isPast() ? 'font-semibold text-rose-600' : 'text-slate-800' }}">
                            {{ $user->expires_at->format('d M Y') }}
                            @if ($user->expires_at->isPast())
                                <span class="ml-1 text-xs font-normal text-rose-500">({{ __('users.expired') }})</span>
                            @endif
                        </dd>
                    </div>
                @endif
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.created_at') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->created_at->format('d M Y H:i') }}</dd>
                </div>
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.updated_at') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->updated_at->format('d M Y H:i') }}</dd>
                </div>
                @if ($user->password_changed_at)
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.password_changed_at') }}</dt>
                        <dd class="flex-1 text-sm text-slate-800">{{ local_time($user->password_changed_at, 'Y-m-d H:i') }}</dd>
                    </div>
                @endif
                <div class="flex items-start gap-4 px-4 py-3">
                    <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.locale') }}</dt>
                    <dd class="flex-1 text-sm text-slate-800">{{ $user->locale ?? app()->getLocale() }}</dd>
                </div>
                @if ($user->notes)
                    <div class="flex items-start gap-4 px-4 py-3">
                        <dt class="w-36 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.account_notes') }}</dt>
                        <dd class="flex-1 text-xs text-slate-800 whitespace-pre-wrap">{{ $user->notes }}</dd>
                    </div>
                @endif
            </dl>
        </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: ROLES
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'roles')
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.roles') }}</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($user->roles as $role)
                    <div class="flex items-start gap-4 p-5" wire:key="role-{{ $role->id }}">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50">
                            <svg class="h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">{{ $role->name ?? $role->slug }}</p>
                            @if ($role->description ?? null)
                                <p class="mt-0.5 text-xs text-slate-500">{{ $role->description }}</p>
                            @endif
                            @if ($role->pivot->assigned_at ?? null)
                                <p class="mt-1 text-xs text-slate-400">
                                    {{ __('users.assigned') }}: {{ \Carbon\Carbon::parse($role->pivot->assigned_at)->format('d M Y') }}
                                </p>
                            @endif

                            {{-- Permissions for this role --}}
                            @if ($role->permissions && $role->permissions->isNotEmpty())
                                <div class="mt-3">
                                    <p class="mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ __('users.permissions') }}</p>
                                    @php
                                        $permsByModule = $role->permissions->groupBy(fn ($p) => explode('.', $p->name)[0] ?? 'general');
                                    @endphp
                                    @foreach ($permsByModule as $module => $perms)
                                        <div class="mb-2">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">{{ ucfirst($module) }}</p>
                                            <div class="flex flex-wrap gap-1">
                                                @foreach ($perms as $perm)
                                                    <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-mono font-medium bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                                                        {{ $perm->name }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center gap-3 py-14 text-slate-400">
                        <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.25" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <p class="text-sm italic">{{ __('users.no_roles_assigned') }}</p>
                    </div>
                @endforelse
            </div>
        </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: DOCUMENTS
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'documents')
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ __('users.tab.documents') }}</h2>
                <span class="text-xs text-slate-400">{{ $user->documents->count() }} {{ __('users.docs_count') }}</span>
            </div>

            @if ($user->documents->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3 text-left">{{ __('users.doc_type') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('users.doc_name') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('users.doc_status') }}</th>
                                <th class="hidden px-5 py-3 text-left md:table-cell">{{ __('users.issued_at') }}</th>
                                <th class="hidden px-5 py-3 text-left md:table-cell">{{ __('users.expires_at') }}</th>
                                <th class="hidden px-5 py-3 text-left lg:table-cell">{{ __('users.uploaded_by') }}</th>
                                <th class="px-5 py-3 text-right">{{ __('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($user->documents as $doc)
                                <tr wire:key="doc-{{ $doc->id }}" class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3 font-medium text-slate-700">{{ $doc->typeLabel() }}</td>
                                    <td class="max-w-[12rem] truncate px-5 py-3 text-slate-600" title="{{ $doc->file_name ?? '' }}">
                                        {{ $doc->file_name ?? '—' }}
                                    </td>
                                    <td class="px-5 py-3">
                                        @php
                                            $docSC = match ($doc->verification_status ?? 'pending') {
                                                'verified' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                                'rejected' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                                                default    => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $docSC }}">
                                            {{ ucfirst($doc->verification_status ?? 'pending') }}
                                        </span>
                                    </td>
                                    <td class="hidden px-5 py-3 text-slate-500 md:table-cell">{{ $doc->issued_at?->toDateString() ?? '—' }}</td>
                                    <td class="hidden px-5 py-3 md:table-cell">
                                        @if ($doc->expires_at)
                                            <span class="{{ $doc->isExpired() ? 'font-semibold text-rose-600' : ($doc->isExpiringSoon() ? 'font-semibold text-amber-600' : 'text-slate-500') }}">
                                                {{ $doc->expires_at->toDateString() }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="hidden px-5 py-3 text-slate-500 lg:table-cell">{{ $doc->uploadedBy?->username ?? '—' }}</td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($canManage)
                                            <a href="{{ route('users.documents.show', [$user, $doc]) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[10px] font-semibold text-slate-700 transition hover:bg-slate-50">
                                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                {{ __('common.view') }}
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex flex-col items-center gap-3 py-14 text-slate-400">
                    <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.25" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <p class="text-sm italic">{{ __('users.no_documents') }}</p>
                </div>
            @endif
        </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: SECURITY
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'security')
        <div class="grid gap-6 md:grid-cols-2">

            {{-- Account security stats --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.security_overview') }}</h2>
                </div>
                <dl class="divide-y divide-slate-100">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.failed_attempts') }}</dt>
                        <dd class="font-semibold {{ ($user->failed_login_attempts ?? 0) > 0 ? 'text-rose-600' : 'text-slate-700' }} text-sm">
                            {{ $user->failed_login_attempts ?? 0 }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.locked_at') }}</dt>
                        <dd class="text-sm text-slate-700">{{ $user->locked_at ? local_time($user->locked_at, 'Y-m-d H:i') : '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.password_changed_at') }}</dt>
                        <dd class="text-sm text-slate-700">{{ $user->password_changed_at ? local_time($user->password_changed_at, 'Y-m-d H:i') : '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.two_factor') }}</dt>
                        <dd class="text-sm">
                            @if ($user->two_factor_enabled)
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-teal-50 text-teal-700 ring-1 ring-teal-600/20">{{ __('common.enabled') }}</span>
                            @else
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold bg-slate-100 text-slate-500">{{ __('common.disabled') }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.password_history_count') }}</dt>
                        <dd class="text-sm font-semibold text-slate-700">{{ $user->passwordHistories->count() }}</dd>
                    </div>
                    @if ($user->suspended_at ?? null)
                        <div class="flex items-center justify-between gap-4 px-5 py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.suspended_at') }}</dt>
                            <dd class="text-sm font-semibold text-orange-600">{{ local_time($user->suspended_at, 'Y-m-d H:i') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 px-5 py-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('users.suspension_reason') }}</dt>
                            <dd class="max-w-[12rem] truncate text-right text-sm text-slate-700" title="{{ $user->suspension_reason ?? '' }}">
                                {{ $user->suspension_reason ?? '—' }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Identity verifications --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.identity_verifications') }}</h2>
                </div>
                @if ($user->identityVerifications->isNotEmpty())
                    <ul class="divide-y divide-slate-100">
                        @foreach ($user->identityVerifications->take(10) as $iv)
                            <li class="flex items-start justify-between gap-3 px-5 py-3" wire:key="iv-{{ $iv->id }}">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-700">{{ $iv->action ?? __('users.identity_check') }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $iv->created_at ? local_time($iv->created_at, 'Y-m-d H:i') : '—' }}</p>
                                    @if ($iv->note ?? null)
                                        <p class="mt-0.5 text-xs italic text-slate-500">{{ $iv->note }}</p>
                                    @endif
                                </div>
                                <span class="inline-flex shrink-0 items-center rounded-full px-1.5 py-0.5 text-[10px] font-semibold {{ ($iv->verified ?? true) ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ ($iv->verified ?? true) ? __('common.verified') : __('common.failed') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="px-5 py-10 text-center text-sm italic text-slate-400">{{ __('users.no_verifications') }}</div>
                @endif
            </div>
        </div>

        {{-- Status history --}}
        @if ($user->statusHistory->isNotEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.status_history') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50/75 font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3 text-left">{{ __('common.status') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('users.actor') }}</th>
                                <th class="hidden px-5 py-3 text-left md:table-cell">{{ __('common.reason') }}</th>
                                <th class="px-5 py-3 text-left">{{ __('common.date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($user->statusHistory as $sh)
                                <tr wire:key="sh-{{ $sh->id }}" class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3 font-mono text-slate-700">{{ $sh->status ?? '—' }}</td>
                                    <td class="px-5 py-3 font-mono text-teal-700">{{ $sh->actor?->username ?? __('users.system') }}</td>
                                    <td class="hidden max-w-[16rem] truncate px-5 py-3 text-slate-500 md:table-cell" title="{{ $sh->reason ?? '' }}">{{ $sh->reason ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $sh->created_at ? local_time($sh->created_at, 'Y-m-d H:i') : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         TAB: HISTORY
    ══════════════════════════════════════════════════════════════════════════ --}}
    @elseif ($activeTab === 'history')
        <div class="space-y-6">

            {{-- Login history --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.login_history') }}</h2>
                </div>
                @if ($loginHistory->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/75 font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left">{{ __('users.action') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('users.ip_address') }}</th>
                                    <th class="hidden px-5 py-3 text-left md:table-cell">{{ __('users.user_agent') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('common.date') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($loginHistory as $log)
                                    <tr wire:key="lh-{{ $log->id }}" class="hover:bg-slate-50/60">
                                        <td class="px-5 py-3 font-mono text-slate-700">{{ $log->action }}</td>
                                        <td class="px-5 py-3 font-mono text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                                        <td class="hidden max-w-[16rem] truncate px-5 py-3 text-slate-400 md:table-cell" title="{{ $log->user_agent ?? '' }}">
                                            {{ $log->user_agent ? \Illuminate\Support\Str::limit($log->user_agent, 60) : '—' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $log->created_at ? local_time($log->created_at, 'Y-m-d H:i') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-10 text-center text-sm italic text-slate-400">{{ __('users.no_login_history') }}</div>
                @endif
            </div>

            {{-- Audit log --}}
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ __('users.audit_log') }}</h2>
                </div>
                @if ($auditLogs->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/75 font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left">{{ __('users.action') }}</th>
                                    <th class="hidden px-5 py-3 text-left lg:table-cell">{{ __('users.old_values') }}</th>
                                    <th class="hidden px-5 py-3 text-left lg:table-cell">{{ __('users.new_values') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('users.actor') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('common.date') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($auditLogs as $log)
                                    <tr wire:key="al-{{ $log->id }}" class="hover:bg-slate-50/60">
                                        <td class="px-5 py-3 font-mono text-slate-700">{{ $log->action }}</td>
                                        <td class="hidden max-w-[14rem] px-5 py-3 text-slate-400 lg:table-cell">
                                            @if ($log->old_values)
                                                <span class="font-mono text-xs" title="{{ json_encode($log->old_values) }}">
                                                    {{ \Illuminate\Support\Str::limit(collect($log->old_values)->keys()->join(', '), 40) }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="hidden max-w-[14rem] px-5 py-3 text-slate-400 lg:table-cell">
                                            @if ($log->new_values)
                                                <span class="font-mono text-xs" title="{{ json_encode($log->new_values) }}">
                                                    {{ \Illuminate\Support\Str::limit(collect($log->new_values)->keys()->join(', '), 40) }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 font-mono text-teal-700">{{ $log->causer?->username ?? __('users.system') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $log->created_at ? local_time($log->created_at, 'Y-m-d H:i') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-5 py-10 text-center text-sm italic text-slate-400">{{ __('users.no_audit_logs') }}</div>
                @endif
            </div>

            {{-- Status history (also shown in history tab) --}}
            @if ($user->statusHistory->isNotEmpty())
                <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="text-sm font-bold text-slate-900">{{ __('users.status_history') }}</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/75 font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 text-left">{{ __('common.status') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('users.actor') }}</th>
                                    <th class="hidden px-5 py-3 text-left md:table-cell">{{ __('common.reason') }}</th>
                                    <th class="px-5 py-3 text-left">{{ __('common.date') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($user->statusHistory as $sh)
                                    <tr wire:key="sh2-{{ $sh->id }}" class="hover:bg-slate-50/60">
                                        <td class="px-5 py-3 font-mono text-slate-700">{{ $sh->status ?? '—' }}</td>
                                        <td class="px-5 py-3 font-mono text-teal-700">{{ $sh->actor?->username ?? __('users.system') }}</td>
                                        <td class="hidden max-w-[16rem] truncate px-5 py-3 text-slate-500 md:table-cell" title="{{ $sh->reason ?? '' }}">{{ $sh->reason ?? '—' }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-slate-500">{{ $sh->created_at ? local_time($sh->created_at, 'Y-m-d H:i') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

    @endif
{{-- end outer space-y-6 --}}
</div>
