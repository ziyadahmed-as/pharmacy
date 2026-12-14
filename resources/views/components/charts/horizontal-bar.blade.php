@props([
    'items' => [],
    'emptyText' => 'No items available for this selection.',
    'defaultColor' => '#4F46E5',
])

@php
    $items = array_values($items ?? []);
    $maxVal = 0.0;
    $hasData = false;
    foreach ($items as $it) {
        $v = (float) ($it['value'] ?? 0);
        if ($v > 0) {
            $hasData = true;
        }
        if ($v > $maxVal) {
            $maxVal = $v;
        }
    }
    if ($maxVal <= 0) {
        $maxVal = 1.0;
    }
@endphp

@if (count($items) === 0 || !$hasData)
    <div class="flex h-40 items-center justify-center rounded-lg border border-dashed border-gray-200 bg-gray-50/60 px-4 text-center text-sm text-gray-500">
        {{ $emptyText }}
    </div>
@else
    <div class="space-y-3">
        @foreach ($items as $it)
            @php
                $val = max(0.0, (float) ($it['value'] ?? 0));
                $pct = $val > 0 ? max(2.5, min(100.0, ($val / $maxVal) * 100.0)) : 0;
                $color = $it['color'] ?? $defaultColor;
            @endphp
            <div class="group">
                <div class="mb-1.5 flex items-baseline justify-between gap-2 text-sm">
                    <div class="min-w-0 truncate font-medium text-gray-800" title="{{ $it['label'] ?? '' }}">
                        {{ $it['label'] ?? '' }}
                        @if (!empty($it['sub']))
                            <span class="ml-1 font-normal text-gray-400">· {{ $it['sub'] }}</span>
                        @endif
                    </div>
                    <div class="shrink-0 font-mono text-xs font-semibold tabular-nums text-gray-900">
                        {{ $it['display'] ?? number_format($val, 0) }}
                    </div>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100">
                    <div class="h-full rounded-full transition-all duration-300 group-hover:brightness-110"
                         style="width: {{ round($pct, 1) }}%; background-color: {{ $color }};"></div>
                </div>
            </div>
        @endforeach
    </div>
@endif
