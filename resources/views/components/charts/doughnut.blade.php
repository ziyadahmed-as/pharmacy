@props([
    'items' => [],
    'centerLabel' => 'Total',
    'centerValue' => '0',
    'emptyText' => 'No distribution data available.',
])

@php
    $items = array_values($items ?? []);
    $total = 0.0;
    foreach ($items as $it) {
        $total += max(0.0, (float) ($it['value'] ?? 0));
    }

    $radius = 53;
    $circumference = 2 * M_PI * $radius;
    $offset = 0.0;
    $segments = [];
    foreach ($items as $idx => $it) {
        $val = max(0.0, (float) ($it['value'] ?? 0));
        if ($val <= 0) {
            continue;
        }
        $frac = $total > 0 ? ($val / $total) : 0;
        $dash = $frac * $circumference;
        $segments[] = [
            'idx' => $idx,
            'label' => $it['label'] ?? '',
            'value' => $val,
            'display' => $it['display'] ?? number_format($val, 0),
            'pct' => $it['pct'] ?? round($frac * 100, 1),
            'color' => $it['color'] ?? '#0d9488',
            'dash' => round($dash, 3),
            'gap' => round(max(0, $circumference - $dash), 3),
            'offset' => round(-$offset, 3),
        ];
        $offset += $dash;
    }

    $segmentLookup = collect($segments)->keyBy('idx')->all();
@endphp

@if (count($segments) === 0 || $total <= 0)
    <div class="flex h-44 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 text-center text-sm text-slate-500">
        {{ $emptyText }}
    </div>
@else
    <div x-data="{ active: null, segs: @js($segmentLookup) }" @click.outside="active = null" class="grid grid-cols-1 items-center gap-5 sm:grid-cols-12">
        {{-- Ring Visualization with Dynamic Center Readout --}}
        <div class="relative mx-auto flex h-44 w-44 items-center justify-center sm:col-span-5">
            <svg viewBox="0 0 140 140" class="h-full w-full -rotate-90 transform overflow-visible" role="img" aria-label="Distribution doughnut chart">
                <circle cx="70" cy="70" r="{{ $radius }}" fill="transparent" style="stroke: var(--pms-chart-track)" stroke-width="15" />
                @foreach ($segments as $seg)
                    <circle cx="70" cy="70" r="{{ $radius }}"
                            fill="transparent"
                            stroke="{{ $seg['color'] }}"
                            stroke-width="15.5"
                            stroke-dasharray="{{ $seg['dash'] }} {{ $seg['gap'] }}"
                            stroke-dashoffset="{{ $seg['offset'] }}"
                            class="cursor-pointer transition-all duration-150"
                            x-bind:stroke-width="active === {{ $seg['idx'] }} ? 19.5 : 15.5"
                            x-bind:opacity="active === null || active === {{ $seg['idx'] }} ? 1 : 0.35"
                            x-on:mouseenter="active = {{ $seg['idx'] }}"
                            x-on:mouseleave="active = null"
                            x-on:click="active = (active === {{ $seg['idx'] }} ? null : {{ $seg['idx'] }})" />
                @endforeach
            </svg>
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-5 text-center">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate max-w-[92px]"
                      x-text="active !== null && segs[active] ? segs[active].label : @js($centerLabel)"></span>
                <span class="mt-0.5 text-xs sm:text-sm font-bold font-mono tabular-nums text-slate-900 leading-tight"
                      x-text="active !== null && segs[active] ? (segs[active].pct + '%') : @js($centerValue)"></span>
                <span x-show="active !== null && segs[active]" x-cloak
                      class="mt-0.5 text-[10px] font-mono text-slate-500 truncate max-w-[92px]"
                      x-text="active !== null && segs[active] ? segs[active].display : ''"></span>
            </div>
        </div>

        {{-- Interactive Pill Legend --}}
        <div class="space-y-1.5 sm:col-span-7">
            @foreach ($segments as $seg)
                <div class="cursor-pointer rounded-xl border border-transparent px-3 py-2 text-xs sm:text-sm transition"
                     x-bind:class="active === {{ $seg['idx'] }} ? 'bg-slate-100 border-slate-200' : 'hover:bg-slate-50'"
                     x-on:mouseenter="active = {{ $seg['idx'] }}"
                     x-on:mouseleave="active = null"
                     x-on:click="active = (active === {{ $seg['idx'] }} ? null : {{ $seg['idx'] }})">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full ring-2 ring-white/50" style="background-color: {{ $seg['color'] }}"></span>
                            <span class="truncate font-medium text-slate-700">{{ $seg['label'] }}</span>
                        </div>
                        <div class="shrink-0 text-right">
                            <span class="font-mono text-xs sm:text-sm font-semibold tabular-nums text-slate-900">{{ $seg['display'] }}</span>
                            <span class="ml-1.5 inline-flex items-center rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-600 tabular-nums">{{ $seg['pct'] }}%</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
