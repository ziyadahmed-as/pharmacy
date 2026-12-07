<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('nav.audit') }}</h1>
            <p class="mt-1 text-sm text-slate-500">Immutable forensic audit trail and system security activity logs</p>
        </div>
        @if ($canExport)
            <div class="flex items-center gap-2.5">
                <a href="{{ route('audit.export', ['format' => 'csv']) }}?{{ $exportQuery }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    {{ __('common.export_csv') }}
                </a>
                <a href="{{ route('audit.export', ['format' => 'pdf']) }}?{{ $exportQuery }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    {{ __('common.export_pdf') }}
                </a>
            </div>
        @endif
    </div>

    @if (! $viewer->hasPermission('audit.view'))
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 font-medium">
            {{ __('audit.technical_only') }}
        </div>
    @endif

    {{-- Activity Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Matching Entries</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900">{{ number_format($logs->total()) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Events Today</div>
            <div class="mt-1.5 text-2xl font-bold text-teal-700">{{ number_format($stats['today'] ?? 0) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Security Alerts Today</div>
            <div class="mt-1.5 text-2xl font-bold {{ ($stats['security_failures_today'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ number_format($stats['security_failures_today'] ?? 0) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Active Users Today</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900">{{ number_format($stats['active_users_today'] ?? 0) }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs space-y-3">
        <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <label for="user" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('audit.user') }}</label>
                <select id="user" wire:model.live="user" class="w-full rounded-xl border border-slate-300 py-1.5 px-2.5 text-xs focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">{{ $u->username }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="role" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('audit.role_used') }}</label>
                <select id="role" wire:model.live="role" class="w-full rounded-xl border border-slate-300 py-1.5 px-2.5 text-xs focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">{{ __('common.all') }}</option>
                    @foreach (\App\Enums\Role::cases() as $r)
                        <option value="{{ $r->value }}">{{ $r->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="action" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('audit.action') }}</label>
                <input id="action" list="audit-actions" wire:model.live.debounce.400ms="action" placeholder="auth.login" class="w-full rounded-xl border border-slate-300 py-1.5 px-2.5 text-xs font-mono focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                <datalist id="audit-actions">
                    @foreach ($actionSuggestions as $actOpt)
                        <option value="{{ $actOpt }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div>
                <label for="from" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('audit.from') }}</label>
                <input id="from" type="date" wire:model.live="from" class="w-full rounded-xl border border-slate-300 py-1.5 px-2.5 text-xs focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
            </div>
            <div>
                <label for="to" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('audit.to') }}</label>
                <input id="to" type="date" wire:model.live="to" class="w-full rounded-xl border border-slate-300 py-1.5 px-2.5 text-xs focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
            </div>
            <div>
                <label for="subject" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">{{ __('audit.subject') }}</label>
                <input id="subject" list="audit-subjects" wire:model.live.debounce.400ms="subject" placeholder="User" class="w-full rounded-xl border border-slate-300 py-1.5 px-2.5 text-xs focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                <datalist id="audit-subjects">
                    @foreach ($subjectSuggestions as $subOpt)
                        <option value="{{ $subOpt }}"></option>
                    @endforeach
                </datalist>
            </div>
        </div>
        @if ($hasFilters)
            <div class="flex justify-end pt-1">
                <button type="button" wire:click="clearFilters" class="text-xs font-semibold text-teal-700 hover:text-teal-900 transition">
                    {{ __('common.clear_filter') }} &times;
                </button>
            </div>
        @endif
    </div>

    {{-- Modern Audit Log Table --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold">
                    <tr>
                        <th class="px-4 py-3.5 text-left">{{ __('common.time') }}</th>
                        <th class="px-4 py-3.5 text-left">{{ __('audit.user') }}</th>
                        <th class="px-4 py-3.5 text-left">{{ __('audit.role_used') }}</th>
                        <th class="px-4 py-3.5 text-left">{{ __('audit.action') }}</th>
                        <th class="px-4 py-3.5 text-left">{{ __('audit.terminal') }}</th>
                        <th class="px-4 py-3.5 text-left">{{ __('audit.old') }}</th>
                        <th class="px-4 py-3.5 text-left">{{ __('audit.new') }}</th>
                        <th class="px-4 py-3.5 text-right">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($logs as $log)
                        @php
                            $old = \App\Services\AuditLogQuery::visibleValues($log->old_values, $log->action, $viewer);
                            $new = \App\Services\AuditLogQuery::visibleValues($log->new_values, $log->action, $viewer);
                            $meta = \App\Services\AuditLogQuery::visibleValues($log->metadata, $log->action, $viewer);

                            // Clean terminal parsing: IP + Client
                            $termParts = explode(' ', (string) $log->terminal, 2);
                            $termIp = $termParts[0] ?? '127.0.0.1';
                            $termUa = $termParts[1] ?? '';
                            $termDevice = str_contains($termUa, 'Windows') ? 'Windows' : (str_contains($termUa, 'Mac') ? 'macOS' : (str_contains($termUa, 'Linux') ? 'Linux' : (str_contains($termUa, 'Android') ? 'Android' : (str_contains($termUa, 'iPhone') ? 'iOS' : 'Web'))));

                            // Human-readable Action label (avoids single-word badges like "Idle" or "Manual")
                            $actionParts = explode('.', (string) $log->action);
                            $actionCategory = $actionParts[0] ?? '';
                            if (count($actionParts) >= 3 && $actionParts[0] === 'auth') {
                                $labelParts = array_slice($actionParts, 1);
                            } elseif (count($actionParts) >= 3 && in_array($actionParts[0], ['catalogue', 'stock', 'user', 'approval', 'settings'], true) && $actionParts[1] !== 'value') {
                                $labelParts = array_slice($actionParts, 1);
                            } elseif (count($actionParts) >= 3 && $actionParts[0] === $actionParts[1]) {
                                $labelParts = array_slice($actionParts, 1);
                            } else {
                                $labelParts = $actionParts;
                            }
                            $actionLabel = ucwords(str_replace('_', ' ', implode(' ', $labelParts)));
                            $subjectLabel = $log->auditable_type ? class_basename($log->auditable_type).($log->auditable_id ? ' #'.$log->auditable_id : '') : null;
                            $actionBadgeClass = match($actionCategory) {
                                'auth' => str_contains($log->action, 'failed') || str_contains($log->action, 'denied') ? 'bg-rose-50 text-rose-700 ring-rose-600/20' : 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                'user' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
                                'approval' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                                'backup' => str_contains($log->action, 'failed') || str_contains($log->action, 'stale') ? 'bg-rose-50 text-rose-700 ring-rose-600/20' : 'bg-cyan-50 text-cyan-800 ring-cyan-600/20',
                                'settings' => 'bg-teal-50 text-teal-800 ring-teal-600/20',
                                'audit' => 'bg-slate-100 text-slate-800 ring-slate-400/30',
                                'catalogue', 'price' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                                'staff' => 'bg-purple-50 text-purple-700 ring-purple-600/20',
                                'sale', 'shift', 'credit', 'finance', 'expense' => 'bg-emerald-50 text-emerald-800 ring-emerald-600/20',
                                'prescription', 'prescriptions', 'dispense', 'controlled', 'controlled_drugs' => 'bg-violet-50 text-violet-800 ring-violet-600/20',
                                'inventory', 'stock', 'reorder', 'recall' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
                                'customer', 'patient', 'report', 'receipt' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
                                default => 'bg-slate-100 text-slate-700 ring-slate-300/40',
                            };

                            // Role badge styling
                            $roleBadgeClass = match($log->role_used) {
                                'owner' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                'pharmacy_manager' => 'bg-teal-50 text-teal-700 ring-teal-600/20',
                                'pharmacy_staff' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
                                'system_admin' => 'bg-purple-50 text-purple-700 ring-purple-600/20',
                                default => 'bg-slate-100 text-slate-600 ring-slate-300/40',
                            };
                        @endphp
                        <tr wire:key="a-{{ $log->id }}" class="hover:bg-slate-50/70 transition">
                            {{-- Time --}}
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-900">{{ local_time($log->created_at, 'H:i:s') }}</div>
                                <div class="font-mono text-[11px] text-slate-400">{{ local_time($log->created_at, 'Y-m-d') }}</div>
                            </td>

                            {{-- User --}}
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5 font-semibold text-slate-900 text-xs">
                                    <div class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">
                                        {{ strtoupper(substr($log->user?->username ?: '?', 0, 1)) }}
                                    </div>
                                    <span class="truncate">{{ $log->user?->username ?: '—' }}</span>
                                </div>
                            </td>

                            {{-- Role used --}}
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($log->role_used)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium ring-1 {{ $roleBadgeClass }}">
                                        {{ __('roles.'.$log->role_used) }}
                                    </span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>

                            {{-- Action --}}
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold ring-1 {{ $actionBadgeClass }}">
                                    {{ $actionLabel }}
                                </span>
                                <span class="block text-[10px] font-mono text-slate-400 mt-0.5">{{ $log->action }}</span>
                                @if ($subjectLabel)
                                    <span class="block text-[10px] text-slate-500 mt-0.5">{{ $subjectLabel }}</span>
                                @endif
                            </td>

                            {{-- Terminal --}}
                            <td class="px-4 py-3 whitespace-nowrap" title="{{ $log->terminal }}">
                                <div class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-lg text-[11px] font-mono text-slate-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    <span>{{ $termIp }}</span>
                                    <span class="text-slate-400 font-sans text-[10px]">({{ $termDevice }})</span>
                                </div>
                            </td>

                            {{-- Old Values --}}
                            <td class="px-4 py-3 max-w-[15rem]">
                                @if ($old && is_array($old))
                                    <div class="space-y-1">
                                        @foreach (array_slice($old, 0, 3) as $k => $v)
                                            <div class="flex items-center gap-1.5 text-[11px] font-mono leading-tight">
                                                <span class="text-slate-400 shrink-0">{{ $k }}:</span>
                                                <span class="text-rose-600 line-through truncate max-w-[10rem]" title="{{ is_array($v) ? json_encode($v) : $v }}">
                                                    {{ is_null($v) ? 'null' : (is_bool($v) ? ($v ? 'true' : 'false') : (is_array($v) ? json_encode($v) : (string)$v)) }}
                                                </span>
                                            </div>
                                        @endforeach
                                        @if (count($old) > 3)
                                            <span class="text-[10px] text-slate-400 font-medium">+{{ count($old) - 3 }} more</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>

                            {{-- New Values / Context --}}
                            <td class="px-4 py-3 max-w-[16rem]">
                                @if ($new && is_array($new))
                                    <div class="space-y-1">
                                        @foreach (array_slice($new, 0, 3) as $k => $v)
                                            <div class="flex items-center gap-1.5 text-[11px] font-mono leading-tight">
                                                <span class="text-slate-500 shrink-0 font-medium">{{ $k }}:</span>
                                                <span class="text-emerald-700 font-semibold truncate max-w-[10rem]" title="{{ is_array($v) ? json_encode($v) : $v }}">
                                                    {{ is_null($v) ? 'null' : (is_bool($v) ? ($v ? 'true' : 'false') : (is_array($v) ? json_encode($v) : (string)$v)) }}
                                                </span>
                                            </div>
                                        @endforeach
                                        @if (count($new) > 3)
                                            <span class="text-[10px] text-slate-400 font-medium">+{{ count($new) - 3 }} more</span>
                                        @endif
                                    </div>
                                @elseif ($meta && is_array($meta))
                                    <div class="space-y-1">
                                        @foreach (array_slice($meta, 0, 2) as $k => $v)
                                            <div class="flex items-center gap-1.5 text-[11px] font-mono leading-tight">
                                                <span class="text-slate-400 shrink-0">{{ $k }}:</span>
                                                <span class="text-slate-700 truncate max-w-[10rem]" title="{{ is_array($v) ? json_encode($v) : $v }}">
                                                    {{ is_null($v) ? 'null' : (is_bool($v) ? ($v ? 'true' : 'false') : (is_array($v) ? json_encode($v) : (string)$v)) }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif ($log->description)
                                    <span class="text-[11px] text-slate-600 line-clamp-2">{{ $log->description }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="showDetail({{ $log->id }})" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold text-teal-700 hover:text-teal-900 hover:bg-teal-50 transition">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>{{ __('common.details') }}</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-slate-400 italic">{{ __('common.no_results') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

    {{-- Detail Drawer --}}
    @if ($detail)
        @php
            $dOld = \App\Services\AuditLogQuery::visibleValues($detail->old_values, $detail->action, $viewer);
            $dNew = \App\Services\AuditLogQuery::visibleValues($detail->new_values, $detail->action, $viewer);
            $dMeta = \App\Services\AuditLogQuery::visibleValues($detail->metadata, $detail->action, $viewer);
        @endphp
        <aside class="fixed inset-y-0 right-0 z-50 w-full max-w-md overflow-y-auto border-l border-slate-200 bg-white p-6 shadow-2xl space-y-5" aria-label="{{ __('common.details') }}">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <h2 class="font-mono text-sm font-bold text-teal-800">{{ $detail->action }}</h2>
                    <span class="text-[11px] text-slate-400 font-mono">ID #{{ $detail->id }}</span>
                </div>
                <button type="button" wire:click="closeDetail" class="text-xs text-slate-500 hover:text-slate-700 font-medium">
                    {{ __('common.close') }} ✕
                </button>
            </div>
            <dl class="space-y-4 text-xs">
                <div>
                    <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('common.time') }}</dt>
                    <dd class="mt-0.5 text-slate-800 font-medium font-mono">{{ local_time($detail->created_at, 'Y-m-d H:i:s') }}</dd>
                </div>
                <div>
                    <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('audit.user') }}</dt>
                    <dd class="mt-0.5 text-slate-800 font-medium">{{ $detail->user?->username ?: '—' }} ({{ $detail->role_used ? __('roles.'.$detail->role_used) : '—' }})</dd>
                </div>
                <div>
                    <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('audit.terminal') }}</dt>
                    <dd class="mt-0.5 break-all font-mono text-slate-600 bg-slate-50 p-2 rounded-lg border border-slate-200 text-[11px]">{{ $detail->terminal }}</dd>
                </div>
                <div>
                    <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('audit.subject') }}</dt>
                    <dd class="mt-0.5 font-medium text-slate-800">{{ $detail->auditable_type ? class_basename($detail->auditable_type).' #'.$detail->auditable_id : '—' }}</dd>
                </div>
                @if ($detail->description)
                    <div>
                        <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('common.note') }}</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $detail->description }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('audit.old') }}</dt>
                    <dd class="mt-1"><pre class="overflow-x-auto rounded-xl border border-slate-200 bg-slate-50 p-3 font-mono text-slate-700">{{ $dOld ? json_encode($dOld, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre></dd>
                </div>
                <div>
                    <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('audit.new') }}</dt>
                    <dd class="mt-1"><pre class="overflow-x-auto rounded-xl border border-slate-200 bg-slate-50 p-3 font-mono text-slate-700">{{ $dNew ? json_encode($dNew, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre></dd>
                </div>
                @if ($dMeta)
                    <div>
                        <dt class="font-semibold uppercase tracking-wider text-slate-400">{{ __('common.details') }}</dt>
                        <dd class="mt-1"><pre class="overflow-x-auto rounded-xl border border-slate-200 bg-slate-50 p-3 font-mono text-slate-700">{{ json_encode($dMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></dd>
                    </div>
                @endif
            </dl>
        </aside>
    @endif
</div>
