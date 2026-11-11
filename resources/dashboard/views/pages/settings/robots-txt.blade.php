@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<x-layouts.app
    :title="__('appearance.robots_title')"
    :breadcrumbs="[
        ['title' => __('appearance.title'), 'href' => '#'],
        ['title' => __('appearance.robots_title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex flex-col gap-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-foreground">{{ __('appearance.editors.robots_title') }}</h2>
                    <p class="text-sm text-muted-foreground">{{ __('appearance.editors.robots_desc') }}</p>
                </div>
                <a href="{{ url('/robots.txt') }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs text-primary hover:underline">
                    <x-hugeicons-link-square-01 class="h-3.5 w-3.5" />
                    <span>{{ __('appearance.view_live_robots') }}</span>
                </a>
            </div>

            <form
                method="POST"
                action="{{ route('settings.robots-txt.upload') }}"
                enctype="multipart/form-data"
                x-data="{ isUploading: false }"
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60"
            >
                @csrf
                <div class="space-y-0.5">
                    <p class="text-sm font-semibold text-foreground">{{ __('appearance.messages.upload_title') }}</p>
                    <p class="text-xs text-muted-foreground">{{ __('appearance.messages.upload_help') }}</p>
                    @error('robots_file')
                        <p class="text-sm text-destructive">{{ $message }}</p>
                    @enderror
                </div>

                <input
                    type="file"
                    name="robots_file"
                    accept=".txt,text/plain"
                    class="sr-only"
                    x-ref="robotsFile"
                    @change="if ($event.target.files.length) { isUploading = true; $el.form.submit(); }"
                />
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="$refs.robotsFile.click()"
                    ::loading="isUploading"
                    loading-text="{{ __('settings.saving') }}"
                >
                    <x-hugeicons-upload-01 class="h-4 w-4 mr-2" />
                    <span>{{ __('appearance.messages.upload_button') }}</span>
                </x-ui.button>
            </form>

            <form method="POST" action="/{{ $adminDir }}/robots-txt" x-data="{ isSubmitting: false }" @submit="isSubmitting = true" class="space-y-6">
                @csrf
                @method('PUT')

                <x-ui.code-editor
                    name="value"
                    :value="$value ?? ''"
                    language="html"
                    height="450px"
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