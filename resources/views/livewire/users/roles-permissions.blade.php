<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('nav.roles_permissions') }}</h1>
            <p class="mt-1 text-sm text-slate-500">View roles, their permissions, and assigned users</p>
        </div>
        <x-ui.button :href="route('users.index')" variant="secondary" size="sm">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/></svg>
            {{ __('nav.users') }}
        </x-ui.button>
    </div>

    {{-- Role cards grid --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($roles as $role)
            @php
                $enum = \App\Enums\Role::tryFrom($role->slug);
                $isActive = $activeRole === $role->slug;
                $colors = match($role->slug) {
                    'system_admin'      => ['card' => 'border-violet-200 bg-violet-50/60', 'badge' => 'bg-violet-100 text-violet-800', 'ring' => 'ring-2 ring-violet-400'],
                    'owner'             => ['card' => 'border-teal-200 bg-teal-50/60',   'badge' => 'bg-teal-100 text-teal-800',   'ring' => 'ring-2 ring-teal-400'],
                    'pharmacy_manager'  => ['card' => 'border-sky-200 bg-sky-50/60',     'badge' => 'bg-sky-100 text-sky-800',     'ring' => 'ring-2 ring-sky-400'],
                    default             => ['card' => 'border-slate-200 bg-slate-50/60', 'badge' => 'bg-slate-100 text-slate-700', 'ring' => 'ring-2 ring-slate-400'],
                };
                $permCount = $enum ? count(\App\Support\Permissions::forRole($enum, activeOnly: false)) : 0;
            @endphp
            <button type="button"
                wire:click="selectRole('{{ $role->slug }}')"
                class="rounded-xl border p-4 text-left transition hover:shadow-sm {{ $colors['card'] }} {{ $isActive ? $colors['ring'] : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ $role->name }}</p>
                        @if ($role->description)
                            <p class="mt-0.5 text-xs text-slate-500 line-clamp-2">{{ $role->description }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $colors['badge'] }}">
                        {{ $role->users_count }}
                    </span>
                </div>
                <div class="mt-3 flex items-center gap-3 text-xs text-slate-500">
                    <span>{{ $permCount }} permissions</span>
                    <span class="text-slate-300">·</span>
                    <span>{{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}</span>
                </div>
                @if ($enum)
                    <div class="mt-2">
                        <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-bold tracking-widest {{ $colors['badge'] }}">
                            {{ $enum->code() }}
                        </span>
                    </div>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Expanded role panel --}}
    @if ($activeRole !== '')
        @php
            $activeEnum = \App\Enums\Role::tryFrom($activeRole);
            $activeRoleModel = $roles->firstWhere('slug', $activeRole);
        @endphp
        <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="flex items-center justify-between gap-4 px-5 py-4 border-b border-slate-100 bg-slate-50/50">
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ $activeRoleModel?->name }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $activeRoleModel?->description ?: 'No description.' }}</p>
                </div>
                <button type="button" wire:click="selectRole('')" class="text-slate-400 hover:text-slate-700 transition">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="grid gap-6 p-5 md:grid-cols-2">

                {{-- Permissions by module --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Permissions</h3>
                    <div class="space-y-3">
                        @foreach ($byModule as $module => $perms)
                            @php
                                $modulePerms = collect($perms)->filter(fn($def, $perm) => isset($rolePerms[$activeRole][$perm]));
                            @endphp
                            @if ($modulePerms->isNotEmpty())
                                <div class="rounded-lg border border-slate-100 overflow-hidden">
                                    <div class="bg-slate-50 px-3 py-1.5">
                                        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                            {{ ucwords(str_replace('_', ' ', $module)) }}
                                        </span>
                                    </div>
                                    <ul class="divide-y divide-slate-50">
                                        @foreach ($modulePerms as $permName => $def)
                                            <li class="flex items-center gap-2 px-3 py-2 text-xs">
                                                <svg class="h-3.5 w-3.5 shrink-0 {{ $def['active'] ? 'text-emerald-500' : 'text-slate-300' }}" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                <span class="{{ $def['active'] ? 'text-slate-800' : 'text-slate-400' }} font-mono">{{ $permName }}</span>
                                                @if (!$def['active'])
                                                    <span class="ml-auto text-[10px] text-slate-400 italic">inactive</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Users with this role --}}
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        Users ({{ $roleUsers->count() }})
                    </h3>
                    @if ($roleUsers->isEmpty())
                        <p class="text-sm text-slate-400 italic">No users assigned to this role.</p>
                    @else
                        <ul class="space-y-2">
                            @foreach ($roleUsers as $u)
                                <li class="flex items-center gap-3 rounded-lg border border-slate-100 bg-slate-50/40 px-3 py-2.5">
                                    {{-- Avatar --}}
                                    <div class="relative h-8 w-8 shrink-0">
                                        <img src="{{ route('users.photo', $u) }}"
                                             alt=""
                                             class="h-8 w-8 rounded-full object-cover ring-1 ring-slate-200"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                                        <div class="hidden h-8 w-8 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-600 ring-1 ring-slate-300">
                                            {{ strtoupper(substr($u->name, 0, 1)) }}
                                        </div>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $u->name }}</p>
                                        <p class="text-xs text-slate-500 font-mono truncate">{{ $u->username }}</p>
                                    </div>
                                    <div class="shrink-0 flex items-center gap-1.5">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[11px] font-semibold
                                            @if($u->status === 'active') bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20
                                            @elseif($u->status === 'suspended') bg-orange-50 text-orange-700 ring-1 ring-orange-600/20
                                            @elseif($u->status === 'locked') bg-rose-50 text-rose-700 ring-1 ring-rose-600/20
                                            @else bg-slate-100 text-slate-500 ring-1 ring-slate-400/20 @endif">
                                            {{ $u->status }}
                                        </span>
                                        <a href="{{ route('users.show', $u) }}"
                                           class="text-teal-600 hover:text-teal-800 transition"
                                           title="View profile">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Full permission matrix table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50">
            <h2 class="text-sm font-bold text-slate-900">Full Permission Matrix</h2>
            <p class="mt-0.5 text-xs text-slate-500">Permissions assigned to each role across all modules.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 w-48">Permission</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 w-32">Module</th>
                        @foreach (\App\Enums\Role::cases() as $role)
                            <th class="px-3 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-500 w-20">{{ $role->code() }}</th>
                        @endforeach
                        <th class="px-3 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500 w-16">Active</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($byModule as $module => $perms)
                        <tr class="bg-slate-50/40">
                            <td colspan="{{ 3 + count(\App\Enums\Role::cases()) }}" class="px-4 py-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                                    {{ ucwords(str_replace('_', ' ', $module)) }}
                                </span>
                            </td>
                        </tr>
                        @foreach ($perms as $permName => $def)
                            <tr class="hover:bg-slate-50/50 transition {{ !$def['active'] ? 'opacity-50' : '' }}">
                                <td class="px-4 py-2 font-mono text-slate-700">{{ $permName }}</td>
                                <td class="px-4 py-2 text-slate-400">{{ $def['module'] }}</td>
                                @foreach (\App\Enums\Role::cases() as $role)
                                    <td class="px-3 py-2 text-center">
                                        @if (isset($rolePerms[$role->value][$permName]))
                                            <svg class="h-4 w-4 text-emerald-500 mx-auto" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                        @else
                                            <span class="text-slate-200">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-3 py-2 text-center">
                                    @if ($def['active'])
                                        <span class="inline-block h-2 w-2 rounded-full bg-emerald-400"></span>
                                    @else
                                        <span class="inline-block h-2 w-2 rounded-full bg-slate-300"></span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/40 text-xs text-slate-500">
            <span class="font-semibold">SA</span> = System Administrator &nbsp;·&nbsp;
            <span class="font-semibold">OW</span> = Owner &nbsp;·&nbsp;
            <span class="font-semibold">PM</span> = Pharmacy Manager &nbsp;·&nbsp;
            <span class="font-semibold">PS</span> = Pharmacy Staff &nbsp;·&nbsp;
            <span class="inline-block h-2 w-2 rounded-full bg-emerald-400 align-middle"></span> Active &nbsp;·&nbsp;
            <span class="inline-block h-2 w-2 rounded-full bg-slate-300 align-middle"></span> Inactive (future stage)
        </div>
    </div>

</div>
