@props([
    'items' => [],
    'emptyText' => 'No items available for this selection.',
    'defaultColor' => '#0d9488',
])

@php
    $items = array_values($items ?? []);
    $maxVal = 0.0;
    $sumVal = 0.0;
    $hasData = false;
    foreach ($items as $it) {
        $v = max(0.0, (float) ($it['value'] ?? 0));
        if ($v > 0) {
            $hasData = true;
        }
        $sumVal += $v;
        if ($v > $maxVal) {
            $maxVal = $v;
        }
    }
    if ($maxVal <= 0) {
        $maxVal = 1.0;
    }
@endphp

@if (count($items) === 0 || !$hasData)
    <div class="flex h-40 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 text-center text-sm text-slate-500">
        {{ $emptyText }}
    </div>
@else
    <div class="space-y-2">
        @foreach ($items as $idx => $it)
            @php
                $val = max(0.0, (float) ($it['value'] ?? 0));
                $pct = $val > 0 ? max(3.0, min(100.0, ($val / $maxVal) * 100.0)) : 0;
                $sharePct = $sumVal > 0 ? round(($val / $sumVal) * 100, 1) : 0;
                $color = $it['color'] ?? $defaultColor;
            @endphp
            <div class="group rounded-xl px-2.5 py-2 -mx-2.5 hover:bg-slate-50/80 transition">
                <div class="mb-1.5 flex items-baseline justify-between gap-2 text-xs sm:text-sm">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-slate-100 font-mono text-[10px] font-bold text-slate-500">
                            {{ $idx + 1 }}
                        </span>
                        <div class="min-w-0 truncate font-semibold text-slate-800" title="{{ $it['label'] ?? '' }}">
                            {{ $it['label'] ?? '' }}
                            @if (!empty($it['sub']))
                                <span class="ml-1 font-normal text-xs text-slate-400">· {{ $it['sub'] }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="shrink-0 flex items-center gap-1.5 font-mono text-xs font-semibold tabular-nums text-slate-900">
                        <span>{{ $it['display'] ?? number_format($val, 0) }}</span>
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">{{ $sharePct }}%</span>
                    </div>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full" style="background-color: var(--pms-chart-track)">
                    <div class="h-full rounded-full transition-all duration-300 group-hover:brightness-110"
                         style="width: {{ round($pct, 1) }}%; background: linear-gradient(90deg, {{ $color }} 0%, {{ $color }}cc 100%);"></div>
                </div>
            </div>
        @endforeach
    </div>
@endif
