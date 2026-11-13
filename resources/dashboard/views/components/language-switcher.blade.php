@props([
    'showLabel' => true,
    'class' => '',
    'force' => false,
    'margin' => 'mt-5',
])

@php
$settingsService = app(\App\Services\SettingsService::class);
$enableLocaleSelector = $force || $settingsService->bool('general.enable_locale_selector', true);
if (! $enableLocaleSelector) {
    return;
}

$currentLocale = app()->getLocale();
// Panel languages (config/frnkln.php → locales), posted to the panel-only route locale.update.
$languages = (array) config('frnkln.locales', ['en' => 'English', 'pt_BR' => 'Português (Brasil)']);
$currentLabel = $languages[$currentLocale] ?? $currentLocale;
@endphp

<x-ui.dropdown align="end" width="w-48" :margin="$margin">
    <x-slot:trigger>
        <button
            type="button"
            class="group h-9 rounded-md cursor-pointer flex items-center justify-center gap-2 transition-colors {{ $showLabel ? 'px-3 text-sm font-medium border border-input shadow-xs' : 'w-9' }} {{ $class ?: 'text-muted-foreground hover:text-foreground hover:bg-accent' }}"
            data-tooltip="{{ __('views.language_switcher.select_language') }}" aria-label="{{ __('views.language_switcher.select_language') }}"
        >
            <x-hugeicons-globe-02 class="h-4 w-4 shrink-0 opacity-80 group-hover:opacity-100" />
            @if($showLabel)
                <span class="truncate">{{ $currentLabel }}</span>
            @endif
        </button>
    </x-slot:trigger>

    <div class="flex flex-col gap-0.5">
        @foreach($languages as $code => $label)
            <form action="{{ route('locale.update') }}" method="POST" class="w-full" data-no-ajax>
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button
                    type="submit"
                    class="flex w-full items-center justify-between rounded-sm px-2 py-1.5 text-sm cursor-pointer hover:bg-accent hover:text-accent-foreground dark:hover:bg-sidebar-accent dark:hover:text-sidebar-accent-foreground {{ $currentLocale === $code ? 'font-semibold text-primary' : 'text-foreground' }}"
                >
                    <span>{{ $label }}</span>
                    @if($currentLocale === $code)
                        <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" />
                    @endif
                </button>
            </form>
        @endforeach
    </div>
</x-ui.dropdown>
