<div class="space-y-6">

    {{-- 1. PAGE HEADER --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Staff Records</h1>
            <p class="mt-1 text-sm text-slate-500">Employee registry, credentials, and professional licences</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if (\Illuminate\Support\Facades\Route::has('roster.index'))
                <a href="{{ route('roster.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    Roster &amp; Shifts
                </a>
            @endif

            @if ($canManage)
                <a href="{{ route('staff.create') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Add Staff Member
                </a>
            @endif
        </div>
    </div>

    {{-- 2. KPI CARDS --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">

        {{-- Total Staff --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100">
                <svg class="h-5 w-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                </svg>
            </div>
            <div>
                <div class="text-2xl font-bold text-slate-900">{{ number_format($stats['total'] ?? 0) }}</div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Staff</div>
            </div>
        </div>

        {{-- Active --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
                <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0"/>
                </svg>
            </div>
            <div>
                <div class="text-2xl font-bold text-emerald-700">{{ number_format($stats['active'] ?? 0) }}</div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active</div>
            </div>
        </div>

        {{-- On Leave --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100">
                <svg class="h-5 w-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0"/>
                </svg>
            </div>
            <div>
                <div class="text-2xl font-bold text-amber-700">{{ number_format($stats['on_leave'] ?? 0) }}</div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">On Leave</div>
            </div>
        </div>

        {{-- Expiring Licences --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ ($stats['expiring_licences'] ?? 0) > 0 ? 'bg-rose-100' : 'bg-slate-100' }}">
                <svg class="h-5 w-5 {{ ($stats['expiring_licences'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-400' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <div class="text-2xl font-bold {{ ($stats['expiring_licences'] ?? 0) > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                    {{ number_format($stats['expiring_licences'] ?? 0) }}
                </div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Expiring Licences</div>
            </div>
        </div>

    </div>

    {{-- 3. FILTERS ROW --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4">
        <div class="flex flex-wrap items-end gap-3">

            {{-- Search --}}
            <div class="flex-1 min-w-[200px]">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Search</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center">
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                        </svg>
                    </span>
                    <input type="search"
                           wire:model.live.debounce.300ms="search"
                           placeholder="Name, employee number, job title…"
                           class="w-full rounded-xl border border-slate-300 py-2 pl-9 pr-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                </div>
            </div>

            {{-- Status --}}
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Status</label>
                <select wire:model.live="status"
                        class="rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="on_leave">On Leave</option>
                    <option value="ended">Ended</option>
                </select>
            </div>

            {{-- Expiring Only --}}
            <div class="flex items-center pb-0.5">
                <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox"
                           wire:model.live="expiringOnly"
                           class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    <span>Expiring licences only</span>
                </label>
            </div>

            {{-- Owner Report Period --}}
            @if ($isOwner)
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-500">Report Period</label>
                    <select wire:model.live="reportPeriod"
                            class="rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        <option value="today">Today</option>
                        <option value="week">This Week</option>
                        <option value="month">This Month</option>
                        <option value="all">All Time</option>
                    </select>
                </div>
            @endif

            {{-- Clear Filters --}}
            @if ($search || $status || $expiringOnly)
                <div class="pb-0.5">
                    <button type="button"
                            wire:click="$set('search', ''); $set('status', ''); $set('expiringOnly', false)"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Clear filters
                    </button>
                </div>
            @endif

        </div>
    </div>

    {{-- 4. STAFF TABLE --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 text-left">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Employee</span>
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-left">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Job Title / Dept</span>
                        </th>
                        <th scope="col" class="hidden px-4 py-3.5 text-left md:table-cell">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Contact</span>
                        </th>
                        <th scope="col" class="hidden px-4 py-3.5 text-left lg:table-cell">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Type</span>
                        </th>
                        <th scope="col" class="hidden px-4 py-3.5 text-left lg:table-cell">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Hire Date</span>
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-left">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Licence</span>
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-left">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status</span>
                        </th>
                        <th scope="col" class="px-4 py-3.5 text-right">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">

                    @forelse ($staff as $member)
                        @php
                            $lic = $member->relationLoaded('licences') ? $member->licences->first() : null;
                            $licExpired = $lic && $lic->expires_at && $lic->expires_at->isPast();
                            $licSoon    = $lic && !$licExpired && $lic->expires_at && $lic->expires_at->toDateString() <= $limit;
                            $onDuty     = $todayShiftsByStaff->has($member->id);
                        @endphp
                        <tr wire:key="staff-{{ $member->id }}" class="group hover:bg-slate-50/60 transition">

                            {{-- Photo + Employee --}}
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">

                                    {{-- Avatar --}}
                                    <div class="relative h-10 w-10 shrink-0">
                                        <img src="{{ route('staff.photo', $member) }}" alt=""
                                             class="h-10 w-10 rounded-full object-cover ring-1 ring-slate-200"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                        <div class="hidden h-10 w-10 items-center justify-center rounded-full bg-teal-100 text-sm font-bold text-teal-700 ring-1 ring-slate-200">
                                            {{ strtoupper(mb_substr($member->name, 0, 1)) }}
                                        </div>
                                        @if ($onDuty)
                                            <span class="absolute bottom-0 right-0 h-2.5 w-2.5 rounded-full bg-teal-500 ring-2 ring-white"></span>
                                        @endif
                                    </div>

                                    {{-- Name + employee number / department --}}
                                    <div>
                                        <div class="font-semibold text-slate-900 text-sm leading-tight">{{ $member->name }}</div>
                                        <div class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-400">
                                            @if ($member->employee_number)
                                                <span class="font-mono">{{ $member->employee_number }}</span>
                                                @if ($member->department)<span>·</span>@endif
                                            @endif
                                            @if ($member->department)
                                                <span>{{ $member->department }}</span>
                                            @endif
                                            @if (!$member->employee_number && !$member->department)
                                                <span class="italic">No employee number</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Job Title / Department --}}
                            <td class="px-4 py-3.5">
                                <div class="text-sm text-slate-700">{{ $member->job_title ?? $member->title ?? '—' }}</div>
                                @if ($member->department && $member->job_title)
                                    <div class="mt-0.5 text-xs text-slate-400">{{ $member->department }}</div>
                                @endif
                            </td>

                            {{-- Contact (hidden on mobile) --}}
                            <td class="hidden px-4 py-3.5 md:table-cell">
                                @if ($member->phone)
                                    <a href="tel:{{ $member->phone }}"
                                       class="text-sm text-slate-600 hover:text-teal-700 transition">{{ $member->phone }}</a>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>

                            {{-- Employment Type (hidden on tablet) --}}
                            <td class="hidden px-4 py-3.5 lg:table-cell">
                                @if ($member->employment_type)
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                        {{ ucwords(str_replace('_', ' ', $member->employment_type)) }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>

                            {{-- Hire Date (hidden on tablet) --}}
                            <td class="hidden px-4 py-3.5 lg:table-cell">
                                @if ($member->hired_at ?? $member->hire_date ?? null)
                                    <span class="text-sm text-slate-600">
                                        {{ \Carbon\Carbon::parse($member->hired_at ?? $member->hire_date)->format('d M Y') }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>

                            {{-- Licence --}}
                            <td class="px-4 py-3.5">
                                @if (!$lic)
                                    <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">
                                        None
                                    </span>
                                @elseif ($licExpired)
                                    <span class="inline-flex items-center rounded-lg bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-600/20">
                                        Expired
                                        @if ($lic->expires_at)
                                            <span class="ml-1 font-normal opacity-75">{{ $lic->expires_at->format('d M Y') }}</span>
                                        @endif
                                    </span>
                                @elseif ($licSoon)
                                    <span class="inline-flex items-center rounded-lg bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-600/20">
                                        Expiring
                                        @if ($lic->expires_at)
                                            <span class="ml-1 font-normal opacity-75">{{ $lic->expires_at->format('d M Y') }}</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-lg bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20">
                                        Valid
                                        @if ($lic->expires_at)
                                            <span class="ml-1 font-normal opacity-75">{{ $lic->expires_at->format('d M Y') }}</span>
                                        @endif
                                    </span>
                                @endif
                            </td>

                            {{-- Status + On Duty --}}
                            <td class="px-4 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    @php
                                        $statusClasses = match($member->status) {
                                            'active'   => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                            'on_leave' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                            default    => 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20',
                                        };
                                        $statusLabel = match($member->status) {
                                            'active'   => 'Active',
                                            'on_leave' => 'On Leave',
                                            'ended'    => 'Ended',
                                            default    => ucfirst($member->status),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-lg px-2 py-0.5 text-xs font-semibold {{ $statusClasses }}">
                                        {{ $statusLabel }}
                                    </span>
                                    @if ($onDuty)
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-teal-50 px-2 py-0.5 text-xs font-medium text-teal-700 ring-1 ring-teal-600/20">
                                            <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span>
                                            On duty
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- Actions --}}
                            <td class="px-4 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('staff.show', $member) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        View
                                    </a>
                                    @if ($canManage && $member->status !== 'ended')
                                        <a href="{{ route('staff.edit', $member) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 hover:bg-teal-100 transition">
                                            Edit
                                        </a>
                                    @endif
                                </div>
                            </td>

                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <div class="flex flex-col items-center gap-3">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                                        <svg class="h-6 w-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-700">No staff records found</p>
                                        <p class="mt-1 text-xs text-slate-400">Try adjusting your filters or search term.</p>
                                    </div>
                                    @if ($canManage)
                                        <a href="{{ route('staff.create') }}"
                                           class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 transition">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                            </svg>
                                            Add Staff Member
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($staff->hasPages())
            <div class="border-t border-slate-200 bg-slate-50/50 px-5 py-3">
                {{ $staff->links() }}
            </div>
        @endif
    </div>

</div>
