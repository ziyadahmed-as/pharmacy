@php
    $fmtEtb = fn (?int $santim): string => $santim === null ? '—' : number_format($santim / 100, 2) . ' ETB';
    $catMeta = [
        'sales'      => ['badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'dot' => 'bg-indigo-500'],
        'inventory'  => ['badge' => 'bg-teal-50 text-teal-700 border-teal-200', 'dot' => 'bg-teal-500'],
        'finance'    => ['badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'dot' => 'bg-emerald-500'],
        'compliance' => ['badge' => 'bg-amber-50 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500'],
        'audit'      => ['badge' => 'bg-rose-50 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500'],
        'staff'      => ['badge' => 'bg-purple-50 text-purple-700 border-purple-200', 'dot' => 'bg-purple-500'],
    ];
    $catLabel = fn (string $cat): string => match ($cat) {
        'sales'      => __('reports.category_sales'),
        'inventory'  => __('reports.category_inventory'),
        'finance'    => __('reports.category_finance'),
        'compliance' => __('reports.category_compliance'),
        'audit'      => __('reports.category_audit'),
        'staff'      => __('reports.category_staff'),
        default      => ucfirst($cat),
    };
    // KPI card colour palette — keyed by the 'color' field set in the service
    $kpiColors = [
        'indigo'  => ['bg' => 'bg-indigo-50',  'text' => 'text-indigo-700',  'icon' => 'text-indigo-500',  'border' => 'border-indigo-100'],
        'teal'    => ['bg' => 'bg-teal-50',    'text' => 'text-teal-700',    'icon' => 'text-teal-500',    'border' => 'border-teal-100'],
        'blue'    => ['bg' => 'bg-blue-50',    'text' => 'text-blue-700',    'icon' => 'text-blue-500',    'border' => 'border-blue-100'],
        'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'icon' => 'text-emerald-500', 'border' => 'border-emerald-100'],
        'amber'   => ['bg' => 'bg-amber-50',   'text' => 'text-amber-700',   'icon' => 'text-amber-500',   'border' => 'border-amber-100'],
        'rose'    => ['bg' => 'bg-rose-50',    'text' => 'text-rose-700',    'icon' => 'text-rose-500',    'border' => 'border-rose-100'],
        'purple'  => ['bg' => 'bg-purple-50',  'text' => 'text-purple-700',  'icon' => 'text-purple-500',  'border' => 'border-purple-100'],
        'slate'   => ['bg' => 'bg-slate-50',   'text' => 'text-slate-700',   'icon' => 'text-slate-400',   'border' => 'border-slate-100'],
    ];
    // Inline SVG paths keyed by icon name used in the service stats arrays
    $kpiIcons = [
        'currency' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'chart'    => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'receipt'  => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        'package'  => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'stack'    => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'trending' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6',
        'expense'  => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'credit'   => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'warning'  => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'danger'   => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        'return'   => 'M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6',
        'clock'    => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'shift'    => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'alert'    => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
        'shield'   => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'rx'       => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'users'    => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
        'check'    => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'ban'      => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
        'log'      => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
        'backup'   => 'M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10',
    ];
@endphp

<div class="space-y-6">

    {{-- =====================================================================
         SYSTEM ADMINISTRATOR: Technical & Security Dashboard
         ZERO pharmacy business data — no sales, no stock, no patients
         ===================================================================== --}}
    @if ($isSystemAdmin)
        {{-- SA Page Header --}}
        <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100">
                        <svg class="h-4 w-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">System Administration</h1>
                    <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-0.5 text-xs font-semibold text-slate-600">Technical Dashboard</span>
                </div>
                <p class="mt-1.5 text-sm sm:text-base text-slate-500">User management, authentication events, audit logs, and system operations. No pharmacy business data is accessible from this view.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.backups') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/></svg>
                    Backup &amp; Restore
                </a>
                <a href="{{ route('users.index') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Manage Users
                </a>
            </div>
        </div>

        {{-- SA KPI Stats Grid --}}
        @if (! empty($adminDashboard['stats']))
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                @foreach ($adminDashboard['stats'] as $stat)
                    @php
                        $c = $kpiColors[$stat['color'] ?? 'slate'] ?? $kpiColors['slate'];
                        $iconPath = $kpiIcons[$stat['icon'] ?? 'log'] ?? $kpiIcons['log'];
                    @endphp
                    <div class="flex flex-col gap-2 rounded-xl border {{ $c['border'] }} {{ $c['bg'] }} p-4 shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $stat['label'] }}</span>
                            <svg class="h-4 w-4 {{ $c['icon'] }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/>
                            </svg>
                        </div>
                        <p class="text-xl font-bold {{ $c['text'] }} leading-none">{{ $stat['value'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- SA Recent System Activity --}}
        @if (! empty($adminDashboard['recent_events']) && $adminDashboard['recent_events']->isNotEmpty())
            <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-100 px-5 py-3.5">
                    <h2 class="text-base font-bold text-slate-800">Recent System Activity</h2>
                    <p class="text-sm text-slate-400">Latest 10 audit log entries across all users</p>
                </div>
                <div class="divide-y divide-slate-50">
                    @foreach ($adminDashboard['recent_events'] as $evt)
                        <div class="flex items-center justify-between gap-4 px-5 py-3 text-sm hover:bg-slate-50/60">
                            <span class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-0.5 font-mono text-xs text-slate-700">{{ $evt->action }}</span>
                            <span class="font-medium text-slate-700 truncate max-w-[160px]">{{ $evt->user_name ?? $evt->username ?? 'System' }}</span>
                            <span class="ml-auto shrink-0 text-slate-400">{{ $evt->created_at ? \Carbon\Carbon::parse($evt->created_at)->diffForHumans() : '' }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-slate-100 px-5 py-3">
                    <a href="{{ route('audit.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900 hover:underline">View full audit log &rarr;</a>
                </div>
            </div>
        @endif

    @else
    {{-- =====================================================================
         BUSINESS USERS: Owner / Manager / Staff
         ===================================================================== --}}

        {{-- Page Header --}}
        <div class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-xs lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900">{{ __('reports.title') }}</h1>
                    @if ($analytics)
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-0.5 text-sm font-medium text-gray-600">
                            {{ $analytics['period_from'] }} to {{ $analytics['period_to'] }}
                        </span>
                    @endif
                    @if ($isOwner)
                        <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-indigo-700">Executive View</span>
                    @elseif ($isManager)
                        <span class="inline-flex items-center rounded-full border border-teal-200 bg-teal-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-teal-700">Operations View</span>
                    @elseif ($isStaff)
                        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-amber-700">Staff View</span>
                    @endif
                </div>
                <p class="mt-1.5 text-sm sm:text-base text-gray-500">{{ __('reports.subtitle') }}</p>
                @if ($isStaff)
                    <p class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800 border border-amber-200">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ __('reports.staff_scope_notice') }}
                    </p>
                @endif
            </div>

            {{-- Report Search --}}
            <div class="w-full lg:w-80">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                    </svg>
                    <input type="text"
                           wire:model.live.debounce.250ms="search"
                           placeholder="{{ __('reports.search_placeholder') }}"
                           class="w-full rounded-lg border border-gray-300 bg-gray-50 py-2.5 pl-9 pr-8 text-sm sm:text-base text-gray-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                    @if ($search !== '')
                        <button type="button" wire:click="$set('search', '')" class="absolute right-2.5 top-3 text-gray-400 hover:text-gray-600" title="Clear search">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Category Navigation Pills — no numeric counts --}}
        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    wire:click="selectCategory('all')"
                    class="inline-flex items-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition {{ $selectedCategory === 'all' ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}">
                {{ __('reports.cat_all') }}
            </button>

            @foreach ($allCategories as $catKey => $reps)
                <button type="button"
                        wire:click="selectCategory('{{ $catKey }}')"
                        class="inline-flex items-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition {{ $selectedCategory === $catKey ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}">
                    {{ $catLabel($catKey) }}
                </button>
            @endforeach
        </div>

        {{-- =====================================================================
             ROLE-BASED KPI STAT STRIP
             Shown when viewing all reports, no search active.
             Owner: 18 executive KPIs. Manager: 17 operational KPIs. Staff: 9 personal KPIs.
             ===================================================================== --}}
        @if ($showAnalyticsCharts && $analytics && ! empty($analytics['role_dashboard']['stats']))
            @php
                $roleDash = $analytics['role_dashboard'];
                $roleLabel = match ($roleDash['role']) {
                    'owner'   => 'Business Overview',
                    'manager' => 'Operational Summary',
                    'staff'   => 'My Activity Summary',
                    default   => 'Summary',
                };
                $rolePeriodLabel = $analytics['period_from'] . ' – ' . $analytics['period_to'];
            @endphp
            <div class="rounded-xl border border-gray-200 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-3.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-base font-bold text-gray-800">{{ $roleLabel }}</h2>
                        <span class="rounded-full bg-gray-100 px-3 py-0.5 text-sm font-medium text-gray-600">{{ $rolePeriodLabel }}</span>
                    </div>
                    <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Live data</span>
                </div>
                <div class="grid grid-cols-2 gap-px bg-gray-100 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
                    @foreach ($roleDash['stats'] as $stat)
                        @php
                            $c = $kpiColors[$stat['color'] ?? 'slate'] ?? $kpiColors['slate'];
                            $iconPath = $kpiIcons[$stat['icon'] ?? 'chart'] ?? $kpiIcons['chart'];
                        @endphp
                        <div class="flex flex-col gap-2 bg-white p-4 sm:p-5 hover:bg-gray-50/60 transition">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 leading-snug">{{ $stat['label'] }}</span>
                                <svg class="h-4 w-4 shrink-0 mt-0.5 {{ $c['icon'] }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/>
                                </svg>
                            </div>
                            <p class="text-base sm:text-lg font-bold {{ $c['text'] }} leading-tight font-mono">{{ $stat['value'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- =====================================================================
             ANALYTICS FILTER BAR + DOMAIN TABS + CHARTS
             ===================================================================== --}}
        @if ($showAnalyticsCharts && $analytics)
            {{-- Analytics Filter Bar --}}
            <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-xs lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach (['today' => __('reports.today'), 'yesterday' => __('reports.yesterday'), 'week' => __('reports.this_week'), 'month' => __('reports.this_month'), 'year' => __('reports.this_year'), 'custom' => 'Custom'] as $pKey => $pLabel)
                        <button type="button"
                                wire:click="setPeriod('{{ $pKey }}')"
                                class="rounded-md px-3 py-1.5 text-sm font-medium transition {{ $period === $pKey ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                            {{ $pLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($period === 'custom')
                        <input type="date" wire:model.live="startDate" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                        <span class="text-sm text-gray-400">to</span>
                        <input type="date" wire:model.live="endDate" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                    @endif

                    <select wire:model.live="categoryId" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                        <option value="">{{ __('reports.all_categories') }}</option>
                        @foreach ($categoriesList as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="groupBy" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-700 focus:border-indigo-500 focus:outline-none">
                        <option value="day">{{ __('reports.group_day') }}</option>
                        <option value="week">{{ __('reports.group_week') }}</option>
                        <option value="month">{{ __('reports.group_month') }}</option>
                    </select>

                    @if ($period !== 'month' || $categoryId !== '' || $groupBy !== 'day')
                        <button type="button" wire:click="resetDashboardFilters" class="rounded-md border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-600 hover:bg-gray-50">
                            Reset
                        </button>
                    @endif
                </div>
            </div>

            {{-- Interactive Analytics Domain Tabs --}}
            <div class="rounded-xl border border-gray-200 bg-white shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-5 py-3.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" wire:click="setAnalyticsTab('sales')"
                                class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $analyticsTab === 'sales' ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            Sales &amp; Revenue
                        </button>
                        <button type="button" wire:click="setAnalyticsTab('inventory')"
                                class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $analyticsTab === 'inventory' ? 'bg-teal-50 text-teal-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            Inventory &amp; Stock
                        </button>
                        @if (! $isStaff)
                            <button type="button" wire:click="setAnalyticsTab('finance')"
                                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $analyticsTab === 'finance' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-gray-100' }}">
                                Finance &amp; Cash
                            </button>
                        @endif
                        <button type="button" wire:click="setAnalyticsTab('compliance')"
                                class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $analyticsTab === 'compliance' ? 'bg-amber-50 text-amber-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            Compliance &amp; Regulatory
                        </button>
                        @if (! $isStaff)
                            <button type="button" wire:click="setAnalyticsTab('staff')"
                                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $analyticsTab === 'staff' ? 'bg-purple-50 text-purple-700' : 'text-gray-600 hover:bg-gray-100' }}">
                                Staff &amp; Performance
                            </button>
                            <button type="button" wire:click="setAnalyticsTab('purchasing')"
                                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $analyticsTab === 'purchasing' ? 'bg-orange-50 text-orange-700' : 'text-gray-600 hover:bg-gray-100' }}">
                                Purchasing
                            </button>
                            <button type="button" wire:click="setAnalyticsTab('audit')"
                                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ $analyticsTab === 'audit' ? 'bg-rose-50 text-rose-700' : 'text-gray-600 hover:bg-gray-100' }}">
                                Audit &amp; Governance
                            </button>
                        @endif
                    </div>
                    <span class="text-sm text-gray-400">Live database graphs</span>
                </div>

                <div class="p-5">
                    {{-- TAB 1: SALES & REVENUE ANALYTICS --}}
                    @if ($analyticsTab === 'sales')
                        @php
                            $sData = $analytics['sales'];
                            $trendLabels = array_map(fn ($r) => $r['label'], $sData['trend'] ?? []);
                            $trendSeries = [
                                ['name' => 'Gross Sales (ETB)', 'color' => '#4F46E5', 'data' => array_map(fn ($r) => round($r['gross'] / 100, 2), $sData['trend'] ?? [])],
                                ['name' => 'Net Sales (ETB)',   'color' => '#10B981', 'data' => array_map(fn ($r) => round($r['net'] / 100, 2),   $sData['trend'] ?? [])],
                                ['name' => 'Returns (ETB)',     'color' => '#EF4444', 'data' => array_map(fn ($r) => round($r['refunds'] / 100, 2), $sData['trend'] ?? [])],
                            ];
                            $catDoughnut = array_map(fn ($c) => [
                                'label'   => $c['label'],
                                'value'   => round($c['revenue'] / 100, 2),
                                'display' => $fmtEtb($c['revenue']),
                                'pct'     => $c['pct'],
                                'color'   => $c['color'],
                            ], $sData['by_category'] ?? []);
                            $topProdItems = array_map(fn ($p) => [
                                'label'   => $p['label'],
                                'value'   => $topMeasure === 'quantity' ? $p['qty'] : round($p['revenue'] / 100, 2),
                                'display' => $topMeasure === 'quantity' ? (number_format($p['qty']).' units') : $fmtEtb($p['revenue']),
                                'sub'     => $topMeasure === 'quantity' ? $fmtEtb($p['revenue']) : (number_format($p['qty']).' units'),
                                'color'   => '#4F46E5',
                            ], $sData['top_products'] ?? []);
                            $payLabels = array_map(fn ($pm) => $pm['label'], $sData['payment_methods'] ?? []);
                            $paySeries = [[
                                'name'  => 'Collected (ETB)',
                                'color' => '#0D9488',
                                'data'  => array_map(fn ($pm) => round($pm['amount'] / 100, 2), $sData['payment_methods'] ?? []),
                            ]];
                        @endphp
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-8">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Sales Revenue Trend</h3>
                                        <p class="text-sm text-gray-500">Gross sales, returns, and net sales grouped {{ $groupBy }}</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'sales_revenue_analysis']) }}" class="text-sm font-medium text-indigo-600 hover:underline">Open report &rarr;</a>
                                </div>
                                <x-charts.line :labels="$trendLabels" :series="$trendSeries" value-suffix=" ETB" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-4">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Sales by Category</h3>
                                        <p class="text-sm text-gray-500">Revenue share</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'product_category_sales', 'subReport' => 'sales_by_category']) }}" class="text-sm font-medium text-indigo-600 hover:underline">Report &rarr;</a>
                                </div>
                                <x-charts.doughnut :items="$catDoughnut" center-label="Net / Gross" :center-value="$fmtEtb($sData['gross_sales'])" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-6">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Top-Selling Products</h3>
                                        <p class="text-sm text-gray-500">Ranked by {{ $topMeasure === 'quantity' ? 'units sold' : 'sales revenue' }}</p>
                                    </div>
                                    <div class="inline-flex rounded-md border border-gray-200 bg-gray-50 p-0.5 text-xs sm:text-sm font-medium">
                                        <button type="button" wire:click="$set('topMeasure', 'revenue')"
                                                class="rounded px-2.5 py-1 {{ $topMeasure === 'revenue' ? 'bg-white text-indigo-700 shadow-xs' : 'text-gray-600' }}">Revenue</button>
                                        <button type="button" wire:click="$set('topMeasure', 'quantity')"
                                                class="rounded px-2.5 py-1 {{ $topMeasure === 'quantity' ? 'bg-white text-indigo-700 shadow-xs' : 'text-gray-600' }}">Quantity</button>
                                    </div>
                                </div>
                                <x-charts.horizontal-bar :items="$topProdItems" default-color="#4F46E5" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-6">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Payment Method Breakdown</h3>
                                        <p class="text-sm text-gray-500">Tender amounts &amp; transaction counts</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'sales_revenue_analysis', 'subReport' => 'sales_by_payment_method']) }}" class="text-sm font-medium text-indigo-600 hover:underline">Report &rarr;</a>
                                </div>
                                <x-charts.bar :labels="$payLabels" :series="$paySeries" value-suffix=" ETB" />
                            </div>

                            {{-- Sales period summary table --}}
                            @if (!empty($sData['trend']))
                            <div class="overflow-x-auto rounded-lg border border-gray-200 lg:col-span-12">
                                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                                    <h3 class="text-sm font-semibold text-gray-800">Period Sales Summary by {{ ucfirst($groupBy) }}</h3>
                                    <a href="{{ route('reports.run', ['type' => 'sales_revenue_analysis']) }}" class="text-xs font-medium text-indigo-600 hover:underline">Full Detailed Report &rarr;</a>
                                </div>
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-3.5 py-3 text-left">Period</th>
                                            <th class="px-3.5 py-3 text-right">Transactions</th>
                                            <th class="px-3.5 py-3 text-right">Gross Sales</th>
                                            <th class="px-3.5 py-3 text-right">Returns</th>
                                            <th class="px-3.5 py-3 text-right">Net Sales</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @foreach ($sData['trend'] as $bucket)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3.5 py-2.5 font-medium text-gray-800">{{ $bucket['label'] }}</td>
                                                <td class="px-3.5 py-2.5 text-right font-mono text-gray-600">{{ number_format($bucket['tx_count'] ?? 0) }}</td>
                                                <td class="px-3.5 py-2.5 text-right font-mono text-gray-900">{{ number_format(($bucket['gross'] ?? 0) / 100, 2) }} ETB</td>
                                                <td class="px-3.5 py-2.5 text-right font-mono text-rose-600">{{ number_format(($bucket['refunds'] ?? 0) / 100, 2) }} ETB</td>
                                                <td class="px-3.5 py-2.5 text-right font-mono font-semibold text-indigo-700">{{ number_format(($bucket['net'] ?? 0) / 100, 2) }} ETB</td>
                                            </tr>
                                        @endforeach
                                        @php
                                            $totalGross = array_sum(array_column($sData['trend'], 'gross'));
                                            $totalRef   = array_sum(array_column($sData['trend'], 'refunds'));
                                            $totalNet   = max(0, $totalGross - $totalRef);
                                            $totalTx    = array_sum(array_column($sData['trend'], 'tx_count'));
                                        @endphp
                                        <tr class="border-t-2 border-gray-300 bg-indigo-50/40 font-semibold">
                                            <td class="px-3.5 py-2.5 text-indigo-800">Total</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono text-indigo-800">{{ number_format($totalTx) }}</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono text-indigo-800">{{ number_format($totalGross / 100, 2) }} ETB</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono text-rose-700">{{ number_format($totalRef / 100, 2) }} ETB</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono text-indigo-900">{{ number_format($totalNet / 100, 2) }} ETB</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            @endif
                        </div>

                    {{-- TAB 2: INVENTORY & STOCK ANALYTICS --}}
                    @elseif ($analyticsTab === 'inventory')
                        @php
                            $inv = $analytics['inventory'];
                            $sc  = $inv['status_counts'] ?? [];
                            $statusItems = [
                                ['label' => 'In Stock',        'value' => (int) ($sc['in_stock'] ?? 0),     'display' => ($sc['in_stock'] ?? 0).' SKUs',    'color' => '#10B981'],
                                ['label' => 'Low Stock',       'value' => (int) ($sc['low_stock'] ?? 0),    'display' => ($sc['low_stock'] ?? 0).' SKUs',   'color' => '#F59E0B'],
                                ['label' => 'Out of Stock',    'value' => (int) ($sc['out_of_stock'] ?? 0), 'display' => ($sc['out_of_stock'] ?? 0).' SKUs','color' => '#64748B'],
                                ['label' => 'Near Expiry',     'value' => (int) ($sc['near_expiry'] ?? 0),  'display' => ($sc['near_expiry'] ?? 0).' SKUs', 'color' => '#F97316'],
                                ['label' => 'Expired Batches', 'value' => (int) ($sc['expired'] ?? 0),      'display' => ($sc['expired'] ?? 0).' SKUs',     'color' => '#EF4444'],
                            ];
                            $eb = $inv['expiry_buckets'] ?? [];
                            $expLabels = ['Expired', '0-30 Days', '31-60 Days', '61-90 Days', '90+ Days'];
                            $expSeries = [[
                                'name'  => 'Units',
                                'color' => '#F59E0B',
                                'data'  => [(int)($eb['expired']??0),(int)($eb['d30']??0),(int)($eb['d60']??0),(int)($eb['d90']??0),(int)($eb['gt90']??0)],
                            ]];
                            $mv = $inv['movements'] ?? [];
                            $mvItems = [
                                ['label' => 'Purchases Received', 'value' => (int)($mv['purchase'] ?? 0),   'display' => number_format((int)($mv['purchase'] ?? 0)).' units',   'color' => '#0D9488'],
                                ['label' => 'Sales Issued',       'value' => (int)($mv['sale'] ?? 0),       'display' => number_format((int)($mv['sale'] ?? 0)).' units',       'color' => '#4F46E5'],
                                ['label' => 'Customer Returns',   'value' => (int)($mv['return'] ?? 0),     'display' => number_format((int)($mv['return'] ?? 0)).' units',     'color' => '#3B82F6'],
                                ['label' => 'Adjustments',        'value' => (int)($mv['adjustment'] ?? 0), 'display' => number_format((int)($mv['adjustment'] ?? 0)).' units', 'color' => '#F59E0B'],
                                ['label' => 'Disposals',          'value' => (int)($mv['disposal'] ?? 0),   'display' => number_format((int)($mv['disposal'] ?? 0)).' units',   'color' => '#EF4444'],
                            ];
                        @endphp
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-5">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Stock Health Distribution</h3>
                                        <p class="text-sm text-gray-500">Product counts across inventory states</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'inventory_stock_valuation']) }}" class="text-sm font-medium text-teal-700 hover:underline">Stock report &rarr;</a>
                                </div>
                                <x-charts.doughnut :items="$statusItems" center-label="Active SKUs" :center-value="number_format($inv['total_products'])" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-7">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Expiry Exposure Timeline</h3>
                                        <p class="text-sm text-gray-500">Batch units segmented by days remaining to expiry</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'stock_alerts_expiry', 'subReport' => 'inventory_near_expiry']) }}" class="text-sm font-medium text-teal-700 hover:underline">Near expiry &rarr;</a>
                                </div>
                                <x-charts.bar :labels="$expLabels" :series="$expSeries" value-suffix=" units" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-5">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Stock Movements (Last 30 Days)</h3>
                                        <p class="text-sm text-gray-500">Ledger volume by movement type</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'stock_movements_adjustments']) }}" class="text-sm font-medium text-teal-700 hover:underline">Ledger &rarr;</a>
                                </div>
                                <x-charts.horizontal-bar :items="$mvItems" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-7">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Fast-Moving vs Slow-Moving Inventory</h3>
                                        <p class="text-sm text-gray-500">Velocity in the selected period</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'stock_movements_adjustments', 'subReport' => 'product_movement']) }}" class="text-sm font-medium text-teal-700 hover:underline">Full analysis &rarr;</a>
                                </div>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-700">Fast Movers</div>
                                        <div class="space-y-2">
                                            @forelse ($inv['fast_movers'] ?? [] as $fm)
                                                <div class="flex items-center justify-between rounded-md bg-emerald-50/60 px-3 py-2 text-sm">
                                                    <span class="truncate font-medium text-gray-800">{{ $fm['label'] }}</span>
                                                    <span class="shrink-0 font-mono font-semibold text-emerald-700">{{ $fm['qty_sold'] }} sold ({{ $fm['stock'] }} left)</span>
                                                </div>
                                            @empty
                                                <p class="text-sm text-gray-400">No fast movers recorded in this period.</p>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div>
                                        <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-amber-700">Slow Movers</div>
                                        <div class="space-y-2">
                                            @forelse ($inv['slow_movers'] ?? [] as $sm)
                                                <div class="flex items-center justify-between rounded-md bg-amber-50/60 px-3 py-2 text-sm">
                                                    <span class="truncate font-medium text-gray-800">{{ $sm['label'] }}</span>
                                                    <span class="shrink-0 font-mono font-semibold text-amber-800">{{ $sm['qty_sold'] }} sold ({{ $sm['stock'] }} left)</span>
                                                </div>
                                            @empty
                                                <p class="text-sm text-gray-400">No inventory items available.</p>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Inventory Status Breakdown Table --}}
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <div class="border-b border-gray-100 px-4 py-3">
                                <h3 class="text-sm font-semibold text-gray-800">Stock Status Breakdown</h3>
                            </div>
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    <tr>
                                        <th class="px-3.5 py-3 text-left">Metric</th>
                                        <th class="px-3.5 py-3 text-right">Count</th>
                                        <th class="px-3.5 py-3 text-left">What This Means</th>
                                        <th class="px-3.5 py-3 text-right">View Report</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @php
                                        $invTable = [
                                            ['label' => 'Active Products',         'value' => number_format($inv['total_products']),                       'desc' => 'Total active SKUs in the catalogue',                       'report' => 'inventory_stock_valuation',    'sub' => 'inventory_current_stock'],
                                            ['label' => 'Total Sellable Units',    'value' => number_format($inv['total_sellable_units']),                 'desc' => 'Sum of all sellable batch quantities',                      'report' => 'inventory_stock_valuation',    'sub' => ''],
                                            ['label' => 'Near-Expiry Products',    'value' => number_format($inv['near_expiry_products']),                 'desc' => 'SKUs with batches expiring within 90 days',                 'report' => 'stock_alerts_expiry',          'sub' => 'inventory_near_expiry'],
                                            ['label' => 'Expired Units',           'value' => number_format($inv['expired_units']),                       'desc' => 'Total units across all expired batches',                    'report' => 'stock_alerts_expiry',          'sub' => 'inventory_expired'],
                                            ['label' => 'Low Stock SKUs',          'value' => number_format($inv['status_counts']['low_stock'] ?? 0),     'desc' => 'Products at or below their reorder level',                  'report' => 'stock_alerts_expiry',          'sub' => 'inventory_low_stock'],
                                            ['label' => 'Out of Stock SKUs',       'value' => number_format($inv['status_counts']['out_of_stock'] ?? 0),  'desc' => 'Products with zero sellable units',                         'report' => 'stock_alerts_expiry',          'sub' => ''],
                                            ['label' => 'Inventory Selling Value', 'value' => $fmtEtb($inv['selling_value']),                             'desc' => 'Retail value of sellable stock at current prices',          'report' => 'inventory_stock_valuation',    'sub' => 'stock_valuation'],
                                        ];
                                        if ($analytics['can_view_cost'] && $inv['purchase_value'] !== null) {
                                            $invTable[] = ['label' => 'Inventory Purchase Value', 'value' => $fmtEtb($inv['purchase_value']), 'desc' => 'Total cost of sellable stock at purchase price', 'report' => 'inventory_stock_valuation', 'sub' => 'stock_valuation'];
                                        }
                                    @endphp
                                    @foreach ($invTable as $row)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3.5 py-2.5 font-medium text-gray-800">{{ $row['label'] }}</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono font-semibold text-gray-900">{{ $row['value'] }}</td>
                                            <td class="px-3.5 py-2.5 text-gray-500 text-xs">{{ $row['desc'] }}</td>
                                            <td class="px-3.5 py-2.5 text-right">
                                                <a href="{{ route('reports.run', array_filter(['type' => $row['report'], 'subReport' => $row['sub']])) }}"
                                                   class="text-xs font-semibold text-teal-700 hover:underline">Report &rarr;</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    {{-- TAB 3: FINANCE & CASH ANALYTICS --}}
                    @elseif ($analyticsTab === 'finance' && ! $isStaff)
                        @php
                            $fin = $analytics['finance'];
                            $finLabels = ['Net Sales', 'Refunds', 'Expenses', 'Operating Surplus'];
                            $finValues = [
                                round(($fin['net_sales'] ?? 0) / 100, 2),
                                round(($fin['refunds'] ?? 0) / 100, 2),
                                round(($fin['expenses_total'] ?? 0) / 100, 2),
                                max(0, round(($fin['operating_surplus'] ?? 0) / 100, 2)),
                            ];
                            if ($analytics['can_view_cost']) {
                                $finLabels[] = 'COGS';
                                $finValues[] = round(($fin['cogs'] ?? 0) / 100, 2);
                                $finLabels[] = 'Gross Profit';
                                $finValues[] = max(0, round(($fin['gross_profit'] ?? 0) / 100, 2));
                            }
                            $finSeries = [['name' => 'Amount (ETB)', 'color' => '#10B981', 'data' => $finValues]];
                            $expItems = array_map(fn ($e) => [
                                'label'   => $e['label'],
                                'value'   => round($e['amount'] / 100, 2),
                                'display' => $fmtEtb($e['amount']),
                                'color'   => '#F59E0B',
                            ], $fin['expenses_by_category'] ?? []);
                            $cashItems = [
                                ['label' => 'Cash Tender',          'value' => round(($fin['cash_total'] ?? 0) / 100, 2),         'display' => $fmtEtb($fin['cash_total'] ?? 0),         'color' => '#10B981'],
                                ['label' => 'Digital / Card / Bank','value' => round(($fin['other_payments_total'] ?? 0) / 100, 2),'display' => $fmtEtb($fin['other_payments_total'] ?? 0),'color' => '#6366F1'],
                            ];
                        @endphp
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-7">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Revenue, Expenses &amp; Operating Position</h3>
                                        <p class="text-sm text-gray-500">Outstanding Credit Receivables: <strong>{{ $fmtEtb($fin['credit_outstanding'] ?? 0) }}</strong></p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'expenses_profit_credit']) }}" class="text-sm font-medium text-emerald-700 hover:underline">Expenses report &rarr;</a>
                                </div>
                                <x-charts.bar :labels="$finLabels" :series="$finSeries" value-suffix=" ETB" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-5">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Cash vs Non-Cash Collection</h3>
                                        <p class="text-sm text-gray-500">Shift settlement split</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'cash_payments_reconciliation']) }}" class="text-sm font-medium text-emerald-700 hover:underline">Shift summary &rarr;</a>
                                </div>
                                <x-charts.doughnut :items="$cashItems" center-label="Total" :center-value="$fmtEtb(($fin['cash_total'] ?? 0) + ($fin['other_payments_total'] ?? 0))" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-12">
                                <div class="mb-3 flex items-center justify-between">
                                    <h3 class="text-base font-semibold text-gray-900">Expenses Breakdown by Category</h3>
                                    <a href="{{ route('reports.run', ['type' => 'expenses_profit_credit', 'subReport' => 'credit_ageing']) }}" class="text-sm font-medium text-emerald-700 hover:underline">View Credit Ageing &rarr;</a>
                                </div>
                                <x-charts.horizontal-bar :items="$expItems" empty-text="No posted expenses recorded in this period." />
                            </div>

                            {{-- Finance summary table --}}
                            <div class="overflow-x-auto rounded-lg border border-gray-200 lg:col-span-12">
                                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                                    <h3 class="text-sm font-semibold text-gray-800">Financial Position Summary</h3>
                                    <a href="{{ route('reports.run', ['type' => 'cash_payments_reconciliation']) }}" class="text-xs font-medium text-emerald-700 hover:underline">Cash &amp; Shift Report &rarr;</a>
                                </div>
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-3.5 py-3 text-left">Financial Item</th>
                                            <th class="px-3.5 py-3 text-right">Amount (ETB)</th>
                                            <th class="px-3.5 py-3 text-left">Notes</th>
                                            <th class="px-3.5 py-3 text-right">Report</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @php
                                            $finSummaryRows = [
                                                ['label' => 'Gross Sales',         'amt' => $fin['net_sales'] + ($fin['refunds'] ?? 0),   'note' => 'Before refunds',                           'report' => 'sales_revenue_analysis', 'sub' => 'sales_summary',  'color' => 'text-indigo-700'],
                                                ['label' => 'Refunds & Returns',   'amt' => ($fin['refunds'] ?? 0),                       'note' => 'Customer returns and refunds',              'report' => 'returns_refunds_voids',  'sub' => '',               'color' => 'text-rose-600'],
                                                ['label' => 'Net Sales',           'amt' => ($fin['net_sales'] ?? 0),                     'note' => 'After refunds',                            'report' => 'sales_revenue_analysis', 'sub' => 'sales_summary',  'color' => 'text-teal-700 font-semibold'],
                                                ['label' => 'Operating Expenses',  'amt' => ($fin['expenses_total'] ?? 0),                'note' => 'Posted operating costs',                   'report' => 'expenses_profit_credit', 'sub' => '',               'color' => 'text-amber-700'],
                                                ['label' => 'Operating Surplus',   'amt' => ($fin['operating_surplus'] ?? 0),             'note' => 'Net Sales minus Operating Expenses',       'report' => 'expenses_profit_credit', 'sub' => '',               'color' => ($fin['operating_surplus'] ?? 0) >= 0 ? 'text-emerald-700 font-semibold' : 'text-rose-700 font-semibold'],
                                                ['label' => 'Cash Collected',      'amt' => ($fin['cash_total'] ?? 0),                    'note' => 'Cash tender from sales',                   'report' => 'cash_payments_reconciliation', 'sub' => '',       'color' => 'text-gray-700'],
                                                ['label' => 'Digital / Non-cash',  'amt' => ($fin['other_payments_total'] ?? 0),          'note' => 'Mobile money, card, bank, credit',         'report' => 'cash_payments_reconciliation', 'sub' => '',       'color' => 'text-gray-700'],
                                                ['label' => 'Outstanding Credit',  'amt' => ($fin['credit_outstanding'] ?? 0),            'note' => 'Total unpaid customer credit balances',    'report' => 'expenses_profit_credit', 'sub' => 'credit_ageing', 'color' => 'text-amber-700'],
                                            ];
                                            if ($analytics['can_view_cost']) {
                                                $finSummaryRows[] = ['label' => 'Cost of Goods Sold', 'amt' => ($fin['cogs'] ?? 0), 'note' => 'Purchase cost of items sold', 'report' => 'sales_revenue_analysis', 'sub' => 'sales_summary', 'color' => 'text-orange-700'];
                                                $finSummaryRows[] = ['label' => 'Gross Profit',       'amt' => ($fin['gross_profit'] ?? 0), 'note' => 'Net Sales minus COGS', 'report' => 'sales_revenue_analysis', 'sub' => 'sales_summary', 'color' => ($fin['gross_profit'] ?? 0) >= 0 ? 'text-emerald-800 font-bold' : 'text-rose-800 font-bold'];
                                            }
                                        @endphp
                                        @foreach ($finSummaryRows as $fRow)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3.5 py-2.5 font-medium text-gray-800">{{ $fRow['label'] }}</td>
                                                <td class="px-3.5 py-2.5 text-right font-mono {{ $fRow['color'] }}">{{ $fmtEtb($fRow['amt']) }}</td>
                                                <td class="px-3.5 py-2.5 text-xs text-gray-500">{{ $fRow['note'] }}</td>
                                                <td class="px-3.5 py-2.5 text-right">
                                                    <a href="{{ route('reports.run', array_filter(['type' => $fRow['report'], 'subReport' => $fRow['sub']])) }}"
                                                       class="text-xs font-semibold text-emerald-700 hover:underline">Report &rarr;</a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    {{-- TAB 4: COMPLIANCE & REGULATORY ANALYTICS --}}
                    @elseif ($analyticsTab === 'compliance')
                        @php
                            $comp = $analytics['compliance'];
                            $rx   = $comp['rx_status'] ?? [];
                            $rxItems = [
                                ['label' => 'Verified',              'value' => (int)($rx['verified'] ?? 0), 'display' => (int)($rx['verified'] ?? 0).' Rx', 'color' => '#3B82F6'],
                                ['label' => 'Partially Dispensed',   'value' => (int)($rx['partial'] ?? 0),  'display' => (int)($rx['partial'] ?? 0).' Rx',  'color' => '#F59E0B'],
                                ['label' => 'Fully Dispensed',       'value' => (int)($rx['full'] ?? 0),     'display' => (int)($rx['full'] ?? 0).' Rx',     'color' => '#10B981'],
                                ['label' => 'Pending Verification',  'value' => (int)($rx['pending'] ?? 0),  'display' => (int)($rx['pending'] ?? 0).' Rx',  'color' => '#6B7280'],
                            ];
                            $cdrLabels = ['Receipts', 'Sales / Dispenses'];
                            $cdrSeries = [[
                                'name'  => 'CDR Entries',
                                'color' => '#D97706',
                                'data'  => [(int)($comp['cdr_receipts'] ?? 0), (int)($comp['cdr_sales'] ?? 0)],
                            ]];
                            $safetyLabels = ['Recalled Batches', 'Open Quarantine (units)', 'Approved Disposals (units)'];
                            $safetySeries = [[
                                'name'  => 'Count / Units',
                                'color' => '#EF4444',
                                'data'  => [(int)($comp['recalled_batches'] ?? 0), (int)($comp['open_quarantine_qty'] ?? 0), (int)($comp['disposals_qty'] ?? 0)],
                            ]];
                        @endphp
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-6">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Prescription Dispensing Status</h3>
                                        <p class="text-sm text-gray-500">Rx units sold in period: <strong>{{ number_format($comp['rx_units_sold'] ?? 0) }}</strong></p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'prescription_dispensing']) }}" class="text-sm font-medium text-amber-700 hover:underline">Rx Log &rarr;</a>
                                </div>
                                <x-charts.doughnut :items="$rxItems" center-label="Total Rx" :center-value="number_format(array_sum($rx))" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-6">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Controlled Drug Register Activity</h3>
                                        <p class="text-sm text-gray-500">Total statutory entries: <strong>{{ number_format($comp['cdr_total'] ?? 0) }}</strong></p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'controlled_drugs_recalls']) }}" class="text-sm font-medium text-amber-700 hover:underline">Register &rarr;</a>
                                </div>
                                <x-charts.bar :labels="$cdrLabels" :series="$cdrSeries" />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-12">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Recalls, Quarantine &amp; Disposals</h3>
                                        <p class="text-sm text-gray-500">Compliance stock holds and approved disposal volume</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'stocktake_disposals', 'subReport' => 'compliance_disposals']) }}" class="text-sm font-medium text-amber-700 hover:underline">Disposal Loss Report &rarr;</a>
                                </div>
                                <x-charts.bar :labels="$safetyLabels" :series="$safetySeries" />
                            </div>
                        </div>

                    {{-- TAB 5: STAFF & PERFORMANCE ANALYTICS --}}
                    @elseif ($analyticsTab === 'staff' && ! $isStaff)
                        @php
                            $staffRows = $analytics['staff'] ?? [];
                            $staffBars = array_map(fn ($sr) => [
                                'label'   => $sr['name'],
                                'value'   => round($sr['net_sales'] / 100, 2),
                                'display' => $fmtEtb($sr['net_sales']),
                                'sub'     => $sr['worked_label'].' · '.$sr['sales_count'].' sales',
                                'color'   => '#7C3AED',
                            ], $staffRows);
                        @endphp
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-5">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Net Sales by Staff Member</h3>
                                        <p class="text-sm text-gray-500">Top revenue contributors</p>
                                    </div>
                                    <a href="{{ route('reports.run', ['type' => 'staff_performance_productivity']) }}" class="text-sm font-medium text-purple-700 hover:underline">Full Staff Report &rarr;</a>
                                </div>
                                <x-charts.horizontal-bar :items="$staffBars" default-color="#7C3AED" />
                            </div>
                            <div class="overflow-x-auto rounded-lg border border-gray-200 lg:col-span-7">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-3.5 py-3">Staff Member</th>
                                            <th class="px-3.5 py-3">Working Time</th>
                                            <th class="px-3.5 py-3 text-right">Sales</th>
                                            <th class="px-3.5 py-3 text-right">Units</th>
                                            <th class="px-3.5 py-3 text-right">Rx Dispensed</th>
                                            <th class="px-3.5 py-3 text-right">Net Sales</th>
                                            @if ($analytics['can_view_cost'])
                                                <th class="px-3.5 py-3 text-right">Gross Profit</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @forelse ($staffRows as $sr)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3.5 py-3 font-medium text-gray-900">{{ $sr['name'] }}</td>
                                                <td class="px-3.5 py-3 font-mono text-gray-600">{{ $sr['worked_label'] }}</td>
                                                <td class="px-3.5 py-3 text-right font-mono">{{ number_format($sr['sales_count']) }}</td>
                                                <td class="px-3.5 py-3 text-right font-mono">{{ number_format($sr['units_sold']) }}</td>
                                                <td class="px-3.5 py-3 text-right font-mono">{{ number_format($sr['dispensed_count']) }}</td>
                                                <td class="px-3.5 py-3 text-right font-mono font-semibold text-gray-900">{{ $fmtEtb($sr['net_sales']) }}</td>
                                                @if ($analytics['can_view_cost'])
                                                    <td class="px-3.5 py-3 text-right font-mono font-semibold text-emerald-700">{{ $fmtEtb($sr['profit']) }}</td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-400">No active staff metrics found for this period.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    {{-- TAB 6: PURCHASING & SUPPLIERS ANALYTICS --}}
                    @elseif ($analyticsTab === 'purchasing' && ! $isStaff)
                        @php
                            $purch = $analytics['purchasing'] ?? [];
                            $trendLabels = array_keys($purch['receiptTrend'] ?? []);
                            $trendVals   = array_values($purch['receiptTrend'] ?? []);
                            $suppItems   = $purch['bySupplier'] ?? [];
                        @endphp
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-7">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Purchase Receipt Activity</h3>
                                        <p class="text-sm text-gray-500">
                                            {{ number_format($purch['postedReceipts'] ?? 0) }} posted ·
                                            {{ number_format($purch['pendingConfirmation'] ?? 0) }} pending confirmation
                                        </p>
                                    </div>
                                    <a href="{{ route('inventory.receipts.index') }}" class="text-sm font-medium text-orange-700 hover:underline">Stock Receipts &rarr;</a>
                                </div>
                                <x-charts.bar
                                    :labels="$trendLabels"
                                    :series="[['name' => 'Receipts', 'color' => '#f97316', 'data' => $trendVals]]"
                                    empty-text="No posted stock receipts in the selected period."
                                />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-5">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">Purchasing by Supplier</h3>
                                        <p class="text-sm text-gray-500">Top 10 suppliers by purchase value</p>
                                    </div>
                                </div>
                                <x-charts.horizontal-bar :items="$suppItems" default-color="#f97316" empty-text="No supplier data for the selected period." />
                            </div>
                            {{-- Recent receipts table --}}
                            <div class="overflow-x-auto rounded-lg border border-gray-200 lg:col-span-12">
                                <div class="border-b border-gray-100 px-4 py-3">
                                    <h3 class="text-sm font-semibold text-gray-800">Recent Posted Receipts</h3>
                                </div>
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-3.5 py-3 text-left">Reference</th>
                                            <th class="px-3.5 py-3 text-left">Supplier</th>
                                            <th class="px-3.5 py-3 text-left">Receipt Date</th>
                                            <th class="px-3.5 py-3 text-left">Status</th>
                                            <th class="px-3.5 py-3 text-right">View</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @forelse ($purch['recentReceipts'] ?? [] as $rec)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3.5 py-2.5 font-mono text-xs text-gray-700">{{ $rec->reference ?? '—' }}</td>
                                                <td class="px-3.5 py-2.5 text-gray-800">{{ $rec->supplier_name ?? '—' }}</td>
                                                <td class="px-3.5 py-2.5 text-gray-600">{{ $rec->receipt_date ?? '—' }}</td>
                                                <td class="px-3.5 py-2.5">
                                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">{{ ucfirst($rec->status ?? '') }}</span>
                                                </td>
                                                <td class="px-3.5 py-2.5 text-right">
                                                    <a href="{{ route('inventory.receipts.show', $rec->id) }}" class="text-xs font-semibold text-orange-700 hover:underline">View</a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-400">No recent receipts found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    {{-- TAB 7: AUDIT & GOVERNANCE ANALYTICS --}}
                    @elseif ($analyticsTab === 'audit' && ! $isStaff)
                        @php
                            $aud = $analytics['audit_analytics'] ?? [];
                            $auditTrendLabels = array_keys($aud['trendByDay'] ?? []);
                            $auditTrendVals   = array_values($aud['trendByDay'] ?? []);
                            $apStats = $aud['approvalStats'] ?? [];
                            $apItems = [
                                ['label' => 'Pending',  'value' => (int)($apStats['pending'] ?? 0),  'display' => number_format((int)($apStats['pending'] ?? 0)),  'color' => '#f59e0b'],
                                ['label' => 'Approved', 'value' => (int)($apStats['approved'] ?? 0), 'display' => number_format((int)($apStats['approved'] ?? 0)), 'color' => '#10b981'],
                                ['label' => 'Rejected', 'value' => (int)($apStats['rejected'] ?? 0), 'display' => number_format((int)($apStats['rejected'] ?? 0)), 'color' => '#ef4444'],
                            ];
                        @endphp
                        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-8">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-gray-900">System Activity Trend</h3>
                                        <p class="text-sm text-gray-500">
                                            {{ number_format($aud['totalEvents'] ?? 0) }} total audit events ·
                                            {{ number_format($aud['sensitiveCount'] ?? 0) }} sensitive operations
                                        </p>
                                    </div>
                                    <a href="{{ route('audit.index') }}" class="text-sm font-medium text-rose-700 hover:underline">Full Audit Log &rarr;</a>
                                </div>
                                <x-charts.line
                                    :labels="$auditTrendLabels"
                                    :series="[['name' => 'Audit Events', 'color' => '#e11d48', 'data' => $auditTrendVals]]"
                                    empty-text="No audit events recorded in the selected period."
                                />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-4">
                                <div class="mb-3">
                                    <h3 class="text-base font-semibold text-gray-900">Approval Outcomes</h3>
                                    <p class="text-sm text-gray-500">Approval requests in period</p>
                                </div>
                                <x-charts.doughnut
                                    :items="$apItems"
                                    center-label="Total"
                                    :center-value="number_format(array_sum(array_column($apItems, 'value')))"
                                />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-6">
                                <div class="mb-3">
                                    <h3 class="text-base font-semibold text-gray-900">Events by Category</h3>
                                    <p class="text-sm text-gray-500">Top 10 audit action categories</p>
                                </div>
                                <x-charts.horizontal-bar :items="$aud['byCategory'] ?? []" default-color="#e11d48" empty-text="No categorized events." />
                            </div>
                            <div class="rounded-lg border border-gray-200 p-4 sm:p-5 lg:col-span-6">
                                <div class="mb-3">
                                    <h3 class="text-base font-semibold text-gray-900">Events by User</h3>
                                    <p class="text-sm text-gray-500">Top 10 most active users</p>
                                </div>
                                <x-charts.horizontal-bar :items="$aud['byUser'] ?? []" default-color="#4f46e5" empty-text="No user activity recorded." />
                            </div>
                            {{-- Recent audit events table --}}
                            <div class="overflow-x-auto rounded-lg border border-gray-200 lg:col-span-12">
                                <div class="border-b border-gray-100 px-4 py-3">
                                    <h3 class="text-sm font-semibold text-gray-800">Recent Audit Events (last 15)</h3>
                                </div>
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-3.5 py-3 text-left">Action</th>
                                            <th class="px-3.5 py-3 text-left">User</th>
                                            <th class="px-3.5 py-3 text-left">Description</th>
                                            <th class="px-3.5 py-3 text-left">Time</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        @forelse ($aud['recentEvents'] ?? [] as $evt)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3.5 py-2.5">
                                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">{{ $evt->action ?? '—' }}</span>
                                                </td>
                                                <td class="px-3.5 py-2.5 font-medium text-gray-800">{{ $evt->user_name ?? 'System' }}</td>
                                                <td class="max-w-xs truncate px-3.5 py-2.5 text-gray-600">{{ $evt->description ?? '—' }}</td>
                                                <td class="whitespace-nowrap px-3.5 py-2.5 text-xs text-gray-400">
                                                    {{ $evt->created_at ? \Carbon\Carbon::parse($evt->created_at)->diffForHumans() : '—' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-400">No audit events found for this period.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- =====================================================================
             FAVOURITES & RECENTLY RUN STRIP
             ===================================================================== --}}
        @if ($selectedCategory === 'all' && trim($search) === '' && (! empty($starredReports) || ! empty($recentReports)))
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @if (! empty($starredReports))
                    <div class="rounded-xl border border-amber-200/80 bg-white p-4 shadow-xs">
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-sm font-bold uppercase tracking-wider text-amber-700">{{ __('reports.starred_reports') }}</h2>
                            <span class="text-sm text-gray-400">{{ count($starredReports) }} pinned</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($starredReports as $rep)
                                <a href="{{ route('reports.run', ['type' => $rep->key()]) }}"
                                   class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50/50 px-3 py-1.5 text-sm font-medium text-gray-800 hover:border-amber-400 hover:bg-amber-50">
                                    <span class="text-amber-500">&#9733;</span>
                                    <span>{{ $rep->name() }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if (! empty($recentReports))
                    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-500">{{ __('reports.recently_run') }}</h2>
                            <span class="text-sm text-gray-400">Last {{ count($recentReports) }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($recentReports as $rep)
                                <a href="{{ route('reports.run', ['type' => $rep->key()]) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm font-medium text-gray-700 hover:border-indigo-300 hover:bg-indigo-50/40 hover:text-indigo-700">
                                    <span>{{ $rep->name() }}</span>
                                    <span class="text-gray-400">&rarr;</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- =====================================================================
             REPORT DIRECTORY (Categorized Compact Cards)
             ===================================================================== --}}
        @if ($selectedCategory !== 'all')
            <div class="flex items-center justify-between rounded-xl border border-indigo-200 bg-indigo-50/50 px-4 py-3">
                <div class="flex items-center gap-2.5">
                    <span class="h-2.5 w-2.5 rounded-full {{ $catMeta[$selectedCategory]['dot'] ?? 'bg-indigo-500' }}"></span>
                    <h2 class="text-base font-bold text-gray-900">{{ $catLabel($selectedCategory) }}</h2>
                </div>
                <button type="button" wire:click="selectCategory('all')" class="text-sm font-semibold text-indigo-700 hover:underline">
                    &larr; {{ __('reports.cat_all') }}
                </button>
            </div>
        @endif

        @forelse ($categories as $category => $reports)
            @php
                $meta = $catMeta[$category] ?? ['badge' => 'bg-gray-100 text-gray-700 border-gray-200', 'dot' => 'bg-gray-500'];
            @endphp
            <div class="space-y-3">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full {{ $meta['dot'] }}"></span>
                    <h2 class="text-base font-bold uppercase tracking-wider text-gray-700">{{ $catLabel($category) }}</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($reports as $rep)
                        @php
                            $isFav   = in_array($rep->key(), $favKeys, true);
                            $audience = $audienceMap[$rep->key()] ?? 'Authorized Roles';
                        @endphp
                        <div class="group flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs transition hover:border-indigo-300 hover:shadow-md">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $meta['badge'] }}">
                                            {{ $catLabel($category) }}
                                        </span>
                                        <span class="inline-flex items-center rounded-md bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                                            {{ $audience }}
                                        </span>
                                        @if ($rep->isSensitive())
                                            <span class="inline-flex items-center rounded-md bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700">
                                                Audited
                                            </span>
                                        @endif
                                    </div>
                                    <button type="button"
                                            wire:click="toggleFavourite('{{ $rep->key() }}')"
                                            title="{{ $isFav ? 'Remove from favourites' : 'Add to favourites' }}"
                                            class="rounded-md p-1 text-lg leading-none transition {{ $isFav ? 'text-amber-500 hover:text-amber-600' : 'text-gray-300 hover:text-amber-400' }}">
                                        {{ $isFav ? '★' : '☆' }}
                                    </button>
                                </div>

                                <h3 class="mt-3 text-base font-bold text-gray-900 group-hover:text-indigo-700">
                                    <a href="{{ route('reports.run', ['type' => $rep->key()]) }}" class="hover:underline">
                                        {{ $rep->name() }}
                                    </a>
                                </h3>
                                <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-gray-500">
                                    {{ $rep->description() }}
                                </p>
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3">
                                <span class="font-mono text-xs text-gray-400">{{ $rep->key() }}</span>
                                <a href="{{ route('reports.run', ['type' => $rep->key()]) }}"
                                   class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3.5 py-1.5 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-600 hover:text-white">
                                    {{ __('reports.run_report') }}
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 bg-white p-10 text-center">
                <h3 class="text-base font-semibold text-gray-900">{{ __('reports.no_reports_found') }}</h3>
                <p class="mt-1.5 text-sm text-gray-500">{{ __('reports.no_reports_desc') }}</p>
                @if ($search !== '' || $selectedCategory !== 'all')
                    <button type="button"
                            wire:click="$set('search', ''); $set('selectedCategory', 'all')"
                            class="mt-3 rounded-lg bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Show all reports
                    </button>
                @endif
            </div>
        @endforelse

    @endif {{-- end business user block --}}
</div>
