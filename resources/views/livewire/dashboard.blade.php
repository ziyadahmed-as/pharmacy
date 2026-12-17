<div class="space-y-6">
    {{-- Header --}}
    <div class="card p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('dashboard.welcome', ['name' => $user->name]) }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __("dashboard.signed_in_as", ["username" => $user->username]) }} &middot;
                    {{ __("dashboard.acting_as") }} <span class="badge badge-info">{{ $actingRole?->label() }}</span> &middot;
                    {{ __('dashboard.last_login') }} {{ local_time($user->last_login_at) }}
                </p>
            </div>
            @if ($user->hasPermission('shifts.open') || $user->hasPermission('tills.manage') || $user->hasPermission('catalogue.manage'))
                <div class="flex flex-wrap items-center gap-2">
                    @if ($user->hasPermission('catalogue.manage'))
                        <x-ui.button :href="route('catalogue.create')" variant="primary">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            {{ __('catalogue.add_product') }}
                        </x-ui.button>
                        <x-ui.button :href="route('catalogue.index')" variant="utility">
                            {{ __('catalogue.title') }}
                        </x-ui.button>
                    @endif
                    @if ($user->hasPermission('shifts.open'))
                        @if ($activeShift)
                            <x-ui.button :href="route('pos.sale')" variant="primary">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                {{ __('dashboard.btn_pos') }}
                            </x-ui.button>
                            <x-ui.button :href="route('shifts.close')" variant="secondary">
                                {{ __('dashboard.btn_close_shift') }}
                            </x-ui.button>
                        @else
                            <x-ui.button :href="route('shifts.open')" variant="primary">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                {{ __('dashboard.btn_open_shift') }}
                            </x-ui.button>
                        @endif
                    @endif
                    @if ($user->hasPermission('tills.manage'))
                        <x-ui.button :href="route('tills.index')" variant="utility">
                            {{ __('shifts.manage_tills') }}
                        </x-ui.button>
                    @endif
                </div>
            @endif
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

                    <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-6">
                        <div class="text-left sm:text-right">
                            <p class="text-xs uppercase font-semibold text-emerald-800">{{ __('dashboard.stat_shift_sales_count') }}</p>
                            <p class="text-lg font-bold font-mono text-emerald-950">{{ $activeShiftStats['sales_count'] ?? 0 }}</p>
                        </div>
                        <div class="text-left sm:text-right">
                            <p class="text-xs uppercase font-semibold text-emerald-800">{{ __('dashboard.stat_shift_sales_total') }}</p>
                            <p class="text-lg font-bold font-mono text-emerald-950">{{ number_format(($activeShiftStats['sales_total'] ?? 0) / 100, 2) }} ETB</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <a href="{{ route('pos.sale') }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                                {{ __('dashboard.btn_pos') }}
                            </a>
                            <a href="{{ route('shifts.close') }}" class="px-3 py-1.5 border border-emerald-300 hover:bg-emerald-100 text-emerald-900 rounded-lg text-xs font-semibold transition">
                                {{ __('dashboard.btn_close_shift') }}
                            </a>
                            @if ($user->hasPermission('tills.manage'))
                                <a href="{{ route('tills.index') }}" class="px-3 py-1.5 border border-emerald-200 bg-white/80 hover:bg-white text-emerald-900 rounded-lg text-xs font-semibold transition">
                                    {{ __('nav.tills') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($tills->isNotEmpty())
                    <div class="mt-4 pt-3 border-t border-emerald-200/80">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-900">{{ __('nav.tills') }}</span>
                            <span class="text-[11px] text-emerald-700">
                                {{ $tills->filter(fn ($t) => $t->activeShift === null)->count() }}/{{ $tills->count() }} {{ __('shifts.available') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            @foreach ($tills as $till)
                                @php $occ = $till->activeShift; @endphp
                                <div class="rounded-lg border px-3 py-2 text-xs {{ $occ ? 'border-emerald-200 bg-white/80' : 'border-emerald-200/70 bg-white/50' }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-900 truncate">{{ $till->name }}</span>
                                        @if ($occ)
                                            <span class="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700">🔒 {{ __('shifts.occupied') }}</span>
                                        @else
                                            <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">🟢 {{ __('shifts.available') }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-1 text-[11px] text-slate-500 truncate">
                                        {{ $occ ? __('shifts.in_use_by', ['user' => $occ->user?->name ?? '—']) : __('shifts.ready_to_open') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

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
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('shifts.open') }}" class="inline-flex items-center px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-lg text-xs font-semibold transition shadow-sm">
                            {{ __('dashboard.btn_open_shift') }} &rarr;
                        </a>
                        @if ($user->hasPermission('tills.manage'))
                            <a href="{{ route('tills.index') }}" class="inline-flex items-center px-3 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-xs font-semibold transition">
                                {{ __('shifts.manage_tills') }}
                            </a>
                        @endif
                    </div>
                </div>

                @if ($tills->isNotEmpty())
                    <div class="pt-3 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('nav.tills') }}</span>
                            <span class="text-[11px] text-slate-500">
                                {{ $tills->filter(fn ($t) => $t->activeShift === null)->count() }}/{{ $tills->count() }} {{ __('shifts.available') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            @foreach ($tills as $till)
                                @php $occ = $till->activeShift; @endphp
                                @if ($occ)
                                    <div class="rounded-lg border border-slate-200 bg-slate-50/80 px-3 py-2 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-slate-800 truncate">{{ $till->name }}</span>
                                            <span class="shrink-0 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-semibold text-rose-700">🔒 {{ __('shifts.occupied') }}</span>
                                        </div>
                                        <div class="mt-1 text-[11px] text-slate-500 truncate">{{ __('shifts.in_use_by', ['user' => $occ->user?->name ?? '—']) }}</div>
                                    </div>
                                @else
                                    <a href="{{ route('shifts.open') }}" class="rounded-lg border border-emerald-200 bg-emerald-50/40 px-3 py-2 text-xs hover:border-teal-500 hover:bg-teal-50/40 transition block">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-slate-900 truncate">{{ $till->name }}</span>
                                            <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">🟢 {{ __('shifts.available') }}</span>
                                        </div>
                                        <div class="mt-1 text-[11px] text-teal-700 font-medium">{{ __('shifts.ready_to_open') }} &rarr;</div>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Target Progress when shift is not open --}}
                @if ($salesTargetProgress)
                    <div class="pt-3 border-t border-slate-100">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs mb-1.5">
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
                <div class="card p-5">
                    <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_today_revenue') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold font-mono tabular-nums text-emerald-600">
                        {{ number_format(($stats['today_sales_revenue'] ?? 0) / 100, 2) }} <span class="text-xs font-sans font-medium text-slate-500">ETB</span>
                    </dd>
                    <p class="mt-1.5 text-xs text-slate-400">{{ $stats['today_sales_count'] ?? 0 }} completed sales today</p>
                </div>

                <a href="{{ route('shifts.open') }}" class="card p-5 hover:border-teal-500 transition group">
                    <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_open_shifts_count') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums text-slate-900 group-hover:text-teal-600 transition">{{ $stats['open_shifts_count'] ?? 0 }}</dd>
                    <p class="mt-1.5 text-xs text-slate-400">Currently active cashier shifts</p>
                </a>
            @endif

            {{-- Owner & Pharmacy Manager: Stock Out Alerts (< 10 sellable units) | Staff: Pending Verification --}}
            @if ($user->hasAnyRole(['owner', 'pharmacy_manager']))
                @php
                    $stockOutCount = (int) ($stats['stock_out_alerts_count'] ?? 0);
                    $stockOutZero = (int) ($stats['stock_out_zero_count'] ?? 0);
                @endphp
                <a href="{{ route('inventory.alerts') }}"
                   class="rounded-2xl border {{ $stockOutZero > 0 ? 'border-rose-300 bg-rose-50/40' : ($stockOutCount > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200 bg-white') }} p-5 shadow-xs hover:border-rose-500 transition group">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_stock_out_alerts') }}</dt>
                        @if ($stockOutCount > 0)
                            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ $stockOutZero > 0 ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $stockOutZero > 0 ? $stockOutZero.' out of stock' : $stockOutCount.' < 10 units' }}
                            </span>
                        @endif
                    </div>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums {{ $stockOutZero > 0 ? 'text-rose-600' : ($stockOutCount > 0 ? 'text-amber-600' : 'text-emerald-600') }} transition">
                        {{ number_format($stockOutCount) }}
                    </dd>
                    <p class="mt-1.5 text-xs {{ $stockOutCount > 0 ? 'text-slate-600 truncate' : 'text-slate-400' }}">
                        {{ $stockOutCount > 0 && ! empty($stats['stock_out_summary']) ? $stats['stock_out_summary'] : __('dashboard.stat_stock_out_subtitle') }}
                    </p>
                </a>
            @elseif ($user->hasPermission('prescriptions.view'))
                <a href="{{ route('prescriptions.index') }}" class="card p-5 hover:border-teal-500 transition group">
                    <div class="flex items-center justify-between">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_pending_verification') }}</dt>
                        @if (($stats['pending_verification_count'] ?? 0) > 0)
                            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-100 text-amber-800">
                                {{ $stats['pending_verification_count'] }} pending
                            </span>
                        @endif
                    </div>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums text-amber-600 group-hover:text-amber-700 transition">{{ number_format($stats['pending_verification_count'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-slate-400">Awaiting clinical verification</p>
                </a>
            @endif

            @if ($user->hasPermission('prescriptions.view'))
                <a href="{{ route('prescriptions.index') }}" class="card p-5 hover:border-teal-500 transition group">
                    <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_ready_dispense') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums text-teal-600 group-hover:text-teal-700 transition">{{ number_format($stats['ready_dispense_count'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-slate-400">{{ $stats['today_dispensed_count'] ?? 0 }} dispensed today</p>
                </a>
            @endif

            {{-- Inventory: Products --}}
            @if ($user->hasPermission('catalogue.view'))
                <a href="{{ route('catalogue.index') }}" class="card p-5 hover:border-teal-500 transition group">
                    <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_products') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums text-slate-900 group-hover:text-teal-600 transition">{{ number_format($stats['products_count'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-slate-400">Active catalogue items</p>
                </a>
            @endif

            {{-- Inventory: Alerts --}}
            @if ($user->hasPermission('stock.view'))
                @php
                    $lowQtyAlertCount = \Illuminate\Support\Facades\Schema::hasTable('stock_alerts')
                        ? \App\Models\StockAlert::where('status', 'active')
                            ->where('type', 'low_stock')
                            ->where('dedupe_key', 'like', 'low-qty-product-%')
                            ->count()
                        : 0;
                @endphp
                <a href="{{ route('inventory.alerts') }}" class="rounded-2xl border {{ ($stats['active_alerts_count'] ?? 0) > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200 bg-white' }} p-5 shadow-xs hover:border-amber-500 transition group">
                    <div class="flex items-center justify-between">
                        <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_alerts') }}</dt>
                        <div class="flex items-center gap-1.5">
                            @if (($stats['critical_alerts_count'] ?? 0) > 0)
                                <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-rose-100 text-rose-800">
                                    {{ $stats['critical_alerts_count'] }} critical
                                </span>
                            @endif
                            @if ($lowQtyAlertCount > 0)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-bold rounded-full bg-amber-100 text-amber-800" title="{{ $lowQtyAlertCount }} product(s) have 10 or fewer units in stock">
                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                    {{ $lowQtyAlertCount }} &le;10 units
                                </span>
                            @endif
                        </div>
                    </div>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums {{ ($stats['active_alerts_count'] ?? 0) > 0 ? 'text-amber-600' : 'text-slate-400' }} group-hover:text-amber-700 transition">{{ number_format($stats['active_alerts_count'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-slate-400">Stock reorder &amp; expiry alerts</p>
                </a>

                {{-- Quarantine Stock --}}
                <a href="{{ route('inventory.quarantine') }}" class="card p-5 hover:border-amber-500 transition group">
                    <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_quarantine') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums text-slate-700 group-hover:text-amber-600 transition">{{ number_format($stats['quarantine_quantity'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-slate-400">Units in isolation</p>
                </a>
            @endif

            {{-- Inventory: Total Left Units, Expiring 90d, Expired/Quarantine & Stock Value --}}
            @if ($user->hasPermission('stock.view'))
                <a href="{{ route('inventory.stock') }}" class="rounded-2xl border border-teal-200 bg-teal-50/60 p-5 shadow-xs hover:border-teal-500 transition group">
                    <dt class="text-[11px] font-semibold text-teal-700 uppercase tracking-wider">{{ __('catalogue.total_left_units_kpi') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold font-mono tabular-nums text-teal-900">{{ number_format($stats['total_left_units'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-teal-700/80">{{ __('catalogue.title') }}</p>
                </a>

                <a href="{{ route('inventory.expiry-stock') }}" class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 shadow-xs hover:border-amber-500 transition group">
                    <dt class="text-[11px] font-semibold text-amber-800 uppercase tracking-wider">{{ __('catalogue.expiring_90_units_kpi') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold font-mono tabular-nums text-amber-900">{{ number_format($stats['expiring_90_units'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-amber-700/80">{{ __('catalogue.expiry_stock_filter') ?? 'Near expiry' }}</p>
                </a>

                <a href="{{ route('inventory.quarantine') }}" class="rounded-2xl border border-rose-200 bg-rose-50/70 p-5 shadow-xs hover:border-rose-500 transition group">
                    <dt class="text-[11px] font-semibold text-rose-700 uppercase tracking-wider">{{ __('catalogue.card_expired_quarantine') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold font-mono tabular-nums text-rose-900">{{ number_format($stats['expired_quarantine_units'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-rose-700/80">Units in isolation</p>
                </a>
            @endif

            @if ($user->hasPermission('cost.view'))
                <a href="{{ route('inventory.stock') }}" class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-5 shadow-xs hover:border-indigo-500 transition group">
                    <dt class="text-[11px] font-semibold text-indigo-700 uppercase tracking-wider">{{ __('catalogue.card_total_stock_value') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold font-mono tabular-nums text-indigo-900">{{ number_format(($stats['total_stock_value'] ?? 0) / 100, 2) }} <span class="text-xs font-semibold">ETB</span></dd>
                    <p class="mt-1.5 text-xs text-indigo-700/80">{{ __('catalogue.card_at_risk_value') }}: {{ number_format(($stats['expiring_90_value'] ?? 0) / 100, 2) }} ETB</p>
                </a>
            @endif

            {{-- Pending Receipts --}}
            @if ($user->hasPermission('stock.receipt.confirm'))
                <a href="{{ route('inventory.receipts.index') }}" class="card p-5 hover:border-teal-500 transition group">
                    <dt class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">{{ __('dashboard.stat_pending_receipts') }}</dt>
                    <dd class="mt-2 text-xl sm:text-2xl font-bold tabular-nums text-teal-600 group-hover:text-teal-700 transition">{{ number_format($stats['pending_receipts_count'] ?? 0) }}</dd>
                    <p class="mt-1.5 text-xs text-slate-400">Goods receipts to confirm</p>
                </a>
            @endif
        </div>
    @endif

    {{-- Quick Action Hub --}}
    <div class="card p-6 space-y-4">
        {{-- Sales by Shift Summary Card (Owner & Manager) --}}
    @if ($user->canAccessBusinessData() && $user->hasPermission('approvals.process'))
        @php
            $shiftSales = \App\Models\Sale::query()
                ->where('status', 'completed')
                ->whereDate('created_at', today())
                ->whereNotNull('shift_id')
                ->selectRaw('shift_id, COUNT(*) as tx_count, SUM(total) as total_sum')
                ->groupBy('shift_id')
                ->with(['shift.till', 'shift.user'])
                ->get();
        @endphp
        <div class="card p-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('shifts.shift_sales_summary') ?? 'Sales by Shift (Today)' }}</h2>
                    <p class="text-xs text-slate-500">{{ now()->format('Y-m-d') }}</p>
                </div>
                <x-ui.badge variant="info">{{ $shiftSales->count() }} {{ __('shifts.shifts') ?? 'Shifts' }}</x-ui.badge>
            </div>
            @if ($shiftSales->isEmpty())
                <p class="text-xs text-slate-400 py-3">{{ __('dashboard.no_sales_yet') }}</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($shiftSales as $ss)
                        @php
                            $openFloat = ($ss->shift?->opening_float ?? 0) / 100;
                            $soldTotal = $ss->total_sum / 100;
                            $isClosed = (bool) $ss->shift?->closed_at;
                        @endphp
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900 truncate">{{ $ss->shift?->till?->name ?? 'Shift' }}</div>
                                    <div class="text-[11px] text-slate-500 truncate">{{ $ss->shift?->user?->name ?? 'â€”' }} Â· {{ $ss->tx_count }} {{ __('dashboard.stat_shift_sales_count') }}</div>
                                </div>
                                <x-ui.badge :variant="$isClosed ? 'neutral' : 'success'">{{ $isClosed ? __('common.inactive') : __('common.active') }}</x-ui.badge>
                            </div>
                            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/70 text-[11px]">
                                <div>
                                    <span class="text-slate-400 block">Cash Open</span>
                                    <span class="font-mono font-semibold text-slate-700">{{ number_format($openFloat, 2) }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">Sold</span>
                                    <span class="font-mono font-semibold text-brand-700">{{ number_format($soldTotal, 2) }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-slate-400 block">Shift Total</span>
                                    <span class="font-mono font-bold text-slate-900">{{ number_format($openFloat + $soldTotal, 2) }} ETB</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Revenue Analytics: Daily, Weekly & Monthly (Owner & Manager) --}}
    @if ($user->canAccessBusinessData() && $user->hasPermission('approvals.process'))
        @php
            $revDaily   = \App\Models\Sale::where('status', 'completed')->whereDate('created_at', today())->sum('total') / 100;
            $revWeekly  = \App\Models\Sale::where('status', 'completed')->where('created_at', '>=', now()->startOfWeek())->sum('total') / 100;
            $revMonthly = \App\Models\Sale::where('status', 'completed')->where('created_at', '>=', now()->startOfMonth())->sum('total') / 100;
        @endphp
        <div class="card p-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">{{ __('nav.reports') }} â€” Revenue Summary</h2>
                    <p class="text-xs text-slate-500">Daily, Weekly &amp; Monthly Completed Sales</p>
                </div>
                <x-ui.button :href="route('reports.index')" variant="utility" size="sm">
                    {{ __('nav.reports') }} &rarr;
                </x-ui.button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Daily ({{ now()->format('M d') }})</span>
                    <p class="mt-1.5 text-xl font-bold font-mono tabular-nums text-slate-900">{{ number_format($revDaily, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span></p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Weekly (This Week)</span>
                    <p class="mt-1.5 text-xl font-bold font-mono tabular-nums text-teal-700">{{ number_format($revWeekly, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span></p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Monthly ({{ now()->format('M Y') }})</span>
                    <p class="mt-1.5 text-xl font-bold font-mono tabular-nums text-emerald-700">{{ number_format($revMonthly, 2) }} <span class="text-xs font-normal text-slate-400">ETB</span></p>
                </div>
            </div>
        </div>
    @endif

    {{-- 7-Day Sales Revenue Trend Graph (Owner & Manager only) --}}
    @if ($user->canAccessBusinessData() && $user->hasAnyRole(['owner', 'pharmacy_manager']))
        @php
            $salesByDay = \App\Models\Sale::where('status', 'completed')
                ->where('created_at', '>=', now()->subDays(6)->startOfDay())
                ->selectRaw('DATE(created_at) as day, SUM(total) as total')
                ->groupBy('day')
                ->pluck('total', 'day');

            $days = collect(range(6, 0))->map(fn ($d) => now()->subDays($d));
            $trendLabels = $days->map(fn ($d) => $d->format('M d'))->all();
            $values = $days->map(fn ($d) => round((($salesByDay[$d->toDateString()] ?? 0) / 100), 2))->all();
        @endphp
        <div class="card p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ __('dashboard.stat_today_revenue') }} — 7-Day Trend</h2>
                    <p class="text-xs text-slate-500">{{ now()->subDays(6)->format('M d') }} – {{ now()->format('M d, Y') }}</p>
                </div>
                <span class="inline-flex items-center rounded-full bg-teal-50 border border-teal-200 px-3 py-1 text-xs font-mono font-bold text-teal-700 tabular-nums">
                    {{ number_format(array_sum($values), 2) }} ETB
                </span>
            </div>
            <x-charts.line
                :labels="$trendLabels"
                :series="[['name' => __('dashboard.stat_today_revenue'), 'color' => '#0d9488', 'data' => $values]]"
                :height="215"
                value-suffix=" ETB"
                :show-zero-baseline="true"
            />
        </div>
    @endif
    @if ($user->canAccessBusinessData() && $recentSales->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">{{ __('dashboard.recent_sales_title') }}</h2>
                <div class="flex items-center gap-3">
                    <a href="{{ route('sales.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                        {{ __('nav.sales_receipts') }} &rarr;
                    </a>
                    @if ($user->hasPermission('shifts.open'))
                        <a href="{{ route('pos.sale') }}" class="text-xs font-medium text-teal-600 hover:text-teal-700">
                            {{ __('dashboard.btn_pos') }} &rarr;
                        </a>
                    @endif
                </div>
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
                                    {{ $sale->completed_at ? $sale->completed_at->format('H:i') : 'ÃƒÂ¢Ã¢â€šÂ¬Ã¢â‚¬Â' }}
                                </td>
                                <td class="px-6 py-3.5 text-right text-xs whitespace-nowrap space-x-2">
                                    <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 font-semibold">
                                        Receipt
                                    </a>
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
    @endif

    {{-- Product Management Panel (Pharmacy Manager & Owner) --}}
    @if ($user->canAccessBusinessData() && $user->hasPermission('catalogue.manage'))
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ __('catalogue.title') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('catalogue.subtitle') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text"
                           wire:model.live.debounce.300ms="productSearch"
                           placeholder="{{ __('catalogue.search_placeholder') }}"
                           class="w-full sm:w-56 rounded-lg border border-slate-300 px-3 py-1.5 text-sm placeholder:text-slate-400 focus:border-teal-600 focus:outline-none">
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
                    <a href="{{ route('catalogue.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900 ml-1">
                        {{ __('common.view_all') }} &rarr;
                    </a>
                </div>
            </div>

            @if (session()->has('product_status'))
                <div class="mx-6 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs font-medium text-emerald-800" role="status">
                    {{ session('product_status') }}
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-3 text-left">{{ __('catalogue.product_name') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('catalogue.category') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('catalogue.classification') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('catalogue.stock') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('sales.price') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('common.status') }}</th>
                            <th class="px-6 py-3 text-right">{{ __('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($managedProducts as $prod)
                            <tr wire:key="dash-prod-{{ $prod->id }}" class="hover:bg-slate-50/70 transition">
                                <td class="px-6 py-3">
                                    <div class="font-semibold text-slate-900">{{ trim($prod->brand.' '.($prod->strength ?? '')) }}</div>
                                    <div class="text-xs text-slate-500">{{ $prod->generic_name }}@if($prod->dosage_form) · {{ $prod->dosage_form }}@endif</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">{{ $prod->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :variant="$prod->classification">{{ strtoupper($prod->classification) }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">
                                    {{ number_format((int) ($prod->sellable_stock ?? 0)) }} <span class="text-xs font-normal text-slate-400">{{ $prod->unit }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-800 whitespace-nowrap">
                                    @if ($prod->latestPrice)
                                        {{ number_format($prod->latestPrice->price / 100, 2) }} <span class="text-xs text-slate-400">ETB</span>
                                    @else
                                        <span class="text-xs italic text-slate-400">{{ __('catalogue.no_price_set') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :variant="$prod->is_active ? 'success' : 'neutral'">
                                        {{ $prod->is_active ? __('common.active') : __('common.inactive') }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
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
                                <td colspan="7" class="px-6 py-8 text-center text-sm text-slate-400">
                                    {{ __('catalogue.no_products_found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Recent Prescriptions (Role-Scoped & Paginated) --}}
    @if ($prescriptions !== null)
        <x-prescriptions.paginated-table
            :prescriptions="$prescriptions"
            title="{{ $canFilterRxCreator ? 'Recent Prescriptions' : 'My POS Prescriptions' }}"
            subtitle="{{ $canFilterRxCreator ? 'Latest prescriptions across the pharmacy' : 'Prescriptions you created during your POS sales' }}"
            search-model="rxSearch"
            status-model="rxStatus"
            per-page-model="rxPerPage"
            creator-model="rxCreator"
            :creators="$rxCreators"
            :can-filter-creator="$canFilterRxCreator"
            clear-action="clearRxFilters"
            :search="$rxSearch"
            :status-value="$rxStatus"
            :per-page="$rxPerPage"
            :show-header-link="true"
        />
    @endif

    {{-- On Duty Today (Staff Roster) --}}
    @if ($user->canAccessBusinessData())
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-slate-900">{{ __('roster.on_duty_today') }}</h2>
                    @if ($onDutyToday->isNotEmpty())
                        <span class="inline-flex items-center rounded-full bg-teal-50 px-2 py-0.5 text-xs font-semibold text-teal-700 ring-1 ring-teal-600/20">
                            {{ $onDutyToday->count() }}
                        </span>
                    @endif
                </div>
                @if (\Illuminate\Support\Facades\Route::has('roster.index'))
                    <a href="{{ route('roster.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-900">
                        {{ __('roster.title') }} &rarr;
                    </a>
                @endif
            </div>
            @if ($onDutyToday->isNotEmpty())
                <div class="divide-y divide-slate-100">
                    @foreach ($onDutyToday as $entry)
                        <div class="px-6 py-3 flex items-center justify-between gap-3 text-xs hover:bg-slate-50/70 transition">
                            <div>
                                <div class="font-semibold text-slate-900">{{ $entry->staff?->name }}</div>
                                <div class="text-slate-500 font-mono">{{ $entry->formatted_start_time }} &ndash; {{ $entry->formatted_end_time }}</div>
                            </div>
                            <div>
                                @if ($entry->till)
                                    <span class="inline-flex items-center rounded-full bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-800 ring-1 ring-teal-600/20">
                                        {{ $entry->till->name }}
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">{{ __('roster.no_till') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="px-6 py-4 text-xs text-slate-500 italic">{{ __('roster.no_one_on_duty') }}</p>
            @endif
        </div>
    @endif

    {{-- System Status & Capabilities --}}
    <div class="grid gap-4 md:grid-cols-2">
        @php
            $cards = [
                ['key' => 'operations', 'allowed' => $user->canAccessBusinessData()],
                ['key' => 'management', 'allowed' => $user->hasAnyRole(['pharmacy_manager', 'owner'])],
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
