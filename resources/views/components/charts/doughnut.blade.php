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

    $radius = 54;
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
            'color' => $it['color'] ?? '#4F46E5',
            'dash' => round($dash, 3),
            'gap' => round(max(0, $circumference - $dash), 3),
            'offset' => round(-$offset, 3),
        ];
        $offset += $dash;
    }
@endphp

@if (count($segments) === 0 || $total <= 0)
    <div class="flex h-44 items-center justify-center rounded-lg border border-dashed border-gray-200 bg-gray-50/60 px-4 text-center text-sm text-gray-500">
        {{ $emptyText }}
    </div>
@else
    <div x-data="{ active: null }" class="grid grid-cols-1 items-center gap-4 sm:grid-cols-12">
        <div class="relative mx-auto flex h-40 w-40 items-center justify-center sm:col-span-5">
            <svg viewBox="0 0 140 140" class="h-full w-full -rotate-90 transform" role="img" aria-label="Distribution doughnut chart">
                <circle cx="70" cy="70" r="{{ $radius }}" fill="transparent" stroke="#F3F4F6" stroke-width="18" />
                @foreach ($segments as $seg)
                    <circle cx="70" cy="70" r="{{ $radius }}"
                            fill="transparent"
                            stroke="{{ $seg['color'] }}"
                            stroke-width="18"
                            stroke-dasharray="{{ $seg['dash'] }} {{ $seg['gap'] }}"
                            stroke-dashoffset="{{ $seg['offset'] }}"
                            class="cursor-pointer transition-all duration-150"
                            x-bind:opacity="active === null || active === {{ $seg['idx'] }} ? 1 : 0.35"
                            x-on:mouseenter="active = {{ $seg['idx'] }}"
                            x-on:mouseleave="active = null" />
                @endforeach
            </svg>
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-4 text-center">
                <span class="text-[10px] font-semibold uppercase tracking-wider text-gray-500">{{ $centerLabel }}</span>
                <span class="mt-0.5 text-xs sm:text-sm font-bold font-mono tabular-nums text-gray-900 leading-tight">{{ $centerValue }}</span>
            </div>
        </div>

        <div class="space-y-2 sm:col-span-7">
            @foreach ($segments as $seg)
                <div class="flex cursor-pointer items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-sm transition"
                     x-bind:class="active === {{ $seg['idx'] }} ? 'bg-gray-100' : 'hover:bg-gray-50'"
                     x-on:mouseenter="active = {{ $seg['idx'] }}"
                     x-on:mouseleave="active = null">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $seg['color'] }}"></span>
                        <span class="truncate font-medium text-gray-700">{{ $seg['label'] }}</span>
                    </div>
                    <div class="shrink-0 text-right">
                        <span class="font-mono text-xs sm:text-sm font-semibold tabular-nums text-gray-900">{{ $seg['display'] }}</span>
                        <span class="ml-1.5 text-[11px] text-gray-400">{{ $seg['pct'] }}%</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
