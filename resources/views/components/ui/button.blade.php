@props([
    'variant' => 'primary', // primary, secondary, edit, danger, view, utility, success, warning
    'size' => 'md',         // sm, md, lg
    'type' => 'button',
    'href' => null,
    'loading' => null,      // optional wire:target name
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'btn-secondary',
        'edit'      => 'btn-edit',
        'danger'    => 'btn-danger',
        'view'      => 'btn-view',
        'utility'   => 'btn-utility',
        'success'   => 'btn-success',
        'warning'   => 'btn-warning',
        default     => 'btn-primary',
    };
    $sizeClass = match ($size) {
        'sm'    => 'btn-sm',
        'lg'    => 'btn-lg',
        default => '',
    };
    $classes = trim("btn {$variantClass} {$sizeClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @if($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif>
        @if ($loading)
            <svg wire:loading wire:target="{{ $loading }}" class="h-3.5 w-3.5 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
