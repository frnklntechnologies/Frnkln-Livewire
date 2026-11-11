@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<x-layouts.app
    :title="__('appearance.custom_html')"
    :breadcrumbs="[
        ['title' => __('appearance.title'), 'href' => '#'],
        ['title' => __('appearance.custom_html'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex flex-col gap-6">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-foreground">{{ __('appearance.editors.html_title') }}</h2>
                <p class="text-sm text-muted-foreground">{{ __('appearance.editors.html_desc') }}</p>
            </div>

            <form method="POST" action="/{{ $adminDir }}/custom-html" x-data="{ isSubmitting: false }" @submit="isSubmitting = true" class="space-y-6">
                @csrf
                @method('PUT')

                <x-ui.code-editor
                    name="value"
                    :value="$value ?? ''"
                    language="html"
                    height="500px"
                />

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