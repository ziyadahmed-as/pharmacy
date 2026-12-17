@props([
    'labels' => [],
    'series' => [],
    'height' => 260,
    'emptyText' => 'No chart data available for this period.',
    'valuePrefix' => '',
    'valueSuffix' => '',
    'showZeroBaseline' => false,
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
        $maxVal = $showZeroBaseline ? 1000.0 : 1.0;
    }

    $w = 760;
    $h = max(195, (int) $height);
    $padLeft = 58;
    $padRight = 20;
    $padTop = 20;
    $padBottom = 36;
    $plotW = $w - $padLeft - $padRight;
    $plotH = $h - $padTop - $padBottom;

    $stepX = $count > 1 ? ($plotW / ($count - 1)) : 0;
    $ticks = [0, 0.25, 0.5, 0.75, 1.0];
    $labelStep = $count > 10 ? (int) ceil($count / 8) : 1;

    // Build smooth Catmull-Rom cubic Bezier SVG path from Cartesian points (clamped inside plot bounds)
    $buildSmoothPath = static function (array $pts, float $minY, float $maxY): string {
        $n = count($pts);
        if ($n === 0) {
            return '';
        }
        if ($n === 1) {
            return 'M ' . $pts[0]['x'] . ' ' . $pts[0]['y'];
        }
        $d = 'M ' . $pts[0]['x'] . ' ' . $pts[0]['y'];
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $pts[$i > 0 ? $i - 1 : $i];
            $p1 = $pts[$i];
            $p2 = $pts[$i + 1];
            $p3 = $pts[$i + 2 < $n ? $i + 2 : $i + 1];

            $cp1x = round($p1['x'] + ($p2['x'] - $p0['x']) / 6, 2);
            $cp1y = round(max($minY, min($maxY, $p1['y'] + ($p2['y'] - $p0['y']) / 6)), 2);
            $cp2x = round($p2['x'] - ($p3['x'] - $p1['x']) / 6, 2);
            $cp2y = round(max($minY, min($maxY, $p2['y'] - ($p3['y'] - $p1['y']) / 6)), 2);

            $d .= " C {$cp1x} {$cp1y}, {$cp2x} {$cp2y}, {$p2['x']} {$p2['y']}";
        }
        return $d;
    };

    $chartUid = 'lc-' . substr(md5(json_encode($labels) . count($series) . $height), 0, 8);
    $baseY = round($padTop + $plotH, 2);

    $computedSeries = [];
    foreach ($series as $idx => $s) {
        $color = $s['color'] ?? ($idx === 0 ? '#0d9488' : '#6366f1');
        $data = array_values($s['data'] ?? []);
        $pts = [];
        $seriesSum = 0.0;
        for ($i = 0; $i < $count; $i++) {
            $val = (float) ($data[$i] ?? 0);
            $seriesSum += $val;
            $x = $count === 1 ? ($padLeft + $plotW / 2) : ($padLeft + $i * $stepX);
            $y = $padTop + $plotH - (($val / $maxVal) * $plotH);
            $pts[] = ['x' => round($x, 2), 'y' => round($y, 2), 'val' => $val];
        }

        $smoothLine = $buildSmoothPath($pts, (float) $padTop, (float) $baseY);
        $smoothArea = '';
        if (count($pts) > 1 && $idx < 2) {
            $firstX = $pts[0]['x'];
            $lastX = $pts[count($pts) - 1]['x'];
            $smoothArea = $smoothLine . " L {$lastX} {$baseY} L {$firstX} {$baseY} Z";
        }

        $hasDecimals = fmod($seriesSum, 1.0) !== 0.0 || $valuePrefix !== '' || $valueSuffix !== '';
        $computedSeries[] = [
            'name' => $s['name'] ?? ('Series ' . ($idx + 1)),
            'color' => $color,
            'points' => $pts,
            'linePath' => $smoothLine,
            'areaPath' => $smoothArea,
            'areaOpacity' => $idx === 0 ? 0.24 : 0.09,
            'totalFormatted' => $valuePrefix . number_format($seriesSum, $hasDecimals ? 2 : 0) . $valueSuffix,
        ];
    }

    $hoverPayload = [];
    for ($i = 0; $i < $count; $i++) {
        $row = ['label' => (string) ($labels[$i] ?? ''), 'values' => []];
        foreach ($computedSeries as $cs) {
            $val = (float) ($cs['points'][$i]['val'] ?? 0);
            $row['values'][] = [
                'name' => $cs['name'],
                'color' => $cs['color'],
                'val' => $val,
                'formatted' => $valuePrefix . number_format($val, (fmod($val, 1.0) !== 0.0 || $valueSuffix !== '' || $valuePrefix !== '') ? 2 : 0) . $valueSuffix,
            ];
        }
        $hoverPayload[] = $row;
    }
