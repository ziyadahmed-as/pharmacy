@php
    $kpis = $analytics['kpis'] ?? [];
    $statusData = $analytics['status'] ?? [];
    $medsData = $analytics['medicines'] ?? [];
    $trends = $analytics['trends'] ?? [];

    $fmtEtb = fn (int|float $santim): string => number_format($santim / 100, 2).' ETB';
    $deltaBadge = function (?float $pct): array {
        if ($pct === null) {
            return ['text' => '—', 'class' => 'bg-slate-100 text-slate-500'];
        }
        if ($pct > 0) {
            return ['text' => '+'.number_format($pct, 1).'%', 'class' => 'bg-emerald-50 text-emerald-700'];
        }
        if ($pct < 0) {
            return ['text' => number_format($pct, 1).'%', 'class' => 'bg-rose-50 text-rose-700'];
        }

        return ['text' => '0.0%', 'class' => 'bg-slate-100 text-slate-600'];
    };

    $kpiCards = [
        [
            'key' => 'total_prescriptions',
            'title' => __('prescriptions.kpi_total_prescriptions'),
            'value' => number_format((int) ($kpis['total_prescriptions']['value'] ?? 0)),
            'hint' => __('prescriptions.kpi_total_prescriptions_hint'),
            'delta' => $deltaBadge($kpis['total_prescriptions']['delta_pct'] ?? null),
            'accent' => 'border-l-4 border-l-slate-700',
            'iconBg' => 'bg-slate-100 text-slate-700',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        ],
        [
            'key' => 'active_prescriptions',
            'title' => __('prescriptions.kpi_active_prescriptions'),
            'value' => number_format((int) ($kpis['active_prescriptions']['value'] ?? 0)),
            'hint' => __('prescriptions.kpi_active_prescriptions_hint'),
            'delta' => $deltaBadge($kpis['active_prescriptions']['delta_pct'] ?? null),
            'accent' => 'border-l-4 border-l-teal-600',
            'iconBg' => 'bg-teal-50 text-teal-700',
            'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'key' => 'partially_purchased',
            'title' => __('prescriptions.kpi_partially_purchased'),
            'value' => number_format((int) ($kpis['partially_purchased']['value'] ?? 0)),
            'hint' => __('prescriptions.kpi_partially_purchased_hint'),
            'delta' => $deltaBadge($kpis['partially_purchased']['delta_pct'] ?? null),
            'accent' => 'border-l-4 border-l-indigo-600',
            'iconBg' => 'bg-indigo-50 text-indigo-700',
            'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'key' => 'fully_purchased',
            'title' => __('prescriptions.kpi_fully_purchased'),
            'value' => number_format((int) ($kpis['fully_purchased']['value'] ?? 0)),
            'hint' => __('prescriptions.kpi_fully_purchased_hint'),
            'delta' => $deltaBadge($kpis['fully_purchased']['delta_pct'] ?? null),
            'accent' => 'border-l-4 border-l-emerald-600',
            'iconBg' => 'bg-emerald-50 text-emerald-700',
            'icon' => 'M5 13l4 4L19 7',
        ],
        [
            'key' => 'medicines_sold_units',
            'title' => __('prescriptions.kpi_medicines_sold'),
            'value' => number_format((int) ($kpis['medicines_sold_units']['value'] ?? 0)).' units',
            'hint' => __('prescriptions.kpi_medicines_sold_hint'),
            'delta' => $deltaBadge($kpis['medicines_sold_units']['delta_pct'] ?? null),
            'accent' => 'border-l-4 border-l-cyan-600',
            'iconBg' => 'bg-cyan-50 text-cyan-700',
            'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        ],
        [
            'key' => 'rx_sales_revenue',
            'title' => __('prescriptions.kpi_rx_revenue'),
            'value' => $fmtEtb((int) ($kpis['rx_sales_revenue_santim']['value'] ?? 0)),
            'hint' => __('prescriptions.kpi_rx_revenue_hint'),
            'delta' => $deltaBadge($kpis['rx_sales_revenue_santim']['delta_pct'] ?? null),
            'accent' => 'border-l-4 border-l-emerald-700',
            'iconBg' => 'bg-emerald-50 text-emerald-700',
            'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'key' => 'unique_medicines_sold',
            'title' => __('prescriptions.kpi_unique_medicines'),
            'value' => number_format((int) ($kpis['unique_medicines_sold']['value'] ?? 0)),
            'hint' => __('prescriptions.kpi_unique_medicines_hint'),
            'delta' => $deltaBadge($kpis['unique_medicines_sold']['delta_pct'] ?? null),
            'accent' => 'border-l-4 border-l-violet-600',
            'iconBg' => 'bg-violet-50 text-violet-700',
            'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        ],
    ];

    $pendingVal = (int) ($kpis['pending_or_expired']['pending'] ?? 0);
    $expiredVal = (int) ($kpis['pending_or_expired']['expired'] ?? 0);
    $pendingExpiredDelta = $deltaBadge($kpis['pending_or_expired']['delta_pct'] ?? null);
    $medicineChartItems = match ($medicineChartMetric) {
        'revenue' => $medsData['top_by_revenue'] ?? [],
        'prescribed' => $medsData['top_by_prescribed'] ?? [],
        default => $medsData['top_by_qty'] ?? [],
    };
@endphp

<div class="space-y-6">

    {{-- ══════════════════════════════════════════════════════════════════
         1. HEADER & PRIMARY ACTIONS
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('prescriptions.title') }}</h1>
                <span class="inline-flex items-center rounded-full bg-teal-50 border border-teal-200 px-2.5 py-0.5 text-xs font-semibold text-teal-800">
                    {{ $range['start_date'] }} – {{ $range['end_date'] }}
                </span>
            </div>
            <p class="mt-0.5 text-sm text-slate-500">{{ __('prescriptions.dashboard_subtitle') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reminders.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 border border-slate-300 rounded-xl shadow-xs text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition">
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                {{ __('reminders.title') }}
            </a>
            <a href="{{ route('prescriptions.search') }}" class="inline-flex items-center gap-1.5 px-3 py-2 border border-slate-300 rounded-xl shadow-xs text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 transition">
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                {{ __('prescriptions.search_nav') }}
            </a>
            @if ($canRegister)
                <a href="{{ route('prescriptions.create.dispense') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl shadow-sm text-xs font-bold text-white bg-teal-600 hover:bg-teal-700 transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    Register &amp; Dispense
                </a>
                <a href="{{ route('prescriptions.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl shadow-sm text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('prescriptions.new_prescription') }}
                </a>
            @endif
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════
         2. REPORTING DATE FILTERS
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach ([
                    'today' => __('prescriptions.range_today'),
                    'yesterday' => __('prescriptions.range_yesterday'),
                    'last_7_days' => __('prescriptions.range_last_7'),
                    'last_30_days' => __('prescriptions.range_last_30'),
                    'this_month' => __('prescriptions.range_this_month'),
                    'previous_month' => __('prescriptions.range_prev_month'),
                    'custom' => __('prescriptions.range_custom'),
                ] as $presetKey => $presetLabel)
                    <button type="button"
                            wire:click="setDatePreset('{{ $presetKey }}')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition
                                {{ $datePreset === $presetKey
                                    ? 'bg-teal-600 text-white shadow-xs'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $presetLabel }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="date" wire:model="customStart" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-teal-600 focus:outline-none">
                <span class="text-xs text-slate-400">to</span>
                <input type="date" wire:model="customEnd" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-teal-600 focus:outline-none">
                <button type="button" wire:click="applyCustomRange"
                        class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-900 transition">
                    Apply
                </button>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════
         3. KPI SUMMARY CARDS (8 Cards)
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" wire:loading.class="opacity-70">
        @foreach ($kpiCards as $card)
            <div wire:key="rx-kpi-{{ $card['key'] }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs {{ $card['accent'] }} flex flex-col justify-between gap-2.5">
                <div class="flex items-start justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 leading-tight">{{ $card['title'] }}</span>
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $card['iconBg'] }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}"/>
                        </svg>
                    </span>
                </div>
                <div class="text-xl font-extrabold tracking-tight text-slate-900 tabular-nums">{{ $card['value'] }}</div>
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="text-slate-500 truncate">{{ $card['hint'] }}</span>
                    <span class="shrink-0 rounded-full px-2 py-0.5 font-semibold {{ $card['delta']['class'] }}">
                        {{ $card['delta']['text'] }}
                    </span>
                </div>
            </div>
        @endforeach

        {{-- KPI 8: Pending & Expired Prescriptions (shown separately) --}}
        <div wire:key="rx-kpi-pending-expired" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs border-l-4 border-l-amber-500 flex flex-col justify-between gap-2.5">
            <div class="flex items-start justify-between gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 leading-tight">{{ __('prescriptions.kpi_pending_expired') }}</span>
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </span>
            </div>
            <div class="flex items-baseline gap-4 tabular-nums">
                <div>
                    <span class="text-xl font-extrabold text-amber-700">{{ number_format($pendingVal) }}</span>
                    <span class="text-[11px] font-medium text-slate-500 ml-1">Pending</span>
                </div>
                <span class="text-slate-300">|</span>
                <div>
                    <span class="text-xl font-extrabold text-rose-700">{{ number_format($expiredVal) }}</span>
                    <span class="text-[11px] font-medium text-slate-500 ml-1">Expired</span>
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 text-[11px]">
                <span class="text-slate-500 truncate">{{ __('prescriptions.kpi_pending_expired_hint') }}</span>
                <span class="shrink-0 rounded-full px-2 py-0.5 font-semibold {{ $pendingExpiredDelta['class'] }}">
                    {{ $pendingExpiredDelta['text'] }}
                </span>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════
         4. PRESCRIPTION SALES TRENDS & STATUS ANALYTICS
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Trends Chart (8 cols) --}}
        <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Prescription Sales &amp; Activity Trends</h2>
                    <p class="text-xs text-slate-500">Completed prescription sales revenue (ETB), prescriptions created, and units sold</p>
                </div>
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-semibold">
                    @foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'] as $gKey => $gLabel)
                        <button type="button" wire:click="setTrendGranularity('{{ $gKey }}')"
                                class="rounded-md px-2.5 py-1 transition {{ $trendGranularity === $gKey ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                            {{ $gLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            <x-charts.line
                :labels="$trends['labels'] ?? []"
                :series="[
                    ['name' => 'Rx Sales Revenue (ETB)', 'color' => '#0d9488', 'data' => $trends['revenue_etb'] ?? []],
                ]"
                :height="220"
                value-suffix=" ETB"
                empty-text="No prescription sales revenue recorded in this period."
            />

            <div class="pt-3 border-t border-slate-100">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Prescriptions Created vs Completed Purchases vs Units Sold</h3>
                <x-charts.bar
                    :labels="$trends['labels'] ?? []"
                    :series="[
                        ['name' => 'Prescriptions Created', 'color' => '#6366f1', 'data' => $trends['rx_created'] ?? []],
                        ['name' => 'Completed Rx Sales', 'color' => '#10b981', 'data' => $trends['completed_purchases'] ?? []],
                        ['name' => 'Units Sold', 'color' => '#0284c7', 'data' => $trends['units_sold'] ?? []],
                    ]"
                    :height="190"
                    empty-text="No prescription activity recorded in this period."
                />
            </div>
        </div>

        {{-- Status Analytics + Classification Breakdown (4 cols) --}}
        <div class="lg:col-span-4 space-y-6">
            {{-- Status Analytics --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Prescription Status Overview</h2>
                    <p class="text-xs text-slate-500">Count and percentage across all lifecycle statuses</p>
                </div>

                <x-charts.doughnut
                    :items="$statusData['chart_items'] ?? []"
                    center-label="Prescriptions"
                    :center-value="number_format((int) ($statusData['total'] ?? 0))"
                />

                <div class="space-y-2 pt-2 border-t border-slate-100">
                    @foreach ($statusData['rows'] ?? [] as $stRow)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="flex items-center gap-2 font-medium text-slate-700">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $stRow['color'] }}"></span>
                                    {{ $stRow['label'] }}
                                </span>
                                <span class="font-mono font-semibold text-slate-800">
                                    {{ number_format($stRow['count']) }} <span class="text-slate-400">({{ $stRow['pct'] }}%)</span>
                                </span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full transition-all" style="width: {{ min(100, $stRow['pct']) }}%; background-color: {{ $stRow['color'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Classification Breakdown --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Purchases by Classification</h2>
                    <p class="text-xs text-slate-500">Units sold through prescriptions by drug class</p>
                </div>
                <x-charts.doughnut
                    :items="$medsData['by_classification'] ?? []"
                    center-label="Units"
                    :center-value="number_format((int) ($kpis['medicines_sold_units']['value'] ?? 0))"
                    empty-text="No classified prescription sales in this period."
                />
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════
         5. MEDICINE ANALYTICS CHARTS + ROLE-AWARE STAFF/CUSTOMER BREAKDOWNS
    ══════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Top Prescription Medicines Chart --}}
        <div class="{{ ($analytics['can_view_staff'] || $analytics['can_view_customers']) ? 'lg:col-span-6' : 'lg:col-span-12' }} rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Top Prescription Medicines</h2>
                    <p class="text-xs text-slate-500">Ranked by units sold, sales revenue, or prescribed volume</p>
                </div>
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-semibold">
                    <button type="button" wire:click="setMedicineChartMetric('qty')"
                            class="rounded-md px-2.5 py-1 {{ $medicineChartMetric === 'qty' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600' }}">Units Sold</button>
                    <button type="button" wire:click="setMedicineChartMetric('revenue')"
                            class="rounded-md px-2.5 py-1 {{ $medicineChartMetric === 'revenue' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600' }}">Revenue</button>
                    <button type="button" wire:click="setMedicineChartMetric('prescribed')"
                            class="rounded-md px-2.5 py-1 {{ $medicineChartMetric === 'prescribed' ? 'bg-white text-violet-700 shadow-xs' : 'text-slate-600' }}">Prescribed</button>
                </div>
            </div>

            <x-charts.horizontal-bar
                :items="$medicineChartItems"
                empty-text="No prescription medicine sales recorded in this period."
            />
        </div>

        @if ($analytics['can_view_staff'] || $analytics['can_view_customers'])
            <div class="lg:col-span-6 grid grid-cols-1 gap-6">
                @if ($analytics['can_view_staff'])
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Dispensing Activity by Staff / Cashier</h2>
                            <p class="text-xs text-slate-500">Completed prescription medicine units &amp; revenue per staff member</p>
                        </div>
                        <x-charts.horizontal-bar
                            :items="$analytics['staff_activity'] ?? []"
                            default-color="#0284c7"
                            empty-text="No staff dispensing activity in this period."
                        />
                    </div>
                @endif

                @if ($analytics['can_view_customers'])
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Top Prescription Customers</h2>
                            <p class="text-xs text-slate-500">Customers ranked by completed prescription purchases</p>
                        </div>
                        <x-charts.horizontal-bar
                            :items="$analytics['customer_activity'] ?? []"
                            default-color="#0d9488"
                            empty-text="No customer-linked prescription sales in this period."
                        />
                    </div>
                @endif
            </div>
        @endif
    </div>

</div>
