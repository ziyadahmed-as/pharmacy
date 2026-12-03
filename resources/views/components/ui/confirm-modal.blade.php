@props([
    'name' => 'confirm-modal',
    'title' => __('common.confirm'),
    'message' => __('common.are_you_sure'),
    'confirmLabel' => __('common.confirm'),
    'cancelLabel' => __('common.cancel'),
])

<div x-data="{ open: false, action: null }"
     x-on:open-{{ $name }}.window="open = true; action = $event.detail?.action ?? null"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
     role="dialog"
     aria-modal="true">
    <div @click.away="open = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-slate-200 space-y-4">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
                <p class="mt-1 text-xs text-slate-500">{{ $message }}</p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" @click="open = false" class="btn btn-secondary btn-sm">{{ $cancelLabel }}</button>
            <button type="button" @click="if (action) { $wire.call(action); } open = false" class="btn btn-danger btn-sm">{{ $confirmLabel }}</button>
        </div>
    </div>
</div>
