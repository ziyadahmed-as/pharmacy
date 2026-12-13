{{--
    Reusable pagination footer component.

    Usage:
        <x-ui.pagination :paginator="$items" />
        <x-ui.pagination :paginator="$items" :perPageOptions="[10,25,50]" perPageProperty="perPage" />

    Props:
        $paginator        — LengthAwarePaginator instance (required)
        $perPageOptions   — array of allowed per-page values (optional, omit to hide selector)
        $perPageProperty  — Livewire property name for per-page (default 'perPage')
        $perPage          — current per-page value (required when $perPageOptions provided)
--}}
@props([
    'paginator',
    'perPageOptions' => [],
    'perPageProperty' => 'perPage',
    'perPage' => null,
])

@if ($paginator->hasPages() || count($perPageOptions) > 0)
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-3.5 border-t border-slate-100 bg-slate-50/40 text-xs text-slate-500">

    {{-- Left: record count info --}}
    <div class="flex items-center gap-3">
        <span>
            Showing
            <span class="font-semibold text-slate-700">{{ $paginator->firstItem() ?? 0 }}</span>–<span class="font-semibold text-slate-700">{{ $paginator->lastItem() ?? 0 }}</span>
            of
            <span class="font-semibold text-slate-700">{{ number_format($paginator->total()) }}</span>
            {{ Str::plural('record', $paginator->total()) }}
        </span>

        {{-- Per-page selector --}}
        @if (count($perPageOptions) > 0)
            <div class="flex items-center gap-1.5">
                <label class="text-slate-400 shrink-0">Per page:</label>
                <select wire:model.live="{{ $perPageProperty }}"
                        class="rounded-lg border border-slate-200 bg-white py-1 pl-2 pr-6 text-xs font-medium text-slate-700 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500/30 cursor-pointer">
                    @foreach ($perPageOptions as $opt)
                        <option value="{{ $opt }}" @selected(((int)$perPage) === (int)$opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    {{-- Right: page navigation --}}
    @if ($paginator->hasPages())
        <div class="flex items-center gap-1">

            {{-- First page --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed select-none">
                    «
                </span>
            @else
                <button wire:click="gotoPage(1)" wire:key="page-first"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-teal-400 hover:text-teal-700 transition">
                    «
                </button>
            @endif

            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed select-none">‹</span>
            @else
                <button wire:click="previousPage" wire:key="page-prev"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-teal-400 hover:text-teal-700 transition">‹</button>
            @endif

            {{-- Page numbers (show up to 7, with ellipsis) --}}
            @php
                $current   = $paginator->currentPage();
                $last      = $paginator->lastPage();
                $window    = 2; // pages on each side of current
                $pages     = [];

                // Always include first and last
                for ($i = max(1, $current - $window); $i <= min($last, $current + $window); $i++) {
                    $pages[] = $i;
                }

                $showLeadingDots  = (count($pages) > 0 && $pages[0] > 2);
                $showTrailingDots = (count($pages) > 0 && $pages[count($pages) - 1] < $last - 1);
                $showFirst        = !in_array(1, $pages);
                $showLast         = !in_array($last, $pages);
            @endphp

            @if ($showFirst)
                <button wire:click="gotoPage(1)" wire:key="page-1"
                        class="inline-flex h-7 min-w-[1.75rem] px-1.5 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-teal-400 hover:text-teal-700 transition font-mono">
                    1
                </button>
            @endif

            @if ($showLeadingDots)
                <span class="inline-flex h-7 w-5 items-center justify-center text-slate-400 select-none">…</span>
            @endif

            @foreach ($pages as $page)
                @if ($page === $current)
                    <span class="inline-flex h-7 min-w-[1.75rem] px-1.5 items-center justify-center rounded-lg border border-teal-500 bg-teal-600 text-white font-semibold font-mono select-none">
                        {{ $page }}
                    </span>
                @else
                    <button wire:click="gotoPage({{ $page }})" wire:key="page-{{ $page }}"
                            class="inline-flex h-7 min-w-[1.75rem] px-1.5 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-teal-400 hover:text-teal-700 transition font-mono">
                        {{ $page }}
                    </button>
                @endif
            @endforeach

            @if ($showTrailingDots)
                <span class="inline-flex h-7 w-5 items-center justify-center text-slate-400 select-none">…</span>
            @endif

            @if ($showLast)
                <button wire:click="gotoPage({{ $last }})" wire:key="page-{{ $last }}"
                        class="inline-flex h-7 min-w-[1.75rem] px-1.5 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-teal-400 hover:text-teal-700 transition font-mono">
                    {{ $last }}
                </button>
            @endif

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <button wire:click="nextPage" wire:key="page-next"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-teal-400 hover:text-teal-700 transition">›</button>
            @else
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed select-none">›</span>
            @endif

            {{-- Last page --}}
            @if ($paginator->hasMorePages())
                <button wire:click="gotoPage({{ $paginator->lastPage() }})" wire:key="page-last"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:border-teal-400 hover:text-teal-700 transition">»</button>
            @else
                <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed select-none">»</span>
            @endif
        </div>
    @endif

</div>
@endif
