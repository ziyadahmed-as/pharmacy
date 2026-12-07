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
        'sales' => __('reports.category_sales'),
        'inventory' => __('reports.category_inventory'),
        'finance' => __('reports.category_finance'),
        'compliance' => __('reports.category_compliance'),
        'audit' => __('reports.category_audit'),
        'staff' => __('reports.category_staff'),
        default => ucfirst($cat),
    };
@endphp

<div class="space-y-6">
    {{-- Page Header --}}
    <div class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-xs lg:flex-row lg:items-center lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-xl font-bold tracking-tight text-gray-900">{{ __('reports.title') }}</h1>
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                    {{ $totalReportCount }} Reports
                </span>
                @if ($analytics)
                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                        {{ $analytics['period_from'] }} to {{ $analytics['period_to'] }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-gray-500">{{ __('reports.subtitle') }}</p>
            @if ($isStaff)
                <p class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 border border-amber-200">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ __('reports.staff_scope_notice') }}
                </p>
            @endif
        </div>

        {{-- Report Search --}}
        <div class="w-full lg:w-80">
            <div class="relative">
                <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                </svg>
                <input type="text"
                       wire:model.live.debounce.250ms="search"
                       placeholder="{{ __('reports.search_placeholder') }}"
                       class="w-full rounded-lg border border-gray-300 bg-gray-50 py-2 pl-9 pr-8 text-sm text-gray-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20" />
                @if ($search !== '')
                    <button type="button" wire:click="$set('search', '')" class="absolute right-2.5 top-2.5 text-gray-400 hover:text-gray-600" title="Clear search">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Category Navigation Pills --}}
    <div class="flex flex-wrap items-center gap-2">
        <button type="button"
                wire:click="selectCategory('all')"
                class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $selectedCategory === 'all' ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}">
            <span>Overview &amp; {{ __('reports.cat_all') }}</span>
            <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $selectedCategory === 'all' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">{{ $totalReportCount }}</span>
        </button>

        @foreach ($allCategories as $catKey => $reps)
            @php $activePill = $selectedCategory === $catKey; @endphp
            <button type="button"
                    wire:click="selectCategory('{{ $catKey }}')"
                    class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $activePill ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50' }}">
                <span>{{ $catLabel($catKey) }}</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $activePill ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">{{ $categoryCounts[$catKey] ?? count($reps) }}</span>
            </button>
        @endforeach
    </div>

    {{-- =====================================================================
         REPORTS OVERVIEW DASHBOARD (visible on Overview / All without search)
         ===================================================================== --}}
    @if ($showOverviewDashboard && $analytics)
        @php $kpis = $analytics['kpis']; @endphp

        {{-- Dashboard Filter Bar --}}
        <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-xs lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['today' => __('reports.today'), 'yesterday' => __('reports.yesterday'), 'week' => __('reports.this_week'), 'month' => __('reports.this_month'), 'year' => __('reports.this_year'), 'custom' => 'Custom'] as $pKey => $pLabel)
                    <button type="button"
                            wire:click="setPeriod('{{ $pKey }}')"
                            class="rounded-md px-2.5 py-1 text-xs font-medium transition {{ $period === $pKey ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        {{ $pLabel }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($period === 'custom')
                    <input type="date" wire:model.live="startDate" class="rounded-md border border-gray-300 px-2.5 py-1 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none">
                    <span class="text-xs text-gray-400">to</span>
                    <input type="date" wire:model.live="endDate" class="rounded-md border border-gray-300 px-2.5 py-1 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none">
                @endif

                <select wire:model.live="categoryId" class="rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none">
                    <option value="">{{ __('reports.all_categories') }}</option>
                    @foreach ($categoriesList as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="groupBy" class="rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs text-gray-700 focus:border-indigo-500 focus:outline-none">
                    <option value="day">{{ __('reports.group_day') }}</option>
                    <option value="week">{{ __('reports.group_week') }}</option>
                    <option value="month">{{ __('reports.group_month') }}</option>
                </select>

                @if ($period !== 'month' || $categoryId !== '' || $groupBy !== 'day')
                    <button type="button" wire:click="resetDashboardFilters" class="rounded-md border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 hover:bg-gray-50">
                        Reset
                    </button>
                @endif
            </div>
        </div>

        {{-- A. KPI Summary Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {{-- 1. Total Sales Revenue --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Total Sales Revenue</span>
                    <span class="rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-700">Gross</span>
                </div>
                <div class="mt-2 text-lg font-bold text-gray-900">{{ $fmtEtb($kpis['gross_sales']) }}</div>
                <div class="mt-1 text-xs text-gray-500">{{ number_format($kpis['sales_count']) }} completed sales</div>
            </div>

            {{-- 2. Net Sales Revenue --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Net Sales Revenue</span>
                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">After Returns</span>
                </div>
                <div class="mt-2 text-lg font-bold text-emerald-700">{{ $fmtEtb($kpis['net_sales']) }}</div>
                <div class="mt-1 text-xs text-gray-500">{{ $analytics['period_from'] }} – {{ $analytics['period_to'] }}</div>
            </div>

            {{-- 3. Total Sales Transactions --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Total Sales Transactions</span>
                    <span class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">POS</span>
                </div>
                <div class="mt-2 text-lg font-bold text-gray-900">{{ number_format($kpis['sales_count']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Avg ticket: {{ $kpis['sales_count'] > 0 ? $fmtEtb((int) round($kpis['gross_sales'] / $kpis['sales_count'])) : '0.00 ETB' }}</div>
            </div>

            {{-- 4. Total Returns and Refunds --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Returns &amp; Refunds</span>
                    <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">{{ number_format($kpis['refunds_count']) }} tx</span>
                </div>
                <div class="mt-2 text-lg font-bold text-rose-600">{{ $fmtEtb($kpis['refunds_total']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Approved &amp; completed returns</div>
            </div>

            {{-- 5. Total Products --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Total Products</span>
                    <span class="rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-700">Catalogue</span>
                </div>
                <div class="mt-2 text-lg font-bold text-gray-900">{{ number_format($kpis['total_products']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Active SKUs in scope</div>
            </div>

            {{-- 6. Total Stock on Hand --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Total Stock on Hand</span>
                    <span class="rounded bg-teal-50 px-1.5 py-0.5 text-[10px] font-semibold text-teal-700">Sellable</span>
                </div>
                <div class="mt-2 text-lg font-bold text-gray-900">{{ number_format($kpis['total_stock_units']) }} units</div>
                <div class="mt-1 text-xs text-gray-500">Unexpired sellable inventory</div>
            </div>

            {{-- 7. Near-Expiry Products --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Near-Expiry Products</span>
                    <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">&le; 90 Days</span>
                </div>
                <div class="mt-2 text-lg font-bold text-amber-700">{{ number_format($kpis['near_expiry_products']) }}</div>
                <div class="mt-1 text-xs text-gray-500">
                    <a href="{{ route('reports.run', ['type' => 'inventory_near_expiry']) }}" class="text-indigo-600 hover:underline">View near-expiry report &rarr;</a>
                </div>
            </div>

            {{-- 8. Expired Stock --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Expired Stock</span>
                    <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">Quarantine</span>
                </div>
                <div class="mt-2 text-lg font-bold text-rose-700">{{ number_format($kpis['expired_units']) }} units</div>
                <div class="mt-1 text-xs text-gray-500">
                    <a href="{{ route('reports.run', ['type' => 'inventory_expired']) }}" class="text-indigo-600 hover:underline">View expired stock &rarr;</a>
                </div>
            </div>

            {{-- 9. Total Inventory Selling Value --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Inventory Selling Value</span>
                    <span class="rounded bg-teal-50 px-1.5 py-0.5 text-[10px] font-semibold text-teal-700">Retail</span>
                </div>
                <div class="mt-2 text-lg font-bold text-gray-900">{{ $fmtEtb($kpis['inventory_selling_value']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Sellable batch valuation</div>
            </div>

            {{-- 10. Prescription Sales --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Prescription Sales</span>
                    <span class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700">Rx</span>
                </div>
                <div class="mt-2 text-lg font-bold text-gray-900">{{ number_format($kpis['rx_sales_count']) }}</div>
                <div class="mt-1 text-xs text-gray-500">Completed Rx orders/lines</div>
            </div>

            {{-- 11. Controlled Drug Transactions --}}
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs">
                <div class="flex items-center justify-between text-xs font-medium text-gray-500">
                    <span>Controlled Drug Tx</span>
                    <span class="rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">Statutory</span>
                </div>
                <div class="mt-2 text-lg font-bold text-gray-900">{{ number_format($kpis['cdr_transactions']) }}</div>
                <div class="mt-1 text-xs text-gray-500">
                    <a href="{{ route('reports.run', ['type' => 'compliance_controlled_drugs']) }}" class="text-indigo-600 hover:underline">Controlled register &rarr;</a>
                </div>
            </div>

            {{-- 12. Inventory Purchase Value & Gross Profit (Cost-authorized roles only) --}}
            @if ($analytics['can_view_cost'])
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/40 p-4 shadow-xs">
                    <div class="flex items-center justify-between text-xs font-medium text-indigo-800">
                        <span>Inventory Purchase Value</span>
                        <span class="rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-semibold text-indigo-800">Cost</span>
                    </div>
                    <div class="mt-2 text-lg font-bold text-indigo-950">{{ $fmtEtb($kpis['inventory_cost_value']) }}</div>
                    <div class="mt-1 text-xs text-indigo-700">
                        Gross Profit (period): <strong>{{ $fmtEtb($kpis['gross_profit']) }}</strong>
                    </div>
                </div>
            @endif
        </div>

        {{-- Interactive Analytics Domain Tabs --}}
        <div class="rounded-xl border border-gray-200 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-5 py-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" wire:click="setAnalyticsTab('sales')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $analyticsTab === 'sales' ? 'bg-indigo-50 text-indigo-700' : 'text-gray-600 hover:bg-gray-100' }}">
                        Sales &amp; Revenue
                    </button>
                    <button type="button" wire:click="setAnalyticsTab('inventory')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $analyticsTab === 'inventory' ? 'bg-teal-50 text-teal-700' : 'text-gray-600 hover:bg-gray-100' }}">
                        Inventory &amp; Stock
                    </button>
                    @if (! $isStaff)
                        <button type="button" wire:click="setAnalyticsTab('finance')"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $analyticsTab === 'finance' ? 'bg-emerald-50 text-emerald-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            Finance &amp; Cash
                        </button>
                    @endif
                    <button type="button" wire:click="setAnalyticsTab('compliance')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $analyticsTab === 'compliance' ? 'bg-amber-50 text-amber-700' : 'text-gray-600 hover:bg-gray-100' }}">
                        Compliance &amp; Regulatory
                    </button>
                    @if (! $isStaff)
                        <button type="button" wire:click="setAnalyticsTab('staff')"
                                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $analyticsTab === 'staff' ? 'bg-purple-50 text-purple-700' : 'text-gray-600 hover:bg-gray-100' }}">
                            Staff &amp; Performance
                        </button>
                    @endif
                </div>
                <span class="text-xs text-gray-400">Live database figures</span>
            </div>

            <div class="p-5">
                {{-- TAB 1: SALES & REVENUE ANALYTICS --}}
                @if ($analyticsTab === 'sales')
                    @php
                        $sData = $analytics['sales'];
                        $trendLabels = array_map(fn ($r) => $r['label'], $sData['trend'] ?? []);
                        $trendSeries = [
                            ['name' => 'Gross Sales (ETB)', 'color' => '#4F46E5', 'data' => array_map(fn ($r) => round($r['gross'] / 100, 2), $sData['trend'] ?? [])],
                            ['name' => 'Net Sales (ETB)', 'color' => '#10B981', 'data' => array_map(fn ($r) => round($r['net'] / 100, 2), $sData['trend'] ?? [])],
                            ['name' => 'Returns (ETB)', 'color' => '#EF4444', 'data' => array_map(fn ($r) => round($r['refunds'] / 100, 2), $sData['trend'] ?? [])],
                        ];
                        $catDoughnut = array_map(fn ($c) => [
                            'label' => $c['label'],
                            'value' => round($c['revenue'] / 100, 2),
                            'display' => $fmtEtb($c['revenue']),
                            'pct' => $c['pct'],
                            'color' => $c['color'],
                        ], $sData['by_category'] ?? []);
                        $topProdItems = array_map(fn ($p) => [
                            'label' => $p['label'],
                            'value' => $topMeasure === 'quantity' ? $p['qty'] : round($p['revenue'] / 100, 2),
                            'display' => $topMeasure === 'quantity' ? (number_format($p['qty']) . ' units') : $fmtEtb($p['revenue']),
                            'sub' => $topMeasure === 'quantity' ? $fmtEtb($p['revenue']) : (number_format($p['qty']) . ' units'),
                            'color' => '#4F46E5',
                        ], $sData['top_products'] ?? []);
                        $payLabels = array_map(fn ($pm) => $pm['label'], $sData['payment_methods'] ?? []);
                        $paySeries = [[
                            'name' => 'Collected (ETB)',
                            'color' => '#0D9488',
                            'data' => array_map(fn ($pm) => round($pm['amount'] / 100, 2), $sData['payment_methods'] ?? []),
                        ]];
                    @endphp
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-8">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Sales Revenue Trend</h3>
                                    <p class="text-xs text-gray-500">Gross sales, returns, and net sales grouped {{ $groupBy }}</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'sales_summary']) }}" class="text-xs font-medium text-indigo-600 hover:underline">Open report &rarr;</a>
                            </div>
                            <x-charts.line :labels="$trendLabels" :series="$trendSeries" value-suffix=" ETB" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-4">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Sales by Category</h3>
                                    <p class="text-xs text-gray-500">Revenue share</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'sales_by_category']) }}" class="text-xs font-medium text-indigo-600 hover:underline">Report &rarr;</a>
                            </div>
                            <x-charts.doughnut :items="$catDoughnut" center-label="Net / Gross" :center-value="$fmtEtb($sData['gross_sales'])" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-6">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Top-Selling Products</h3>
                                    <p class="text-xs text-gray-500">Ranked by {{ $topMeasure === 'quantity' ? 'units sold' : 'sales revenue' }}</p>
                                </div>
                                <div class="inline-flex rounded-md border border-gray-200 bg-gray-50 p-0.5 text-[11px] font-medium">
                                    <button type="button" wire:click="$set('topMeasure', 'revenue')"
                                            class="rounded px-2 py-0.5 {{ $topMeasure === 'revenue' ? 'bg-white text-indigo-700 shadow-xs' : 'text-gray-600' }}">Revenue</button>
                                    <button type="button" wire:click="$set('topMeasure', 'quantity')"
                                            class="rounded px-2 py-0.5 {{ $topMeasure === 'quantity' ? 'bg-white text-indigo-700 shadow-xs' : 'text-gray-600' }}">Quantity</button>
                                </div>
                            </div>
                            <x-charts.horizontal-bar :items="$topProdItems" default-color="#4F46E5" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-6">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Payment Method Breakdown</h3>
                                    <p class="text-xs text-gray-500">Tender amounts &amp; transaction counts</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'sales_by_payment_method']) }}" class="text-xs font-medium text-indigo-600 hover:underline">Report &rarr;</a>
                            </div>
                            <x-charts.bar :labels="$payLabels" :series="$paySeries" value-suffix=" ETB" />
                        </div>
                    </div>

                {{-- TAB 2: INVENTORY & STOCK ANALYTICS --}}
                @elseif ($analyticsTab === 'inventory')
                    @php
                        $inv = $analytics['inventory'];
                        $sc = $inv['status_counts'] ?? [];
                        $statusItems = [
                            ['label' => 'In Stock', 'value' => (int) ($sc['in_stock'] ?? 0), 'display' => ($sc['in_stock'] ?? 0) . ' SKUs', 'color' => '#10B981'],
                            ['label' => 'Low Stock', 'value' => (int) ($sc['low_stock'] ?? 0), 'display' => ($sc['low_stock'] ?? 0) . ' SKUs', 'color' => '#F59E0B'],
                            ['label' => 'Out of Stock', 'value' => (int) ($sc['out_of_stock'] ?? 0), 'display' => ($sc['out_of_stock'] ?? 0) . ' SKUs', 'color' => '#64748B'],
                            ['label' => 'Near Expiry', 'value' => (int) ($sc['near_expiry'] ?? 0), 'display' => ($sc['near_expiry'] ?? 0) . ' SKUs', 'color' => '#F97316'],
                            ['label' => 'Expired Batches', 'value' => (int) ($sc['expired'] ?? 0), 'display' => ($sc['expired'] ?? 0) . ' SKUs', 'color' => '#EF4444'],
                        ];
                        $eb = $inv['expiry_buckets'] ?? [];
                        $expLabels = ['Expired', '0-30 Days', '31-60 Days', '61-90 Days', '90+ Days'];
                        $expSeries = [[
                            'name' => 'Units',
                            'color' => '#F59E0B',
                            'data' => [
                                (int) ($eb['expired'] ?? 0),
                                (int) ($eb['d30'] ?? 0),
                                (int) ($eb['d60'] ?? 0),
                                (int) ($eb['d90'] ?? 0),
                                (int) ($eb['gt90'] ?? 0),
                            ],
                        ]];
                        $mv = $inv['movements'] ?? [];
                        $mvItems = [
                            ['label' => 'Purchases Received', 'value' => (int) ($mv['purchase'] ?? 0), 'display' => number_format((int) ($mv['purchase'] ?? 0)) . ' units', 'color' => '#0D9488'],
                            ['label' => 'Sales Issued', 'value' => (int) ($mv['sale'] ?? 0), 'display' => number_format((int) ($mv['sale'] ?? 0)) . ' units', 'color' => '#4F46E5'],
                            ['label' => 'Customer Returns', 'value' => (int) ($mv['return'] ?? 0), 'display' => number_format((int) ($mv['return'] ?? 0)) . ' units', 'color' => '#3B82F6'],
                            ['label' => 'Adjustments', 'value' => (int) ($mv['adjustment'] ?? 0), 'display' => number_format((int) ($mv['adjustment'] ?? 0)) . ' units', 'color' => '#F59E0B'],
                            ['label' => 'Disposals', 'value' => (int) ($mv['disposal'] ?? 0), 'display' => number_format((int) ($mv['disposal'] ?? 0)) . ' units', 'color' => '#EF4444'],
                        ];
                    @endphp
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-5">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Stock Health Distribution</h3>
                                    <p class="text-xs text-gray-500">Product counts across inventory states</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'inventory_current_stock']) }}" class="text-xs font-medium text-teal-700 hover:underline">Stock report &rarr;</a>
                            </div>
                            <x-charts.doughnut :items="$statusItems" center-label="Active SKUs" :center-value="number_format($inv['total_products'])" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-7">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Expiry Exposure Timeline</h3>
                                    <p class="text-xs text-gray-500">Batch units segmented by days remaining to expiry</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'inventory_near_expiry']) }}" class="text-xs font-medium text-teal-700 hover:underline">Near expiry &rarr;</a>
                            </div>
                            <x-charts.bar :labels="$expLabels" :series="$expSeries" value-suffix=" units" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-5">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Stock Movements (Last 30 Days)</h3>
                                    <p class="text-xs text-gray-500">Ledger volume by movement type</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'inventory_ledger']) }}" class="text-xs font-medium text-teal-700 hover:underline">Ledger &rarr;</a>
                            </div>
                            <x-charts.horizontal-bar :items="$mvItems" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-7">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Fast-Moving vs Slow-Moving Inventory</h3>
                                    <p class="text-xs text-gray-500">Velocity in the selected period</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'product_movement']) }}" class="text-xs font-medium text-teal-700 hover:underline">Full analysis &rarr;</a>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-700">Fast Movers</div>
                                    <div class="space-y-2">
                                        @forelse ($inv['fast_movers'] ?? [] as $fm)
                                            <div class="flex items-center justify-between rounded-md bg-emerald-50/60 px-2.5 py-1.5 text-xs">
                                                <span class="truncate font-medium text-gray-800">{{ $fm['label'] }}</span>
                                                <span class="shrink-0 font-mono font-semibold text-emerald-700">{{ $fm['qty_sold'] }} sold ({{ $fm['stock'] }} left)</span>
                                            </div>
                                        @empty
                                            <p class="text-xs text-gray-400">No fast movers recorded in this period.</p>
                                        @endforelse
                                    </div>
                                </div>
                                <div>
                                    <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-amber-700">Slow Movers</div>
                                    <div class="space-y-2">
                                        @forelse ($inv['slow_movers'] ?? [] as $sm)
                                            <div class="flex items-center justify-between rounded-md bg-amber-50/60 px-2.5 py-1.5 text-xs">
                                                <span class="truncate font-medium text-gray-800">{{ $sm['label'] }}</span>
                                                <span class="shrink-0 font-mono font-semibold text-amber-800">{{ $sm['qty_sold'] }} sold ({{ $sm['stock'] }} left)</span>
                                            </div>
                                        @empty
                                            <p class="text-xs text-gray-400">No inventory items available.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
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
                            'label' => $e['label'],
                            'value' => round($e['amount'] / 100, 2),
                            'display' => $fmtEtb($e['amount']),
                            'color' => '#F59E0B',
                        ], $fin['expenses_by_category'] ?? []);
                        $cashItems = [
                            ['label' => 'Cash Tender', 'value' => round(($fin['cash_total'] ?? 0) / 100, 2), 'display' => $fmtEtb($fin['cash_total'] ?? 0), 'color' => '#10B981'],
                            ['label' => 'Digital / Card / Bank', 'value' => round(($fin['other_payments_total'] ?? 0) / 100, 2), 'display' => $fmtEtb($fin['other_payments_total'] ?? 0), 'color' => '#6366F1'],
                        ];
                    @endphp
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-7">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Revenue, Expenses &amp; Operating Position</h3>
                                    <p class="text-xs text-gray-500">Outstanding Credit Receivables: <strong>{{ $fmtEtb($fin['credit_outstanding'] ?? 0) }}</strong></p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'expenses_by_category']) }}" class="text-xs font-medium text-emerald-700 hover:underline">Expenses report &rarr;</a>
                            </div>
                            <x-charts.bar :labels="$finLabels" :series="$finSeries" value-suffix=" ETB" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-5">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Cash vs Non-Cash Collection</h3>
                                    <p class="text-xs text-gray-500">Shift settlement split</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'cash_shift_summary']) }}" class="text-xs font-medium text-emerald-700 hover:underline">Shift summary &rarr;</a>
                            </div>
                            <x-charts.doughnut :items="$cashItems" center-label="Total" :center-value="$fmtEtb(($fin['cash_total'] ?? 0) + ($fin['other_payments_total'] ?? 0))" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-12">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-gray-900">Expenses Breakdown by Category</h3>
                                <a href="{{ route('reports.run', ['type' => 'credit_ageing']) }}" class="text-xs font-medium text-emerald-700 hover:underline">View Credit Ageing &rarr;</a>
                            </div>
                            <x-charts.horizontal-bar :items="$expItems" empty-text="No posted expenses recorded in this period." />
                        </div>
                    </div>

                {{-- TAB 4: COMPLIANCE & REGULATORY ANALYTICS --}}
                @elseif ($analyticsTab === 'compliance')
                    @php
                        $comp = $analytics['compliance'];
                        $rx = $comp['rx_status'] ?? [];
                        $rxItems = [
                            ['label' => 'Verified', 'value' => (int) ($rx['verified'] ?? 0), 'display' => (int) ($rx['verified'] ?? 0) . ' Rx', 'color' => '#3B82F6'],
                            ['label' => 'Partially Dispensed', 'value' => (int) ($rx['partial'] ?? 0), 'display' => (int) ($rx['partial'] ?? 0) . ' Rx', 'color' => '#F59E0B'],
                            ['label' => 'Fully Dispensed', 'value' => (int) ($rx['full'] ?? 0), 'display' => (int) ($rx['full'] ?? 0) . ' Rx', 'color' => '#10B981'],
                            ['label' => 'Pending Verification', 'value' => (int) ($rx['pending'] ?? 0), 'display' => (int) ($rx['pending'] ?? 0) . ' Rx', 'color' => '#6B7280'],
                        ];
                        $cdrLabels = ['Receipts', 'Sales / Dispenses'];
                        $cdrSeries = [[
                            'name' => 'CDR Entries',
                            'color' => '#D97706',
                            'data' => [(int) ($comp['cdr_receipts'] ?? 0), (int) ($comp['cdr_sales'] ?? 0)],
                        ]];
                    @endphp
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-6">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Prescription Dispensing Status</h3>
                                    <p class="text-xs text-gray-500">Rx units sold in period: <strong>{{ number_format($comp['rx_units_sold'] ?? 0) }}</strong></p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'compliance_prescriptions']) }}" class="text-xs font-medium text-amber-700 hover:underline">Rx Log &rarr;</a>
                            </div>
                            <x-charts.doughnut :items="$rxItems" center-label="Total Rx" :center-value="number_format(array_sum($rx))" />
                        </div>

                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-6">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Controlled Drug Register Activity</h3>
                                    <p class="text-xs text-gray-500">Total statutory entries: <strong>{{ number_format($comp['cdr_total'] ?? 0) }}</strong></p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'compliance_controlled_drugs']) }}" class="text-xs font-medium text-amber-700 hover:underline">Register &rarr;</a>
                            </div>
                            <x-charts.bar :labels="$cdrLabels" :series="$cdrSeries" />
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:col-span-12">
                            <div class="rounded-lg border border-amber-200 bg-amber-50/40 p-3.5">
                                <div class="text-xs font-medium text-amber-800">Recalled Batches Tracked</div>
                                <div class="mt-1 text-lg font-bold text-gray-900">{{ number_format($comp['recalled_batches'] ?? 0) }}</div>
                            </div>
                            <div class="rounded-lg border border-rose-200 bg-rose-50/40 p-3.5">
                                <div class="text-xs font-medium text-rose-800">Open Quarantine Quantity</div>
                                <div class="mt-1 text-lg font-bold text-gray-900">{{ number_format($comp['open_quarantine_qty'] ?? 0) }} units</div>
                            </div>
                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5">
                                <div class="text-xs font-medium text-gray-600">Approved Disposals (Period)</div>
                                <div class="mt-1 text-lg font-bold text-gray-900">{{ number_format($comp['disposals_qty'] ?? 0) }} units</div>
                            </div>
                        </div>
                    </div>

                {{-- TAB 5: STAFF & PERFORMANCE ANALYTICS --}}
                @elseif ($analyticsTab === 'staff' && ! $isStaff)
                    @php
                        $staffRows = $analytics['staff'] ?? [];
                        $staffBars = array_map(fn ($sr) => [
                            'label' => $sr['name'],
                            'value' => round($sr['net_sales'] / 100, 2),
                            'display' => $fmtEtb($sr['net_sales']),
                            'sub' => $sr['worked_label'] . ' · ' . $sr['sales_count'] . ' sales',
                            'color' => '#7C3AED',
                        ], $staffRows);
                    @endphp
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                        <div class="rounded-lg border border-gray-200 p-4 lg:col-span-5">
                            <div class="mb-3 flex items-center justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Net Sales by Staff Member</h3>
                                    <p class="text-xs text-gray-500">Top revenue contributors</p>
                                </div>
                                <a href="{{ route('reports.run', ['type' => 'staff_performance']) }}" class="text-xs font-medium text-purple-700 hover:underline">Full Staff Report &rarr;</a>
                            </div>
                            <x-charts.horizontal-bar :items="$staffBars" default-color="#7C3AED" />
                        </div>

                        <div class="overflow-x-auto rounded-lg border border-gray-200 lg:col-span-7">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-gray-50 text-left font-semibold uppercase tracking-wider text-gray-500">
                                    <tr>
                                        <th class="px-3.5 py-2.5">Staff Member</th>
                                        <th class="px-3.5 py-2.5">Working Time</th>
                                        <th class="px-3.5 py-2.5 text-right">Sales</th>
                                        <th class="px-3.5 py-2.5 text-right">Units</th>
                                        <th class="px-3.5 py-2.5 text-right">Rx Dispensed</th>
                                        <th class="px-3.5 py-2.5 text-right">Net Sales</th>
                                        @if ($analytics['can_view_cost'])
                                            <th class="px-3.5 py-2.5 text-right">Owner Profit</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @forelse ($staffRows as $sr)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-3.5 py-2.5 font-medium text-gray-900">{{ $sr['name'] }}</td>
                                            <td class="px-3.5 py-2.5 font-mono text-gray-600">{{ $sr['worked_label'] }}</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono">{{ number_format($sr['sales_count']) }}</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono">{{ number_format($sr['units_sold']) }}</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono">{{ number_format($sr['dispensed_count']) }}</td>
                                            <td class="px-3.5 py-2.5 text-right font-mono font-semibold text-gray-900">{{ $fmtEtb($sr['net_sales']) }}</td>
                                            @if ($analytics['can_view_cost'])
                                                <td class="px-3.5 py-2.5 text-right font-mono font-semibold text-emerald-700">{{ $fmtEtb($sr['profit']) }}</td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-4 py-6 text-center text-gray-400">No active staff metrics found for this period.</td>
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
    @if ($showOverviewDashboard && (! empty($starredReports) || ! empty($recentReports)))
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @if (! empty($starredReports))
                <div class="rounded-xl border border-amber-200/80 bg-white p-4 shadow-xs">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-amber-700">{{ __('reports.starred_reports') }}</h2>
                        <span class="text-xs text-gray-400">{{ count($starredReports) }} pinned</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($starredReports as $rep)
                            <a href="{{ route('reports.run', ['type' => $rep->key()]) }}"
                               class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50/50 px-3 py-1.5 text-xs font-medium text-gray-800 hover:border-amber-400 hover:bg-amber-50">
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
                        <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500">{{ __('reports.recently_run') }}</h2>
                        <span class="text-xs text-gray-400">Last {{ count($recentReports) }}</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($recentReports as $rep)
                            <a href="{{ route('reports.run', ['type' => $rep->key()]) }}"
                               class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 hover:border-indigo-300 hover:bg-indigo-50/40 hover:text-indigo-700">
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
                <h2 class="text-sm font-bold text-gray-900">{{ $catLabel($selectedCategory) }}</h2>
                <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-indigo-700 border border-indigo-200">
                    {{ count($categories[$selectedCategory] ?? []) }} reports
                </span>
            </div>
            <button type="button" wire:click="selectCategory('all')" class="text-xs font-semibold text-indigo-700 hover:underline">
                &larr; Back to Overview Dashboard
            </button>
        </div>
    @endif

    @forelse ($categories as $category => $reports)
        @php
            $meta = $catMeta[$category] ?? ['badge' => 'bg-gray-100 text-gray-700 border-gray-200', 'dot' => 'bg-gray-500'];
        @endphp
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full {{ $meta['dot'] }}"></span>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-gray-700">{{ $catLabel($category) }}</h2>
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600">{{ count($reports) }}</span>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($reports as $rep)
                    @php
                        $isFav = in_array($rep->key(), $favKeys, true);
                        $audience = $audienceMap[$rep->key()] ?? 'Authorized Roles';
                    @endphp
                    <div class="group flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-4 shadow-xs transition hover:border-indigo-300 hover:shadow-md">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[10px] font-semibold {{ $meta['badge'] }}">
                                        {{ $catLabel($category) }}
                                    </span>
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-600">
                                        {{ $audience }}
                                    </span>
                                    @if ($rep->isSensitive())
                                        <span class="inline-flex items-center rounded-md bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700">
                                            Audited
                                        </span>
                                    @endif
                                </div>

                                <button type="button"
                                        wire:click="toggleFavourite('{{ $rep->key() }}')"
                                        title="{{ $isFav ? 'Remove from favourites' : 'Add to favourites' }}"
                                        class="rounded-md p-1 text-base leading-none transition {{ $isFav ? 'text-amber-500 hover:text-amber-600' : 'text-gray-300 hover:text-amber-400' }}">
                                    {{ $isFav ? '★' : '☆' }}
                                </button>
                            </div>

                            <h3 class="mt-2.5 text-sm font-bold text-gray-900 group-hover:text-indigo-700">
                                <a href="{{ route('reports.run', ['type' => $rep->key()]) }}" class="hover:underline">
                                    {{ $rep->name() }}
                                </a>
                            </h3>
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500">
                                {{ $rep->description() }}
                            </p>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3">
                            <span class="font-mono text-[11px] text-gray-400">{{ $rep->key() }}</span>
                            <a href="{{ route('reports.run', ['type' => $rep->key()]) }}"
                               class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-600 hover:text-white">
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
            <h3 class="text-sm font-semibold text-gray-900">{{ __('reports.no_reports_found') }}</h3>
            <p class="mt-1 text-xs text-gray-500">{{ __('reports.no_reports_desc') }}</p>
            @if ($search !== '' || $selectedCategory !== 'all')
                <button type="button"
                        wire:click="$set('search', ''); $set('selectedCategory', 'all')"
                        class="mt-3 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                    Show all reports
                </button>
            @endif
        </div>
    @endforelse
</div>
