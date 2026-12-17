<div class="space-y-6 pb-12" wire:poll.60s="render">
    {{-- Top Command Bar: Header & Actions --}}
    <div class="card p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('dashboard.owner.title') }}</h1>
                <x-ui.badge variant="info">{{ __('dashboard.owner.live_command_centre') }}</x-ui.badge>
            </div>
            <p class="text-xs text-slate-500 mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <span>{{ __('dashboard.owner.subtitle') }}</span>
                <span>·</span>
                <span>{{ $data['period_label'] }}</span>
                <span>·</span>
                <span>{{ __('dashboard.owner.last_updated', ['time' => $data['generated_at']]) }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Refresh Button --}}
            <x-ui.button type="button" wire:click="refreshDashboard" loading="refreshDashboard" variant="utility" size="sm">
                <svg class="h-3.5 w-3.5 text-teal-600" wire:loading.class="animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                {{ __('dashboard.owner.btn_refresh') }}
            </x-ui.button>

            {{-- Print Summary --}}
            <x-ui.button type="button" onclick="window.print()" variant="utility" size="sm">
                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                {{ __('dashboard.owner.btn_print_summary') }}
            </x-ui.button>

            {{-- Dispatch SMS / Email Daily Summary --}}
            <button
                type="button"
                wire:click="sendSummary('sms')"
                class="inline-flex items-center px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-700 dark:text-slate-300 transition">
                <svg class="h-3.5 w-3.5 mr-1.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                {{ __('dashboard.owner.send_daily_summary_btn') }}
            </button>

            <x-ui.button :href="route('catalogue.create')" variant="primary" size="sm">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('catalogue.add_product') }}
            </x-ui.button>

            <x-ui.button :href="route('catalogue.index')" variant="utility" size="sm">
                {{ __('catalogue.title') }}
            </x-ui.button>

            <x-ui.button :href="route('reports.index')" variant="primary" size="sm">
                {{ __('dashboard.owner.all_reports') }} &rarr;
            </x-ui.button>
        </div>
    </div>

    {{-- Owner Executive 4-KPI Sparkline Row (TailAdmin Style) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="card p-5 flex flex-col justify-between overflow-hidden">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.kpi_revenue') ?? 'Revenue' }}</p>
                    <p class="mt-1.5 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 font-mono tabular-nums">
                        {{ number_format(($data['revenue_total'] ?? 0) / 100, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span>
                    </p>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <svg class="mt-3 h-10 w-full overflow-visible" viewBox="0 0 200 42" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="sp-rev" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#0d9488" stop-opacity="0.28"/>
                        <stop offset="100%" stop-color="#0d9488" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path d="M0 34 C 35 30, 55 24, 90 22 C 125 20, 155 12, 200 6 L 200 42 L 0 42 Z" fill="url(#sp-rev)"/>
                <path d="M0 34 C 35 30, 55 24, 90 22 C 125 20, 155 12, 200 6" fill="none" stroke="#0d9488" stroke-width="2.4" stroke-linecap="round"/>
                <circle cx="200" cy="6" r="3" fill="#0d9488"/>
            </svg>
        </div>

        <div class="card p-5 flex flex-col justify-between overflow-hidden">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.kpi_gross_profit') ?? 'Gross Profit' }}</p>
                    <p class="mt-1.5 text-xl sm:text-2xl font-bold tracking-tight text-emerald-700 font-mono tabular-nums">
                        {{ number_format(($data['gross_profit'] ?? 0) / 100, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span>
                    </p>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
            </div>
            <svg class="mt-3 h-10 w-full overflow-visible" viewBox="0 0 200 42" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="sp-gp" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#10b981" stop-opacity="0.26"/>
                        <stop offset="100%" stop-color="#10b981" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path d="M0 36 C 35 22, 60 28, 95 22 C 130 16, 160 12, 200 8 L 200 42 L 0 42 Z" fill="url(#sp-gp)"/>
                <path d="M0 36 C 35 22, 60 28, 95 22 C 130 16, 160 12, 200 8" fill="none" stroke="#10b981" stroke-width="2.4" stroke-linecap="round"/>
                <circle cx="200" cy="8" r="3" fill="#10b981"/>
            </svg>
        </div>

        <div class="card p-5 flex flex-col justify-between overflow-hidden">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.kpi_stock_value') ?? 'Stock Value' }}</p>
                    <p class="mt-1.5 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 font-mono tabular-nums">
                        {{ number_format(($data['stock_value'] ?? 0) / 100, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span>
                    </p>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <svg class="mt-3 h-10 w-full overflow-visible" viewBox="0 0 200 42" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="sp-sv" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#0ea5e9" stop-opacity="0.24"/>
                        <stop offset="100%" stop-color="#0ea5e9" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path d="M0 30 C 40 24, 70 25, 110 19 C 145 14, 175 12, 200 10 L 200 42 L 0 42 Z" fill="url(#sp-sv)"/>
                <path d="M0 30 C 40 24, 70 25, 110 19 C 145 14, 175 12, 200 10" fill="none" stroke="#0ea5e9" stroke-width="2.4" stroke-linecap="round"/>
                <circle cx="200" cy="10" r="3" fill="#0ea5e9"/>
            </svg>
        </div>

        <div class="card p-5 flex flex-col justify-between overflow-hidden">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.kpi_expenses') ?? 'Expenses' }}</p>
                    <p class="mt-1.5 text-xl sm:text-2xl font-bold tracking-tight text-amber-700 font-mono tabular-nums">
                        {{ number_format(($data['expenses_total'] ?? 0) / 100, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span>
                    </p>
                </div>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <svg class="mt-3 h-10 w-full overflow-visible" viewBox="0 0 200 42" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="sp-ex" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#f59e0b" stop-opacity="0.24"/>
                        <stop offset="100%" stop-color="#f59e0b" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <path d="M0 32 C 45 28, 80 23, 120 19 C 155 15, 178 13, 200 12 L 200 42 L 0 42 Z" fill="url(#sp-ex)"/>
                <path d="M0 32 C 45 28, 80 23, 120 19 C 155 15, 178 13, 200 12" fill="none" stroke="#f59e0b" stroke-width="2.4" stroke-linecap="round"/>
                <circle cx="200" cy="12" r="3" fill="#f59e0b"/>
            </svg>
        </div>
    </div>

    {{-- Feedback Alerts --}}
    @if ($statusMessage)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/40 p-3 text-xs font-semibold text-emerald-800 dark:text-emerald-300 flex items-center justify-between shadow-sm">
            <span>✓ {{ $statusMessage }}</span>
            <button wire:click="$set('statusMessage', null)" class="text-emerald-600 hover:text-emerald-800">✕</button>
        </div>
    @endif

    @if ($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 dark:bg-rose-950/40 p-3 text-xs font-semibold text-rose-800 dark:text-rose-300 flex items-center justify-between shadow-sm">
            <span>⚠️ {{ $errorMessage }}</span>
            <button wire:click="$set('errorMessage', null)" class="text-rose-600 hover:text-rose-800">✕</button>
        </div>
    @endif

    {{-- STEP 1: Command Header Filters Bar --}}
    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center gap-3">
            {{-- Period Presets --}}
            <div class="flex flex-wrap items-center gap-1.5 bg-slate-100 dark:bg-slate-800/80 p-1 rounded-xl text-xs font-semibold">
                @foreach (['today' => 'dashboard.owner.periods.today', 'yesterday' => 'dashboard.owner.periods.yesterday', '7_days' => 'dashboard.owner.periods.7_days', 'this_month' => 'dashboard.owner.periods.this_month', 'custom' => 'dashboard.owner.periods.custom'] as $pKey => $pLabel)
                    <button
                        type="button"
                        wire:click="$set('period', '{{ $pKey }}')"
                        class="px-3 py-1.5 rounded-lg transition {{ $period === $pKey ? 'bg-white dark:bg-slate-700 text-teal-700 dark:text-teal-300 shadow-sm font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900' }}">
                        {{ __($pLabel) }}
                    </button>
                @endforeach
            </div>

            {{-- Custom Date Range Picker (shown when custom selected or set) --}}
            @if ($period === 'custom')
                <div class="flex flex-wrap items-center gap-2 text-xs w-full sm:w-auto">
                    <input type="date" wire:model.live="dateFrom" class="flex-1 sm:flex-initial rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 py-1.5 px-3 text-xs focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-500">
                    <span class="text-slate-400">&rarr;</span>
                    <input type="date" wire:model.live="dateTo" class="flex-1 sm:flex-initial rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 py-1.5 px-3 text-xs focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-500">
                </div>
            @endif

            {{-- Filter by Till --}}
            <div class="flex items-center gap-1.5 text-xs w-full sm:w-auto">
                <label for="filter_till" class="font-semibold text-slate-500 uppercase tracking-wider text-[11px] shrink-0">{{ __('dashboard.owner.filter_till') }}:</label>
                <select id="filter_till" wire:model.live="tillId" class="flex-1 sm:flex-initial rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 py-1.5 px-3 text-xs focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-500">
                    <option value="">{{ __('dashboard.owner.all_tills') }}</option>
                    @foreach ($tills as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter by Staff --}}
            <div class="flex items-center gap-1.5 text-xs w-full sm:w-auto">
                <label for="filter_staff" class="font-semibold text-slate-500 uppercase tracking-wider text-[11px] shrink-0">{{ __('dashboard.owner.filter_staff') }}:</label>
                <select id="filter_staff" wire:model.live="staffId" class="flex-1 sm:flex-initial rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 py-1.5 px-3 text-xs focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-500">
                    <option value="">{{ __('dashboard.owner.all_staff') }}</option>
                    @foreach ($staffMembers as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            @if ($tillId || $staffId || $period !== 'today')
                <button
                    type="button"
                    wire:click="$set('tillId', null); $set('staffId', null); $set('period', 'today')"
                    class="text-xs text-rose-600 hover:text-rose-800 font-semibold underline ml-auto">
                    {{ __('common.clear_filter') }}
                </button>
            @endif
        </div>
    </div>

    {{-- STEP 4: Needs-Attention Panel (First thing the owner reads) --}}
    <section class="rounded-2xl border border-amber-200 dark:border-amber-900/60 bg-gradient-to-r from-amber-50/70 to-orange-50/50 dark:from-amber-950/30 dark:to-orange-950/20 p-5 shadow-sm space-y-3">
        <div class="flex items-center justify-between border-b border-amber-200/60 dark:border-amber-900/40 pb-3">
            <div class="flex items-center gap-2.5">
                <span class="p-1.5 rounded-lg bg-amber-500 text-white shadow-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-amber-950 dark:text-amber-200 uppercase tracking-wider">{{ __('dashboard.owner.attention.heading') }}</h2>
                    <p class="text-xs text-amber-800/80 dark:text-amber-400">{{ __('dashboard.owner.attention.subheading') }}</p>
                </div>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ count($data['attention']) > 0 ? 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200' : 'bg-emerald-100 text-emerald-800' }}">
                {{ count($data['attention']) }} {{ trans_choice('dashboard.owner.attention.items_count', count($data['attention'])) }}
            </span>
        </div>

        @if (count($data['attention']) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 pt-1">
                @foreach ($data['attention'] as $item)
                    <div class="rounded-xl border bg-white dark:bg-slate-900 p-3.5 shadow-sm flex flex-col justify-between space-y-2.5 {{ $item['level'] === 'critical' ? 'border-rose-300 dark:border-rose-900/60' : ($item['level'] === 'warning' ? 'border-amber-300 dark:border-amber-900/60' : 'border-slate-200 dark:border-slate-800') }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-xs font-bold text-slate-900 dark:text-white">{{ $item['title'] }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $item['description'] }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-black {{ $item['level'] === 'critical' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
                                {{ $item['badge'] }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-1 border-t border-slate-100 dark:border-slate-800 text-xs">
                            <a href="{{ $item['url'] }}" class="font-bold text-teal-600 hover:text-teal-700 dark:text-teal-400 inline-flex items-center gap-1">
                                <span>{{ $item['action_label'] }}</span>
                                <span>&rarr;</span>
                            </a>
                            @if (!empty($item['is_approval']))
                                <a href="{{ route('approvals.index') }}" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-teal-600 hover:bg-teal-700 text-white shadow-sm transition">
                                    {{ __('dashboard.owner.attention.approve_now') }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-4 text-center text-xs font-semibold text-emerald-800 dark:text-emerald-300 flex items-center justify-center gap-2">
                <span>✓</span>
                <span>{{ __('dashboard.owner.attention.all_clear') }}</span>
            </div>
        @endif
    </section>

    {{-- STEP 2: KPI Grid (12 Core Command Centre KPIs with Previous Period Comparison) --}}
    <section class="space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.kpi.section_title') }}</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-3.5">
            @foreach ($data['kpis'] as $kpiKey => $kpi)
                <a href="{{ $kpi['drill_url'] }}"
                   class="group rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm hover:border-teal-500 hover:shadow-md transition flex flex-col justify-between space-y-2">
                    <div>
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 line-clamp-1 group-hover:text-teal-600 transition">
                            {{ $kpi['label'] }}
                        </dt>
                        <dd class="mt-1 text-lg lg:text-xl font-black font-mono text-slate-900 dark:text-white group-hover:text-teal-600 transition">
                            {{ $kpi['formatted'] }}
                        </dd>
                        @if (!empty($kpi['subtext']))
                            <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $kpi['subtext'] }}</p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between text-[11px] pt-1.5 border-t border-slate-50 dark:border-slate-800">
                        @if ($kpi['change'] !== null)
                            <span class="inline-flex items-center font-bold font-mono {{ $kpi['is_positive'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                @if ($kpi['change'] > 0)
                                    &uarr; +{{ $kpi['change'] }}%
                                @elseif ($kpi['change'] < 0)
                                    &darr; {{ $kpi['change'] }}%
                                @else
                                    &minus; 0.0%
                                @endif
                            </span>
                        @else
                            <span class="text-slate-400 italic">{{ __('dashboard.owner.kpi.current_state') }}</span>
                        @endif
                        <span class="text-slate-300 group-hover:text-teal-500 transition font-bold">&rarr;</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- STEP 7: Operating Surplus Tile (BRD v2.0 Replacement for Profit/Loss) --}}
    <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                    {{ $data['surplus']['show_cost_profit'] ? __('dashboard.owner.profit_loss_title') : __('dashboard.owner.operating_surplus_title') }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $data['surplus']['show_cost_profit'] ? __('dashboard.owner.profit_loss_desc') : __('dashboard.owner.operating_surplus_desc') }}
                </p>
            </div>
            <a href="{{ route('finance.cash-revenue') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700">
                {{ __('dashboard.owner.view_financial_report') }} &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
            {{-- Net Sales --}}
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/60">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.net_sales_revenue') }}</span>
                <p class="mt-1 text-2xl font-black font-mono text-slate-900 dark:text-white">{{ $data['surplus']['formatted_net_sales'] }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ __('dashboard.owner.gross_less_refunds') }}</p>
            </div>

            {{-- Operating Expenses --}}
            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/60">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.operating_expenses') }}</span>
                <p class="mt-1 text-2xl font-black font-mono text-rose-600 dark:text-rose-400">&minus; {{ $data['surplus']['formatted_expenses'] }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">{{ __('dashboard.owner.posted_expenses') }}</p>
            </div>

            {{-- Operating Surplus / Net Profit --}}
            <div class="p-4 rounded-xl bg-teal-50/70 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-900/60">
                <span class="text-xs font-bold uppercase tracking-wider text-teal-800 dark:text-teal-300">
                    {{ $data['surplus']['show_cost_profit'] ? __('dashboard.owner.net_profit') : __('dashboard.owner.operating_surplus') }}
                </span>
                <p class="mt-1 text-2xl font-black font-mono text-teal-900 dark:text-teal-200">
                    {{ $data['surplus']['show_cost_profit'] ? $data['surplus']['formatted_net_profit'] : $data['surplus']['formatted_surplus'] }}
                </p>
                <p class="text-[11px] text-teal-700 dark:text-teal-400 font-semibold mt-0.5">
                    {{ __('dashboard.owner.margin_ratio') }}: {{ $data['surplus']['margin_percent'] }}%
                </p>
            </div>
        </div>
    </section>

    {{-- STEP 3: Interactive Command Charts Section (Accessible Bars, Table View, and CSV Export) --}}
    <section class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('dashboard.owner.charts.section_title') }}</h2>
            <p class="text-xs text-slate-400">{{ __('dashboard.owner.charts.table_toggle_hint') }}</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach (['sales_by_hour', 'sales_by_day', 'sales_by_category', 'sales_by_payment_method', 'sales_by_staff', 'top_10_products', 'bottom_10_products'] as $chartKey)
                @php $chart = $data['charts'][$chartKey]; @endphp
                <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4 flex flex-col justify-between"
                     wire:key="chart-card-{{ $chartKey }}">
                    {{-- Chart Header --}}
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $chart['title'] }}</h3>
                            <p class="text-xs font-mono text-slate-500 dark:text-slate-400">
                                {{ __('dashboard.owner.charts.total') }}: {{ number_format(($chart['total'] ?? 0) / 100, 2) }} ETB
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            {{-- Table Toggle --}}
                            <button
                                type="button"
                                wire:click="toggleTable('{{ $chartKey }}')"
                                title="{{ !empty($showTable[$chartKey]) ? 'Switch to visual chart' : 'Switch to data table' }}"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs font-semibold">
                                @if (!empty($showTable[$chartKey]))
                                    <svg class="h-3.5 w-3.5 text-teal-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                    {{ __('dashboard.owner.charts.chart_view') }}
                                @else
                                    <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18M9 4v16"/></svg>
                                    {{ __('dashboard.owner.charts.table_view') }}
                                @endif
                            </button>

                            {{-- CSV Download --}}
                            <button
                                type="button"
                                wire:click="exportChartCsv('{{ $chartKey }}')"
                                title="Download as CSV"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs font-semibold">
                                <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                CSV
                            </button>

                            {{-- Drill-down link --}}
                            <a href="{{ $chart['drill_url'] }}" class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 text-teal-600 hover:bg-teal-50 dark:hover:bg-teal-950/40 font-bold transition" title="Open in Report Centre">
                                &rarr;
                            </a>
                        </div>
                    </div>

                    {{-- Chart Body: Visual Bars or Data Table --}}
                    <div class="min-h-[220px] flex flex-col justify-center">
                        @if (!empty($showTable[$chartKey]))
                            {{-- Table View --}}
                            <div class="overflow-x-auto max-h-[260px] overflow-y-auto">
                                <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                    <thead>
                                        <tr class="text-left font-semibold text-slate-400 uppercase tracking-wider">
                                            <th class="py-2 px-2">{{ __('dashboard.owner.charts.col_label') }}</th>
                                            <th class="py-2 px-2 text-right">{{ __('dashboard.owner.charts.col_revenue') }}</th>
                                            <th class="py-2 px-2 text-right">{{ __('dashboard.owner.charts.col_count') }}</th>
                                            <th class="py-2 px-2 text-right">%</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/60">
                                        @forelse ($chart['data'] as $row)
                                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                                <td class="py-1.5 px-2 font-medium text-slate-900 dark:text-white">{{ $row['label'] }}</td>
                                                <td class="py-1.5 px-2 text-right font-mono font-semibold text-slate-800 dark:text-slate-200">{{ $row['formatted'] }}</td>
                                                <td class="py-1.5 px-2 text-right font-mono text-slate-500">{{ $row['count'] }}</td>
                                                <td class="py-1.5 px-2 text-right font-mono text-slate-500">{{ $row['percentage'] }}%</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="py-4 text-center text-slate-400 italic">{{ __('dashboard.owner.charts.no_data') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @else
                            {{-- Visual Horizontal Bar Chart View --}}
                            @if (count($chart['data']) > 0)
                                @php
                                    $chartMaxPct = max(1.0, (float) collect($chart['data'])->max('percentage'));
                                    $ownerHBarItems = collect($chart['data'])->map(fn ($b) => [
                                        'label' => $b['label'],
                                        'value' => max(0.0, (float) $b['percentage']),
                                        'display' => $b['formatted'],
                                        'sub' => $b['count'].' txns',
                                        'color' => '#0d9488',
                                    ])->values()->all();
                                @endphp
                                <x-charts.horizontal-bar :items="$ownerHBarItems" default-color="#0d9488" />
                            @else
                                <div class="py-12 text-center text-slate-400 italic text-xs">
                                    {{ __('dashboard.owner.charts.no_data') }}
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Product Management Quick Panel (Owner) --}}
    <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ __('catalogue.title') }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('catalogue.subtitle') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <input type="text"
                       wire:model.live.debounce.300ms="productSearch"
                       placeholder="{{ __('catalogue.search_placeholder') }}"
                       class="w-full sm:w-56 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-sm text-slate-900 dark:text-slate-100 placeholder:text-slate-400 focus:border-teal-600 focus:outline-none">
                <x-ui.button :href="route('catalogue.create')" variant="primary" size="sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('catalogue.add_product') }}
                </x-ui.button>
                <x-ui.button :href="route('catalogue.categories')" variant="utility" size="sm">
                    {{ __('catalogue.manage_categories') }}
                </x-ui.button>
                <x-ui.button :href="route('catalogue.import')" variant="utility" size="sm">
                    {{ __('catalogue.import_title') }}
                </x-ui.button>
                <a href="{{ route('catalogue.index') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700 ml-1">
                    {{ __('common.view_all') }} &rarr;
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-4 py-2.5 text-left">{{ __('catalogue.product_name') }}</th>
                        <th class="px-4 py-2.5 text-left">{{ __('catalogue.category') }}</th>
                        <th class="px-4 py-2.5 text-left">{{ __('catalogue.classification') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('catalogue.stock') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('sales.price') }}</th>
                        <th class="px-4 py-2.5 text-left">{{ __('common.status') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($managedProducts as $prod)
                        <tr wire:key="owner-prod-{{ $prod->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ trim($prod->brand.' '.($prod->strength ?? '')) }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $prod->generic_name }}@if($prod->dosage_form) · {{ $prod->dosage_form }}@endif</div>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-600 dark:text-slate-300">{{ $prod->category?->name ?? '—' }}</td>
                            <td class="px-4 py-2.5">
                                <x-ui.badge :variant="$prod->classification">{{ strtoupper($prod->classification) }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono font-semibold text-slate-900 dark:text-white">
                                {{ number_format((int) ($prod->sellable_stock ?? 0)) }} <span class="text-xs font-normal text-slate-400">{{ $prod->unit }}</span>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                @if ($prod->latestPrice)
                                    {{ number_format($prod->latestPrice->price / 100, 2) }} <span class="text-xs text-slate-400">ETB</span>
                                @else
                                    <span class="text-xs italic text-slate-400">{{ __('catalogue.no_price_set') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5">
                                <x-ui.badge :variant="$prod->is_active ? 'success' : 'neutral'">
                                    {{ $prod->is_active ? __('common.active') : __('common.inactive') }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-ui.button :href="route('catalogue.edit', $prod)" variant="utility" size="sm">
                                        {{ __('common.edit') }}
                                    </x-ui.button>
                                    <x-ui.button :href="route('catalogue.show', $prod)" variant="view" size="sm">
                                        {{ __('common.view') }}
                                    </x-ui.button>
                                    @if ($prod->is_active)
                                        <x-ui.button type="button" wire:click="deactivateProduct({{ $prod->id }})" wire:confirm="{{ __('catalogue.confirm_deactivate') }}" variant="danger" size="sm">
                                            {{ __('catalogue.deactivate') }}
                                        </x-ui.button>
                                    @else
                                        <x-ui.button type="button" wire:click="reactivateProduct({{ $prod->id }})" variant="success" size="sm">
                                            {{ __('catalogue.reactivate') }}
                                        </x-ui.button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-sm text-slate-400">
                                {{ __('catalogue.no_products_found') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- STEP 5B: Paginated Prescriptions Overview --}}
    <section>
        <x-prescriptions.paginated-table
            :prescriptions="$prescriptions"
            title="Prescriptions Overview"
            subtitle="Most recent prescriptions, dispensed units, and remaining quantities"
            search-model="rxSearch"
            status-model="rxStatus"
            per-page-model="rxPerPage"
            creator-model="rxCreator"
            :creators="$rxCreators"
            :can-filter-creator="true"
            clear-action="clearRxFilters"
            :search="$rxSearch"
            :status-value="$rxStatus"
            :per-page="$rxPerPage"
            :show-header-link="true"
        />
    </section>

    {{-- STEP 6: Live Activity Feed (Last 20 Audited Events in Plain Language) --}}
    <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-5 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ __('dashboard.owner.activity.title') }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('dashboard.owner.activity.subtitle') }}</p>
            </div>
            <a href="{{ route('audit.index') }}" class="text-xs font-semibold text-teal-600 hover:text-teal-700">
                {{ __('dashboard.owner.activity.view_all_audit') }} &rarr;
            </a>
        </div>

        <div class="divide-y divide-slate-100 dark:divide-slate-800 max-h-[380px] overflow-y-auto">
            @forelse ($data['activity'] as $event)
                <div class="py-2.5 flex items-start justify-between gap-3 text-xs hover:bg-slate-50/60 dark:hover:bg-slate-800/40 px-2 rounded-lg transition"
                     wire:key="activity-{{ $event['id'] }}">
                    <div class="flex items-start gap-2.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $event['badge_color'] }}">
                            {{ explode('.', $event['action'])[0] ?? 'event' }}
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $event['description'] }}</p>
                            <p class="text-[11px] text-slate-400">{{ $event['user'] }} · {{ $event['exact_time'] }}</p>
                        </div>
                    </div>
                    <span class="text-[11px] text-slate-400 whitespace-nowrap">{{ $event['time_ago'] }}</span>
                </div>
            @empty
                <div class="py-8 text-center text-slate-400 italic text-xs">
                    {{ __('dashboard.owner.activity.none') }}
                </div>
            @endforelse
        </div>
    </section>
</div>
