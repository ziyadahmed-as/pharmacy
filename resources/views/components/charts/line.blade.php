@props([
    'labels' => [],
    'series' => [],
    'height' => 260,
    'emptyText' => 'No chart data available for this period.',
    'valuePrefix' => '',
    'valueSuffix' => '',
])

@php
    $labels = array_values($labels ?? []);
    $series = array_values($series ?? []);
    $count = count($labels);

    $maxVal = 0.0;
    $hasData = false;
    foreach ($series as $s) {
        foreach (($s['data'] ?? []) as $val) {
            $v = (float) $val;
            if ($v > 0) {
                $hasData = true;
            }
            if ($v > $maxVal) {
                $maxVal = $v;
            }
        }
    }
    if ($maxVal <= 0) {
        $maxVal = 1.0;
    }

    $w = 720;
    $h = max(180, (int) $height);
    $padLeft = 56;
    $padRight = 18;
    $padTop = 18;
    $padBottom = 34;
    $plotW = $w - $padLeft - $padRight;
    $plotH = $h - $padTop - $padBottom;

    $stepX = $count > 1 ? ($plotW / ($count - 1)) : 0;
    $ticks = [0, 0.25, 0.5, 0.75, 1.0];

    $labelStep = $count > 10 ? (int) ceil($count / 8) : 1;

    $computedSeries = [];
    foreach ($series as $idx => $s) {
        $color = $s['color'] ?? '#4F46E5';
        $data = array_values($s['data'] ?? []);
        $pts = [];
        for ($i = 0; $i < $count; $i++) {
            $val = (float) ($data[$i] ?? 0);
            $x = $count === 1 ? ($padLeft + $plotW / 2) : ($padLeft + $i * $stepX);
            $y = $padTop + $plotH - (($val / $maxVal) * $plotH);
            $pts[] = ['x' => round($x, 2), 'y' => round($y, 2), 'val' => $val];
        }
        $linePath = collect($pts)->map(fn($p) => $p['x'] . ',' . $p['y'])->implode(' ');
        $areaPath = '';
        if (count($pts) > 1 && $idx === 0) {
            $firstX = $pts[0]['x'];
            $lastX = $pts[count($pts) - 1]['x'];
            $baseY = $padTop + $plotH;
            $areaPath = $firstX . ',' . $baseY . ' ' . $linePath . ' ' . $lastX . ',' . $baseY;
        }
        $computedSeries[] = [
            'name' => $s['name'] ?? ('Series ' . ($idx + 1)),
            'color' => $color,
            'points' => $pts,
            'linePath' => $linePath,
            'areaPath' => $areaPath,
        ];
    }

    $hoverPayload = [];
    for ($i = 0; $i < $count; $i++) {
        $row = ['label' => (string) ($labels[$i] ?? ''), 'values' => []];
        foreach ($computedSeries as $cs) {
            $row['values'][] = [
                'name' => $cs['name'],
                'color' => $cs['color'],
                'val' => $cs['points'][$i]['val'] ?? 0,
                'formatted' => $valuePrefix . number_format((float) ($cs['points'][$i]['val'] ?? 0), 2) . $valueSuffix,
            ];
        }
        $hoverPayload[] = $row;
    }
@endphp

@if ($count === 0 || !$hasData)
    <div class="flex h-48 items-center justify-center rounded-lg border border-dashed border-gray-200 bg-gray-50/60 px-4 text-center text-sm text-gray-500">
        {{ $emptyText }}
    </div>
