@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-6 py-10 text-center']) }}>
    @isset($icon)
        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
            {{ $icon }}
        </div>
    @endisset
    <h4 class="text-sm font-semibold text-slate-800">{{ $title }}</h4>
    @if ($description)
        <p class="mt-1 max-w-sm text-xs text-slate-500">{{ $description }}</p>
    @endif
    @isset($actions)
        <div class="mt-4 flex items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
