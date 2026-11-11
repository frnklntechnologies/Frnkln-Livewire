@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $settingsService = app(\App\Services\SettingsService::class);
    $enableLocaleSelector = (bool) $settingsService->get('general.enable_locale_selector', true);
@endphp

<x-layouts.app
    :title="__('appearance.account.appearance_title')"
    :breadcrumbs="[
        ['title' => __('appearance.account.appearance_title'), 'href' => '/' . $adminDir . '/account/appearance'],
    ]"
>
    <x-layouts.account current="appearance">
        <div class="space-y-6">
            {{-- Theme of colors Card --}}
            <x-ui.card class="gap-0">
                <x-ui.card-head
                    class="pb-3"
                    icon="paint-board"
                    title="{{ __('appearance.account.appearance_title') }}"
                    description="{{ __('appearance.account.appearance_desc') }}" />
                <x-ui.card-content>
                    <x-appearance-tabs />
                </x-ui.card-content>
            </x-ui.card>

            {{-- Optional Language Switcher Card --}}
            @if($enableLocaleSelector)
                <x-ui.card class="gap-0">
                    <x-ui.card-head
                        class="pb-3"
                        icon="globe-02"
                        title="{{ __('appearance.account.language') }}"
                        description="{{ __('appearance.account.language_desc') }}" />
                    <x-ui.card-content>
                        <div class="flex items-center">
                            <x-language-switcher class="px-0 hover:bg-transparent" :show-label="true" :force="true" />
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            @endif
        </div>
    </x-layouts.account>
</x-layouts.app>
