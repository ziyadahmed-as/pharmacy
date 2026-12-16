@props([
    'title',
    'value',
    'subtitle' => null,
    'variant' => 'neutral', // primary, success, warning, danger, info, neutral
    'href' => null,
])

@php
    $accent = match ($variant) {
        'primary' => 'bg-teal-50 text-teal-600 border-teal-100',
        'success' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
        'warning' => 'bg-amber-50 text-amber-600 border-amber-100',
        'danger'  => 'bg-rose-50 text-rose-600 border-rose-100',
        'info'    => 'bg-sky-50 text-sky-600 border-sky-100',
        default   => 'bg-slate-50 text-slate-600 border-slate-200',
    };
    $valueColor = match ($variant) {
        'danger'  => 'text-rose-700',
        'warning' => 'text-amber-700',
        'success' => 'text-emerald-700',
        'primary' => 'text-teal-700',
        default   => 'text-slate-900',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'card p-4 sm:p-5 flex items-start justify-between gap-3 hover:border-teal-400/70 transition']) }}>
@else
    <div {{ $attributes->merge(['class' => 'card p-4 sm:p-5 flex items-start justify-between gap-3']) }}>
@endif
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 truncate">{{ $title }}</p>
            <p class="mt-1.5 text-xl font-bold tracking-tight tabular-nums {{ $valueColor }}">{{ $value }}</p>
            @if ($subtitle)
                <p class="mt-1 text-xs text-slate-400 truncate">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($icon)
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border {{ $accent }}">
                {{ $icon }}
            </div>
        @endisset
@if ($href)
    </a>
@else
    </div>
@endif
