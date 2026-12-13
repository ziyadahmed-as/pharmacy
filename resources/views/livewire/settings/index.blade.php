<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-1">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('settings.page_title') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('settings.page_subtitle') }}</p>
        </div>
        @if ($isOwner)
            <div class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs text-emerald-800 font-semibold shadow-xs">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                <span>{{ __('settings.direct_owner_mode') }}</span>
            </div>
        @endif
    </div>

    {{-- Related Configuration Modules --}}
    <div class="flex flex-wrap items-center gap-2">
        @if (\Illuminate\Support\Facades\Route::has('settings.locations'))
            <a href="{{ route('settings.locations') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-teal-300 hover:text-teal-800 shadow-xs transition">
                <span>{{ __('locations.title') }}</span>
                <span>&rarr;</span>
            </a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('settings.payment-methods') && auth()->user()?->canAccessBusinessData() && auth()->user()?->hasAnyRole(['pharmacy_manager', 'owner']))
            <a href="{{ route('settings.payment-methods') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-teal-300 hover:text-teal-800 shadow-xs transition">
                <span>{{ __('settings.payment_methods_title') }}</span>
                <span>&rarr;</span>
            </a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('settings.expense-categories') && auth()->user()?->canAccessBusinessData() && auth()->user()?->hasAnyRole(['pharmacy_manager', 'owner']))
            <a href="{{ route('settings.expense-categories') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-teal-300 hover:text-teal-800 shadow-xs transition">
                <span>{{ __('settings.expense_categories_title') }}</span>
                <span>&rarr;</span>
            </a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('admin.backups') && auth()->user()?->hasPermission('backup.run'))
            <a href="{{ route('admin.backups') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-teal-300 hover:text-teal-800 shadow-xs transition">
                <span>{{ __('nav.backups') }}</span>
                <span>&rarr;</span>
            </a>
        @endif
    </div>

    {{-- Category Navigation Pills --}}
    <div class="border-b border-slate-200 pb-3" role="tablist">
        <nav class="flex space-x-1.5 sm:space-x-2 overflow-x-auto pb-1 scrollbar-thin">
            @foreach ($groups as $g)
                <button type="button" role="tab" wire:click="$set('group', '{{ $g }}')" wire:key="g-{{ $g }}"
                        class="flex items-center gap-2 py-2 px-3.5 rounded-xl border font-semibold text-xs sm:text-sm transition whitespace-nowrap {{ $group === $g ? 'bg-teal-600 border-teal-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}">
                    @switch($g)
                        @case('profile')
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            @break
                        @case('sales')
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            @break
                        @case('inventory')
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            @break
                        @case('prescriptions')
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            @break
                        @case('security')
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            @break
                        @default
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    @endswitch
                    <span>{{ __('settings.group.'.$g) }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    {{-- Modern Settings Grid: One by One Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach ($rows as $key => $row)
            <div wire:key="s-{{ $key }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-teal-200 hover:shadow-sm transition flex flex-col justify-between">
                <div>
                    {{-- Setting Header: Human Title + Required Tag --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 truncate">{{ $row['label'] ?? $row['description'] }}</h3>
                            <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ $row['description'] }}</p>
                        </div>
                        @if ($row['required'])
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-50 text-rose-600 ring-1 ring-rose-500/20 shrink-0">
                                {{ __('settings.required_badge') }}
                            </span>
                        @endif
                    </div>

                    {{-- Current Value Display --}}
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                        <div class="min-w-0 flex-1">
                            <span class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold block mb-1">
                                {{ __('settings.current_setting') }}
                            </span>
                            @if ($row['notSet'])
                                <span class="inline-flex items-center text-xs text-slate-400 font-medium italic">
                                    {{ __('settings.not_configured') }}
                                </span>
                            @elseif (($row['type'] ?? '') === 'image' && $row['current'])
                                @php $logoPreviewUrl = pharmacy_logo_url(); @endphp
                                <div class="inline-flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                    @if ($logoPreviewUrl)
                                        <img src="{{ $logoPreviewUrl }}" alt="{{ pharmacy_name() }}" class="h-10 w-10 rounded-lg border border-slate-200 bg-white object-contain p-0.5">
                                    @else
                                        <svg class="h-5 w-5 text-teal-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-700">{{ __('settings.logo_active') }}</div>
                                        <div class="truncate max-w-[180px] font-mono text-[11px] text-slate-500">{{ basename($row['current']) }}</div>
                                    </div>
                                </div>
                            @elseif (($row['type'] ?? '') === 'bool')
                                <span @class([
                                    'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' => (bool) $row['current'],
                                    'bg-slate-100 text-slate-600 ring-1 ring-slate-300/40' => ! (bool) $row['current'],
                                ])>
                                    <span class="h-1.5 w-1.5 rounded-full {{ (bool) $row['current'] ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                    {{ (bool) $row['current'] ? __('common.yes') : __('common.no') }}
                                </span>
                            @else
                                <span class="text-sm font-semibold text-slate-800 break-words">
                                    {{ is_array($row['current']) ? implode(', ', $row['current']) : (is_bool($row['current']) ? ($row['current'] ? __('common.yes') : __('common.no')) : $row['current']) }}
                                </span>
                            @endif

                            @if ($row['pending'])
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-600/20">
                                    {{ __('settings.pending') }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Card Actions Footer --}}
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" class="text-xs text-slate-400 hover:text-slate-600 font-medium transition flex items-center gap-1" wire:click="showHistory('{{ $key }}')">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>{{ __('settings.history') }}</span>
                    </button>
                    @if ($canEdit && ! $row['pending'])
                        <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold transition" wire:click="edit('{{ $key }}')">
                            <svg class="h-3.5 w-3.5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>{{ $isOwner ? __('settings.edit_setting') : __('settings.request_change') }}</span>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- History Slide-down Box --}}
    @if ($historyKey)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h2 class="font-bold text-slate-900 text-sm">
                    {{ __('settings.history') }}: <span class="text-teal-700 font-semibold">{{ $historyKey }}</span>
                </h2>
                <button type="button" wire:click="showHistory(null)" class="text-xs text-slate-500 hover:text-slate-700 font-medium">
                    {{ __('common.close') }} ✕
                </button>
            </div>
            <ul class="divide-y divide-slate-100 text-xs">
                @forelse ($history as $h)
                    <li class="py-2.5 flex items-center justify-between" wire:key="h-{{ $h->id }}">
                        <span class="text-slate-500">{{ local_time(\Illuminate\Support\Carbon::parse($h->created_at)) }}</span>
                        <div class="font-mono text-slate-800">
                            <span class="text-rose-600 line-through">{{ $h->old_value }}</span> &rarr; <span class="text-emerald-700 font-bold">{{ $h->new_value }}</span>
                        </div>
                    </li>
                @empty
                    <li class="py-4 text-center text-slate-400 italic">{{ __('common.no_results') }}</li>
                @endforelse
            </ul>
        </div>
    @endif

    {{-- Edit Modal --}}
    @if ($editKey)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
            <form wire:submit="{{ $isOwner ? 'save' : 'request' }}" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl ring-1 ring-slate-200">
                <h2 class="text-lg font-bold text-slate-900 pb-2 border-b border-slate-100">
                    {{ $isOwner ? __('settings.edit_setting') : __('settings.request_change') }}
                </h2>
                <p class="text-sm font-semibold text-teal-800 mt-2">{{ $editDefinition['label'] ?? $editKey }}</p>
                <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">{{ $editDefinition['description'] ?? '' }}</p>

                @unless ($isOwner)
                    <p class="mt-2 text-xs text-amber-700 bg-amber-50 p-2.5 rounded-xl border border-amber-200">{{ __('settings.approval_note') }}</p>
                @endunless

                <div class="mt-4 space-y-4">
                    @if ($editKey === 'profile.logo')
                        @php $currentLogoUrl = pharmacy_logo_url(); @endphp
                        <div class="space-y-3">
                            <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-slate-50 p-3">
                                @if ($logo && method_exists($logo, 'temporaryUrl') && str_starts_with((string) $logo->getMimeType(), 'image/'))
                                    <img src="{{ $logo->temporaryUrl() }}" alt="Logo preview" class="h-16 w-16 shrink-0 rounded-xl border border-teal-200 bg-white object-contain p-1 shadow-xs">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-semibold text-teal-800">{{ __('settings.logo_new_preview') }}</div>
                                        <div class="truncate text-[11px] text-slate-500">{{ $logo->getClientOriginalName() }}</div>
                                    </div>
                                @elseif ($currentLogoUrl)
                                    <img src="{{ $currentLogoUrl }}" alt="{{ pharmacy_name() }}" class="h-16 w-16 shrink-0 rounded-xl border border-slate-200 bg-white object-contain p-1 shadow-xs">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-semibold text-slate-700">{{ __('settings.logo_active') }}</div>
                                        <div class="truncate text-[11px] font-mono text-slate-500">{{ basename((string) setting('profile.logo')) }}</div>
                                    </div>
                                @else
                                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white text-xs font-bold text-slate-400">Rx</div>
                                    <div class="text-xs text-slate-500">{{ __('settings.not_configured') }}</div>
                                @endif
                            </div>

                            <div>
                                <label for="logo" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ __('settings.logo') }}</label>
                                <input id="logo" type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100">
                                <p class="mt-1 text-[11px] text-slate-400">{{ __('settings.logo_hint') }}</p>
                                <div wire:loading wire:target="logo" class="mt-1 text-xs font-medium text-teal-700">{{ __('settings.logo_uploading') }}</div>
                                @error('logo') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                            </div>

                            @if ($currentLogoUrl)
                                <div class="pt-1">
                                    <button type="button" wire:click="{{ $isOwner ? 'removeLogo' : 'requestLogoRemoval' }}" class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                                        {{ __('settings.remove_logo') }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    @elseif (($editDefinition['type'] ?? '') === 'bool')
                        <div>
                            <label for="value" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ __('settings.value') }}</label>
                            <select id="value" wire:model="value" class="mt-1 w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                <option value="1">{{ __('common.yes') }}</option>
                                <option value="0">{{ __('common.no') }}</option>
                            </select>
                            @error('value') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @elseif (($editDefinition['type'] ?? '') === 'locale')
                        <div>
                            <label for="value" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ __('settings.value') }}</label>
                            <select id="value" wire:model="value" class="mt-1 w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                <option value="en">English (en)</option>
                                <option value="am">አማርኛ (am)</option>
                            </select>
                            @error('value') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @elseif (($editDefinition['type'] ?? '') === 'receipt_language')
                        <div>
                            <label for="value" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ __('settings.value') }}</label>
                            <select id="value" wire:model="value" class="mt-1 w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                                <option value="default">Default (System Locale)</option>
                                <option value="en">English (en)</option>
                                <option value="am">አማርኛ (am)</option>
                            </select>
                            @error('value') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div>
                            <label for="value" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ __('settings.value') }}</label>
                            <input id="value" wire:model="value" class="mt-1 w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                            <p class="mt-1 text-xs text-slate-400">{{ __('settings.list_hint') }}</p>
                            @error('value') <p class="mt-1 text-xs text-rose-600 font-medium" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    @unless ($isOwner)
                        <div>
                            <label for="reason" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">{{ __('common.reason') }}</label>
                            <input id="reason" wire:model="reason" placeholder="Why is this change required?" class="mt-1 w-full rounded-xl border border-slate-300 py-2 px-3 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20 transition">
                        </div>
                    @endunless
                </div>
                <div class="mt-6 flex justify-end gap-2.5 pt-4 border-t border-slate-100">
                    <button type="button" wire:click="cancel" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">{{ __('common.cancel') }}</button>
                    <button type="submit" class="rounded-xl bg-teal-600 px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 transition">
                        {{ $isOwner ? __('common.save') : __('users.send_request') }}
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
