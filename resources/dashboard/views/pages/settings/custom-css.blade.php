@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<x-layouts.app
    :title="__('appearance.custom_css')"
    :breadcrumbs="[
        ['title' => __('appearance.title'), 'href' => '#'],
        ['title' => __('appearance.custom_css'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex flex-col gap-6">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-foreground">{{ __('appearance.editors.css_title') }}</h2>
                <p class="text-sm text-muted-foreground">{{ __('appearance.editors.css_desc') }}</p>
            </div>

            <form method="POST" action="/{{ $adminDir }}/custom-css" x-data="{ isSubmitting: false }" @submit="isSubmitting = true" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Site-wide CSS: printed for every theme. --}}
                <x-ui.card>
                    <x-card-head icon="globe" :title="__('appearance.editors.css_global_title')" :description="__('appearance.editors.css_global_desc')" />
                    <x-ui.card-content class="space-y-4">
                        <x-ui.code-editor
                            name="value"
                            :value="$value ?? ''"
                            language="css"
                            height="360px"
                        />
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Active theme CSS: stored with the theme, printed after the site-wide CSS only while it is active. --}}
                <x-ui.card>
                    <x-card-head icon="paint-board" :title="__('appearance.editors.css_theme_title', ['theme' => $themeName])" :description="__('appearance.editors.css_theme_desc')" />
                    <x-ui.card-content class="space-y-4">
                        <x-ui.code-editor
                            name="theme_value"
                            :value="$themeValue ?? ''"
                            language="css"
                            height="360px"
                        />
                    </x-ui.card-content>
                </x-ui.card>

                <div class="flex justify-start">
                    <x-ui.button
                        type="submit"
                        ::loading="isSubmitting"
                        loading-text="{{ __('settings.saving') }}"
                    >
                        <x-hugeicons-floppy-disk class="h-4 w-4 mr-2" />
                        <span>{{ __('settings.save_changes') }}</span>
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
