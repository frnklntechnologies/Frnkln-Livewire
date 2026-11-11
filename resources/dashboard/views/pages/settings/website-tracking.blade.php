@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $measurementId = old('measurement_id', $settings['measurement_id'] ?? '');
@endphp

<x-layouts.system-settings current="website-tracking">
    <div
        class="space-y-6"
        x-data="{
            measurementId: '{{ addslashes($measurementId) }}',
            copyToClipboard(text, label) {
                if (!text) return;
                navigator.clipboard.writeText(text);
                if (window.$toast) {
                    window.$toast.success(@js(__('client.copied_to_clipboard')).replace(':label', label));
                }
            },
            isSubmitting: false
        }"
    >
        <form method="POST" action="/{{ $adminDir }}/settings/website-tracking" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                {{-- Configuration Card --}}
                <x-ui.card>
                    <x-ui.card-head
                        icon="search-01"
                        title="{{ __('settings.website_tracking_title') }}"
                        description="{{ __('settings.website_tracking_description') }}" />
                    <x-ui.card-content>
                        <div class="space-y-2">
                            <div class="flex items-center gap-2 mb-2">
                                <x-ui.label for="measurement_id">
                                    {{ __('settings.measurement_id') }}
                                </x-ui.label>
                            </div>

                            <div class="relative">
                                <x-ui.input
                                    id="measurement_id"
                                    name="measurement_id"
                                    x-model="measurementId"
                                    placeholder="{{ __('settings.measurement_id_placeholder') }}"
                                    class="pr-10" />
                                <button
                                    type="button"
                                    class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                    @click="copyToClipboard(measurementId, 'Measurement ID')"
                                    :disabled="!measurementId"
                                >
                                    <x-hugeicons-copy-01 class="h-4 w-4" />
                                </button>
                            </div>
                            @error('measurement_id')
                                <p class="text-sm text-destructive">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Setup Instructions Card (2 columns) --}}
                <x-ui.card>
                    <x-ui.card-head
                        icon="information-diamond"
                        title="{{ __('settings.setup_instructions') }}"
                        description="{{ __('settings.setup_instructions_desc') }}" />
                    <x-ui.card-content class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            {{-- LEFT COLUMN --}}
                            <div class="space-y-4">
                                <h4 class="text-sm font-semibold text-foreground">
                                    {{ __('settings.setup_instructions') }}
                                </h4>

                                <ol class="list-decimal list-outside pl-4 space-y-3 text-sm text-foreground/80">
                                    <li><strong>{{ __('settings.step_1') }}</strong> {{ __('settings.step_1_desc') }}</li>
                                    <li><strong>{{ __('settings.step_2') }}</strong> {{ __('settings.step_2_desc') }}</li>
                                    <li><strong>{{ __('settings.step_3') }}</strong> {{ __('settings.step_3_desc') }}</li>
                                    <li><strong>{{ __('settings.step_4') }}</strong> {{ __('settings.step_4_desc') }}</li>
                                </ol>

                                <x-ui.alert variant="warning">
                                    <x-hugeicons-information-diamond class="h-4 w-4" />
                                    <x-ui.alert-description class="text-sm">
                                        <h4 class="text-sm font-semibold mb-2">{{ __('settings.common_mistakes') }}</h4>
                                        <ul class="list-disc list-outside pl-4 space-y-1">
                                            <li>{{ __('settings.mistake_1') }}</li>
                                            <li>{{ __('settings.mistake_2') }}</li>
                                            <li>{{ __('settings.mistake_3') }}</li>
                                        </ul>
                                    </x-ui.alert-description>
                                </x-ui.alert>
                            </div>

                            {{-- RIGHT COLUMN --}}
                            <div class="space-y-4">
                                <h4 class="text-sm font-semibold text-foreground">
                                    {{ __('settings.verify_setup_title') }}
                                </h4>

                                <ol class="list-decimal list-outside pl-4 space-y-2 text-sm text-foreground/80">
                                    <li><strong>{{ __('settings.verify_step_1') }}</strong> {{ __('settings.verify_step_1_desc') }}</li>
                                    <li><strong>{{ __('settings.verify_step_2') }}</strong> {{ __('settings.verify_step_2_desc') }}</li>
                                    <li><strong>{{ __('settings.verify_step_3') }}</strong> {{ __('settings.verify_step_3_desc') }}</li>
                                    <li><strong>{{ __('settings.verify_step_4') }}</strong> {{ __('settings.verify_step_4_desc') }}</li>
                                    <li><strong>{{ __('settings.verify_step_5') }}</strong> {{ __('settings.verify_step_5_desc') }}</li>
                                </ol>

                                <x-ui.alert variant="destructive">
                                    <x-hugeicons-information-diamond class="h-4 w-4" />
                                    <x-ui.alert-description class="text-sm">
                                        <h4 class="text-sm font-semibold mb-2">{{ __('settings.common_issues') }}</h4>
                                        <ul class="list-disc list-outside pl-4 space-y-1">
                                            <li>{{ __('settings.issue_1') }}</li>
                                            <li>{{ __('settings.issue_2') }}</li>
                                            <li>{{ __('settings.issue_3') }}</li>
                                            <li>{{ __('settings.issue_4') }}</li>
                                        </ul>
                                    </x-ui.alert-description>
                                </x-ui.alert>
                            </div>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Floating Save Bar --}}
            <div class="sticky bottom-4 z-10 flex items-center gap-2">
                <x-ui.button
                    type="submit"
                   
                    ::loading="isSubmitting"
                    loading-text="{{ __('settings.saving') }}"
                >
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('settings.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>
