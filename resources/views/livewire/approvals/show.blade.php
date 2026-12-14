<div class="mx-auto max-w-3xl space-y-5">

    {{-- ── Back + Status ───────────────────────────────────────────────────── --}}
    <div class="flex items-center justify-between gap-4">
        <a href="{{ route('approvals.index') }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-slate-900 transition">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            {{ __('common.back') }}
        </a>
        @php
            $displayStatus = ($r->status === 'pending' && $r->isExpired()) ? 'expired' : $r->status;
            $statusClass = match ($displayStatus) {
                'approved'  => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                'pending'   => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                'rejected'  => 'bg-rose-50 text-rose-700 ring-1 ring-rose-600/20',
                default     => 'bg-slate-100 text-slate-600 ring-1 ring-slate-500/20',
            };
        @endphp
        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
            @if ($displayStatus === 'pending')
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500 animate-pulse"></span>
            @elseif ($displayStatus === 'approved')
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            @elseif ($displayStatus === 'rejected')
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            @endif
            {{ __('approvals.status.'.$displayStatus) }}
        </span>
    </div>

    {{-- ── Request header card ──────────────────────────────────────────────── --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        {{-- Type banner --}}
        @php
            $typeBg = match (true) {
                str_starts_with($r->type, 'user.create')       => 'bg-teal-50 border-teal-100',
                str_starts_with($r->type, 'user.roles')        => 'bg-violet-50 border-violet-100',
                str_starts_with($r->type, 'user.deactivate')   => 'bg-rose-50 border-rose-100',
                str_starts_with($r->type, 'user.reactivate')   => 'bg-emerald-50 border-emerald-100',
                default                                         => 'bg-slate-50 border-slate-100',
            };
        $typeLabel = \Illuminate\Support\Arr::get(__('approvals.type_labels'), $r->type,
            ucwords(str_replace(['.', '_'], ' ', $r->type)));
        @endphp
        <div class="border-b {{ $typeBg }} px-6 py-3 flex items-center gap-2">
            <svg class="h-4 w-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            <span class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ $typeLabel }}</span>
            <span class="ml-auto font-mono text-[10px] text-slate-400">{{ $r->type }}</span>
        </div>

        <div class="p-6 space-y-5">
            {{-- Summary --}}
            <div>
                <h1 class="text-lg font-bold text-slate-900 leading-snug">{{ $r->summary }}</h1>
                <p class="mt-1 text-xs text-slate-400">
                    Submitted {{ $r->created_at->diffForHumans() }}
                    @if ($r->expires_at)
                        · Expires {{ $r->expires_at->format('d M Y, H:i') }}
                        @if ($r->expires_at->isPast() && $r->status === 'pending')
                            <span class="ml-1 font-semibold text-rose-600">(Expired)</span>
                        @endif
                    @endif
                </p>
            </div>

            {{-- Initiator + meta --}}
            <div class="grid gap-4 sm:grid-cols-3 rounded-xl bg-slate-50 border border-slate-100 p-4 text-sm">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">{{ __('approvals.initiator') }}</p>
                    <div class="flex items-center gap-2">
                        <div class="flex h-7 w-7 items-center justify-center rounded-full bg-teal-100 text-xs font-bold text-teal-700 shrink-0">
                            {{ strtoupper(substr($r->initiator?->name ?? '?', 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-semibold text-slate-800 leading-tight">{{ $r->initiator?->name ?? '—' }}</p>
                            <p class="text-[11px] text-slate-400">
                                {{ $r->initiator_role ? ucwords(str_replace('_', ' ', $r->initiator_role)) : '—' }}
                            </p>
                        </div>
                    </div>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">{{ __('approvals.expires') }}</p>
                    <p class="font-medium text-slate-700">
                        @if ($r->expires_at)
                            {{ $r->expires_at->format('d M Y') }}
                            <span class="text-slate-400 text-xs block">{{ $r->expires_at->format('H:i') }}</span>
                        @else
                            —
                        @endif
                    </p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">{{ __('approvals.reason') }}</p>
                    <p class="text-slate-700 italic text-xs">
                        {{ $r->initiator_comment ?: 'No reason provided.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Subject (user/account context) ─────────────────────────────────── --}}
    @if ($userContext)
        @php $u = $userContext['user']; $staff = $userContext['staff']; @endphp
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    @if ($userContext['isCreate']) Account Being Created
                    @elseif ($userContext['isRoleChange']) Account Being Changed
                    @elseif ($userContext['isDeactivate']) Account Being Deactivated
                    @else Account Being Reactivated
                    @endif
                </h2>
            </div>
            <div class="p-6">
                <div class="flex items-start gap-5">
                    {{-- Avatar --}}
                    <div class="shrink-0">
                        <div class="relative h-16 w-16">
                            <img src="{{ route('users.photo', $u) }}"
                                 alt="{{ $u->name }}"
                                 class="h-16 w-16 rounded-2xl object-cover ring-2 ring-white shadow-sm"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="hidden h-16 w-16 items-center justify-center rounded-2xl bg-teal-100 text-xl font-bold text-teal-700 ring-2 ring-white shadow-sm"
                                 style="display:none;">
                                {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                            </div>
                        </div>
                    </div>

                    {{-- Identity --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ $u->name }}</h3>
                            @php
                                $acctStatusClass = match ($u->status) {
                                    'active'           => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20',
                                    'pending_approval' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-600/20',
                                    'suspended'        => 'bg-orange-50 text-orange-700 ring-1 ring-orange-600/20',
                                    default            => 'bg-slate-100 text-slate-500 ring-1 ring-slate-400/20',
                                };
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $acctStatusClass }}">
                                {{ ucwords(str_replace('_', ' ', $u->status)) }}
                            </span>
                        </div>
                        <p class="mt-0.5 font-mono text-sm text-slate-500">@{{ $u->username }}</p>
                        @if ($u->email)
                            <p class="mt-0.5 text-xs text-slate-400">{{ $u->email }}</p>
                        @endif
                    </div>
                </div>

                {{-- Detail grid --}}
                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 text-sm">

                    @if ($staff)
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Staff Record</p>
                            <p class="font-medium text-slate-700">{{ $staff->name }}</p>
                            @if ($staff->title)
                                <p class="text-xs text-slate-400 mt-0.5">{{ $staff->title }}</p>
                            @endif
                            @if ($staff->department)
                                <p class="text-xs text-slate-400">{{ $staff->department }}</p>
                            @endif
                            @if ($staff->employee_number)
                                <p class="font-mono text-[11px] text-slate-400 mt-0.5">{{ $staff->employee_number }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($userContext['isCreate'] && $userContext['futureRoles'])
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Role to Assign</p>
                            <div class="flex flex-wrap gap-1 mt-1">
                                @foreach (explode(', ', $userContext['futureRoles']) as $roleName)
                                    <span class="inline-flex items-center rounded-lg bg-teal-100 px-2 py-0.5 text-xs font-semibold text-teal-800">
                                        {{ $roleName }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($userContext['isRoleChange'])
                        @if ($userContext['oldRoles'])
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Current Roles</p>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach (explode(', ', $userContext['oldRoles']) as $roleName)
                                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 line-through">
                                            {{ $roleName }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if ($userContext['futureRoles'])
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">New Roles</p>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach (explode(', ', $userContext['futureRoles']) as $roleName)
                                        <span class="inline-flex items-center rounded-lg bg-teal-100 px-2 py-0.5 text-xs font-semibold text-teal-800">
                                            {{ $roleName }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                    @if (! $userContext['isCreate'])
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Current Roles</p>
                            <p class="font-medium text-slate-700">{{ $userContext['currentRoles'] }}</p>
                        </div>
                    @endif

                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Account Created</p>
                        <p class="font-medium text-slate-700">{{ $u->created_at->format('d M Y') }}</p>
                    </div>

                </div>
            </div>
        </div>
    @endif

    {{-- ── Non-user context details ─────────────────────────────────────────── --}}
    @if (! empty($contextDetails))
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('approvals.section_subject') }}</h2>
            </div>
            <dl class="grid gap-0 divide-y divide-slate-100">
                @foreach ($contextDetails as $ctx)
                    <div class="flex items-start gap-4 px-6 py-3">
                        <dt class="w-40 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400 pt-0.5">{{ $ctx['label'] }}</dt>
                        <dd class="flex-1 text-sm font-medium text-slate-800">{{ $ctx['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif

    {{-- ── Decided record (closed requests) ───────────────────────────────── --}}
    @if ($r->decided_at)
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ __('approvals.section_outcome') }}</h2>
            </div>
            <div class="grid gap-0 divide-y divide-slate-100">
                <div class="flex items-start gap-4 px-6 py-3">
                    <p class="w-40 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('approvals.decided_by') }}</p>
                    <div class="flex items-center gap-2">
                        <div class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600 shrink-0">
                            {{ strtoupper(substr($r->approver?->name ?? '?', 0, 1)) }}
                        </div>
                        <span class="text-sm font-medium text-slate-800">{{ $r->approver?->name ?? '—' }}</span>
                    </div>
                </div>
                <div class="flex items-start gap-4 px-6 py-3">
                    <p class="w-40 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('approvals.decided_at') }}</p>
                    <p class="text-sm font-medium text-slate-800">{{ $r->decided_at->format('d M Y, H:i') }}</p>
                </div>
                @if ($r->decision_comment)
                    <div class="flex items-start gap-4 px-6 py-3">
                        <p class="w-40 shrink-0 text-xs font-semibold uppercase tracking-wider text-slate-400">{{ __('approvals.decision_comment') }}</p>
                        <p class="text-sm text-slate-700 italic">{{ $r->decision_comment }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ── Flash status ────────────────────────────────────────────────────── --}}
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    {{-- ── Stock adjustment physical recount check (BR-07) ──────────────────── --}}
    @if (! empty($adjustmentContext))
        @php $adj = $adjustmentContext['adj']; @endphp
        @if ($adjustmentContext['requiresRecount'] && ! $adjustmentContext['recountDone'])
            <div class="rounded-2xl border border-amber-300 bg-amber-50/90 p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-2.5">
                        <svg class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div>
                            <h3 class="text-sm font-bold text-amber-900">{{ __('catalogue.record_recount_title') }}</h3>
                            <p class="mt-0.5 text-xs text-amber-800">{{ __('catalogue.recount_required_before_approval') }}</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-amber-200/80 px-2.5 py-0.5 text-xs font-bold text-amber-900">
                        {{ __('catalogue.recount_needed_badge') }}
                    </span>
                </div>

                @if ($canDecide && $adjustmentContext['canRecordRecount'])
                    <div class="space-y-3 border-t border-amber-200 pt-3">
                        <div>
                            <label for="recountNotes" class="block text-xs font-semibold uppercase tracking-wider text-amber-900 mb-1">
                                {{ __('catalogue.recount_notes_label') }} <span class="text-rose-600">*</span>
                            </label>
                            <input id="recountNotes"
                                   type="text"
                                   wire:model="recountNotes"
                                   placeholder="e.g. Physical count verified: -3 damaged units confirmed on shelf."
                                   class="w-full rounded-xl border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-amber-600 focus:outline-none">
                            @error('recountNotes') <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button"
                                    wire:click="recordAdjustmentRecount"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700 transition shadow-sm">
                                {{ __('catalogue.record_recount_btn') }}
                            </button>
                            <a href="{{ route('inventory.adjustments.index') }}" class="text-xs font-semibold text-amber-900 hover:underline">
                                {{ __('nav.stock_adjustments') }} &rarr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        @elseif ($adjustmentContext['recountDone'])
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
                <div class="font-semibold">
                    ✓ {{ __('catalogue.recount_done_badge') }}
                    @if ($adj->recounter)
                        — {{ $adj->recounter->name }}
                    @endif
                    @if ($adj->recount_notes)
                        <span class="font-normal text-emerald-700">({{ $adj->recount_notes }})</span>
                    @endif
                </div>
            </div>
        @endif
    @endif

    {{-- ── Error display ────────────────────────────────────────────────────── --}}
    @error('decision')
        <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <svg class="h-5 w-5 shrink-0 text-rose-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $message }}</span>
        </div>
    @enderror

    {{-- ── Decision panel (pending + eligible approver only) ───────────────── --}}
    @if ($canDecide)
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-3 flex items-center gap-2">
                <svg class="h-4 w-4 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">{{ __('approvals.section_decision') }}</h2>
            </div>
            <div class="p-6 space-y-5">

                {{-- Context note --}}
                <div class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                    <svg class="h-4 w-4 mt-0.5 shrink-0 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ __('approvals.reauth_note') }}</span>
                </div>

                {{-- Comment --}}
                <div>
                    <label for="comment" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('approvals.decision_comment') }}
                        <span class="ml-1 text-slate-400 font-normal normal-case">(required when rejecting)</span>
                    </label>
                    <textarea id="comment" wire:model="comment" rows="3"
                              placeholder="Add notes about your decision — required when rejecting, optional when approving."
                              class="w-full rounded-xl border border-slate-300 py-2.5 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition resize-none"></textarea>
                    @error('comment') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                </div>

                {{-- Approve / Reject buttons --}}
                <div class="flex flex-wrap items-center gap-3 pt-1 border-t border-slate-100">
                    <button type="button"
                            wire:click="startDecision('approve')"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition disabled:opacity-60">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        {{ __('approvals.approve') }}
                    </button>
                    <button type="button"
                            wire:click="startDecision('reject')"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 rounded-xl border border-rose-300 bg-white px-6 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-400 focus:ring-offset-2 transition disabled:opacity-60">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        {{ __('approvals.reject') }}
                    </button>
                    <p class="ml-auto text-xs text-slate-400 italic">
                        {{ __('approvals.reauth_note') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- ── Withdraw request (initiator only) ───────────────────────────────── --}}
    @if ($canCancel)
        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-5 py-3">
            <p class="text-xs text-slate-500">You submitted this request. You may withdraw it if it has not yet been decided.</p>
            <button type="button"
                    wire:click="cancelRequest"
                    wire:confirm="{{ __('approvals.cancel_confirm') }}"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                {{ __('approvals.cancel') }}
            </button>
        </div>
    @endif

</div>
