@props([
    'prescriptions',
    'title' => 'Prescriptions',
    'subtitle' => null,
    'searchModel' => 'search',
    'statusModel' => 'statusFilter',
    'perPageModel' => 'perPage',
    'creatorModel' => null,
    'creators' => collect(),
    'canFilterCreator' => false,
    'clearAction' => null,
    'search' => '',
    'statusValue' => '',
    'perPage' => 10,
    'showHeaderLink' => false,
])

@php
    $statusBadge = fn (string $status): string => match ($status) {
        \App\Models\Prescription::STATUS_FULLY_DISPENSED => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
        \App\Models\Prescription::STATUS_PARTIALLY_DISPENSED => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
        \App\Models\Prescription::STATUS_VERIFIED, \App\Models\Prescription::STATUS_REGISTERED => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-800',
        \App\Models\Prescription::STATUS_PENDING_VERIFICATION => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
        \App\Models\Prescription::STATUS_REJECTED, \App\Models\Prescription::STATUS_CANCELLED, \App\Models\Prescription::STATUS_EXPIRED => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800',
        default => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    };
@endphp

<div class="rounded-2xl border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900 overflow-hidden">
    {{-- Header & Filters --}}
    <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800 space-y-3">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $title }}</h2>
                    <span class="inline-flex items-center rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-700 ring-1 ring-teal-600/20 dark:bg-teal-950/50 dark:text-teal-300">
                        {{ number_format($prescriptions->total()) }}
                    </span>
                </div>
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($showHeaderLink)
                    <a href="{{ route('prescriptions.index') }}"
                       class="text-xs font-semibold text-teal-700 hover:text-teal-900 dark:text-teal-400">
                        {{ __('prescriptions.title') }} &rarr;
                    </a>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative flex-1 min-w-[200px]">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="{{ $searchModel }}"
                    placeholder="Search reference, patient, prescriber, or medicine..."
                    class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-teal-500 focus:bg-white focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                />
            </div>

            <select wire:model.live="{{ $statusModel }}"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:text-sm text-slate-700 focus:border-teal-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <option value="">All Statuses</option>
                <option value="{{ \App\Models\Prescription::STATUS_REGISTERED }}">Registered</option>
                <option value="{{ \App\Models\Prescription::STATUS_PENDING_VERIFICATION }}">Pending Verification</option>
                <option value="{{ \App\Models\Prescription::STATUS_VERIFIED }}">Verified</option>
                <option value="{{ \App\Models\Prescription::STATUS_PARTIALLY_DISPENSED }}">Partially Dispensed</option>
                <option value="{{ \App\Models\Prescription::STATUS_FULLY_DISPENSED }}">Fully Dispensed</option>
                <option value="{{ \App\Models\Prescription::STATUS_EXPIRED }}">Expired</option>
                <option value="{{ \App\Models\Prescription::STATUS_CANCELLED }}">Cancelled</option>
                <option value="{{ \App\Models\Prescription::STATUS_REJECTED }}">Rejected</option>
            </select>

            @if ($canFilterCreator && $creatorModel && $creators->isNotEmpty())
                <select wire:model.live="{{ $creatorModel }}"
                        class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:text-sm text-slate-700 focus:border-teal-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <option value="">All Staff Creators</option>
                    @foreach ($creators as $cr)
                        <option value="{{ $cr->id }}">{{ $cr->name }}</option>
                    @endforeach
                </select>
            @endif

            @if ($clearAction && ($search !== '' || $statusValue !== ''))
                <button type="button" wire:click="{{ $clearAction }}"
                        class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ __('common.clear_filter') }}
                </button>
            @endif
        </div>
    </div>

    {{-- 11-Column Data Table --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-xs sm:text-sm dark:divide-slate-800">
            <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/60 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-3 text-left whitespace-nowrap">Prescription Ref</th>
                    <th class="px-4 py-3 text-left whitespace-nowrap">Date</th>
                    <th class="px-4 py-3 text-left whitespace-nowrap">Customer / Patient</th>
                    <th class="px-4 py-3 text-left whitespace-nowrap">Prescriber</th>
                    <th class="px-4 py-3 text-center whitespace-nowrap">Medicines</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Prescribed Qty</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Purchased Qty</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Remaining Qty</th>
                    <th class="px-4 py-3 text-left whitespace-nowrap">Status</th>
                    <th class="px-4 py-3 text-left whitespace-nowrap">Created By</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                @forelse ($prescriptions as $rx)
                    @php
                        $medCount = (int) ($rx->lines_count ?? $rx->lines->count());
                        $prescribedQty = (int) ($rx->getAttribute('computed_prescribed_qty') ?? $rx->prescribed_qty_sum ?? $rx->lines->sum('quantity_prescribed'));
                        $purchasedQty = (int) ($rx->getAttribute('computed_purchased_qty') ?? $rx->purchased_qty_sum ?? $rx->lines->sum('quantity_dispensed'));
                        $remainingQty = (int) ($rx->getAttribute('computed_remaining_qty') ?? max(0, $prescribedQty - $purchasedQty));
                    @endphp
                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition">
                        <td class="px-4 py-3 font-mono font-semibold text-slate-900 dark:text-white whitespace-nowrap">
                            <a href="{{ route('prescriptions.show', $rx) }}" class="text-teal-700 hover:underline dark:text-teal-400">
                                {{ $rx->prescription_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap">
                            {{ $rx->prescription_date?->format('Y-m-d') ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-slate-900 dark:text-slate-100">
                            <span class="font-medium">{{ $rx->customer?->name ?? 'Walk-in Patient' }}</span>
                            @if ($rx->customer?->phone)
                                <span class="block text-[11px] font-mono text-slate-400">{{ $rx->customer->phone }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                            <span>{{ $rx->prescriber_name }}</span>
                            @if ($rx->prescriber_registration_no)
                                <span class="block text-[11px] font-mono text-slate-400">{{ $rx->prescriber_registration_no }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center font-mono font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap"
                            title="{{ $rx->lines->map(fn ($l) => $l->product?->brand)->filter()->implode(', ') }}">
                            {{ $medCount }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">
                            {{ number_format($prescribedQty) }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-semibold text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                            {{ number_format($purchasedQty) }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-semibold {{ $remainingQty > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-slate-400' }} whitespace-nowrap">
                            {{ number_format($remainingQty) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $statusBadge($rx->status) }}">
                                {{ $rx->statusLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                            {{ $rx->creator?->name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('prescriptions.show', $rx) }}"
                               class="inline-flex items-center rounded-lg border border-teal-200 bg-teal-50/70 px-2.5 py-1 text-xs font-semibold text-teal-700 hover:bg-teal-100 dark:border-teal-800 dark:bg-teal-950/40 dark:text-teal-300">
                                {{ __('prescriptions.view_details') }} &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="px-4 py-8 text-center text-sm text-slate-400">
                            {{ __('prescriptions.no_prescriptions_found') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination Footer --}}
    <div class="flex flex-col gap-2 border-t border-slate-200 bg-slate-50/60 px-5 py-3 text-xs sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900/60">
        <div class="flex items-center gap-3 text-slate-500 dark:text-slate-400">
            <span>
                @if ($prescriptions->total() > 0)
                    Showing {{ $prescriptions->firstItem() }}–{{ $prescriptions->lastItem() }} of {{ number_format($prescriptions->total()) }}
                    · Page {{ $prescriptions->currentPage() }} of {{ $prescriptions->lastPage() }}
                @else
                    0 prescriptions
                @endif
            </span>
            <span class="text-slate-300 dark:text-slate-700">|</span>
            <label class="inline-flex items-center gap-1.5 font-medium text-slate-600 dark:text-slate-300">
                Rows:
                <select wire:model.live="{{ $perPageModel }}"
                        class="rounded-md border border-slate-300 bg-white py-0.5 pl-2 pr-6 text-xs font-semibold text-slate-700 focus:border-teal-500 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </label>
        </div>

        @if ($prescriptions->hasPages())
            <div>
                {{ $prescriptions->links() }}
            </div>
        @endif
    </div>
</div>