@else
    <div x-data="{ hover: null, rows: @js($hoverPayload) }" class="relative select-none">
        @if (count($computedSeries) > 0)
            <div class="mb-2 flex flex-wrap items-center gap-4 text-sm text-gray-600">
                @foreach ($computedSeries as $cs)
                    <span class="inline-flex items-center gap-1.5 font-medium">
                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $cs['color'] }}"></span>
                        {{ $cs['name'] }}
                    </span>
                @endforeach
            </div>
        @endif

        <div class="relative w-full overflow-hidden">
            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="h-auto w-full overflow-visible" role="img" aria-label="Trend line chart">
                <defs>
                    @if (!empty($computedSeries[0]))
                        <linearGradient id="line-area-{{ md5(json_encode($labels) . ($computedSeries[0]['name'] ?? '')) }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="{{ $computedSeries[0]['color'] }}" stop-opacity="0.18"/>
                            <stop offset="100%" stop-color="{{ $computedSeries[0]['color'] }}" stop-opacity="0.0"/>
                        </linearGradient>
                    @endif
                </defs>

                @foreach ($ticks as $t)
                    @php
                        $gy = round($padTop + $plotH - ($t * $plotH), 2);
                        $tickVal = $maxVal * $t;
                        $tickLabel = $tickVal >= 1000000
                            ? number_format($tickVal / 1000000, 1) . 'M'
                            : ($tickVal >= 1000 ? number_format($tickVal / 1000, 1) . 'k' : number_format($tickVal, 0));
                    @endphp
                    <line x1="{{ $padLeft }}" y1="{{ $gy }}" x2="{{ $w - $padRight }}" y2="{{ $gy }}"
                          stroke="#E5E7EB" stroke-width="1" @if($t > 0) stroke-dasharray="3 3" @endif />
                    <text x="{{ $padLeft - 8 }}" y="{{ $gy + 4 }}" text-anchor="end" fill="#6B7280" font-size="11" font-family="Outfit, Inter, Noto Sans Ethiopic, ui-sans-serif, system-ui, sans-serif">
                        {{ $tickLabel }}
                    </text>
                @endforeach

                @foreach ($computedSeries as $sIdx => $cs)
                    @if ($cs['areaPath'] !== '')
                        <polygon points="{{ $cs['areaPath'] }}"
                                 fill="url(#line-area-{{ md5(json_encode($labels) . ($computedSeries[0]['name'] ?? '')) }})" />
                    @endif
                    @if (count($cs['points']) > 1)
                        <polyline fill="none" stroke="{{ $cs['color'] }}" stroke-width="2.25"
                                  stroke-linecap="round" stroke-linejoin="round"
                                  points="{{ $cs['linePath'] }}" />
                    @endif
                    @foreach ($cs['points'] as $pIdx => $pt)
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="3"
                                fill="#FFFFFF" stroke="{{ $cs['color'] }}" stroke-width="2"
                                x-bind:r="hover === {{ $pIdx }} ? 5 : 3" />
                    @endforeach
                @endforeach

                @for ($i = 0; $i < $count; $i++)
                    @php
                        $x = $count === 1 ? ($padLeft + $plotW / 2) : ($padLeft + $i * $stepX);
                        $hitW = $count === 1 ? $plotW : max(12, $stepX);
                        $hitX = $count === 1 ? $padLeft : max($padLeft, $x - $hitW / 2);
                    @endphp
                    <line x1="{{ round($x, 2) }}" y1="{{ $padTop }}" x2="{{ round($x, 2) }}" y2="{{ $padTop + $plotH }}"
                          stroke="#9CA3AF" stroke-width="1" stroke-dasharray="3 3"
                          x-show="hover === {{ $i }}" x-cloak />

                    @if ($i % $labelStep === 0 || $i === $count - 1)
                        <text x="{{ round($x, 2) }}" y="{{ $h - 10 }}" text-anchor="middle" fill="#6B7280" font-size="11" font-family="Outfit, Inter, Noto Sans Ethiopic, ui-sans-serif, system-ui, sans-serif">
                            {{ \Illuminate\Support\Str::limit($labels[$i], 12) }}
                        </text>
                    @endif

                    <rect x="{{ round($hitX, 2) }}" y="{{ $padTop }}" width="{{ round($hitW, 2) }}" height="{{ $plotH + 14 }}"
                          fill="transparent" class="cursor-pointer"
                          x-on:mouseenter="hover = {{ $i }}"
                          x-on:mouseleave="if (hover === {{ $i }}) hover = null" />
                @endfor
            </svg>

            <div x-show="hover !== null" x-cloak
                 class="pointer-events-none absolute right-2 top-1 z-20 min-w-[170px] rounded-lg border border-gray-200 bg-white/95 px-3 py-2 text-sm shadow-lg backdrop-blur">
                <div class="mb-1 font-semibold text-gray-900" x-text="hover !== null && rows[hover] ? rows[hover].label : ''"></div>
                <template x-if="hover !== null && rows[hover]">
                    <div class="space-y-1">
                        <template x-for="item in rows[hover].values" :key="item.name">
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-1.5 text-gray-600">
                                    <span class="h-2 w-2 rounded-full" :style="'background-color:' + item.color"></span>
                                    <span x-text="item.name"></span>
                                </span>
                                <span class="font-mono font-semibold text-gray-900" x-text="item.formatted"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endif
