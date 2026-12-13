@php
    $statusBadge = fn(string $status): array => match ($status) {
        'success'     => ['bg' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300', 'dot' => 'bg-emerald-500'],
        'failed'      => ['bg' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300', 'dot' => 'bg-rose-500'],
        'in_progress' => ['bg' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300', 'dot' => 'bg-blue-500'],
        'pending'     => ['bg' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300', 'dot' => 'bg-amber-500'],
        'approved'    => ['bg' => 'bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300', 'dot' => 'bg-teal-500'],
        'rejected'    => ['bg' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300', 'dot' => 'bg-rose-500'],
        'restoring'   => ['bg' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300', 'dot' => 'bg-purple-500'],
        'completed'   => ['bg' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300', 'dot' => 'bg-emerald-500'],
        default       => ['bg' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300', 'dot' => 'bg-slate-400'],
    };
@endphp

<div class="space-y-5">

    {{-- ═══════════ PAGE HEADER ═══════════ --}}
    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 dark:bg-indigo-950/50">
                <svg class="h-5 w-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"/>
                </svg>
            </span>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">
                    {{ __('backup.dashboard_title') }}
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ __('backup.dashboard_subtitle') }}
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('backup.checklist') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                Post-Restore Checklist
            </a>
            <button type="button" wire:click="runBackupNow" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60 dark:bg-indigo-500 dark:hover:bg-indigo-400">
                <svg wire:loading.remove wire:target="runBackupNow" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <svg wire:loading wire:target="runBackupNow" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span wire:loading.remove wire:target="runBackupNow">{{ __('backup.run_now') }}</span>
                <span wire:loading wire:target="runBackupNow">{{ __('backup.running') }}…</span>
            </button>
        </div>
    </div>

    {{-- Alerts --}}
    @if ($isStale)
        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/40 dark:bg-amber-950/40">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <div>
                <p class="text-sm font-semibold text-amber-900 dark:text-amber-200">{{ __('backup.alert_warning') }}</p>
                <p class="mt-0.5 text-sm text-amber-700 dark:text-amber-300">{{ __('backup.stale_warning_msg') }}</p>
            </div>
        </div>
    @endif

    @if ($successMessage)
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900/40 dark:bg-emerald-950/40">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm text-emerald-800 dark:text-emerald-200">{{ $successMessage }}</p>
        </div>
    @endif

    @if ($errorMessage)
        <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/40 dark:bg-rose-950/40">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm text-rose-800 dark:text-rose-200">{{ $errorMessage }}</p>
        </div>
    @endif

    {{-- ═══════════ KPI STRIP ═══════════ --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @php
            $kpis = [
                ['label' => 'Total Checkpoints', 'value' => number_format($totalBackups), 'color' => 'indigo'],
                ['label' => 'Successful', 'value' => number_format($successCount), 'color' => 'emerald'],
                ['label' => 'Failed', 'value' => number_format($failedCount), 'color' => $failedCount > 0 ? 'rose' : 'slate'],
                ['label' => 'Latest Size', 'value' => $lastSuccess ? $lastSuccess->formattedSize() : '—', 'color' => 'teal'],
                ['label' => 'Total Restores', 'value' => number_format($totalRestores), 'color' => 'amber'],
                ['label' => 'Completed Restores', 'value' => number_format($completedRestores), 'color' => 'teal'],
            ];
            $kpiColors = [
                'indigo'  => ['bg' => 'bg-indigo-50 dark:bg-indigo-950/40', 'text' => 'text-indigo-700 dark:text-indigo-300', 'border' => 'border-indigo-100 dark:border-indigo-900/40'],
                'emerald' => ['bg' => 'bg-emerald-50 dark:bg-emerald-950/40', 'text' => 'text-emerald-700 dark:text-emerald-300', 'border' => 'border-emerald-100 dark:border-emerald-900/40'],
                'rose'    => ['bg' => 'bg-rose-50 dark:bg-rose-950/40', 'text' => 'text-rose-700 dark:text-rose-300', 'border' => 'border-rose-100 dark:border-rose-900/40'],
                'teal'    => ['bg' => 'bg-teal-50 dark:bg-teal-950/40', 'text' => 'text-teal-700 dark:text-teal-300', 'border' => 'border-teal-100 dark:border-teal-900/40'],
                'amber'   => ['bg' => 'bg-amber-50 dark:bg-amber-950/40', 'text' => 'text-amber-700 dark:text-amber-300', 'border' => 'border-amber-100 dark:border-amber-900/40'],
                'slate'   => ['bg' => 'bg-slate-50 dark:bg-slate-800/60', 'text' => 'text-slate-700 dark:text-slate-300', 'border' => 'border-slate-100 dark:border-slate-700'],
            ];
        @endphp
        @foreach ($kpis as $kpi)
            @php $c = $kpiColors[$kpi['color']] ?? $kpiColors['slate']; @endphp
            <div class="rounded-xl border {{ $c['border'] }} {{ $c['bg'] }} p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $kpi['label'] }}</p>
                <p class="mt-1.5 text-xl font-bold {{ $c['text'] }}">{{ $kpi['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- ═══════════ STATUS CARDS ═══════════ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {{-- Last Successful Checkpoint --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('backup.metric_last_success') }}</span>
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/50">
                    <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-base font-bold text-slate-900 dark:text-slate-100">
                {{ $lastSuccess ? $lastSuccess->completed_at?->diffForHumans() : __('backup.never') }}
            </p>
            <p class="mt-0.5 text-xs text-slate-400">
                {{ $lastSuccess ? $lastSuccess->completed_at?->format('Y-m-d H:i:s') : '—' }}
            </p>
            @if ($lastSuccess)
                <p class="mt-1 text-xs text-slate-500">
                    {{ $lastSuccess->formattedSize() }} · {{ ucfirst($lastSuccess->type) }}
                    @if ($lastSuccess->durationSeconds() !== null)
                        · {{ $lastSuccess->durationSeconds() }}s
                    @endif
                </p>
            @endif
        </div>

        {{-- Last Failure --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('backup.metric_last_failure') }}</span>
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg {{ $lastFailure ? 'bg-rose-50 dark:bg-rose-950/50' : 'bg-slate-50 dark:bg-slate-800' }}">
                    <svg class="h-4 w-4 {{ $lastFailure ? 'text-rose-500' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-base font-bold {{ $lastFailure ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-slate-100' }}">
                {{ $lastFailure ? $lastFailure->started_at->diffForHumans() : __('backup.none') }}
            </p>
            <p class="mt-0.5 text-xs text-slate-400">
                {{ $lastFailure ? $lastFailure->started_at->format('Y-m-d H:i:s') : '—' }}
            </p>
            @if ($lastFailure?->error_message)
                <p class="mt-1 truncate text-xs text-rose-500" title="{{ $lastFailure->error_message }}">
                    {{ \Illuminate\Support\Str::limit($lastFailure->error_message, 55) }}
                </p>
            @endif
        </div>

        {{-- Encryption --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ __('backup.metric_encryption') }}</span>
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-teal-50 dark:bg-teal-950/50">
                    <svg class="h-4 w-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-base font-bold text-teal-600 dark:text-teal-400">{{ __('backup.encrypted_aes') }}</p>
            <p class="mt-0.5 text-xs text-slate-400">{{ __('backup.key_protected_server') }}</p>
            <p class="mt-1 text-xs text-slate-500">Cipher: AES-256-CBC · Envelope: PMS_ENC_V1</p>
        </div>

        {{-- Retention policy --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Retention Policy</span>
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-indigo-50 dark:bg-indigo-950/50">
                    <svg class="h-4 w-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
            <p class="mt-2 text-base font-bold text-slate-900 dark:text-slate-100">30 Daily · 12 Monthly</p>
            <p class="mt-0.5 text-xs text-slate-400">Disk: {{ config('backup.disk', 'backup') }}</p>
            <p class="mt-1 text-xs text-slate-500">Safety backup created before every restore</p>
        </div>
    </div>

    {{-- ═══════════ 30-DAY BACKUP TREND ═══════════ --}}
    @if (count($trendByDay) > 0)
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">Checkpoint Activity — Last 30 Days</h2>
        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Daily checkpoint runs and their outcomes</p>
        @php
            $trendLabels = array_keys($trendByDay);
            $trendSuccess = array_map(fn($d) => $d['success'], array_values($trendByDay));
            $trendFailed  = array_map(fn($d) => $d['failed'],  array_values($trendByDay));
        @endphp
        <div class="mt-4">
            <x-charts.bar
                :labels="$trendLabels"
                :series="[
                    ['name' => 'Successful', 'data' => $trendSuccess, 'color' => '#10b981'],
                    ['name' => 'Failed',     'data' => $trendFailed,  'color' => '#f43f5e'],
                ]"
                :height="200"
                emptyText="No checkpoint activity in the last 30 days."
            />
        </div>
    </div>
    @endif

    {{-- ═══════════ TAB NAVIGATION ═══════════ --}}
    <div class="flex gap-1 rounded-xl border border-slate-200 bg-slate-50 p-1 dark:border-slate-800 dark:bg-slate-900/50">
        <button type="button" wire:click="setTab('checkpoints')"
                class="flex-1 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'checkpoints' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-slate-100' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
            Checkpoint History
            <span class="ml-1.5 inline-flex items-center rounded-full bg-slate-200 px-1.5 py-0.5 text-xs font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-300">{{ $totalBackups }}</span>
        </button>
        <button type="button" wire:click="setTab('restores')"
                class="flex-1 rounded-lg px-4 py-2 text-sm font-semibold transition {{ $activeTab === 'restores' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-slate-100' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200' }}">
            Restore History
            <span class="ml-1.5 inline-flex items-center rounded-full bg-slate-200 px-1.5 py-0.5 text-xs font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-300">{{ $totalRestores }}</span>
        </button>
    </div>

    {{-- ═══════════ CHECKPOINT HISTORY TABLE ═══════════ --}}
    @if ($activeTab === 'checkpoints')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">{{ __('backup.archive_list_title') }}</h2>
                <p class="text-xs text-slate-500">All checkpoint runs, newest first</p>
            </div>
            <span class="text-xs text-slate-400">{{ $backups->total() }} total</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="whitespace-nowrap px-5 py-3 text-left">#</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">{{ __('backup.table_date') }}</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Filename</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Type</th>
                        <th class="whitespace-nowrap px-5 py-3 text-right">{{ __('backup.table_size') }}</th>
                        <th class="whitespace-nowrap px-5 py-3 text-right">Duration</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Checksum (SHA-256)</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Encrypted</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">{{ __('backup.table_status') }}</th>
                        <th class="whitespace-nowrap px-5 py-3 text-right">{{ __('backup.table_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    @forelse ($backups as $b)
                        @php $badge = $statusBadge($b->status); @endphp
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-400">{{ $b->id }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600 dark:text-slate-300">
                                <span class="block text-xs">{{ $b->started_at->format('Y-m-d') }}</span>
                                <span class="block text-xs text-slate-400">{{ $b->started_at->format('H:i:s') }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-[11px] text-slate-700 dark:text-slate-300 break-all">{{ $b->filename }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold uppercase text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $b->type }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right text-xs text-slate-600 dark:text-slate-300">
                                {{ $b->isSuccess() ? $b->formattedSize() : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right text-xs text-slate-500">
                                {{ $b->durationSeconds() !== null ? $b->durationSeconds().'s' : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="font-mono text-[10px] text-slate-400 dark:text-slate-500" title="{{ $b->checksum }}">
                                    {{ $b->checksum ? substr($b->checksum, 0, 16).'…' : '—' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs">
                                @if ($b->is_encrypted)
                                    <span class="inline-flex items-center gap-1 text-teal-600 dark:text-teal-400">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        AES-256
                                    </span>
                                @else
                                    <span class="text-amber-600 dark:text-amber-400">Plain</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge['bg'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ ucwords(str_replace('_', ' ', $b->status)) }}
                                </span>
                                @if ($b->isFailed() && $b->error_message)
                                    <p class="mt-0.5 max-w-[200px] truncate text-[10px] text-rose-500" title="{{ $b->error_message }}">
                                        {{ \Illuminate\Support\Str::limit($b->error_message, 50) }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                @if ($b->isSuccess())
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.backups.download', ['filename' => $b->filename]) }}"
                                           class="rounded text-xs font-semibold text-teal-600 hover:text-teal-500 dark:text-teal-400"
                                           title="Download encrypted archive">
                                            <svg class="inline h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                            </svg>
                                            Download
                                        </a>
                                        <span class="text-slate-200 dark:text-slate-700">|</span>
                                        <button type="button"
                                                wire:click="openRestoreModal('{{ $b->filename }}')"
                                                class="rounded text-xs font-semibold text-amber-600 hover:text-amber-500 dark:text-amber-400">
                                            Request Restore
                                        </button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-5 py-10 text-center text-sm text-slate-400">
                                <svg class="mx-auto mb-2 h-8 w-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                                {{ __('backup.no_archives') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($backups->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                {{ $backups->links() }}
            </div>
        @endif
    </div>
    @endif

    {{-- ═══════════ RESTORE HISTORY TABLE ═══════════ --}}
    @if ($activeTab === 'restores')
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
            <div>
                <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">Restore Request History</h2>
                <p class="text-xs text-slate-500">Complete audit trail of all data restoration operations</p>
            </div>
            <span class="text-xs text-slate-400">{{ $restoreHistory->total() }} total</span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:bg-slate-800/50 dark:text-slate-400">
                    <tr>
                        <th class="whitespace-nowrap px-5 py-3 text-left">#</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Requested</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Archive</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Reason</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Requested By</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Approved By</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Safety Backup</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Restored At</th>
                        <th class="whitespace-nowrap px-5 py-3 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    @forelse ($restoreHistory as $r)
                        @php $badge = $statusBadge($r->status); @endphp
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-400">{{ $r->id }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                <span class="block">{{ $r->created_at->format('Y-m-d') }}</span>
                                <span class="block text-slate-400">{{ $r->created_at->format('H:i:s') }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-[11px] text-slate-700 dark:text-slate-300 break-all">{{ $r->backup_filename }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="text-xs text-slate-600 dark:text-slate-300">{{ \Illuminate\Support\Str::limit($r->reason, 60) }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                {{ $r->requestedBy->name ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                {{ $r->approvedBy?->name ?? '—' }}
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($r->safety_backup_filename)
                                    <span class="font-mono text-[10px] text-teal-600 dark:text-teal-400" title="{{ $r->safety_backup_filename }}">
                                        {{ \Illuminate\Support\Str::limit($r->safety_backup_filename, 30) }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                {{ $r->restored_at ? $r->restored_at->format('Y-m-d H:i') : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge['bg'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                    {{ ucwords(str_replace('_', ' ', $r->status)) }}
                                </span>
                                @if ($r->error_message)
                                    <p class="mt-0.5 max-w-[180px] truncate text-[10px] text-rose-500" title="{{ $r->error_message }}">
                                        {{ \Illuminate\Support\Str::limit($r->error_message, 45) }}
                                    </p>
                                @endif
                            </td>
                        </tr>

                        {{-- Restore log entries (collapsed inline) --}}
                        @if (!empty($r->log_entries) && is_array($r->log_entries))
                            <tr class="bg-slate-50/50 dark:bg-slate-800/20">
                                <td colspan="9" class="px-5 py-2">
                                    <details class="text-xs">
                                        <summary class="cursor-pointer text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200">
                                            {{ count($r->log_entries) }} restore log entries
                                        </summary>
                                        <ol class="mt-2 space-y-0.5 border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                                            @foreach ($r->log_entries as $entry)
                                                <li class="text-slate-600 dark:text-slate-300">
                                                    <span class="font-mono text-slate-400">{{ \Carbon\Carbon::parse($entry['timestamp'] ?? '')->format('H:i:s') }}</span>
                                                    &nbsp;{{ $entry['message'] ?? '' }}
                                                </li>
                                            @endforeach
                                        </ol>
                                    </details>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-10 text-center text-sm text-slate-400">
                                No restore operations have been recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($restoreHistory->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                {{ $restoreHistory->links() }}
            </div>
        @endif
    </div>
    @endif

    {{-- ═══════════ RESTORE REQUEST MODAL ═══════════ --}}
    @if ($showRestoreModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 p-4 backdrop-blur-sm"
             x-data x-on:keydown.escape.window="$wire.closeRestoreModal()">
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl dark:bg-slate-900">

                {{-- Modal header --}}
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 dark:bg-amber-950/50">
                            <svg class="h-4 w-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ __('backup.modal_restore_title') }}</h3>
                    </div>
                    <button type="button" wire:click="closeRestoreModal"
                            class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Warning notice --}}
                <div class="mx-6 mt-5 rounded-lg border border-amber-200 bg-amber-50 p-3 dark:border-amber-900/40 dark:bg-amber-950/40">
                    <p class="text-xs font-semibold text-amber-900 dark:text-amber-200">{{ __('backup.modal_restore_warning') }}</p>
                    <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-xs text-amber-800 dark:text-amber-300">
                        <li>A safety backup of the current state will be created before restoration begins.</li>
                        <li>The system will enter maintenance mode during the restore process.</li>
                        <li>This request requires Owner/Manager approval before execution.</li>
                        <li>All post-backup audit log entries will be preserved.</li>
                    </ul>
                </div>

                <form wire:submit="submitRestoreRequest" class="space-y-4 px-6 py-5">
                    {{-- Selected archive --}}
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-300">
                            {{ __('backup.archive_selected') }}
                        </label>
                        <div class="mt-1.5 flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span class="font-mono text-xs text-slate-700 dark:text-slate-300 break-all">{{ $selectedFilename }}</span>
                        </div>
                    </div>

                    {{-- Reason --}}
                    <div>
                        <label for="restoreReason" class="block text-xs font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-300">
                            {{ __('backup.restore_reason') }} <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="restoreReason"
                            wire:model="restoreReason"
                            rows="4"
                            placeholder="{{ __('backup.restore_reason_placeholder') }}"
                            class="mt-1.5 block w-full rounded-lg border-slate-300 text-sm placeholder-slate-400 focus:border-amber-500 focus:ring-amber-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder-slate-500"
                        ></textarea>
                        @error('restoreReason')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('reason')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($errorMessage)
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800 dark:border-rose-900/40 dark:bg-rose-950/40 dark:text-rose-200">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <button type="button" wire:click="closeRestoreModal"
                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                            {{ __('backup.cancel') }}
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-500 disabled:opacity-50">
                            <svg wire:loading.remove wire:target="submitRestoreRequest" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <svg wire:loading wire:target="submitRestoreRequest" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="submitRestoreRequest">{{ __('backup.submit_restore_approval') }}</span>
                            <span wire:loading wire:target="submitRestoreRequest">{{ __('backup.submitting') }}…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
