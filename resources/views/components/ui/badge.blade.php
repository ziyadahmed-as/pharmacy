@props([
    'variant' => 'neutral', // success, warning, danger, info, neutral, rx, otc, controlled
])

@php
    $variantClass = match ($variant) {
        'success', 'otc'      => 'badge-success',
        'warning'             => 'badge-warning',
        'danger', 'controlled'=> 'badge-danger',
        'info', 'rx'          => 'badge-info',
        default               => 'badge-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => "badge {$variantClass}"]) }}>
    {{ $slot }}
</span>
