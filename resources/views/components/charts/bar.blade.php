@props([
    'labels' => [],
    'series' => [],
    'height' => 240,
    'emptyText' => 'No chart data available.',
    'valuePrefix' => '',
    'valueSuffix' => '',
])

@php
    $labels = array_values($labels ?? []);
    $series = array_values($series ?? []);
    $count = count($labels);
    $seriesCount = max(1, count($series));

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

    $w = 760;
    $h = max(185, (int) $height);
    $padLeft = 58;
    $padRight = 18;
    $padTop = 20;
    $padBottom = 36;
    $plotW = $w - $padLeft - $padRight;
    $plotH = $h - $padTop - $padBottom;
    $baseY = round($padTop + $plotH, 2);

    $slotW = $count > 0 ? ($plotW / $count) : $plotW;
    $groupPad = min(22, $slotW * 0.24);
    $groupW = max(10, $slotW - $groupPad);
    $barGap = $seriesCount > 1 ? 4 : 0;
    $barW = max(6, ($groupW - ($barGap * ($seriesCount - 1))) / $seriesCount);
    $barW = min($barW, 38);
    $actualGroupW = ($barW * $seriesCount) + ($barGap * ($seriesCount - 1));

    $ticks = [0, 0.25, 0.5, 0.75, 1.0];
    $labelStep = $count > 10 ? (int) ceil($count / 8) : 1;
    $chartUid = 'bc-' . substr(md5(json_encode($labels) . $seriesCount . $height), 0, 8);

    // Build top-only rounded bar path (Windster Tailwind style: rounded top corners, flat bottom on axis)
    $roundedTopBarPath = static function (float $x, float $y, float $bw, float $bh): string {
        $r = min(6.0, $bw / 2.0, $bh);
        $rx = round($x, 2);
        $ry = round($y, 2);
        $rw = round($bw, 2);
        $bottom = round($y + $bh, 2);
        $right = round($x + $bw, 2);
        if ($r <= 0.5) {
            return "M {$rx} {$bottom} L {$rx} {$ry} L {$right} {$ry} L {$right} {$bottom} Z";
        }
        $yCorner = round($y + $r, 2);
        $xLeftR = round($x + $r, 2);
        $xRightR = round($right - $r, 2);

        return "M {$rx} {$bottom} L {$rx} {$yCorner} Q {$rx} {$ry} {$xLeftR} {$ry} L {$xRightR} {$ry} Q {$right} {$ry} {$right} {$yCorner} L {$right} {$bottom} Z";
    };

    $hoverPayload = [];
    for ($i = 0; $i < $count; $i++) {
        $row = ['label' => (string) ($labels[$i] ?? ''), 'values' => []];
        foreach ($series as $sIdx => $s) {
            $val = (float) (($s['data'][$i] ?? 0));
            $row['values'][] = [
                'name' => $s['name'] ?? ('Series ' . ($sIdx + 1)),
                'color' => $s['color'] ?? ($sIdx === 0 ? '#0d9488' : '#6366f1'),
                'formatted' => $valuePrefix . number_format($val, (floor($val) === $val && $valueSuffix === '' && $valuePrefix === '') ? 0 : 2) . $valueSuffix,
            ];
        }
        $hoverPayload[] = $row;
    }
@endphp

@if ($count === 0 || !$hasData)
    <div class="flex h-44 items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 text-center text-sm text-slate-500">
        {{ $emptyText }}
    </div>
