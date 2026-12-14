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

    $w = 720;
    $h = max(170, (int) $height);
    $padLeft = 56;
    $padRight = 16;
    $padTop = 18;
    $padBottom = 36;
    $plotW = $w - $padLeft - $padRight;
    $plotH = $h - $padTop - $padBottom;

    $slotW = $count > 0 ? ($plotW / $count) : $plotW;
    $groupPad = min(18, $slotW * 0.22);
    $groupW = max(8, $slotW - $groupPad);
    $barGap = $seriesCount > 1 ? 3 : 0;
    $barW = max(6, ($groupW - ($barGap * ($seriesCount - 1))) / $seriesCount);
    $barW = min($barW, 38);
    $actualGroupW = ($barW * $seriesCount) + ($barGap * ($seriesCount - 1));

    $ticks = [0, 0.25, 0.5, 0.75, 1.0];
    $labelStep = $count > 10 ? (int) ceil($count / 8) : 1;

    $hoverPayload = [];
    for ($i = 0; $i < $count; $i++) {
        $row = ['label' => (string) ($labels[$i] ?? ''), 'values' => []];
        foreach ($series as $sIdx => $s) {
            $val = (float) (($s['data'][$i] ?? 0));
            $row['values'][] = [
                'name' => $s['name'] ?? ('Series ' . ($sIdx + 1)),
                'color' => $s['color'] ?? '#4F46E5',
                'formatted' => $valuePrefix . number_format($val, is_int($val) || floor($val) === $val ? 0 : 2) . $valueSuffix,
            ];
        }
        $hoverPayload[] = $row;
    }
@endphp

@if ($count === 0 || !$hasData)
    <div class="flex h-44 items-center justify-center rounded-lg border border-dashed border-gray-200 bg-gray-50/60 px-4 text-center text-sm text-gray-500">
        {{ $emptyText }}
    </div>
@else
    <div x-data="{ hover: null, rows: @js($hoverPayload) }" class="relative select-none">
        @if (count($series) > 1)
            <div class="mb-2 flex flex-wrap items-center gap-4 text-sm text-gray-600">
                @foreach ($series as $s)
                    <span class="inline-flex items-center gap-1.5 font-medium">
                        <span class="h-2.5 w-2.5 rounded-sm" style="background-color: {{ $s['color'] ?? '#4F46E5' }}"></span>
                        {{ $s['name'] ?? '' }}
                    </span>
                @endforeach
            </div>
        @endif

        <div class="relative w-full overflow-hidden">
            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="h-auto w-full overflow-visible" role="img" aria-label="Bar chart">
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

                @for ($i = 0; $i < $count; $i++)
                    @php
                        $slotX = $padLeft + ($i * $slotW);
                        $startX = $slotX + (($slotW - $actualGroupW) / 2);
                    @endphp

                    <rect x="{{ round($slotX + 2, 2) }}" y="{{ $padTop }}" width="{{ round(max(4, $slotW - 4), 2) }}" height="{{ $plotH }}"
                          rx="4" fill="#F3F4F6" x-show="hover === {{ $i }}" x-cloak />

                    @foreach ($series as $sIdx => $s)
                        @php
                            $val = max(0.0, (float) ($s['data'][$i] ?? 0));
                            $barH = $val > 0 ? max(3, ($val / $maxVal) * $plotH) : 0;
                            $bx = $startX + ($sIdx * ($barW + $barGap));
                            $by = $padTop + $plotH - $barH;
                            $color = $s['color'] ?? '#4F46E5';
                        @endphp
                        @if ($barH > 0)
                            <rect x="{{ round($bx, 2) }}" y="{{ round($by, 2) }}" width="{{ round($barW, 2) }}" height="{{ round($barH, 2) }}"
                                  rx="3" fill="{{ $color }}" class="transition-opacity duration-150"
                                  x-bind:opacity="hover === null || hover === {{ $i }} ? 0.92 : 0.45" />
                        @endif
                    @endforeach

                    @if ($i % $labelStep === 0 || $i === $count - 1)
                        <text x="{{ round($slotX + ($slotW / 2), 2) }}" y="{{ $h - 10 }}" text-anchor="middle" fill="#6B7280" font-size="11" font-family="Outfit, Inter, Noto Sans Ethiopic, ui-sans-serif, system-ui, sans-serif">
                            {{ \Illuminate\Support\Str::limit((string) ($labels[$i] ?? ''), 12) }}
                        </text>
                    @endif

                    <rect x="{{ round($slotX, 2) }}" y="{{ $padTop }}" width="{{ round($slotW, 2) }}" height="{{ $plotH + 14 }}"
                          fill="transparent" class="cursor-pointer"
                          x-on:mouseenter="hover = {{ $i }}"
                          x-on:mouseleave="if (hover === {{ $i }}) hover = null" />
                @endfor
            </svg>

            <div x-show="hover !== null" x-cloak
                 class="pointer-events-none absolute right-2 top-1 z-20 min-w-[160px] rounded-lg border border-gray-200 bg-white/95 px-3 py-2 text-sm shadow-lg backdrop-blur">
                <div class="mb-1 font-semibold text-gray-900" x-text="hover !== null && rows[hover] ? rows[hover].label : ''"></div>
                <template x-if="hover !== null && rows[hover]">
                    <div class="space-y-1">
                        <template x-for="item in rows[hover].values" :key="item.name">
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-1.5 text-gray-600">
                                    <span class="h-2 w-2 rounded-sm" :style="'background-color:' + item.color"></span>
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
