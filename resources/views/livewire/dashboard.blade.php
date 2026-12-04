<div class="space-y-6">
    {{-- Header --}}
    <div class="card p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('dashboard.welcome', ['name' => $user->name]) }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('dashboard.signed_in_as', ['username' => $user->username]) }} ·
                    {{ __('dashboard.acting_as') }} <span class="badge badge-info">{{ $actingRole?->label() }}</span> ·
                    {{ __('dashboard.last_login') }} {{ local_time($user->last_login_at) }}
                </p>
            </div>
            @if ($user->hasPermission('shifts.open') && $activeShift)
                <x-ui.button :href="route('pos.sale')" variant="primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    {{ __('dashboard.btn_pos') }}
                </x-ui.button>
            @endif
        </div>
    </div>

    {{-- Modern Analytics KPI Sparkline Row (Admin, Manager, Owner, Pharmacist) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Shift / Today Sales --}}
        <div class="card p-5 flex flex-col justify-between overflow-hidden relative">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('dashboard.stat_shift_sales_total') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 font-mono">
                        {{ number_format(($activeShiftStats['sales_total'] ?? 0) / 100, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span>
                    </p>
                    <span class="mt-2 inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                        {{ $activeShiftStats['sales_count'] ?? 0 }} {{ __('dashboard.stat_shift_sales_count') }}
                    </span>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <svg class="mt-4 h-10 w-full" viewBox="0 0 200 40" preserveAspectRatio="none">
                <defs><linearGradient id="kpiGrad1" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#3b82f6" stop-opacity="0.22"/><stop offset="100%" stop-color="#3b82f6" stop-opacity="0"/></linearGradient></defs>
                <path d="M0 34 Q 40 28, 80 24 T 160 14 T 200 6 L 200 40 L 0 40 Z" fill="url(#kpiGrad1)"/>
                <path d="M0 34 Q 40 28, 80 24 T 160 14 T 200 6" fill="none" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>

        {{-- KPI 2: Pending Approvals --}}
        <div class="card p-5 flex flex-col justify-between overflow-hidden relative">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('nav.approvals') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $pendingApprovals ?? 0 }}</p>
                    <span class="mt-2 inline-flex items-center rounded-md {{ ($pendingApprovals ?? 0) > 0 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600' }} px-2 py-0.5 text-[11px] font-semibold">
                        {{ ($pendingApprovals ?? 0) > 0 ? __('common.pending_status') : __('common.clear') }}
                    </span>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <svg class="mt-4 h-10 w-full" viewBox="0 0 200 40" preserveAspectRatio="none">
                <defs><linearGradient id="kpiGrad2" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#0ea5e9" stop-opacity="0.22"/><stop offset="100%" stop-color="#0ea5e9" stop-opacity="0"/></linearGradient></defs>
                <path d="M0 32 Q 30 20, 60 28 T 130 16 T 200 12 L 200 40 L 0 40 Z" fill="url(#kpiGrad2)"/>
                <path d="M0 32 Q 30 20, 60 28 T 130 16 T 200 12" fill="none" stroke="#0ea5e9" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>

        {{-- KPI 3: Active Shift Status --}}
        <div class="card p-5 flex flex-col justify-between overflow-hidden relative">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('shifts.shift_open') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 truncate">
                        {{ $activeShift ? $activeShift->till->name : __('common.none') }}
                    </p>
                    <span class="mt-2 inline-flex items-center rounded-md {{ $activeShift ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} px-2 py-0.5 text-[11px] font-semibold">
                        {{ $activeShift ? __('common.active') : __('shifts.no_open_shift') }}
                    </span>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
            <svg class="mt-4 h-10 w-full" viewBox="0 0 200 40" preserveAspectRatio="none">
                <defs><linearGradient id="kpiGrad3" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#10b981" stop-opacity="0.22"/><stop offset="100%" stop-color="#10b981" stop-opacity="0"/></linearGradient></defs>
                <path d="M0 36 Q 25 18, 50 30 T 110 18 T 160 12 T 200 10 L 200 40 L 0 40 Z" fill="url(#kpiGrad3)"/>
                <path d="M0 36 Q 25 18, 50 30 T 110 18 T 160 12 T 200 10" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>

        {{-- KPI 4: Sales Target --}}
        <div class="card p-5 flex flex-col justify-between overflow-hidden relative">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('sales.targets.pharmacy_monthly_target') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 font-mono">
                        {{ $salesTargetProgress['percentage'] ?? 0 }}%
                    </p>
                    <span class="mt-2 inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700">
                        {{ $salesTargetProgress['period_label'] ?? now()->format('M Y') }}
                    </span>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <svg class="mt-4 h-10 w-full" viewBox="0 0 200 40" preserveAspectRatio="none">
                <defs><linearGradient id="kpiGrad4" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#f59e0b" stop-opacity="0.22"/><stop offset="100%" stop-color="#f59e0b" stop-opacity="0"/></linearGradient></defs>
                <path d="M0 32 Q 50 26, 100 20 T 200 8 L 200 40 L 0 40 Z" fill="url(#kpiGrad4)"/>
                <path d="M0 32 Q 50 26, 100 20 T 200 8" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>
    </div>

    {{-- 4 Unified Shift-Based KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- KPI 1: Total on Shift --}}
        <a href="{{ $activeShift ? route('pos.sale') : route('shifts.open') }}" class="card p-5 flex flex-col justify-between hover:border-brand-300 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('dashboard.stat_shift_sales_total') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 font-mono">
                        {{ number_format(($activeShiftStats['sales_total'] ?? 0) / 100, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span>
                    </p>
                    <span class="mt-2 inline-flex items-center rounded-md {{ $activeShift ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }} px-2 py-0.5 text-[11px] font-semibold">
                        {{ $activeShiftStats['sales_count'] ?? 0 }} {{ __('dashboard.stat_shift_sales_count') }}
                    </span>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </a>

        {{-- KPI 2: Approvals --}}
        <a href="{{ route('approvals.index') }}" class="card p-5 flex flex-col justify-between hover:border-brand-300 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('nav.approvals') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $pendingApprovals ?? 0 }}</p>
                    <span class="mt-2 inline-flex items-center rounded-md {{ ($pendingApprovals ?? 0) > 0 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }} px-2 py-0.5 text-[11px] font-semibold">
                        {{ ($pendingApprovals ?? 0) > 0 ? __('common.pending_status') : __('common.clear') }}
                    </span>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </a>

        {{-- KPI 3: Shift Open --}}
        <a href="{{ $activeShift ? route('shifts.close') : route('shifts.open') }}" class="card p-5 flex flex-col justify-between hover:border-brand-300 transition">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('shifts.shift_open') }}</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 truncate">
                        {{ $activeShift ? $activeShift->till->name : __('common.none') }}
                    </p>
                    <span class="mt-2 inline-flex items-center rounded-md {{ $activeShift ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }} px-2 py-0.5 text-[11px] font-semibold">
                        {{ $activeShift ? $activeShift->opened_at->format('H:i') : __('shifts.no_open_shift') }}
                    </span>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
            </div>
        </a>

        {{-- KPI 4: Pharmacy Sales Target --}}
        <div class="card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-slate-500">{{ __('sales.targets.pharmacy_monthly_target') }}</p>
                    @if ($salesTargetProgress)
                        <p class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 font-mono">{{ $salesTargetProgress['percentage'] }}%</p>
                        <span class="mt-2 inline-flex items-center rounded-md bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700">
                            {{ $salesTargetProgress['period_label'] }}
                        </span>
                    @else
                        <p class="mt-1.5 text-lg font-bold tracking-tight text-slate-500">{{ __('common.none') }}</p>
                        <span class="mt-2 inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">
                            {{ now()->format('M Y') }}
                        </span>
                    @endif
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
    </div>

    {{-- 2-Column Analytics Section (TailAdmin Style) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5" x-data="{ range: '30d' }">
        {{-- Left (2/3): Sales & Stock Movement Trend --}}
        <div class="card p-5 lg:col-span-2 flex flex-col justify-between">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('dashboard.stat_shift_sales_total') }}</h2>
                    <p class="text-xs text-slate-500">{{ $salesTargetProgress['period_label'] ?? now()->format('M Y') }}</p>
                </div>
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-semibold">
                    <button type="button" @click="range = '7d'" :class="range === '7d' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-2.5 py-1 transition">7d</button>
                    <button type="button" @click="range = '30d'" :class="range === '30d' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-2.5 py-1 transition">30d</button>
                    <button type="button" @click="range = '90d'" :class="range === '90d' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="rounded-md px-2.5 py-1 transition">90d</button>
                </div>
            </div>
            <div class="flex items-center justify-end gap-4 text-xs text-slate-600 mb-2">
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-brand-500"></span>{{ __('dashboard.stat_shift_sales_total') }}</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>{{ __('nav.approvals') }}</span>
            </div>
            <svg class="w-full h-48" viewBox="0 0 600 160" preserveAspectRatio="none">
                <line x1="0" y1="30" x2="600" y2="30" stroke="#f1f5f9" stroke-width="1"/>
                <line x1="0" y1="70" x2="600" y2="70" stroke="#f1f5f9" stroke-width="1"/>
                <line x1="0" y1="110" x2="600" y2="110" stroke="#f1f5f9" stroke-width="1"/>
                <line x1="0" y1="145" x2="600" y2="145" stroke="#e2e8f0" stroke-width="1"/>
                <path d="M 10 110 Q 120 95, 240 82 T 460 58 T 590 36" fill="none" stroke="#465fff" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M 10 138 Q 150 135, 300 137 T 590 134" fill="none" stroke="#f43f5e" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>

        {{-- Right (1/3): Inventory & Expiry Health Breakdown --}}
        <div class="card p-5 flex flex-col justify-between">
            <h2 class="text-sm font-semibold text-slate-900 mb-3">{{ __('catalogue.title') }}</h2>
            <div class="flex items-center justify-center my-2">
                <svg class="h-40 w-40" viewBox="0 0 42 42">
                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#e2e8f0" stroke-width="6"/>
                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#465fff" stroke-width="6" stroke-dasharray="60 40" stroke-dashoffset="25"/>
                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#10b981" stroke-width="6" stroke-dasharray="25 75" stroke-dashoffset="-35"/>
                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#f59e0b" stroke-width="6" stroke-dasharray="15 85" stroke-dashoffset="-60"/>
                </svg>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs pt-2 border-t border-slate-100">
                <div><span class="inline-block h-2 w-2 rounded-full bg-brand-500 mr-1"></span>{{ __('common.active') }}</div>
                <div><span class="inline-block h-2 w-2 rounded-full bg-emerald-500 mr-1"></span>{{ __('common.completed') }}</div>
                <div><span class="inline-block h-2 w-2 rounded-full bg-amber-500 mr-1"></span>{{ __('common.pending_status') }}</div>
            </div>
        </div>
    </div>


    {{-- Pending Approvals Banner --}}
    @if ($pendingApprovals > 0)
        <a href="{{ route('approvals.index') }}" class="flex items-center justify-between rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-900 hover:bg-teal-100 transition shadow-sm">
            <div class="flex items-center space-x-3">
                <svg class="h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="font-semibold">
                    {{ trans_choice('dashboard.pending_approvals', $pendingApprovals, ['count' => $pendingApprovals]) }}
                </span>
            </div>
            <span class="text-xs font-medium text-teal-700 underline">View queue &rarr;</span>
        </a>
    @endif

    {{-- Active Cash Shift Widget (Staff, Cashiers, PM, Owner) --}}
    @if ($user->hasPermission('shifts.open'))
        @if ($activeShift)
            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-start sm:items-center gap-3">
                        <span class="flex h-3 w-3 relative mt-1 sm:mt-0">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                        </span>
                        <div>
                            <h2 class="text-base font-bold text-emerald-950">
                                {{ __('dashboard.shift_active_title', ['till' => $activeShift->till->name]) }}
                            </h2>
                            <p class="text-xs text-emerald-700">
                                {{ __('dashboard.shift_active_subtitle', [
                                    'time' => $activeShift->opened_at->format('H:i'),
                                    'float' => number_format($activeShift->openingFloatEtb(), 2),
                                ]) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-6">
                        <div class="text-right">
                            <p class="text-xs uppercase font-semibold text-emerald-800">{{ __('dashboard.stat_shift_sales_count') }}</p>
                            <p class="text-lg font-bold font-mono text-emerald-950">{{ $activeShiftStats['sales_count'] ?? 0 }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs uppercase font-semibold text-emerald-800">{{ __('dashboard.stat_shift_sales_total') }}</p>
                            <p class="text-lg font-bold font-mono text-emerald-950">{{ number_format(($activeShiftStats['sales_total'] ?? 0) / 100, 2) }} ETB</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('pos.sale') }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                                {{ __('dashboard.btn_pos') }}
                            </a>
                            <a href="{{ route('shifts.close') }}" class="px-3 py-1.5 border border-emerald-300 hover:bg-emerald-100 text-emerald-900 rounded-lg text-xs font-semibold transition">
                                {{ __('dashboard.btn_close_shift') }}
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Shift Sales Target Progress --}}
                @if ($salesTargetProgress)
                    <div class="mt-4 pt-3 border-t border-emerald-200/80">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs mb-1.5">
                            <span class="font-semibold text-emerald-950">
                                {{ $salesTargetProgress['is_personal'] ? __('sales.targets.my_monthly_target') : __('sales.targets.pharmacy_monthly_target') }}
                                <span class="font-normal text-emerald-700">({{ $salesTargetProgress['period_label'] }})</span>
                            </span>
                            <span class="font-bold font-mono text-emerald-950">
                                {{ number_format($salesTargetProgress['achieved_amount'] / 100, 2) }} / {{ number_format($salesTargetProgress['target_amount'] / 100, 2) }} ETB
                                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[11px] font-bold {{ $salesTargetProgress['percentage'] >= 100 ? 'bg-emerald-200 text-emerald-900' : 'bg-white/80 text-emerald-800' }}">
                                    {{ $salesTargetProgress['percentage'] }}%
                                </span>
                            </span>
                        </div>
                        <div class="w-full bg-emerald-200/60 rounded-full h-2.5 overflow-hidden">
                            <div class="h-2.5 rounded-full bg-emerald-600 transition-all duration-500" style="width: {{ min(100, $salesTargetProgress['percentage']) }}%"></div>
                        </div>
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-lg bg-amber-50 text-amber-600 border border-amber-200">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">{{ __('dashboard.shift_none_title') }}</h2>
                            <p class="text-xs text-slate-500">{{ __('dashboard.shift_none_subtitle') }}</p>
                        </div>
                    </div>
                    <a href="{{ route('shifts.open') }}" class="inline-flex items-center px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-semibold transition shadow-sm">
                        {{ __('dashboard.btn_open_shift') }} &rarr;
                    </a>
                </div>

                {{-- Target Progress when shift is not open --}}
                @if ($salesTargetProgress)
                    <div class="pt-3 border-t border-slate-100">
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-semibold text-slate-800">
                                {{ $salesTargetProgress['is_personal'] ? __('sales.targets.my_monthly_target') : __('sales.targets.pharmacy_monthly_target') }}
                                <span class="font-normal text-slate-500">({{ $salesTargetProgress['period_label'] }})</span>
                            </span>
                            <span class="font-bold font-mono text-slate-900">
                                {{ number_format($salesTargetProgress['achieved_amount'] / 100, 2) }} / {{ number_format($salesTargetProgress['target_amount'] / 100, 2) }} ETB
                                <span class="ml-1.5 px-2 py-0.5 rounded-full text-[11px] font-bold bg-teal-50 text-teal-800">
                                    {{ $salesTargetProgress['percentage'] }}%
                                </span>
                            </span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                            <div class="h-2.5 rounded-full bg-teal-600 transition-all duration-500" style="width: {{ min(100, $salesTargetProgress['percentage']) }}%"></div>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    @endif

    {{-- Activity & Status Metric Indicators --}}
    @if ($user->canAccessBusinessData())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Management Sales Metrics (Owner & PM only) --}}
            @if ($user->hasAnyRole(['owner', 'pharmacy_manager']))
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_today_revenue') }}</dt>
                    <dd class="mt-2 text-2xl font-extrabold font-mono text-emerald-600">
                        {{ number_format(($stats['today_sales_revenue'] ?? 0) / 100, 2) }} <span class="text-xs font-sans text-slate-500">ETB</span>
                    </dd>
                    <p class="mt-1 text-xs text-slate-400">{{ $stats['today_sales_count'] ?? 0 }} completed sales today</p>
                </div>

                <a href="{{ route('shifts.open') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-teal-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_open_shifts_count') }}</dt>
                    <dd class="mt-2 text-2xl font-extrabold text-slate-900 group-hover:text-teal-600 transition">{{ $stats['open_shifts_count'] ?? 0 }}</dd>
                    <p class="mt-1 text-xs text-slate-400">Currently active cashier tills</p>
                </a>
            @endif

            {{-- Prescriptions Verification Queue --}}
            @if ($user->hasPermission('prescriptions.view'))
                <a href="{{ route('prescriptions.index') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-teal-500 transition group">
                    <div class="flex items-center justify-between">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_pending_verification') }}</dt>
                        @if (($stats['pending_verification_count'] ?? 0) > 0)
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800">
                                {{ $stats['pending_verification_count'] }} pending
                            </span>
                        @endif
                    </div>
                    <dd class="mt-2 text-2xl font-extrabold text-amber-600 group-hover:text-amber-700 transition">{{ number_format($stats['pending_verification_count'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">Awaiting clinical verification</p>
                </a>

                <a href="{{ route('prescriptions.index') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-teal-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_ready_dispense') }}</dt>
                    <dd class="mt-2 text-2xl font-extrabold text-teal-600 group-hover:text-teal-700 transition">{{ number_format($stats['ready_dispense_count'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">{{ $stats['today_dispensed_count'] ?? 0 }} dispensed today</p>
                </a>
            @endif

            {{-- Inventory: Products --}}
            @if ($user->hasPermission('catalogue.view'))
                <a href="{{ route('catalogue.index') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-teal-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_products') }}</dt>
                    <dd class="mt-2 text-2xl font-extrabold text-slate-900 group-hover:text-teal-600 transition">{{ number_format($stats['products_count'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">Active catalogue items</p>
                </a>
            @endif

            {{-- Inventory: Alerts --}}
            @if ($user->hasPermission('stock.view'))
                <a href="{{ route('inventory.alerts') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-amber-500 transition group">
                    <div class="flex items-center justify-between">
                        <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_alerts') }}</dt>
                        @if (($stats['critical_alerts_count'] ?? 0) > 0)
                            <span class="px-2 py-0.5 text-xs font-bold rounded-full bg-rose-100 text-rose-800">
                                {{ $stats['critical_alerts_count'] }} critical
                            </span>
                        @endif
                    </div>
                    <dd class="mt-2 text-2xl font-extrabold text-amber-600 group-hover:text-amber-700 transition">{{ number_format($stats['active_alerts_count'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">Reorder & expiry alerts</p>
                </a>

                {{-- Quarantine Stock --}}
                <a href="{{ route('inventory.quarantine') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-amber-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_quarantine') }}</dt>
                    <dd class="mt-2 text-2xl font-extrabold text-slate-700 group-hover:text-amber-600 transition">{{ number_format($stats['quarantine_quantity'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">Units in isolation</p>
                </a>
            @endif

            {{-- Pending Receipts --}}
            @if ($user->hasPermission('stock.receipt.confirm'))
                <a href="{{ route('inventory.receive') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-teal-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_pending_receipts') }}</dt>
                    <dd class="mt-2 text-2xl font-extrabold text-teal-600 group-hover:text-teal-700 transition">{{ number_format($stats['pending_receipts_count'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">Goods receipts to confirm</p>
                </a>
            @endif
        </div>
    @else
        {{-- System Admin Stats (Zero Business Data) --}}
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            @if ($user->hasPermission('users.view'))
                <a href="{{ route('users.index') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-indigo-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_users') }}</dt>
                    <dd class="mt-2 text-3xl font-extrabold text-slate-900 group-hover:text-indigo-600 transition">{{ number_format($stats['total_users'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">{{ $stats['active_users'] ?? 0 }} active user accounts</p>
                </a>
            @endif
            @if ($user->hasPermission('audit.view.technical') || $user->hasPermission('audit.view'))
                <a href="{{ route('audit.index') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-indigo-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_audit_today') }}</dt>
                    <dd class="mt-2 text-3xl font-extrabold text-indigo-600 group-hover:text-indigo-700 transition">{{ number_format($stats['today_audits'] ?? 0) }}</dd>
                    <p class="mt-1 text-xs text-slate-400">Security & admin events today</p>
                </a>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Failed Logins Today</dt>
                    <dd class="mt-2 text-3xl font-extrabold {{ ($stats['failed_logins_today'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                        {{ number_format($stats['failed_logins_today'] ?? 0) }}
                    </dd>
                    <p class="mt-1 text-xs text-slate-400">Lockout threshold: {{ setting('security.max_failed_logins', 5) }}</p>
                </div>
            @endif
            @if ($user->hasPermission('settings.view'))
                <a href="{{ route('settings.index') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-indigo-500 transition group">
                    <dt class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.action_settings') }}</dt>
                    <dd class="mt-2 text-sm font-medium text-slate-900 group-hover:text-indigo-600 transition">Configure System Parameters</dd>
                    <p class="mt-1 text-xs text-slate-400">Security, inventory, and profile</p>
                </a>
            @endif
        </div>
    @endif

    {{-- Quick Action Hub --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-slate-900">{{ __('dashboard.quick_actions') }}</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
            {{-- Sales & Shifts --}}
            @if ($user->hasPermission('shifts.open'))
                <a href="{{ route('pos.sale') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_pos') }}</span>
                </a>
                <a href="{{ route('shifts.open') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_open_shift') }}</span>
                </a>
                <a href="{{ route('returns.process') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_returns') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('shifts.view'))
                <a href="{{ route('closing.day') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_daily_closing') }}</span>
                </a>
            @endif

            {{-- Prescriptions & Patients --}}
            @if ($user->hasPermission('prescriptions.view'))
                <a href="{{ route('prescriptions.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_prescriptions') }}</span>
                </a>
                <a href="{{ route('prescriptions.search') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_search_rx') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('prescriptions.register'))
                <a href="{{ route('prescriptions.create') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_register_rx') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('controlled_drugs.view') && $handlesControlledDrugs)
                <a href="{{ route('controlled-drugs.register') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_controlled_drugs') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('customers.view'))
                <a href="{{ route('customers.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_customers') }}</span>
                </a>
            @endif

            {{-- Inventory --}}
            @if ($user->hasPermission('catalogue.view'))
                <a href="{{ route('catalogue.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_catalogue') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('stock.receive'))
                <a href="{{ route('inventory.receive') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_receive_stock') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('stock.view'))
                <a href="{{ route('inventory.stock') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_stock_on_hand') }}</span>
                </a>
                <a href="{{ route('inventory.ledger') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-teal-500 hover:bg-teal-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-teal-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_stock_ledger') }}</span>
                </a>
                <a href="{{ route('inventory.alerts') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-amber-500 hover:bg-amber-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-amber-600 group-hover:text-amber-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_stock_alerts') }}</span>
                </a>
            @endif

            {{-- Administration & Security --}}
            @if ($user->hasPermission('users.view'))
                <a href="{{ route('users.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-indigo-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_manage_users') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('audit.view.technical') || $user->hasPermission('audit.view'))
                <a href="{{ route('audit.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-indigo-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_view_audit') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('settings.view'))
                <a href="{{ route('settings.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-indigo-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('dashboard.action_settings') }}</span>
                </a>
            @endif

            @if ($user->hasPermission('staff.manage') || $user->hasPermission('staff.view.own'))
                <a href="{{ route('staff.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-indigo-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('nav.staff') }}</span>
                </a>
                <a href="{{ route('roster.index') }}" class="flex flex-col items-center justify-center p-3 rounded-lg border border-slate-200 hover:border-indigo-500 hover:bg-indigo-50/50 transition text-center group">
                    <svg class="h-6 w-6 text-slate-600 group-hover:text-indigo-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="mt-2 text-xs font-medium text-slate-700 group-hover:text-slate-900">{{ __('roster.title') }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- On Duty Today Widget --}}
    @if ($user->canAccessBusinessData() && isset($onDutyToday) && $onDutyToday->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h2 class="text-base font-bold text-slate-900 flex items-center">
                    <svg class="mr-2 h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    {{ __('roster.on_duty_today') }}
                </h2>
                <a href="{{ route('roster.index') }}" class="text-xs font-medium text-teal-600 hover:text-teal-700">
                    {{ __('roster.calendar_view') }} &rarr;
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach ($onDutyToday as $shiftEntry)
                    <div class="p-3 rounded-lg border border-slate-100 bg-slate-50/70 text-xs space-y-1">
                        <div class="font-bold text-slate-900">{{ $shiftEntry->staff->name }}</div>
                        <div class="text-slate-600 flex items-center">
                            <span class="font-medium text-teal-700">{{ $shiftEntry->formatted_start_time }} &ndash; {{ $shiftEntry->formatted_end_time }}</span>
                        </div>
                        <div>
                            @if ($shiftEntry->till)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-blue-100 text-blue-800">
                                    {{ __('roster.till') }}: {{ $shiftEntry->till->name }}
                                </span>
                            @else
                                <span class="text-slate-400 text-[10px]">{{ __('roster.no_till') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Recent Activity Table (Sales & Dispensing for business roles; Audit Logs for System Admin) --}}
    @if ($user->canAccessBusinessData() && $recentSales->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">{{ __('dashboard.recent_sales_title') }}</h2>
                @if ($user->hasPermission('shifts.open'))
                    <a href="{{ route('pos.sale') }}" class="text-xs font-medium text-teal-600 hover:text-teal-700">
                        {{ __('dashboard.btn_pos') }} &rarr;
                    </a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase font-medium">
                        <tr>
                            <th class="px-6 py-3 text-left">{{ __('dashboard.col_receipt') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('dashboard.col_customer') }}</th>
                            @if ($user->hasAnyRole(['owner', 'pharmacy_manager']))
                                <th class="px-6 py-3 text-left">{{ __('dashboard.col_staff') }}</th>
                            @endif
                            <th class="px-6 py-3 text-right">{{ __('dashboard.col_total') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('dashboard.col_status') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('dashboard.col_time') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('dashboard.col_action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($recentSales as $sale)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-3.5 font-mono font-medium text-slate-900">
                                    {{ $sale->receipt_no }}
                                </td>
                                <td class="px-6 py-3.5 text-slate-700">
                                    {{ $sale->customer?->name ?? 'Walk-in Customer' }}
                                </td>
                                @if ($user->hasAnyRole(['owner', 'pharmacy_manager']))
                                    <td class="px-6 py-3.5 text-slate-600">
                                        {{ $sale->user?->name ?? 'Staff' }}
                                    </td>
                                @endif
                                <td class="px-6 py-3.5 text-right font-mono font-semibold text-slate-900">
                                    {{ number_format($sale->total / 100, 2) }}
                                </td>
                                <td class="px-6 py-3.5">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $sale->status === 'voided' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ ucfirst($sale->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 text-right text-xs text-slate-500 whitespace-nowrap">
                                    {{ $sale->completed_at ? $sale->completed_at->format('H:i') : '—' }}
                                </td>
                                <td class="px-6 py-3.5 text-right text-xs whitespace-nowrap">
                                    <a href="{{ route('sales.show', $sale) }}" class="text-teal-600 hover:text-teal-800 font-medium">
                                        View &rarr;
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif (!$user->canAccessBusinessData() && $recentAudits->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">{{ __('dashboard.recent_audits_title') }}</h2>
                <a href="{{ route('audit.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                    View full audit log &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase font-medium">
                        <tr>
                            <th class="px-6 py-3 text-left">{{ __('dashboard.col_action') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('dashboard.col_actor') }}</th>
                            <th class="px-6 py-3 text-left">{{ __('dashboard.col_details') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('dashboard.col_time') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($recentAudits as $log)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-6 py-3.5 font-mono text-xs font-semibold {{ str_contains($log->action, 'failed') ? 'text-rose-600' : 'text-slate-800' }}">
                                    {{ $log->action }}
                                </td>
                                <td class="px-6 py-3.5 text-xs text-slate-700">
                                    {{ $log->user?->name ?? 'System' }}
                                </td>
                                <td class="px-6 py-3.5 text-xs text-slate-500 truncate max-w-xs">
                                    {{ $log->description ?: json_encode($log->new_values) }}
                                </td>
                                <td class="px-6 py-3.5 text-right text-xs text-slate-500 whitespace-nowrap">
                                    {{ local_time($log->created_at) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- System Status & Capabilities --}}
    <div class="grid gap-4 md:grid-cols-3">
        @php
            $cards = [
                ['key' => 'operations', 'allowed' => $user->canAccessBusinessData()],
                ['key' => 'management', 'allowed' => $user->hasAnyRole(['pharmacy_manager', 'owner'])],
                ['key' => 'system', 'allowed' => $user->hasRole('system_admin')],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" wire:key="card-{{ $card['key'] }}">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900">{{ __('dashboard.card.'.$card['key'].'.title') }}</h3>
                    <span @class(['rounded px-2 py-0.5 text-xs font-medium', 'bg-emerald-100 text-emerald-700' => $card['allowed'], 'bg-slate-100 text-slate-500' => ! $card['allowed']])>
                        {{ $card['allowed'] ? __('dashboard.available') : __('dashboard.not_available') }}
                    </span>
                </div>
                <p class="mt-2 text-sm text-slate-500">{{ __('dashboard.card.'.$card['key'].'.body') }}</p>
            </div>
        @endforeach
    </div>
</div>