@else
    <div x-data="{ hover: null, rows: @js($hoverPayload) }" @click.outside="hover = null" class="relative select-none">
        @if (count($series) > 1)
            <div class="mb-3 flex flex-wrap items-center gap-2 text-xs">
                @foreach ($series as $sIdx => $s)
                    @php $sColor = $s['color'] ?? ($sIdx === 0 ? '#0d9488' : '#6366f1'); @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50/80 px-2.5 py-1 font-medium text-slate-700">
                        <span class="h-2.5 w-2.5 rounded-sm" style="background-color: {{ $sColor }}"></span>
                        {{ $s['name'] ?? '' }}
                    </span>
                @endforeach
            </div>
        @endif

        <div class="relative w-full overflow-hidden">
            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="h-auto w-full overflow-visible" role="img" aria-label="Bar chart">
                <defs>
                    @foreach ($series as $sIdx => $s)
                        @php $sColor = $s['color'] ?? ($sIdx === 0 ? '#0d9488' : '#6366f1'); @endphp
                        <linearGradient id="{{ $chartUid }}-bar-{{ $sIdx }}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="{{ $sColor }}" stop-opacity="0.98"/>
                            <stop offset="100%" stop-color="{{ $sColor }}" stop-opacity="0.72"/>
                        </linearGradient>
                    @endforeach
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
                          style="stroke: var(--pms-chart-grid)" stroke-width="1" @if($t > 0) stroke-dasharray="4 4" @endif />
                    <text x="{{ $padLeft - 10 }}" y="{{ $gy + 4 }}" text-anchor="end" style="fill: var(--pms-chart-axis)" font-size="11" font-family="JetBrains Mono, ui-monospace, monospace">
                        {{ $tickLabel }}
                    </text>
                @endforeach

                @for ($i = 0; $i < $count; $i++)
                    @php
                        $slotX = $padLeft + ($i * $slotW);
                        $startX = $slotX + (($slotW - $actualGroupW) / 2);
                    @endphp

                    <rect x="{{ round($slotX + 3, 2) }}" y="{{ $padTop }}" width="{{ round(max(6, $slotW - 6), 2) }}" height="{{ $plotH }}"
                          rx="6" style="fill: var(--pms-chart-hover-bg)" x-show="hover === {{ $i }}" x-cloak />

                    @foreach ($series as $sIdx => $s)
                        @php
                            $val = max(0.0, (float) ($s['data'][$i] ?? 0));
                            $barH = $val > 0 ? max(4, ($val / $maxVal) * $plotH) : 0;
                            $bx = $startX + ($sIdx * ($barW + $barGap));
                            $by = $padTop + $plotH - $barH;
                        @endphp
                        @if ($barH > 0)
                            <path d="{{ $roundedTopBarPath($bx, $by, $barW, $barH) }}"
                                  fill="url(#{{ $chartUid }}-bar-{{ $sIdx }})"
                                  class="transition-opacity duration-150"
                                  x-bind:opacity="hover === null || hover === {{ $i }} ? 1 : 0.42" />
                        @endif
                    @endforeach

                    @if ($i % $labelStep === 0 || $i === $count - 1)
                        <text x="{{ round($slotX + ($slotW / 2), 2) }}" y="{{ $h - 10 }}" text-anchor="middle" style="fill: var(--pms-chart-axis)" font-size="11" font-family="Outfit, Inter, Noto Sans Ethiopic, ui-sans-serif, system-ui, sans-serif">
                            {{ \Illuminate\Support\Str::limit((string) ($labels[$i] ?? ''), 12) }}
                        </text>
                    @endif

                    <rect x="{{ round($slotX, 2) }}" y="{{ $padTop }}" width="{{ round($slotW, 2) }}" height="{{ $plotH + 14 }}"
                          fill="transparent" class="cursor-pointer"
                          x-on:mouseenter="hover = {{ $i }}"
                          x-on:mouseleave="if (hover === {{ $i }}) hover = null"
                          x-on:click="hover = (hover === {{ $i }} ? null : {{ $i }})" />
                @endfor
            </svg>

            <div x-show="hover !== null" x-cloak
                 style="background-color: var(--pms-chart-tooltip-bg); border-color: var(--pms-chart-tooltip-border)"
                 class="pointer-events-none absolute right-2 top-1 z-20 min-w-[160px] max-w-[calc(100%-1rem)] rounded-xl border px-3 py-2 text-[11px] sm:min-w-[180px] sm:px-3.5 sm:py-2.5 sm:text-xs shadow-xl backdrop-blur">
                <div class="mb-1.5 border-b border-slate-200/70 pb-1 font-semibold text-slate-900" x-text="hover !== null && rows[hover] ? rows[hover].label : ''"></div>
                <template x-if="hover !== null && rows[hover]">
                    <div class="space-y-1">
                        <template x-for="item in rows[hover].values" :key="item.name">
                            <div class="flex items-center justify-between gap-4">
                                <span class="inline-flex items-center gap-1.5 text-slate-600">
                                    <span class="h-2 w-2 rounded-sm" :style="'background-color:' + item.color"></span>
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
