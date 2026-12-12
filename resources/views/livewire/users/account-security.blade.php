<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('nav.account_security') }}</h1>
            <p class="mt-1 text-sm text-slate-500">Monitor account lockouts, password resets, 2FA status, and security events</p>
        </div>
        <x-ui.button :href="route('users.index')" variant="secondary" size="sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
            {{ __('nav.users') }}
        </x-ui.button>
    </div>

    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- KPI cards --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <button type="button" wire:click="$set('concern', '{{ $concern === 'locked' ? '' : 'locked' }}')"
            class="card p-4 text-left transition hover:border-rose-300 hover:shadow-sm {{ $concern === 'locked' ? 'ring-2 ring-rose-400 border-rose-200' : '' }}">
            <p class="text-xs font-medium text-slate-500">Locked Accounts</p>
            <p class="mt-1 text-2xl font-bold {{ $kpi['locked'] > 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ $kpi['locked'] }}</p>
        </button>
        <button type="button" wire:click="$set('concern', '{{ $concern === 'must_reset' ? '' : 'must_reset' }}')"
            class="card p-4 text-left transition hover:border-amber-300 hover:shadow-sm {{ $concern === 'must_reset' ? 'ring-2 ring-amber-400 border-amber-200' : '' }}">
            <p class="text-xs font-medium text-slate-500">Must Reset Password</p>
            <p class="mt-1 text-2xl font-bold {{ $kpi['mustReset'] > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ $kpi['mustReset'] }}</p>
        </button>
        <button type="button" wire:click="$set('concern', '{{ $concern === 'suspended' ? '' : 'suspended' }}')"
            class="card p-4 text-left transition hover:border-orange-300 hover:shadow-sm {{ $concern === 'suspended' ? 'ring-2 ring-orange-400 border-orange-200' : '' }}">
            <p class="text-xs font-medium text-slate-500">Suspended</p>
            <p class="mt-1 text-2xl font-bold {{ $kpi['suspended'] > 0 ? 'text-orange-700' : 'text-slate-900' }}">{{ $kpi['suspended'] }}</p>
        </button>
        <button type="button" wire:click="$set('concern', '{{ $concern === 'no_2fa' ? '' : 'no_2fa' }}')"
            class="card p-4 text-left transition hover:border-sky-300 hover:shadow-sm {{ $concern === 'no_2fa' ? 'ring-2 ring-sky-400 border-sky-200' : '' }}">
            <p class="text-xs font-medium text-slate-500">Privileged, No 2FA</p>
            <p class="mt-1 text-2xl font-bold {{ $kpi['no2fa'] > 0 ? 'text-sky-700' : 'text-slate-900' }}">{{ $kpi['no2fa'] }}</p>
        </button>
        <div class="card p-4">
            <p class="text-xs font-medium text-slate-500">With Failed Attempts</p>
            <p class="mt-1 text-2xl font-bold {{ $kpi['failedAttempts'] > 0 ? 'text-amber-700' : 'text-slate-900' }}">{{ $kpi['failedAttempts'] }}</p>
        </div>
    </div>
    @if ($concern !== '')
        <p class="text-xs text-slate-500 -mt-3">
            Filtering by: <span class="font-semibold text-slate-700">{{ match($concern) { 'locked' => 'Locked Accounts', 'must_reset' => 'Must Reset Password', 'suspended' => 'Suspended', 'no_2fa' => 'Privileged without 2FA', default => $concern } }}</span>
            &nbsp;<button wire:click="$set('concern','')" class="text-teal-600 underline hover:no-underline">clear</button>
        </p>
    @endif

    {{-- Search --}}
    <div class="card p-4 flex items-end gap-3">
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Search</label>
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Username or name…"
                   class="rounded-lg border border-slate-300 py-1.5 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition w-64">
        </div>
    </div>

    {{-- User security table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/75 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">User</th>
                        <th class="px-4 py-3 text-left">Roles</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">2FA</th>
                        <th class="px-4 py-3 text-center">Failed Attempts</th>
                        <th class="px-4 py-3 text-center">Locked At</th>
                        <th class="px-4 py-3 text-center">Must Reset</th>
                        <th class="px-4 py-3 text-center">Last Login</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($users as $u)
                        <tr wire:key="sec-{{ $u->id }}" class="hover:bg-slate-50/60 transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="relative h-8 w-8 shrink-0">
                                        <img src="{{ route('users.photo', $u) }}" alt=""
                                             class="h-8 w-8 rounded-full object-cover ring-1 ring-slate-200"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                        <div class="hidden h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-600 ring-1 ring-slate-300">
                                            {{ strtoupper(substr($u->name, 0, 1)) }}
                                        </div>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-slate-900 text-xs">{{ $u->name }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">{{ $u->username }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ collect($u->roleEnums())->map(fn($r) => $r->code())->implode(', ') ?: '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold
                                    @if($u->status === 'active') bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20
                                    @elseif($u->status === 'locked') bg-rose-50 text-rose-700 ring-1 ring-rose-600/20
                                    @elseif($u->status === 'suspended') bg-orange-50 text-orange-700 ring-1 ring-orange-600/20
                                    @elseif($u->status === 'pending_approval') bg-amber-50 text-amber-700 ring-1 ring-amber-600/20
                                    @else bg-slate-100 text-slate-600 ring-1 ring-slate-500/20 @endif">
                                    {{ $u->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($u->two_factor_enabled)
                                    <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold bg-teal-50 text-teal-700 ring-1 ring-teal-600/20">ON</span>
                                @else
                                    <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold bg-slate-100 text-slate-500 ring-1 ring-slate-400/20">OFF</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($u->failed_login_attempts > 0)
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold bg-rose-50 text-rose-700 ring-1 ring-rose-600/20">{{ $u->failed_login_attempts }}</span>
                                @else
                                    <span class="text-slate-300 text-xs">0</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-xs text-slate-500">
                                @if ($u->locked_at)
                                    <span class="text-rose-600 font-medium">{{ $u->locked_at->diffForHumans() }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($u->must_change_password)
                                    <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20">YES</span>
                                @else
                                    <span class="text-slate-300 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center text-xs text-slate-500">
                                {{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1 justify-end">
                                    <a href="{{ route('users.show', $u) }}"
                                       class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50 transition"
                                       title="View Profile">
                                        View
                                    </a>
                                    @if ($u->isLocked() && $u->id !== auth()->id())
                                        <button type="button" wire:click="open('unlock', {{ $u->id }})"
                                            class="rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700 hover:bg-amber-100 transition">
                                            Unlock
                                        </button>
                                    @endif
                                    @if ($u->is_active && $u->id !== auth()->id())
                                        <button type="button" wire:click="open('reset', {{ $u->id }})"
                                            class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50 transition">
                                            Reset Pwd
                                        </button>
                                        <button type="button" wire:click="open('logout', {{ $u->id }})"
                                            class="rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 transition">
                                            Sign Out
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400 italic">
                                No accounts match the current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/50">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- Recent Security Events --}}
    @if ($recentEvents->isNotEmpty())
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50">
                <h2 class="text-sm font-bold text-slate-900">Recent Security Events</h2>
                <p class="text-xs text-slate-500 mt-0.5">Last 30 security-related audit log entries</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/75 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Event</th>
                            <th class="px-4 py-2.5 text-left">Actor</th>
                            <th class="px-4 py-2.5 text-left">IP Address</th>
                            <th class="px-4 py-2.5 text-left">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @foreach ($recentEvents as $event)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-4 py-2 font-mono text-slate-700">
                                    <span class="inline-flex items-center gap-1.5">
                                        @if (str_contains($event->action, 'failed') || str_contains($event->action, 'locked') || str_contains($event->action, 'suspended'))
                                            <span class="h-1.5 w-1.5 rounded-full bg-rose-400 shrink-0"></span>
                                        @elseif (str_contains($event->action, 'reset') || str_contains($event->action, 'terminated'))
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400 shrink-0"></span>
                                        @else
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                                        @endif
                                        {{ $event->action }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-slate-500">
                                    {{ $event->user?->username ?? '—' }}
                                </td>
                                <td class="px-4 py-2 font-mono text-slate-400">
                                    {{ $event->ip_address ?? '—' }}
                                </td>
                                <td class="px-4 py-2 text-slate-400">
                                    {{ $event->created_at->diffForHumans() }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Modals --}}
    @if ($modal !== '')
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
             role="dialog" aria-modal="true"
             wire:click.self="closeModal">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                @error('approval')
                    <p class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 font-medium" role="alert">{{ $message }}</p>
                @enderror

                @if (in_array($modal, ['unlock', 'reset']))
                    <h2 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-100">
                        {{ $modal === 'unlock' ? __('users.unlock') : __('users.reset_password') }}
                        @if ($target) — {{ $target->username }} @endif
                    </h2>
                    <div class="mt-4 space-y-4">
                        <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
                            <input type="checkbox" wire:model="identityVerified"
                                   class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                            <span>{{ __('users.identity_verified') }}</span>
                        </label>
                        @error('identityVerified')
                            <p class="text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                                {{ __('users.verification_note') }}
                            </label>
                            <textarea wire:model="note" rows="2"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"></textarea>
                            @error('note')
                                <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        @error('target')
                            <p class="text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mt-6 flex justify-end gap-2.5 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            {{ __('common.cancel') }}
                        </button>
                        <button type="button"
                            wire:click="{{ $modal === 'unlock' ? 'unlock' : 'resetPassword' }}"
                            wire:loading.attr="disabled"
                            class="rounded-xl bg-teal-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                            {{ __('common.confirm') }}
                        </button>
                    </div>

                @elseif ($modal === 'reveal')
                    <h2 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-100">{{ __('users.temp_password_title') }}</h2>
                    <p class="mt-3 text-xs text-slate-600">{{ __('users.temp_password_help', ['user' => $revealedFor]) }}</p>
                    <div class="mt-4 flex items-center gap-2" x-data="{ copied: false }">
                        <code class="flex-1 break-all rounded-xl bg-slate-100 px-4 py-2.5 font-mono text-base font-bold text-slate-900 border border-slate-200" id="sec-tmp-pw">{{ $revealedPassword }}</code>
                        <button type="button"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                            @click="navigator.clipboard.writeText(document.getElementById('sec-tmp-pw').innerText); copied = true"
                            x-text="copied ? '{{ __('users.copied') }}' : '{{ __('users.copy') }}'">
                        </button>
                    </div>
                    <div class="mt-6 flex justify-end pt-4 border-t border-slate-100">
                        <button type="button" wire:click="closeModal"
                            class="rounded-xl bg-teal-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                            {{ __('common.close') }}
                        </button>
                    </div>

                @elseif ($modal === 'logout')
                    <h2 class="text-base font-bold text-slate-900 pb-3 border-b border-slate-100">
                        Force Sign Out @if ($target) — {{ $target->username }} @endif
                    </h2>
                    <p class="mt-3 text-sm text-slate-600">
                        This will immediately terminate all active sessions for this account.
                        The user will need to sign in again.
                    </p>
                    @error('target')
                        <p class="mt-3 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p>
                    @enderror
                    <div class="mt-6 flex justify-end gap-2.5 pt-4 border-t border-slate-100">
                        <button type="button" wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                            {{ __('common.cancel') }}
                        </button>
                        <button type="button" wire:click="forceLogout"
                            wire:loading.attr="disabled"
                            class="rounded-xl bg-rose-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-rose-700 transition">
                            Sign Out Now
                        </button>
                    </div>
                @endif

            </div>
        </div>
    @endif

</div>
