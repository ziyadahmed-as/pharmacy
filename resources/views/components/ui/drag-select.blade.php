@props([
    'label',
    'model',
    'options' => [], // [['value' => '...', 'label' => '...', 'hint' => '...'], ...]
    'searchable' => false,
    'placeholder' => 'Drag an option here or click to select',
    'required' => false,
])

<div x-data="{
    search: '',
    dragging: null,
    over: false,
    selected: @entangle($model),
    options: @js($options),
    get filtered() {
        if (!this.search.trim()) return this.options;
        const q = this.search.toLowerCase();
        return this.options.filter(o =>
            (o.label && o.label.toLowerCase().includes(q)) ||
            (o.value && o.value.toLowerCase().includes(q)) ||
            (o.hint && o.hint.toLowerCase().includes(q))
        );
    },
    get selectedOption() {
        return this.options.find(o => o.value === this.selected) || null;
    },
    pick(val) {
        this.selected = val;
    }
}" class="space-y-2.5">
    <label class="form-label">
        {{ $label }} @if($required)<span class="text-rose-500">*</span>@endif
    </label>

    {{-- Dropzone --}}
    <div @dragover.prevent="over = true"
         @dragleave="over = false"
         @drop.prevent="over = false; if (dragging) { pick(dragging); dragging = null; }"
         :class="over ? 'border-brand-500 bg-brand-50/60 ring-2 ring-brand-500/20' : 'border-slate-300 bg-slate-50/70'"
         class="rounded-xl border-2 border-dashed p-3 transition flex items-center justify-between gap-3">
        <template x-if="selectedOption">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex items-center rounded-lg bg-brand-600 px-2.5 py-1 text-xs font-bold text-white font-mono shrink-0" x-text="selectedOption.value"></span>
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-900 truncate" x-text="selectedOption.label"></div>
                    <div class="text-[11px] text-slate-500 truncate" x-show="selectedOption.hint" x-text="selectedOption.hint"></div>
                </div>
            </div>
        </template>
        <template x-if="!selectedOption">
            <span class="text-xs text-slate-400 italic">{{ $placeholder }}</span>
        </template>
        <button type="button" x-show="selected" @click="pick('')" class="text-xs font-semibold text-rose-600 hover:text-rose-800 shrink-0">
            {{ __('common.cancel') }}
        </button>
    </div>

    @if ($searchable)
        <input type="search" x-model="search" placeholder="{{ __('common.search') }}..." class="form-input text-xs py-1.5">
    @endif

    {{-- Draggable Options --}}
    <div class="max-h-40 overflow-y-auto flex flex-wrap gap-1.5 p-2 rounded-xl border border-slate-200 bg-white">
        <template x-for="opt in filtered" :key="opt.value">
            <button type="button"
                    draggable="true"
                    @dragstart="dragging = opt.value"
                    @dragend="dragging = null"
                    @click="pick(opt.value)"
                    :class="selected === opt.value
                        ? 'bg-brand-600 text-white border-brand-600 shadow-xs'
                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-brand-400 hover:bg-brand-50/40'"
                    class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium cursor-grab active:cursor-grabbing transition">
                <span class="font-mono text-[11px] font-bold" x-text="opt.value"></span>
                <span x-text="opt.label"></span>
            </button>
        </template>
        <template x-if="filtered.length === 0">
            <span class="text-xs text-slate-400 py-1 px-2">{{ __('common.none') }}</span>
        </template>
    </div>
</div>
