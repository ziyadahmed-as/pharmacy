<div class="inline-flex shrink-0 overflow-hidden rounded-lg border border-slate-300 bg-white text-xs dark:border-slate-700 dark:bg-slate-800" role="group" aria-label="{{ __('common.language') }}">
    @foreach (['en' => 'EN', 'am' => 'አማ'] as $code => $label)
        <a href="{{ route('locale.switch', $code) }}"
           @class(['px-2 sm:px-3 py-1.5 font-medium transition', 'bg-teal-600 text-white' => app()->getLocale() === $code, 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700' => app()->getLocale() !== $code])
           @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</div>
