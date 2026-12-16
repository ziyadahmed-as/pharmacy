<div class="space-y-6">

    {{-- ═══════════════════════════════════════════════════════════════════════
         1. PAGE HEADER
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">User Accounts</h1>
            <p class="mt-1 text-sm text-slate-500">Manage system user accounts, roles, and access</p>
        </div>
        @if ($canManage)
            <div>
                <a
                    href="{{ route('users.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Create User
                </a>
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         2. FLASH STATUS + CREDENTIAL REVEALS
    ══════════════════════════════════════════════════════════════════════════ --}}
    @if (session('status'))
        <div class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="alert">
            <svg class="h-4 w-4 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            {{ session('status') }}
        </div>
    @endif

    @foreach ($reveals as $rv)
        <div
            class="flex items-center justify-between gap-4 rounded-xl border border-teal-200 bg-teal-50/70 px-4 py-3 text-sm text-teal-900"
            wire:key="rv-{{ $rv->id }}"
        >
            <div class="flex min-w-0 items-center gap-2">
                <svg class="h-5 w-5 shrink-0 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                </svg>
                <span class="font-semibold">Temporary password ready — shown once</span>
            </div>
            <button
                type="button"
                wire:click="revealCredential({{ $rv->id }})"
                wire:loading.attr="disabled"
                wire:target="revealCredential({{ $rv->id }})"
                class="shrink-0 rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-teal-700 disabled:opacity-60"
            >
                Show once
            </button>
        </div>
    @endforeach

    @error('reveal')
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800" role="alert">
            {{ $message }}
        </div>
    @enderror

    {{-- ═══════════════════════════════════════════════════════════════════════
         3. KPI CARDS (8 cards: 2col mobile, 4col md, 8col xl)
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">

        {{-- 1. Total --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-slate-900">{{ $kpi['totalUsers'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">Total Users</p>
        </div>

        {{-- 2. Active --}}
        <button
            type="button"
            wire:click="$set('statusFilter','active')"
            class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 text-left transition hover:border-emerald-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-emerald-700">{{ $kpi['activeUsers'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">Active</p>
        </button>

        {{-- 3. Inactive --}}
        <button
            type="button"
            wire:click="$set('statusFilter','deactivated')"
            class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 text-left transition hover:border-slate-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-slate-600">{{ $kpi['inactiveUsers'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">Inactive</p>
        </button>

        {{-- 4. Suspended --}}
        <button
            type="button"
            wire:click="$set('statusFilter','suspended')"
            class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 text-left transition hover:border-orange-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-orange-700">{{ $kpi['suspendedUsers'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">Suspended</p>
        </button>

        {{-- 5. Pending --}}
        <button
            type="button"
            wire:click="$set('statusFilter','pending_approval')"
            class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 text-left transition hover:border-amber-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-amber-700">{{ $kpi['pendingUsers'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">Pending</p>
        </button>

        {{-- 6. Locked --}}
        <button
            type="button"
            wire:click="$set('statusFilter','locked')"
            class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 text-left transition hover:border-rose-300 hover:shadow-md"
        >
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-rose-700">{{ $kpi['lockedUsers'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">Locked</p>
        </button>

        {{-- 7. No Staff Record --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-sky-700">{{ $kpi['noStaff'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">No Staff Record</p>
        </div>

        {{-- 8. Must Reset Pwd --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">
            <div class="flex items-center justify-between gap-2">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                    </svg>
                </div>
                <span class="text-2xl font-bold text-amber-700">{{ $kpi['mustResetPwd'] }}</span>
            </div>
            <p class="mt-2 text-xs font-medium text-slate-500">Must Reset Pwd</p>
        </div>

    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         4. ACTIVE FILTER INDICATOR
    ══════════════════════════════════════════════════════════════════════════ --}}
    @if ($statusFilter !== '' || $roleFilter !== '')
        <div class="flex items-center gap-3 rounded-xl border border-teal-200 bg-teal-50 px-4 py-2.5 text-sm text-teal-800">
            <svg class="h-4 w-4 shrink-0 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
            </svg>
            <span class="font-medium">Filtered by:</span>
            @if ($statusFilter !== '')
                <span class="rounded-lg bg-teal-100 px-2 py-0.5 text-xs font-semibold text-teal-700">Status: {{ ucfirst(str_replace('_', ' ', $statusFilter)) }}</span>
            @endif
            @if ($roleFilter !== '')
                <span class="rounded-lg bg-teal-100 px-2 py-0.5 text-xs font-semibold text-teal-700">Role: {{ $roleFilter }}</span>
            @endif
            <button
                type="button"
                wire:click="$set('statusFilter', ''); $set('roleFilter', '')"
                class="ml-auto inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:text-teal-900 transition"
            >
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Clear filters
            </button>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         5. FILTERS ROW
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">
        <div class="flex flex-wrap items-end gap-3">

            {{-- Search --}}
            <div class="min-w-48 flex-1">
                <label for="u-search" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Search</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                    </svg>
                    <input
                        id="u-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search by name, username or email…"
                        class="w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                    >
                </div>
            </div>

            {{-- Status --}}
            <div>
                <label for="u-status" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Status</label>
                <select
                    id="u-status"
                    wire:model.live="statusFilter"
                    class="rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                >
                    <option value="">All statuses</option>
                    <option value="active">Active</option>
                    <option value="deactivated">Inactive</option>
                    <option value="suspended">Suspended</option>
                    <option value="pending_approval">Pending Approval</option>
                    <option value="locked">Locked</option>
                </select>
            </div>

            {{-- Role --}}
            <div>
                <label for="u-role" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Role</label>
                <select
                    id="u-role"
                    wire:model.live="roleFilter"
                    class="rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                >
                    <option value="">All roles</option>
                    @foreach ($allRoles as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Sort --}}
            <div>
                <label for="u-sort" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Sort</label>
                <select
                    id="u-sort"
                    wire:model.live="sortField"
                    class="rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                >
                    <option value="username">Username</option>
                    <option value="name">Name</option>
                    <option value="created_at">Date Created</option>
                    <option value="last_login_at">Last Login</option>
                </select>
            </div>

            {{-- Sort direction --}}
            <button
                type="button"
                wire:click="$set('sortDirection', '{{ $sortDirection === 'asc' ? 'desc' : 'asc' }}')"
                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition"
                title="Toggle sort direction"
            >
                @if ($sortDirection === 'asc')
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                    </svg>
                @else
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h9m5-4v12m0 0l-4-4m4 4l4-4"/>
                    </svg>
                @endif
            </button>

        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         6. USER TABLE
    ══════════════════════════════════════════════════════════════════════════ --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/80">
                    <tr class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <th class="w-12 px-4 py-3.5"></th>
                        <th class="px-4 py-3.5 text-left">Username</th>
                        <th class="px-4 py-3.5 text-left">Name</th>
                        <th class="hidden px-4 py-3.5 text-left md:table-cell">Email</th>
                        <th class="hidden px-4 py-3.5 text-left lg:table-cell">Roles</th>
                        <th class="px-4 py-3.5 text-left">Status</th>
                        <th class="hidden px-4 py-3.5 text-left xl:table-cell">Last Login</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($users as $u)
                        @php
                            $isWaiting = in_array($u->id, $waiting);
                            $statusClasses = match ($u->status) {
                                'active'           => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                'locked'           => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                                'pending_approval' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                'suspended'        => 'bg-orange-50 text-orange-700 ring-1 ring-orange-600/20',
                                default            => 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20',
                            };
                            $statusLabel = match ($u->status) {
                                'active'           => 'Active',
                                'locked'           => 'Locked',
                                'pending_approval' => 'Pending',
                                'suspended'        => 'Suspended',
                                'deactivated'      => 'Inactive',
                                default            => ucfirst($u->status),
                            };
                            $initials = strtoupper(mb_substr($u->name, 0, 1)) . strtoupper(mb_substr(strstr($u->name, ' ') ?: ' ', 1, 1));
                        @endphp
                        <tr
                            wire:key="u-{{ $u->id }}"
                            class="transition hover:bg-slate-50/60 {{ $isWaiting ? 'bg-sky-50/30 ring-1 ring-inset ring-sky-200' : '' }}"
                        >
                            {{-- Photo --}}
                            <td class="px-4 py-3">
                                <div class="relative h-9 w-9 shrink-0">
                                    <img
                                        src="{{ route('users.photo', $u) }}"
                                        alt="{{ $u->name }}"
                                        class="h-9 w-9 rounded-full object-cover ring-1 ring-slate-200"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"
                                    >
                                    <div
                                        class="h-9 w-9 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700 ring-1 ring-slate-200"
                                        style="display:none;"
                                        aria-hidden="true"
                                    >{{ $initials }}</div>
                                </div>
                            </td>

                            {{-- Username + badges --}}
                            <td class="px-4 py-3">
                                <div class="font-mono text-sm font-semibold text-slate-900">{{ $u->username }}</div>
                                <div class="mt-0.5 flex flex-wrap gap-1">
                                    @if ($u->two_factor_enabled)
                                        <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-teal-50 text-teal-700 ring-1 ring-teal-600/20">2FA</span>
                                    @endif
                                    @if ($u->must_change_password)
                                        <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20">Reset Pwd</span>
                                    @endif
                                    @if ($isWaiting)
                                        <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-sky-50 text-sky-700 ring-1 ring-sky-600/20">Awaiting Approval</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Full Name + staff --}}
                            <td class="px-4 py-3">
                                <div class="font-medium leading-tight text-slate-800">
                                    @if ($canManage || $canRecover)
                                        <a href="{{ route('users.show', $u) }}" class="transition hover:text-teal-700">{{ $u->name }}</a>
                                    @else
                                        {{ $u->name }}
                                    @endif
                                </div>
                                @if ($u->staff)
                                    <div class="mt-0.5 text-[11px] text-slate-400 leading-tight">
                                        {{ $u->staff->job_title ?? $u->staff->title ?? 'Staff' }}
                                        @if ($u->staff->department)
                                            &middot; {{ $u->staff->department }}
                                        @endif
                                    </div>
                                @endif
                                @if (isset($openVariancesByUser) && ($uv = $openVariancesByUser->get($u->id)))
                                    <a href="{{ route('shifts.variances', ['staff' => $u->id]) }}"
                                       class="mt-1 inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-semibold font-mono {{ (int) $uv->net_signed < 0 ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' }}">
                                        Shift Variance: {{ (int) $uv->net_signed > 0 ? '+' : '' }}{{ number_format(((int) $uv->net_signed) / 100, 2) }} ETB ({{ $uv->cnt }})
                                    </a>
                                @endif
                            </td>

                            {{-- Email (md+) --}}
                            <td class="hidden px-4 py-3 md:table-cell">
                                <span class="block max-w-[13rem] truncate text-xs text-slate-500" title="{{ $u->email }}">
                                    {{ $u->email ?: '—' }}
                                </span>
                            </td>

                            {{-- Roles (lg+) --}}
                            <td class="hidden px-4 py-3 lg:table-cell">
                                <div class="flex flex-wrap gap-1">
                                    @forelse (collect($u->roleEnums()) as $r)
                                        <span
                                            class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-700 ring-1 ring-slate-300/60"
                                            title="{{ $r->label() }}"
                                        >{{ $r->code() }}</span>
                                    @empty
                                        <span class="text-xs text-slate-400">—</span>
                                    @endforelse
                                </div>
                            </td>

                            {{-- Status badge --}}
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusClasses }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>

                            {{-- Last Login (xl+) --}}
                            <td class="hidden whitespace-nowrap px-4 py-3 text-xs text-slate-500 xl:table-cell">
                                {{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}
                            </td>

                            {{-- Actions dropdown --}}
                            <td class="px-4 py-3 text-right">
                                <div class="relative inline-block" x-data="{ open: false }" @click.outside="open = false">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 transition inline-flex items-center gap-1"
                                    >
                                        Actions
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        class="absolute right-0 z-30 mt-1 w-48 rounded-xl border border-slate-200 bg-white shadow-lg py-1"
                                    >
                                        {{-- View Profile --}}
                                        @if ($canManage || $canRecover)
                                            <a
                                                href="{{ route('users.show', $u) }}"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                View Profile
                                            </a>
                                        @endif

                                        {{-- Edit Account --}}
                                        @if ($canManage)
                                            <a
                                                href="{{ route('users.edit', $u) }}"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Edit Account
                                            </a>
                                        @endif

                                        {{-- Manage Roles --}}
                                        @if ($canManage && !$isWaiting && $u->status !== 'pending_approval')
                                            <button
                                                type="button"
                                                wire:click="open('roles', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                                </svg>
                                                Manage Roles
                                            </button>
                                        @endif

                                        {{-- Separator before status actions --}}
                                        @if ($canManage && ($u->status === 'active' || $u->status === 'suspended' || $u->status === 'deactivated'))
                                            <div class="my-1 border-t border-slate-100"></div>
                                        @endif

                                        {{-- Suspend --}}
                                        @if ($canManage && $u->status === 'active' && $u->id !== auth()->id())
                                            <button
                                                type="button"
                                                wire:click="open('suspend', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                </svg>
                                                Suspend
                                            </button>
                                        @endif

                                        {{-- Unsuspend --}}
                                        @if ($canManage && $u->status === 'suspended')
                                            <button
                                                type="button"
                                                wire:click="open('unsuspend', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0"/>
                                                </svg>
                                                Unsuspend
                                            </button>
                                        @endif

                                        {{-- Deactivate --}}
                                        @if ($canManage && $u->status === 'active' && $u->id !== auth()->id())
                                            <button
                                                type="button"
                                                wire:click="open('deactivate', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-12.728 12.728M5.636 5.636l12.728 12.728"/>
                                                </svg>
                                                Deactivate
                                            </button>
                                        @endif

                                        {{-- Reactivate --}}
                                        @if ($canManage && $u->status === 'deactivated')
                                            <button
                                                type="button"
                                                wire:click="open('reactivate', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-teal-700 hover:bg-teal-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                </svg>
                                                Reactivate
                                            </button>
                                        @endif

                                        {{-- Activate --}}
                                        @if ($canActivate && in_array($u->status, ['pending_approval', 'deactivated']))
                                            <button
                                                type="button"
                                                wire:click="open('activate', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-emerald-700 hover:bg-emerald-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                Activate
                                            </button>
                                        @endif

                                        {{-- Separator before recovery actions --}}
                                        @if ($canRecover && $u->id !== auth()->id() && in_array($u->status, ['active', 'locked']))
                                            <div class="my-1 border-t border-slate-100"></div>
                                        @endif

                                        {{-- Unlock --}}
                                        @if ($canRecover && $u->status === 'locked' && $u->id !== auth()->id())
                                            <button
                                                type="button"
                                                wire:click="open('unlock', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                                                </svg>
                                                Unlock Account
                                            </button>
                                        @endif

                                        {{-- Reset Password --}}
                                        @if ($canRecover && in_array($u->status, ['active', 'locked']) && $u->id !== auth()->id())
                                            <button
                                                type="button"
                                                wire:click="open('reset', {{ $u->id }})"
                                                @click="open = false"
                                                class="flex items-center gap-2 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition w-full"
                                            >
                                                <svg class="h-3.5 w-3.5 shrink-0 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                                </svg>
                                                Reset Password
                                            </button>
                                        @endif

                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3 text-slate-400">
                                    <svg class="h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.25" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <p class="text-sm">No users found matching your filters.</p>
                                    @if ($canManage && $search === '' && $statusFilter === '' && $roleFilter === '')
                                        <a href="{{ route('users.create') }}" class="mt-1 text-xs font-semibold text-teal-700 hover:text-teal-800">
                                            Create the first user account
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- 7. PAGINATION --}}
        @if ($users->hasPages())
            <div class="border-t border-slate-200 bg-slate-50/50 px-5 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         8. MODALS
    ══════════════════════════════════════════════════════════════════════════ --}}
    @if ($modal !== '')
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            wire:click.self="closeModal"
        >

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: create
            ─────────────────────────────────────────────────────────────────── --}}
            @if ($modal === 'create')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 max-h-[90vh] overflow-y-auto">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-100">
                            <svg class="h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Create User Account</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Set up login credentials and assign roles</p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">

                        {{-- Staff picker --}}
                        <div>
                            <label for="m-staffId" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Link to Staff Record
                            </label>
                            <select
                                id="m-staffId"
                                wire:model="staffId"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                            >
                                <option value="">— No staff link —</option>
                                @foreach ($availableStaff as $s)
                                    <option value="{{ $s->id }}">
                                        {{ $s->name }}@if ($s->job_title ?? $s->title ?? null) &mdash; {{ $s->job_title ?? $s->title }}@endif
                                    </option>
                                @endforeach
                            </select>
                            @error('staffId') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        {{-- Username --}}
                        <div>
                            <label for="m-username" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Username <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="m-username"
                                type="text"
                                wire:model="username"
                                autocomplete="off"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                            >
                            @error('username') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        {{-- Email --}}
                        <div>
                            <label for="m-email" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Email
                            </label>
                            <input
                                id="m-email"
                                type="email"
                                wire:model="email"
                                autocomplete="off"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                            >
                            @error('email') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        {{-- Roles (system_admin excluded) --}}
                        <fieldset>
                            <legend class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-700">Roles</legend>
                            <div class="space-y-1.5 rounded-xl border border-slate-200 bg-slate-50/50 p-3">
                                @foreach ($allRoles as $role)
                                    @if ($role->value !== 'system_admin')
                                        <label class="flex items-center gap-2.5 text-sm cursor-pointer" wire:key="cr-{{ $role->value }}">
                                            <input
                                                type="checkbox"
                                                wire:model="roles"
                                                value="{{ $role->value }}"
                                                class="rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                            >
                                            <span class="font-medium text-slate-700">{{ $role->label() }}</span>
                                            <span class="ml-auto text-[10px] font-bold text-slate-400">{{ $role->code() }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                            @error('roles') <p class="mt-2 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                        </fieldset>

                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="createAccount"
                            wire:loading.attr="disabled"
                            wire:target="createAccount"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="createAccount" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Submit for Approval
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: roles
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'roles')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200 max-h-[90vh] overflow-y-auto">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-100">
                            <svg class="h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Manage Roles</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        <fieldset>
                            <legend class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-700">Roles</legend>
                            <div class="space-y-1.5 rounded-xl border border-slate-200 bg-slate-50/50 p-3">
                                @foreach ($allRoles as $role)
                                    @if ($role->value !== 'system_admin')
                                        <label class="flex items-center gap-2.5 text-sm cursor-pointer" wire:key="rr-{{ $role->value }}">
                                            <input
                                                type="checkbox"
                                                wire:model="roles"
                                                value="{{ $role->value }}"
                                                class="rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                                            >
                                            <span class="font-medium text-slate-700">{{ $role->label() }}</span>
                                            <span class="ml-auto text-[10px] font-bold text-slate-400">{{ $role->code() }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                            @error('roles') <p class="mt-2 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                        </fieldset>

                        <div>
                            <label for="m-reason-roles" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Reason for change
                            </label>
                            <input
                                id="m-reason-roles"
                                type="text"
                                wire:model="reason"
                                placeholder="Brief justification…"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                            >
                            @error('reason') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="saveRoles"
                            wire:loading.attr="disabled"
                            wire:target="saveRoles"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="saveRoles" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Submit for Approval
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: deactivate
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'deactivate')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100">
                            <svg class="h-5 w-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Deactivate Account</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800">
                        This account will be disabled. The user will lose all system access immediately.
                    </div>

                    <div class="mt-4">
                        <label for="m-reason-deact" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Reason <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="m-reason-deact"
                            type="text"
                            wire:model="reason"
                            placeholder="State the reason for deactivation…"
                            class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                        >
                        @error('reason') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        @error('user')   <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="deactivate"
                            wire:loading.attr="disabled"
                            wire:target="deactivate"
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-rose-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="deactivate" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Submit for Approval
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: reactivate
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'reactivate')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-100">
                            <svg class="h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Reactivate Account</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="m-reason-react" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Reason <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="m-reason-react"
                            type="text"
                            wire:model="reason"
                            placeholder="State the reason for reactivation…"
                            class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                        >
                        @error('reason') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        @error('user')   <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="reactivate"
                            wire:loading.attr="disabled"
                            wire:target="reactivate"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="reactivate" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Submit for Approval
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: activate
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'activate')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
                            <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Activate Account</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <p class="mt-4 text-sm text-slate-600">
                        Activating this account grants the user immediate access to the system according to their assigned roles.
                        Confirm that all required setup steps have been completed.
                    </p>

                    <div class="mt-4">
                        <label for="m-reason-act" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Notes / Reason (optional)
                        </label>
                        <input
                            id="m-reason-act"
                            type="text"
                            wire:model="reason"
                            placeholder="Any notes for the audit trail…"
                            class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                        >
                        @error('reason') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        @error('target') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="activate"
                            wire:loading.attr="disabled"
                            wire:target="activate"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="activate" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Activate Account
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: suspend
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'suspend')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-orange-100">
                            <svg class="h-5 w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Suspend Account</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800">
                        <strong>Warning:</strong> The user will be immediately signed out and barred from logging in until the suspension is lifted.
                    </div>

                    <div class="mt-4">
                        <label for="m-reason-sus" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Reason <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="m-reason-sus"
                            type="text"
                            wire:model="reason"
                            placeholder="State the reason for suspension…"
                            class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                        >
                        @error('reason') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        @error('user')   <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="suspend"
                            wire:loading.attr="disabled"
                            wire:target="suspend"
                            class="inline-flex items-center gap-2 rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="suspend" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Suspend Account
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: unsuspend
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'unsuspend')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
                            <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Lift Suspension</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="m-reason-unsus" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Reason <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="m-reason-unsus"
                            type="text"
                            wire:model="reason"
                            placeholder="State the reason for lifting the suspension…"
                            class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                        >
                        @error('reason') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="unsuspend"
                            wire:loading.attr="disabled"
                            wire:target="unsuspend"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="unsuspend" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Unsuspend
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: unlock
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'unlock')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100">
                            <svg class="h-5 w-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Unlock Account</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        <label class="flex cursor-pointer items-start gap-2.5 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                wire:model="identityVerified"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500 focus:ring-offset-0 transition"
                            >
                            <span>I have verified the identity of this user before unlocking</span>
                        </label>
                        @error('identityVerified') <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror

                        <div>
                            <label for="m-note-unlock" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Verification note
                            </label>
                            <textarea
                                id="m-note-unlock"
                                wire:model="note"
                                rows="2"
                                placeholder="How was identity verified? (e.g. staff ID checked in person)"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                            ></textarea>
                            @error('note') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        @error('target') <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="unlock"
                            wire:loading.attr="disabled"
                            wire:target="unlock"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="unlock" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Confirm &amp; Unlock
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: reset password
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'reset')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">

                    @error('approval')
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</div>
                    @enderror

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-100">
                            <svg class="h-5 w-5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Reset Password</h2>
                            @if ($target)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $target->username }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        <label class="flex cursor-pointer items-start gap-2.5 text-sm text-slate-700">
                            <input
                                type="checkbox"
                                wire:model="identityVerified"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500 focus:ring-offset-0 transition"
                            >
                            <span>I have verified the identity of this user before resetting their password</span>
                        </label>
                        @error('identityVerified') <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror

                        <div>
                            <label for="m-note-reset" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-700">
                                Verification note
                            </label>
                            <textarea
                                id="m-note-reset"
                                wire:model="note"
                                rows="2"
                                placeholder="How was identity verified? (e.g. verified via phone call)"
                                class="w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition"
                            ></textarea>
                            @error('note') <p class="mt-1 text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                        </div>

                        @error('target') <p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >Cancel</button>
                        <button
                            type="button"
                            wire:click="resetPassword"
                            wire:loading.attr="disabled"
                            wire:target="resetPassword"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition disabled:opacity-60"
                        >
                            <svg wire:loading wire:target="resetPassword" class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                            </svg>
                            Confirm &amp; Reset
                        </button>
                    </div>
                </div>

            {{-- ───────────────────────────────────────────────────────────────
                 MODAL: reveal (temporary password display)
            ─────────────────────────────────────────────────────────────────── --}}
            @elseif ($modal === 'reveal')
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200" x-data="{ copied: false }">

                    <div class="flex items-start gap-3 pb-4 border-b border-slate-100">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-teal-100">
                            <svg class="h-5 w-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Temporary Password</h2>
                            @if ($revealedFor)
                                <p class="mt-0.5 font-mono text-xs text-teal-700">{{ $revealedFor }}</p>
                            @endif
                        </div>
                    </div>

                    <p class="mt-4 text-sm text-slate-600">
                        This is the one-time temporary password for
                        <strong class="font-semibold text-slate-800">{{ $revealedFor }}</strong>.
                        Share it securely — it will not be shown again after this dialog is closed.
                    </p>

                    <div class="mt-4 flex items-stretch gap-2">
                        <code
                            id="tmp-pw"
                            class="flex-1 select-all break-all rounded-xl border border-slate-200 bg-slate-100 px-4 py-3 font-mono text-base font-bold text-slate-900"
                        >{{ $revealedPassword }}</code>
                        <button
                            type="button"
                            @click="navigator.clipboard.writeText(document.getElementById('tmp-pw').innerText); copied = true; setTimeout(() => copied = false, 2500)"
                            class="shrink-0 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                            x-text="copied ? '✓ Copied' : 'Copy'"
                        ></button>
                    </div>
                    <p class="mt-2 text-xs text-slate-400">
                        The user must change this password on first login. This record is logged in the audit trail.
                    </p>

                    <div class="mt-6 flex justify-end border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition"
                        >
                            Close
                        </button>
                    </div>
                </div>

            @endif
        </div>
    @endif

</div>