@endphp

@if ($count === 0 || (! $hasData && ! $showZeroBaseline))
    <div class="flex h-48 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 text-center text-sm text-slate-500">
        {{ $emptyText }}
    </div>
@else
    <div x-data="{ hover: null, rows: @js($hoverPayload) }" @click.outside="hover = null" class="relative select-none">
        @if (count($computedSeries) > 0)
            <div class="mb-3 flex flex-wrap items-center gap-2.5 text-xs">
                @foreach ($computedSeries as $cs)
                    <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50/80 px-2.5 py-1 font-medium text-slate-700">
                        <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background-color: {{ $cs['color'] }}"></span>
                        <span>{{ $cs['name'] }}</span>
                        <span class="font-mono font-semibold text-slate-900 tabular-nums">{{ $cs['totalFormatted'] }}</span>
                    </span>
                @endforeach
            </div>
        @endif

        <div class="relative w-full overflow-hidden">
            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="h-auto w-full overflow-visible" role="img" aria-label="Trend line chart">
                <defs>
                    @foreach ($computedSeries as $sIdx => $cs)
                        @if ($cs['areaPath'] !== '')
                            <linearGradient id="{{ $chartUid }}-area-{{ $sIdx }}" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="{{ $cs['color'] }}" stop-opacity="{{ $cs['areaOpacity'] }}"/>
                                <stop offset="85%" stop-color="{{ $cs['color'] }}" stop-opacity="0.02"/>
                                <stop offset="100%" stop-color="{{ $cs['color'] }}" stop-opacity="0"/>
                            </linearGradient>
                        @endif
                    @endforeach
                </defs>

                {{-- Grid Lines & Y-Axis Ticks --}}
                @foreach ($ticks as $t)
                    @php
                        $gy = round($padTop + $plotH - ($t * $plotH), 2);
                        $tickVal = $maxVal * $t;
                        $tickLabel = $tickVal >= 1000000
                            ? number_format($tickVal / 1000000, 1) . 'M'
                            : ($tickVal >= 1000 ? number_format($tickVal / 1000, 1) . 'k' : number_format($tickVal, 0));
                    @endphp
                    <line x1="{{ $padLeft }}" y1="{{ $gy }}" x2="{{ $w - $padRight }}" y2="{{ $gy }}"
                          style="stroke: var(--pms-chart-grid)" stroke-width="1" @if($t > 0) stroke-dasharray="4 4" @endif />
                    <text x="{{ $padLeft - 10 }}" y="{{ $gy + 4 }}" text-anchor="end" style="fill: var(--pms-chart-axis)" font-size="11" font-family="JetBrains Mono, ui-monospace, monospace">
                        {{ $tickLabel }}
                    </text>
                @endforeach

                {{-- Area Fills & Smooth Curves --}}
                @foreach ($computedSeries as $sIdx => $cs)
                    @if ($cs['areaPath'] !== '')
                        <path d="{{ $cs['areaPath'] }}" fill="url(#{{ $chartUid }}-area-{{ $sIdx }})" />
                    @endif
                    @if (count($cs['points']) > 1)
                        <path d="{{ $cs['linePath'] }}" fill="none" stroke="{{ $cs['color'] }}" stroke-width="2.75"
                              stroke-linecap="round" stroke-linejoin="round" />
                    @endif
                @endforeach

                {{-- Active Crosshair Guide + Glowing Data Points --}}
                @for ($i = 0; $i < $count; $i++)
                    @php
                        $x = $count === 1 ? ($padLeft + $plotW / 2) : ($padLeft + $i * $stepX);
                        $hitW = $count === 1 ? $plotW : max(12, $stepX);
                        $hitX = $count === 1 ? $padLeft : max($padLeft, $x - $hitW / 2);
                    @endphp
                    <line x1="{{ round($x, 2) }}" y1="{{ $padTop }}" x2="{{ round($x, 2) }}" y2="{{ $padTop + $plotH }}"
                          style="stroke: var(--pms-chart-axis)" stroke-width="1" stroke-dasharray="3 3" opacity="0.65"
                          x-show="hover === {{ $i }}" x-cloak />
                @endfor

                @foreach ($computedSeries as $cs)
                    @foreach ($cs['points'] as $pIdx => $pt)
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="9"
                                fill="{{ $cs['color'] }}" opacity="0.20"
                                x-show="hover === {{ $pIdx }}" x-cloak />
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="{{ $count <= 14 ? '3.5' : '2.5' }}"
                                style="fill: var(--pms-chart-dot-fill)" stroke="{{ $cs['color'] }}" stroke-width="2.25"
                                x-bind:r="hover === {{ $pIdx }} ? 5 : {{ $count <= 14 ? 3.5 : 2.5 }}" />
                    @endforeach
                @endforeach

                {{-- X-Axis Labels + Interactive Hit Targets --}}
                @for ($i = 0; $i < $count; $i++)
                    @php
                        $x = $count === 1 ? ($padLeft + $plotW / 2) : ($padLeft + $i * $stepX);
                        $hitW = $count === 1 ? $plotW : max(12, $stepX);
                        $hitX = $count === 1 ? $padLeft : max($padLeft, $x - $hitW / 2);
                    @endphp
                    @if ($i % $labelStep === 0 || $i === $count - 1)
                        <text x="{{ round($x, 2) }}" y="{{ $h - 10 }}" text-anchor="middle" style="fill: var(--pms-chart-axis)" font-size="11" font-family="Outfit, Inter, Noto Sans Ethiopic, ui-sans-serif, system-ui, sans-serif">
                            {{ \Illuminate\Support\Str::limit($labels[$i], 12) }}
                        </text>
                    @endif

                    <rect x="{{ round($hitX, 2) }}" y="{{ $padTop }}" width="{{ round($hitW, 2) }}" height="{{ $plotH + 14 }}"
                          fill="transparent" class="cursor-pointer"
                          x-on:mouseenter="hover = {{ $i }}"
                          x-on:mouseleave="if (hover === {{ $i }}) hover = null"
                          x-on:click="hover = (hover === {{ $i }} ? null : {{ $i }})" />
                @endfor
            </svg>

            {{-- CryptoWatch / Windster Floating Tooltip --}}
            <div x-show="hover !== null" x-cloak
                 style="background-color: var(--pms-chart-tooltip-bg); border-color: var(--pms-chart-tooltip-border)"
                 class="pointer-events-none absolute right-2 top-1 z-20 min-w-[165px] max-w-[calc(100%-1rem)] rounded-xl border px-3 py-2 text-[11px] sm:min-w-[190px] sm:px-3.5 sm:py-2.5 sm:text-xs shadow-xl backdrop-blur">
                <div class="mb-1.5 border-b border-slate-200/70 pb-1 font-semibold text-slate-900" x-text="hover !== null && rows[hover] ? rows[hover].label : ''"></div>
                <template x-if="hover !== null && rows[hover]">
                    <div class="space-y-1">
                        <template x-for="item in rows[hover].values" :key="item.name">
                            <div class="flex items-center justify-between gap-4">
                                <span class="inline-flex items-center gap-1.5 text-slate-600">
                                    <span class="h-2 w-2 rounded-full" :style="'background-color:' + item.color"></span>
                                    <span x-text="item.name"></span>
                                </span>
                                <span class="font-mono font-bold tabular-nums text-slate-900" x-text="item.formatted"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endif
