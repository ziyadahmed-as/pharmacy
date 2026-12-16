<div class="space-y-6">
    {{-- Top navigation & action header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('reports.index') }}" class="inline-flex items-center text-sm font-medium text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                    <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    {{ __('reports.back_to_reports') }}
                </a>
                <span class="text-slate-300 dark:text-slate-700">•</span>
                <span class="rounded-md bg-teal-50 px-2.5 py-0.5 text-xs font-semibold uppercase tracking-wider text-teal-700 dark:bg-teal-950/60 dark:text-teal-300">
                    {{ $definition->category() }}
                </span>
            </div>
            <h1 class="mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                {{ $definition->name() }}
            </h1>
            <p class="mt-1 text-sm sm:text-base text-slate-500 dark:text-slate-400">
                {{ $definition->description() }}
            </p>
        </div>

        {{-- Export, Print & Schedule Actions --}}
        @php
            $exportParams = array_filter([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'group_by' => $groupBy,
                'search' => $search,
                'category_id' => $categoryId,
                'user_id' => $userId,
                'till_id' => $tillId,
                'product_id' => $productId,
                'status' => $status,
                'batch_id' => $batchId,
                'batch_no' => $batchNo,
                'method' => $method,
                'threshold_days' => $thresholdDays,
                'customer_id' => $customerId,
                'reason' => $reason,
                'action' => $action,
                'month' => $month,
                'sub_report' => $activeSubReport,
            ]);
        @endphp
        <div class="flex flex-wrap items-center gap-2">
            {{-- Timing indicator (NFR-1) --}}
            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-3 py-2 text-sm font-mono text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                <svg class="h-4 w-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ $renderDurationMs }} ms
            </span>

            {{-- Quick Export dropdown --}}
            <a
                href="{{ route('reports.export', array_merge(['type' => $type, 'format' => 'csv'], $exportParams)) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                CSV
            </a>

            <a
                href="{{ route('reports.export', array_merge(['type' => $type, 'format' => 'excel'], $exportParams)) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                <svg class="h-4 w-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Excel
            </a>

            <a
                href="{{ route('reports.export', array_merge(['type' => $type, 'format' => 'pdf'], $exportParams)) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
            >
                <svg class="h-4 w-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                PDF
            </a>

            <a
                href="{{ route('reports.print', array_merge(['type' => $type], $exportParams)) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-800 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                {{ __('reports.print') }}
            </a>

            {{-- Queue Export button for large runs --}}
            <button
                type="button"
                wire:click="queueExport('csv')"
                class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300"
                title="Process export in the background and receive notification"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                </svg>
                Queue Export
            </button>

            {{-- Owner Schedule Modal trigger (STEP 5) --}}
            @if ($isOwner)
                <button
                    type="button"
                    wire:click="$toggle('showScheduleModal')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-purple-200 bg-purple-50 px-3.5 py-2 text-sm font-semibold text-purple-700 hover:bg-purple-100 dark:border-purple-900 dark:bg-purple-950/60 dark:text-purple-300"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Schedule Send
                </button>
            @endif
        </div>
    </div>

    {{-- =====================================================================
         SUB-REPORT TABS (consolidated reports only)
         Renders a tab strip when $isConsolidated === true, allowing users to
         switch between the constituent report definitions without leaving the page.
         ===================================================================== --}}
    @if ($isConsolidated && count($tabs) > 1)
        @php
            // Colour palette indexed by the consolidated report's category
            $tabCat = $definition->category();
            $tabActiveClass = match ($tabCat) {
                'sales'      => 'border-b-2 border-indigo-600 text-indigo-700 bg-indigo-50/60',
                'inventory'  => 'border-b-2 border-teal-600 text-teal-700 bg-teal-50/60',
                'finance'    => 'border-b-2 border-emerald-600 text-emerald-700 bg-emerald-50/60',
                'compliance' => 'border-b-2 border-amber-600 text-amber-700 bg-amber-50/60',
                'audit'      => 'border-b-2 border-rose-600 text-rose-700 bg-rose-50/60',
                'staff'      => 'border-b-2 border-purple-600 text-purple-700 bg-purple-50/60',
                default      => 'border-b-2 border-slate-600 text-slate-700 bg-slate-50/60',
            };
        @endphp
        <div class="rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900 overflow-hidden">
            {{-- Tab strip --}}
            <div class="flex overflow-x-auto border-b border-slate-200 dark:border-slate-800">
                @foreach ($tabs as $tab)
                    <button
                        type="button"
                        wire:click="setSubReport('{{ $tab['key'] }}')"
                        class="flex shrink-0 items-center gap-2 px-4 py-3 text-sm font-semibold transition whitespace-nowrap
                               {{ $activeSubReport === $tab['key']
                                    ? $tabActiveClass
                                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800' }}"
                    >
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>
            {{-- Active tab description --}}
            @php
                $activeMeta = collect($tabs)->firstWhere('key', $activeSubReport) ?? $tabs[0] ?? [];
            @endphp
            @if (! empty($activeMeta['description']))
                <div class="px-4 py-3 text-sm text-slate-600 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 bg-slate-50/40">
                    {{ $activeMeta['description'] }}
                </div>
            @endif
        </div>
    @endif

    {{-- Feedback alert message --}}
    @if ($feedbackMessage)
        <div class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300 flex items-center justify-between">
            <span>{{ $feedbackMessage }}</span>
            <button type="button" wire:click="$set('feedbackMessage', null)" class="text-teal-600 hover:text-teal-800 text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- Common Filter Panel (STEP 3) --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 space-y-4">
        {{-- Quick Date Range Shortcuts (shown only when report supports date_range) --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-3 dark:border-slate-800">
            @if (! empty($availableFilters['date_range']))
                <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 mr-1">
                    {{ __('reports.presets') }}:
                </span>
                <button
                    type="button"
                    wire:click="setToday"
                    class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $mode === 'day' && $startDate === business_date() ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    {{ __('reports.preset_today') }}
                </button>
                <button
                    type="button"
                    wire:click="setYesterday"
                    class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $mode === 'day' && $startDate !== business_date() ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    {{ __('reports.preset_yesterday') }}
                </button>
                <button
                    type="button"
                    wire:click="setThisWeek"
                    class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $mode === 'week' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    {{ __('reports.preset_this_week') }}
                </button>
                <button
                    type="button"
                    wire:click="setThisMonth"
                    class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $mode === 'month' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    {{ __('reports.preset_this_month') }}
                </button>
                <button
                    type="button"
                    wire:click="setThisYear"
                    class="rounded-lg px-3 py-1.5 text-sm font-semibold transition {{ $mode === 'year' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300' }}"
                >
                    {{ __('reports.preset_this_year') }}
                </button>
            @else
                <span class="text-sm font-semibold text-slate-500 dark:text-slate-400 mr-1">
                    Filters
                </span>
            @endif

            <button
                type="button"
                wire:click="applyFilters"
                class="rounded-lg bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 transition"
            >
                Apply
            </button>

            @if ($hasActiveFilters)
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-sm font-semibold text-rose-700 hover:bg-rose-100 transition"
                >
                    {{ __('common.clear_filter') }} &times;
                </button>
            @endif

            {{-- Saved Presets Dropdown --}}
            @if ($savedFilters->isNotEmpty())
                <div class="ml-auto flex items-center gap-1.5 text-sm">
                    <span class="text-slate-400">Saved:</span>
                    <select
                        wire:change="loadSavedFilter($event.target.value)"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800"
                    >
                        <option value="">Load Preset...</option>
                        @foreach ($savedFilters as $sf)
                            <option value="{{ $sf->name }}">{{ $sf->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>

        {{-- Dynamic filter inputs tailored to $availableFilters --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            @if (! empty($availableFilters['date_range']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        {{ __('reports.from_date') }}
                    </label>
                    <input
                        type="date"
                        wire:model.live="startDate"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        {{ __('reports.to_date') }}
                    </label>
                    <input
                        type="date"
                        wire:model.live="endDate"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </div>
            @endif

            @if (! empty($availableFilters['month']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Month
                    </label>
                    <input
                        type="month"
                        wire:model.live="month"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </div>
            @endif

            @if (! empty($availableFilters['group_by']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        {{ __('reports.group_by') }}
                    </label>
                    <select
                        wire:model.live="groupBy"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        @foreach (is_array($availableFilters['group_by']) ? $availableFilters['group_by'] : ['day', 'week', 'month', 'year'] as $gb)
                            <option value="{{ $gb }}">{{ ucfirst($gb) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['till_id']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Shift
                    </label>
                    <select
                        wire:model.live="tillId"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">All Shifts</option>
                        @foreach ($tills as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['user_id']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        {{ __('reports.staff_member') }}
                    </label>
                    <select
                        wire:model.live="userId"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">{{ __('reports.all_staff') }}</option>
                        @foreach ($staffUsers as $sUser)
                            <option value="{{ $sUser->id }}">{{ $sUser->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['category_id']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        {{ __('reports.category') }}
                    </label>
                    <select
                        wire:model.live="categoryId"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">{{ __('reports.all_categories') }}</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['product_id']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Product
                    </label>
                    <select
                        wire:model.live="productId"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">All Products</option>
                        @foreach ($products as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->brand }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['customer_id']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Customer
                    </label>
                    <select
                        wire:model.live="customerId"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">All Customers</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['batch_no']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Batch #
                    </label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="batchNo"
                        placeholder="Batch number..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </div>
            @endif

            @if (! empty($availableFilters['method']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Payment Method
                    </label>
                    <select
                        wire:model.live="method"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">All Methods</option>
                        @foreach (is_array($availableFilters['method']) ? $availableFilters['method'] : ['cash', 'mobile_money', 'card', 'bank_transfer', 'credit'] as $m)
                            <option value="{{ $m }}">{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['threshold_days']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Expiry Window
                    </label>
                    <select
                        wire:model.live="thresholdDays"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    >
                        <option value="">Default Window</option>
                        @foreach (is_array($availableFilters['threshold_days']) ? $availableFilters['threshold_days'] : [30, 60, 90, 180] as $days)
                            <option value="{{ $days }}">{{ $days }} Days</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if (! empty($availableFilters['status']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Status
                    </label>
                    @if (is_array($availableFilters['status']))
                        <select
                            wire:model.live="status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">All Statuses</option>
                            @foreach ($availableFilters['status'] as $st)
                                <option value="{{ $st }}">{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    @else
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="status"
                            placeholder="Status..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                    @endif
                </div>
            @endif

            @if (! empty($availableFilters['reason']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Reason
                    </label>
                    @if (is_array($availableFilters['reason']))
                        <select
                            wire:model.live="reason"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">All Reasons</option>
                            @foreach ($availableFilters['reason'] as $rs)
                                <option value="{{ $rs }}">{{ ucwords(str_replace('_', ' ', $rs)) }}</option>
                            @endforeach
                        </select>
                    @else
                        <input
                            type="text"
                            wire:model.live.debounce.300ms="reason"
                            placeholder="Reason..."
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        />
                    @endif
                </div>
            @endif

            @if (! empty($availableFilters['action']))
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        Action
                    </label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="action"
                        placeholder="Action filter..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </div>
            @endif

            @if (! empty($availableFilters['search']))
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                        {{ __('reports.search') }}
                    </label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('reports.search_keyword') }}"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                    />
                </div>
            @endif

            {{-- Save filter input --}}
            <div class="sm:col-span-2 lg:col-span-2 flex items-end gap-1.5">
                <input
                    type="text"
                    wire:model="filterPresetName"
                    placeholder="Preset name..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
                <button
                    type="button"
                    wire:click="saveCurrentFilter"
                    class="rounded-lg bg-teal-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-teal-500 whitespace-nowrap"
                >
                    Save Filter
                </button>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         REPORT SUMMARY CARDS
         Compact KPI strip sourced directly from $summary (populated by each
         report's query() method). Labels are auto-formatted from the array key.
         Financial values (cost, profit, valuation, margin) are only included
         by report definitions when canViewCost() is true for the viewer, so
         no additional gate is needed here — if the key is present it was
         authorised at the backend.
         ===================================================================== --}}
    @if (! empty($summary))
        @php
            // Colour-hint map: keys that contain these substrings get a colour accent.
            // Applied as a suffix match so e.g. "total_gross_profit" matches 'profit'.
            $summaryColours = [
                'profit'      => ['accent' => 'border-t-2 border-t-emerald-500', 'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-emerald-700 dark:text-emerald-300'],
                'surplus'     => ['accent' => 'border-t-2 border-t-emerald-500', 'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-emerald-700 dark:text-emerald-300'],
                'revenue'     => ['accent' => 'border-t-2 border-t-indigo-500',  'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-indigo-700 dark:text-indigo-300'],
                'sales'       => ['accent' => 'border-t-2 border-t-indigo-500',  'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-indigo-700 dark:text-indigo-300'],
                'net'         => ['accent' => 'border-t-2 border-t-teal-500',    'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-teal-700 dark:text-teal-300'],
                'refund'      => ['accent' => 'border-t-2 border-t-rose-500',    'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-rose-700 dark:text-rose-300'],
                'void'        => ['accent' => 'border-t-2 border-t-rose-500',    'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-rose-700 dark:text-rose-300'],
                'loss'        => ['accent' => 'border-t-2 border-t-rose-500',    'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-rose-700 dark:text-rose-300'],
                'expired'     => ['accent' => 'border-t-2 border-t-rose-500',    'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-rose-700 dark:text-rose-300'],
                'variance'    => ['accent' => 'border-t-2 border-t-amber-500',   'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-amber-700 dark:text-amber-300'],
                'overdue'     => ['accent' => 'border-t-2 border-t-amber-500',   'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-amber-700 dark:text-amber-300'],
                'pending'     => ['accent' => 'border-t-2 border-t-amber-500',   'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-amber-700 dark:text-amber-300'],
                'expiry'      => ['accent' => 'border-t-2 border-t-amber-500',   'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-amber-700 dark:text-amber-300'],
                'dispensed'   => ['accent' => 'border-t-2 border-t-purple-500',  'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-purple-700 dark:text-purple-300'],
                'controlled'  => ['accent' => 'border-t-2 border-t-purple-500',  'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-purple-700 dark:text-purple-300'],
                'cost'        => ['accent' => 'border-t-2 border-t-orange-500',  'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-orange-700 dark:text-orange-300'],
            ];
            $defaultColour = ['accent' => 'border-t-2 border-t-slate-300 dark:border-t-slate-700', 'label' => 'text-slate-500 dark:text-slate-400', 'value' => 'text-slate-900 dark:text-slate-100'];

            $resolveColour = function (string $rawKey) use ($summaryColours, $defaultColour): array {
                $key = strtolower($rawKey);
                foreach ($summaryColours as $needle => $colours) {
                    if (str_contains($key, $needle)) {
                        return $colours;
                    }
                }
                return $defaultColour;
            };

            $humanLabel = function (string $key): string {
                $label = ucwords(str_replace('_', ' ', $key));
                return str_replace([' Etb', ' Cogs', ' Fefo', ' Id', ' Rx'], [' (ETB)', ' COGS', ' FEFO', ' ID', ' Rx'], $label);
            };

            $isMoneyMetric = function (string $rawKey, mixed $val): bool {
                $k = strtolower($rawKey);
                $str = trim((string) $val);
                if ($str === '' || str_contains($str, 'ETB') || str_contains($str, '%') || str_contains($str, 'h ') || str_contains($str, 'hrs')) {
                    return false;
                }
                foreach (['sales', 'revenue', 'profit', 'cost', 'refund', 'void', 'loss', 'surplus', 'expense', 'receivable', 'valuation', 'value', 'cash', 'total_etb', 'net_etb', 'gross_etb', 'amount'] as $needle) {
                    if (str_contains($k, $needle) && preg_match('/^-?[\d,]+\.\d{2}$/', $str)) {
                        return true;
                    }
                }
                return false;
            };

            // Determine grid columns: up to 6 on large screens, 3 on medium, 2 on small
            $cardCount = count($summary);
            $gridCols = $cardCount <= 3
                ? 'grid-cols-1 sm:grid-cols-3'
                : ($cardCount <= 4
                    ? 'grid-cols-2 sm:grid-cols-4'
                    : ($cardCount <= 6
                        ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-6'
                        : 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6'));
        @endphp

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
            {{-- Header strip --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/70 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-sm font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                        {{ $definition->name() }} — Summary
                    </span>
                    <span class="rounded-full bg-white border border-slate-200 px-3 py-0.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        {{ $startDate }} to {{ $endDate }}
                    </span>
                </div>
                <span class="text-sm font-semibold text-slate-500 dark:text-slate-400">{{ number_format($allRowsCount) }} {{ $allRowsCount === 1 ? 'record' : 'records' }}</span>
            </div>

            {{-- Corporate KPI cards grid --}}
            <div class="grid {{ $gridCols }} gap-px bg-slate-200 dark:bg-slate-800">
                @foreach ($summary as $key => $val)
                    @php
                        $c = $resolveColour($key);
                        $appendEtb = $isMoneyMetric((string) $key, $val);
                    @endphp
                    <div class="bg-white dark:bg-slate-900 {{ $c['accent'] }} p-3.5 sm:p-4 transition hover:bg-slate-50/80 dark:hover:bg-slate-800/60">
                        <p class="text-[11px] font-semibold uppercase tracking-wider {{ $c['label'] }} leading-snug">
                            {{ $humanLabel((string) $key) }}
                        </p>
                        <p class="mt-1.5 text-sm sm:text-base font-bold font-mono tabular-nums tracking-tight leading-none {{ $c['value'] }}">
                            {{ $val }}@if($appendEtb)<span class="ml-1 text-[11px] font-sans font-semibold text-slate-400">ETB</span>@endif
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($recentExports->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs flex flex-wrap items-center gap-3 text-sm">
            <span class="font-semibold text-slate-500 uppercase tracking-wider text-xs">Queued Exports:</span>
            @foreach ($recentExports as $exp)
                <div wire:key="qexp-{{ $exp->id }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1">
                    <span class="font-mono uppercase font-semibold text-slate-700">{{ $exp->format }}</span>
                    <span class="text-xs text-slate-500">({{ ucfirst($exp->status) }})</span>
                    @if ($exp->status === 'completed' && $exp->file_path)
                        <a href="{{ route('reports.export.download', $exp->id) }}" class="font-semibold text-teal-700 hover:underline">
                            {{ __('common.download') }}
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- Table controls & Column Chooser --}}
    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
        <div class="flex items-center gap-3">
            <span class="font-bold text-slate-800 dark:text-slate-200">
                {{ __('reports.results') }} ({{ $allRowsCount }})
            </span>
            <div class="flex items-center gap-1.5">
                <span class="text-slate-500">Rows:</span>
                <select wire:model.live="pageSize" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-sm dark:border-slate-700 dark:bg-slate-800">
                    <option value="15">15</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        {{-- Column visibility dropdown --}}
        <div x-data="{ open: false }" class="relative">
            <button
                @click="open = !open"
                type="button"
                class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                Columns ▼
            </button>
            <div
                x-show="open"
                @click.away="open = false"
                class="absolute right-0 z-20 mt-1 w-60 rounded-xl border border-slate-200 bg-white p-2.5 shadow-lg dark:border-slate-700 dark:bg-slate-800"
                style="display: none;"
            >
                <div class="text-xs font-bold text-slate-400 uppercase tracking-wider px-2 py-1">Toggle Columns</div>
                @foreach ($headers as $idx => $h)
                    <label class="flex items-center gap-2 px-2 py-1.5 text-sm hover:bg-slate-50 dark:hover:bg-slate-700 rounded cursor-pointer">
                        <input
                            type="checkbox"
                            wire:click="toggleColumn({{ $idx }})"
                            {{ ($visibleColumns[$idx] ?? true) ? 'checked' : '' }}
                            class="rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                        />
                        <span class="truncate">{{ $h }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Graphs & Charts Representation --}}
    @if (! empty($chartData) && ! empty($breakdownChart))
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-7">
                <h2 class="mb-3 text-base font-bold text-slate-800 dark:text-slate-200">
                    {{ $chartData['title'] }}
                </h2>
                @if ($chartData['type'] === 'line')
                    <x-charts.line :labels="$chartData['labels']" :series="$chartData['series']" />
                @else
                    <x-charts.bar :labels="$chartData['labels']" :series="$chartData['series']" />
                @endif
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-5">
                <h2 class="mb-3 text-base font-bold text-slate-800 dark:text-slate-200">
                    {{ $breakdownChart['title'] }}
                </h2>
                @if ($breakdownChart['type'] === 'doughnut')
                    <x-charts.doughnut :items="$breakdownChart['items']" :center-label="$breakdownChart['center_label']" :center-value="$breakdownChart['center_value']" />
                @else
                    <x-charts.horizontal-bar :items="$breakdownChart['items']" />
                @endif
            </div>
        </div>
    @elseif (! empty($chartData))
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-3 text-base font-bold text-slate-800 dark:text-slate-200">
                {{ $chartData['title'] }}
            </h2>
            @if ($chartData['type'] === 'line')
                <x-charts.line :labels="$chartData['labels']" :series="$chartData['series']" />
            @else
                <x-charts.bar :labels="$chartData['labels']" :series="$chartData['series']" />
            @endif
        </div>
    @elseif (! empty($breakdownChart))
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-3 text-base font-bold text-slate-800 dark:text-slate-200">
                {{ $breakdownChart['title'] }}
            </h2>
            @if ($breakdownChart['type'] === 'doughnut')
                <x-charts.doughnut :items="$breakdownChart['items']" :center-label="$breakdownChart['center_label']" :center-value="$breakdownChart['center_value']" />
            @else
                <x-charts.horizontal-bar :items="$breakdownChart['items']" />
            @endif
        </div>
    @else
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="mb-3 text-base font-bold text-slate-800 dark:text-slate-200">
                {{ $definition->name() }} — Visual Overview
            </h2>
            <div class="flex h-36 items-center justify-center rounded-lg border border-dashed border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/50">
                <div class="text-center">
                    <svg class="mx-auto h-8 w-8 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400">No chart data available for the selected filters.</p>
                    <p class="mt-0.5 text-sm text-slate-400 dark:text-slate-500">Adjust the date range or filters above.</p>
                </div>
            </div>
        </div>
    @endif

    {{-- Results Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-700 dark:text-slate-300">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-700 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                    <tr>
                        @foreach ($headers as $idx => $header)
                            @if ($visibleColumns[$idx] ?? true)
                                <th scope="col" class="px-4 py-3 whitespace-nowrap cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-700 transition" wire:click="sortBy({{ $idx }})">
                                    <div class="flex items-center gap-1.5">
                                        <span>{{ $header }}</span>
                                        @if ($sortCol === $idx)
                                            <span class="text-teal-600">{{ $sortDir === 'asc' ? '▲' : '▼' }}</span>
                                        @else
                                            <span class="text-slate-300 dark:text-slate-600 text-xs">⇅</span>
                                        @endif
                                    </div>
                                </th>
                            @endif
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @forelse ($rows as $rowIdx => $row)
                        <tr class="{{ $rowIdx % 2 === 0 ? '' : 'bg-slate-50/50 dark:bg-slate-800/20' }} hover:bg-indigo-50/40 dark:hover:bg-slate-800/60 transition">
                            @foreach ($row as $idx => $cell)
                                @if ($visibleColumns[$idx] ?? true)
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        {{ $cell }}
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($headers) }}" class="py-12 text-center">
                                <svg class="mx-auto mb-2 h-8 w-8 text-slate-200 dark:text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                <p class="text-base text-slate-500 dark:text-slate-400">{{ __('reports.no_data_for_period') }}</p>
                                <p class="mt-0.5 text-sm text-slate-400 dark:text-slate-500">Try adjusting the date range or filters above.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination footer --}}
        @if ($totalPages > 1)
            <div class="flex items-center justify-between border-t border-slate-200 px-4 py-3 dark:border-slate-800 text-sm">
                <span class="text-slate-500">
                    Showing {{ (($page - 1) * $pageSize) + 1 }}–{{ min($page * $pageSize, $allRowsCount) }} of {{ number_format($allRowsCount) }} rows · Page {{ $page }} of {{ $totalPages }}
                </span>
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="$set('page', 1)"
                        {{ $page <= 1 ? 'disabled' : '' }}
                        class="rounded px-2.5 py-1 border border-slate-300 dark:border-slate-700 disabled:opacity-40 disabled:cursor-not-allowed text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                        title="First page"
                    >«</button>
                    <button
                        type="button"
                        wire:click="$set('page', {{ max(1, $page - 1) }})"
                        {{ $page <= 1 ? 'disabled' : '' }}
                        class="rounded px-3 py-1 border border-slate-300 dark:border-slate-700 disabled:opacity-40 disabled:cursor-not-allowed text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                    >Previous</button>
                    <span class="px-2 font-semibold text-slate-700 dark:text-slate-300">{{ $page }}</span>
                    <button
                        type="button"
                        wire:click="$set('page', {{ min($totalPages, $page + 1) }})"
                        {{ $page >= $totalPages ? 'disabled' : '' }}
                        class="rounded px-3 py-1 border border-slate-300 dark:border-slate-700 disabled:opacity-40 disabled:cursor-not-allowed text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                    >Next</button>
                    <button
                        type="button"
                        wire:click="$set('page', {{ $totalPages }})"
                        {{ $page >= $totalPages ? 'disabled' : '' }}
                        class="rounded px-2.5 py-1 border border-slate-300 dark:border-slate-700 disabled:opacity-40 disabled:cursor-not-allowed text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                        title="Last page"
                    >»</button>
                </div>
            </div>
        @else
            <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-800 text-sm text-slate-500">
                {{ number_format($allRowsCount) }} {{ $allRowsCount === 1 ? 'row' : 'rows' }}
            </div>
        @endif
    </div>

    {{-- Schedule Modal (Owner only) --}}
    @if ($showScheduleModal && $isOwner)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-slate-800 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-700">
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Schedule Email Report</h3>
                    <button type="button" wire:click="$set('showScheduleModal', false)" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Frequency</label>
                        <select wire:model="scheduleFrequency" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                            <option value="daily">Daily (Every morning at 08:00 AM)</option>
                            <option value="weekly">Weekly (Monday mornings)</option>
                            <option value="monthly">Monthly (1st day of month)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Format</label>
                        <select wire:model="scheduleFormat" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900">
                            <option value="pdf">PDF Attachment</option>
                            <option value="csv">CSV Spreadsheet</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Recipient Emails (comma-separated)</label>
                        <input
                            type="text"
                            wire:model="scheduleRecipients"
                            placeholder="owner@example.com, manager@example.com"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
                        />
                        <span class="text-xs text-slate-400">Leave blank to default to your own account email.</span>
                    </div>
                </div>

                @if ($feedbackMessage && str_contains($feedbackMessage, 'schedule'))
                    <div class="rounded-lg border border-teal-200 bg-teal-50 px-3 py-2 text-xs font-medium text-teal-800 dark:border-teal-800 dark:bg-teal-950/40 dark:text-teal-300">
                        {{ $feedbackMessage }}
                    </div>
                @endif

                @error('scheduleRecipients')
                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800 dark:border-rose-900/40 dark:bg-rose-950/40 dark:text-rose-200">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        wire:click="$set('showScheduleModal', false)"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="createSchedule"
                        wire:loading.attr="disabled"
                        class="rounded-lg bg-teal-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-teal-500 disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="createSchedule">Save Schedule</span>
                        <span wire:loading wire:target="createSchedule">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
