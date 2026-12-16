<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 dark:bg-teal-950/50">
                <svg class="h-5 w-5 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </span>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('backup.checklist_title') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('backup.checklist_subtitle') }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.backups') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Backups
            </a>
        </div>
    </div>

    {{-- Latest restoration info --}}
    @if ($latestRestore)
        @php
            $restoreColor = match($latestRestore->status) {
                'completed' => ['bg' => 'bg-emerald-50 border-emerald-200 dark:bg-emerald-950/40 dark:border-emerald-900/40', 'text' => 'text-emerald-800 dark:text-emerald-200', 'badge' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'],
                'failed'    => ['bg' => 'bg-rose-50 border-rose-200 dark:bg-rose-950/40 dark:border-rose-900/40', 'text' => 'text-rose-800 dark:text-rose-200', 'badge' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300'],
                'restoring' => ['bg' => 'bg-blue-50 border-blue-200 dark:bg-blue-950/40 dark:border-blue-900/40', 'text' => 'text-blue-800 dark:text-blue-200', 'badge' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'],
                default     => ['bg' => 'bg-amber-50 border-amber-200 dark:bg-amber-950/40 dark:border-amber-900/40', 'text' => 'text-amber-800 dark:text-amber-200', 'badge' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'],
            };
        @endphp
        <div class="rounded-xl border {{ $restoreColor['bg'] }} p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-bold {{ $restoreColor['text'] }}">Most Recent Restore Operation</p>
                    <p class="mt-0.5 font-mono text-xs {{ $restoreColor['text'] }} opacity-80">{{ $latestRestore->backup_filename }}</p>
                </div>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $restoreColor['badge'] }}">
                    {{ $latestRestore->status }}
                </span>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1.5 text-xs sm:grid-cols-4 {{ $restoreColor['text'] }} opacity-90">
                <div><span class="font-semibold">Requested by:</span> {{ $latestRestore->requestedBy->name ?? '—' }}</div>
                <div><span class="font-semibold">Approved by:</span> {{ $latestRestore->approvedBy?->name ?? '—' }}</div>
                <div><span class="font-semibold">Requested at:</span> {{ $latestRestore->created_at->format('Y-m-d H:i') }}</div>
                <div><span class="font-semibold">Restored at:</span> {{ $latestRestore->restored_at?->format('Y-m-d H:i') ?? 'Not yet' }}</div>
            </div>
            @if ($latestRestore->safety_backup_filename)
                <p class="mt-2 text-xs {{ $restoreColor['text'] }} opacity-80">
                    <span class="font-semibold">Safety backup:</span>
                    <span class="font-mono">{{ $latestRestore->safety_backup_filename }}</span>
                </p>
            @endif
            @if ($latestRestore->error_message)
                <p class="mt-2 text-xs font-medium text-rose-700 dark:text-rose-300">
                    Error: {{ $latestRestore->error_message }}
                </p>
            @endif
        </div>
    @else
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-center dark:border-slate-800 dark:bg-slate-900/50">
            <p class="text-sm text-slate-500">No restore operations have been performed yet.</p>
        </div>
    @endif

    {{-- Live database verification metrics --}}
    <div>
        <h2 class="mb-3 text-sm font-bold text-slate-800 dark:text-slate-200">Live Database Verification Metrics</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">

            @php
                $metrics = [
                    ['icon' => 'package', 'label' => 'Active Products',       'value' => number_format($productCount),       'sub' => number_format($batchCount).' active batches',  'color' => 'teal'],
                    ['icon' => 'currency','label' => 'Inventory Stock Value',  'value' => number_format($totalStockValue / 100, 2).' '.setting('profile.currency', 'ETB'), 'sub' => 'At purchase cost (sellable stock)', 'color' => 'emerald'],
                    ['icon' => 'log',     'label' => 'Audit Log Entries',      'value' => number_format($auditRowsCount),     'sub' => 'Append-only, preserved during restore',       'color' => 'indigo'],
                    ['icon' => 'rx',      'label' => 'Pending Prescriptions',  'value' => number_format($pendingPrescriptions), 'sub' => 'Awaiting verification',                     'color' => $pendingPrescriptions > 0 ? 'amber' : 'slate'],
                    ['icon' => 'shift',  'label' => 'Open Shifts',            'value' => number_format($openShifts),         'sub' => 'Active POS shift sessions',                    'color' => $openShifts > 0 ? 'blue' : 'slate'],
                    ['icon' => 'clock',  'label' => 'Pending Approvals',      'value' => number_format($pendingApprovals),   'sub' => 'Approval requests in queue',                  'color' => $pendingApprovals > 0 ? 'amber' : 'slate'],
                    ['icon' => 'package','label' => 'Pending Stock Receipts', 'value' => number_format($pendingReceipts),    'sub' => 'Awaiting confirmation',                       'color' => $pendingReceipts > 0 ? 'amber' : 'slate'],
                    ['icon' => 'users',  'label' => 'Active User Accounts',   'value' => number_format($activeUsers),        'sub' => 'Accounts in active status',                   'color' => 'teal'],
                ];
                $kpiColors = [
                    'teal'    => ['bg' => 'bg-teal-50 dark:bg-teal-950/40 border-teal-100 dark:border-teal-900/40',      'text' => 'text-teal-700 dark:text-teal-300',      'sub' => 'text-teal-600/70 dark:text-teal-400/70'],
                    'emerald' => ['bg' => 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-100 dark:border-emerald-900/40', 'text' => 'text-emerald-700 dark:text-emerald-300', 'sub' => 'text-emerald-600/70 dark:text-emerald-400/70'],
                    'indigo'  => ['bg' => 'bg-indigo-50 dark:bg-indigo-950/40 border-indigo-100 dark:border-indigo-900/40',   'text' => 'text-indigo-700 dark:text-indigo-300',  'sub' => 'text-indigo-600/70 dark:text-indigo-400/70'],
                    'amber'   => ['bg' => 'bg-amber-50 dark:bg-amber-950/40 border-amber-100 dark:border-amber-900/40',     'text' => 'text-amber-700 dark:text-amber-300',    'sub' => 'text-amber-600/70 dark:text-amber-400/70'],
                    'blue'    => ['bg' => 'bg-blue-50 dark:bg-blue-950/40 border-blue-100 dark:border-blue-900/40',       'text' => 'text-blue-700 dark:text-blue-300',      'sub' => 'text-blue-600/70 dark:text-blue-400/70'],
                    'slate'   => ['bg' => 'bg-slate-50 dark:bg-slate-800/60 border-slate-100 dark:border-slate-700',      'text' => 'text-slate-700 dark:text-slate-300',    'sub' => 'text-slate-500 dark:text-slate-400'],
                ];
                $iconPaths = [
                    'package'  => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    'currency' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                    'log'      => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                    'rx'       => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'shift'    => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'clock'    => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'users'    => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                ];
            @endphp

            @foreach ($metrics as $m)
                @php $c = $kpiColors[$m['color']] ?? $kpiColors['slate']; @endphp
                <div class="rounded-xl border {{ $c['bg'] }} p-4">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $m['label'] }}</span>
                        <svg class="h-4 w-4 {{ $c['text'] }} opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="{{ $iconPaths[$m['icon']] ?? '' }}"/>
                        </svg>
                    </div>
                    <p class="mt-2 text-xl font-bold leading-none {{ $c['text'] }}">{{ $m['value'] }}</p>
                    <p class="mt-1 text-xs {{ $c['sub'] }}">{{ $m['sub'] }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Quick navigation --}}
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Go to:</span>
        <a href="{{ route('approvals.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition">
            Approvals →
        </a>
        <a href="{{ route('audit.index') }}"
           class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition">
            Audit Log →
        </a>
        @if (\Illuminate\Support\Facades\Route::has('inventory.receive'))
            <a href="{{ route('inventory.receive') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition">
                Receive Stock →
            </a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('inventory.stock'))
            <a href="{{ route('inventory.stock') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition">
                Stock on Hand →
            </a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('prescriptions.index'))
            <a href="{{ route('prescriptions.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:border-purple-300 hover:bg-purple-50 hover:text-purple-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition">
                Prescriptions →
            </a>
        @endif
    </div>

    {{-- Verification checklist --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900"
         x-data="{ checked: { c1: false, c2: false, c3: false, c4: false, c5: false, c6: false, c7: false } }">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ __('backup.verification_checklist_heading') }}</h2>
            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                  x-text="Object.values(checked).filter(Boolean).length + '/' + Object.values(checked).length + ' verified'">
            </span>
        </div>
        <p class="mt-0.5 text-xs text-slate-500">Work through each item after a restore operation to confirm system integrity.</p>

        <div class="mt-5 space-y-4">
            @php
                $checks = [
                    ['key' => 'c1', 'title' => __('backup.chk_catalog_title'),          'desc' => __('backup.chk_catalog_desc')],
                    ['key' => 'c2', 'title' => __('backup.chk_ledger_title'),           'desc' => __('backup.chk_ledger_desc')],
                    ['key' => 'c3', 'title' => __('backup.chk_audit_title'),            'desc' => __('backup.chk_audit_desc')],
                    ['key' => 'c4', 'title' => __('backup.chk_prescriptions_title'),   'desc' => __('backup.chk_prescriptions_desc')],
                    ['key' => 'c5', 'title' => __('backup.chk_shifts_title'),          'desc' => __('backup.chk_shifts_desc')],
                    ['key' => 'c6', 'title' => __('backup.chk_approvals_title'),       'desc' => __('backup.chk_approvals_desc')],
                    ['key' => 'c7', 'title' => __('backup.chk_users_title'),           'desc' => __('backup.chk_users_desc')],
                ];
            @endphp

            @foreach ($checks as $chk)
                <label :for="'chk-{{ $chk['key'] }}'"
                       class="flex cursor-pointer items-start gap-3 rounded-lg border p-3.5 transition"
                       :class="checked.{{ $chk['key'] }} ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-900/40 dark:bg-emerald-950/30' : 'border-slate-100 bg-slate-50 hover:border-slate-200 dark:border-slate-800 dark:bg-slate-800/40'">
                    <input type="checkbox" :id="'chk-{{ $chk['key'] }}'" x-model="checked.{{ $chk['key'] }}"
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600"/>
                    <div class="flex-1 min-w-0">
                        <span class="block text-sm font-semibold"
                              :class="checked.{{ $chk['key'] }} ? 'text-emerald-800 dark:text-emerald-300' : 'text-slate-800 dark:text-slate-200'">
                            {{ $chk['title'] }}
                        </span>
                        <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $chk['desc'] }}</span>
                    </div>
                    <svg x-show="checked.{{ $chk['key'] }}" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </label>
            @endforeach
        </div>

        {{-- All-clear indicator --}}
        <div x-show="Object.values(checked).every(Boolean)"
             x-cloak
             class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center dark:border-emerald-900/40 dark:bg-emerald-950/40">
            <svg class="mx-auto h-8 w-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="mt-1.5 text-sm font-bold text-emerald-800 dark:text-emerald-200">All verification checks passed</p>
            <p class="text-xs text-emerald-700 dark:text-emerald-300">The system appears to have been restored successfully.</p>
        </div>
    </div>
</div>
