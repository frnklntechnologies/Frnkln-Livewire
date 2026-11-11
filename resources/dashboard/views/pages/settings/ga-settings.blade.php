@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $enabled = !empty($settings['enabled']);
    $propertyId = old('ga4_property_id', $settings['ga4_property_id'] ?? '');
    $hasCredentials = !empty($settings['has_credentials']);
    $serviceAccountCredentials = old('service_account_credentials', $settings['service_account_credentials'] ?? '');

    $initialServiceAccountEmail = '';
    if (!empty($serviceAccountCredentials)) {
        if (str_contains($serviceAccountCredentials, '•')) {
            $initialServiceAccountEmail = '••••••••';
        } else {
            $decoded = json_decode($serviceAccountCredentials, true);
            $initialServiceAccountEmail = $decoded['client_email'] ?? __('settings.invalid_credentials');
        }
    } elseif ($hasCredentials) {
        $initialServiceAccountEmail = '••••••••';
    }
@endphp

<x-layouts.system-settings current="google-analytics">
    <div
        class="space-y-6"
        x-data="{
            enabled: {{ $enabled ? 'true' : 'false' }},
            propertyId: '{{ addslashes($propertyId) }}',
            credentialsJson: '{{ addslashes(str_replace(["\r", "\n"], '', $serviceAccountCredentials)) }}',
            hasSavedCredentials: {{ $hasCredentials ? 'true' : 'false' }},
            serviceAccountEmail: '{{ addslashes($initialServiceAccountEmail) }}',
            isSubmitting: false,
            isTesting: false,
            copied: false,

            copyToClipboard(text, label) {
                if (!text) return;
                navigator.clipboard.writeText(text);
                if (window.$toast) {
                    window.$toast.success(@js(__('client.copied_to_clipboard')).replace(':label', label));
                }
            },

            handleFileUpload(event) {
                const file = event.target.files?.[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => {
                    const content = e.target?.result;
                    if (content) {
                        try {
                            const parsed = JSON.parse(content);
                            this.credentialsJson = content;
                            this.serviceAccountEmail = parsed.client_email || @js(__('client.email_not_found_in_json'));
                            if (window.$toast) {
                                window.$toast.success('{{ __('settings.json_uploaded') }}');
                            }
                        } catch (err) {
                            if (window.$toast) {
                                window.$toast.error('{{ __('settings.invalid_json') }}');
                            }
                        }
                    }
                };
                reader.readAsText(file);
            },

            async testConnection() {
                if (!this.propertyId || (!this.credentialsJson && !this.hasSavedCredentials)) {
                    if (window.$toast) {
                        window.$toast.error('Preencha o Property ID e carregue o JSON das credenciais.');
                    }
                    return;
                }
                this.isTesting = true;
                try {
                    const response = await window.http.raw('/{{ $adminDir }}/settings/google-analytics/test', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify({
                            ga4_property_id: this.propertyId,
                            service_account_credentials: this.credentialsJson
                        })
                    });
                    const data = await response.json();
                    if (response.ok) {
                        if (window.$toast) window.$toast.success(data.message || @js(__('client.ga_connection_ok')));
                    } else {
                        if (window.$toast) window.$toast.error(data.message || '{{ __('settings.connection_failed') }}');
                    }
                } catch (e) {
                    if (window.$toast) window.$toast.error(@js(__('client.network_error_test')));
                } finally {
                    this.isTesting = false;
                }
            }
        }"
    >
        <form method="POST" action="/{{ $adminDir }}/settings/google-analytics" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Enable Toggle Card --}}
            <x-ui.card>
                <x-ui.card-content class="p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <x-hugeicons-analytics-01 class="h-5 w-5" />
                            </div>
                            <div>
                                <x-ui.label for="enabled" class="text-base font-medium cursor-pointer">
                                    {{ __('settings.enable_ga_widgets') }}
                                </x-ui.label>
                                <p class="text-sm text-muted-foreground">
                                    {{ __('settings.google_analytics_description') }}
                                </p>
                            </div>
                        </div>
                        <x-ui.switch
                            id="enabled"
                            name="enabled"
                            value="1"
                            x-model="enabled"
                            :checked="$enabled" />
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- GA4 Settings and Instructions (Grid 3 cols) --}}
            <div x-show="enabled" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-6">
                {{-- Left Column: Status & Configuration --}}
                <div class="md:col-span-2 space-y-6">
                    <x-ui.card class="h-full">
                        <x-ui.card-head
                            icon="analytics-01"
                            title="{{ __('settings.status') }}"
                            description="{{ __('settings.ga_status_desc') }}" />
                        <x-ui.card-content class="space-y-6">
                            {{-- Status Indicators --}}
                            <div class="grid grid-cols-2 gap-4">
                                <div class="border rounded-lg p-4 flex flex-col items-center justify-center text-center space-y-2 bg-muted/20">
                                    <span class="text-sm font-medium text-muted-foreground">{{ __('settings.property_id') }}</span>
                                    <div x-show="propertyId" class="flex items-center text-green-600 font-medium">
                                        <x-hugeicons-checkmark-badge-01 class="h-4 w-4 mr-1.5" />
                                        <span>{{ __('settings.configured') }}</span>
                                    </div>
                                    <div x-show="!propertyId" class="flex items-center text-amber-600 font-medium">
                                        <x-hugeicons-information-diamond class="h-4 w-4 mr-1.5" />
                                        <span>{{ __('settings.missing') }}</span>
                                    </div>
                                </div>
                                <div class="border rounded-lg p-4 flex flex-col items-center justify-center text-center space-y-2 bg-muted/20">
                                    <span class="text-sm font-medium text-muted-foreground">{{ __('settings.credentials') }}</span>
                                    <div x-show="credentialsJson || hasSavedCredentials" class="flex items-center text-green-600 font-medium">
                                        <x-hugeicons-checkmark-badge-01 class="h-4 w-4 mr-1.5" />
                                        <span>{{ __('settings.configured') }}</span>
                                    </div>
                                    <div x-show="!credentialsJson && !hasSavedCredentials" class="flex items-center text-amber-600 font-medium">
                                        <x-hugeicons-information-diamond class="h-4 w-4 mr-1.5" />
                                        <span>{{ __('settings.missing') }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- GA4 Property ID --}}
                            <div class="space-y-2">
                                <x-ui.label for="ga4_property_id">{{ __('settings.current_property_id') }}</x-ui.label>
                                <div class="relative">
                                    <x-ui.input
                                        id="ga4_property_id"
                                        name="ga4_property_id"
                                        x-model="propertyId"
                                        placeholder="{{ __('settings.property_id_placeholder') }}"
                                        class="pr-10"
                                        maxlength="12" />
                                    <button
                                        type="button"
                                        class="absolute right-0 top-0 h-full px-3 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                        @click="copyToClipboard(propertyId, 'Property ID')"
                                        :disabled="!propertyId"
                                    >
                                        <x-hugeicons-copy-01 class="h-4 w-4" />
                                    </button>
                                </div>
                                @error('ga4_property_id')
                                    <p class="text-sm text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Service Account Email Display --}}
                            <div class="space-y-2">
                                <x-ui.label for="service_account_email">{{ __('settings.service_account_email') }}</x-ui.label>
                                <div class="relative">
                                    <x-ui.input
                                        id="service_account_email"
                                        x-model="serviceAccountEmail"
                                        readonly
                                        class="pr-10 bg-muted/50 font-mono text-xs"
                                        placeholder="{{ __('settings.service_account_email_placeholder') }}" />
                                </div>
                                <p class="text-sm text-muted-foreground">
                                    {{ __('settings.service_account_help') }}
                                </p>
                            </div>

                            {{-- Hidden / Visible Credentials Container --}}
                            <input type="hidden" name="service_account_credentials" x-model="credentialsJson" />

                            {{-- Upload Button & Test Connection Button --}}
                            <div class="pt-2 flex flex-col sm:flex-row gap-2">
                                <input
                                    type="file"
                                    id="ga_json_upload"
                                    class="hidden"
                                    accept=".json"
                                    @change="handleFileUpload($event)" />
                                <x-ui.button
                                    type="button"
                                    variant="default"
                                    class="w-full sm:w-auto"
                                    onclick="document.getElementById('ga_json_upload').click()"
                                >
                                    <x-hugeicons-upload-01 class="mr-2 h-4 w-4" />
                                    <span x-text="credentialsJson || hasSavedCredentials ? '{{ __('settings.replace_json') }}' : '{{ __('settings.upload_json') }}'">
                                        {{ __('settings.upload_json') }}
                                    </span>
                                </x-ui.button>

                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    class="w-full sm:w-auto"
                                    @click="testConnection()"
                                    x-bind:disabled="isTesting || !propertyId || (!credentialsJson && !hasSavedCredentials)"
                                >
                                    <span x-show="isTesting" class="flex items-center gap-1.5">
                                        <x-hugeicons-refresh-03 class="h-4 w-4 animate-spin mr-1.5" />
                                        {{ __('settings.testing') }}
                                    </span>
                                    <span x-show="!isTesting" class="flex items-center">
                                        <x-hugeicons-plug class="mr-2 h-4 w-4" />
                                        {{ __('settings.test_connection') }}
                                    </span>
                                </x-ui.button>
                            </div>

                            <x-ui.alert variant="info">
                                <x-hugeicons-information-diamond class="h-4 w-4" />
                                <x-ui.alert-description>
                                    <p class="text-sm">
                                        {{ __('settings.ga_api_help') }}
                                    </p>
                                </x-ui.alert-description>
                            </x-ui.alert>
                        </x-ui.card-content>
                    </x-ui.card>
                </div>

                {{-- Right Column: Instructions --}}
                <div class="space-y-6">
                    <x-ui.card class="h-full">
                        <x-ui.card-head
                            icon="information-diamond"
                            title="{{ __('settings.setup_instructions') }}"
                            description="{{ __('settings.ga_setup_instructions') }}" />
                        <x-ui.card-content class="space-y-4">
                            <ol class="list-decimal list-outside pl-4 space-y-3 text-sm text-foreground/80">
                                <li>{{ __('settings.ga_step_1') }}</li>
                                <li>{{ __('settings.ga_step_2') }}</li>
                                <li>{{ __('settings.ga_step_3') }}</li>
                                <li>{{ __('settings.ga_step_4') }}</li>
                                <li>{{ __('settings.ga_step_5') }}</li>
                            </ol>

                            <div class="pt-4 space-y-2">
                                <a
                                    href="https://console.cloud.google.com/"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center justify-start w-full px-4 py-2 text-sm font-medium border border-input rounded-md hover:bg-accent hover:text-accent-foreground transition-colors"
                                >
                                    <x-hugeicons-link-square-01 class="mr-2 h-4 w-4 text-muted-foreground" />
                                    {{ __('settings.google_cloud_console') }}
                                </a>
                                <a
                                    href="https://analytics.google.com/"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center justify-start w-full px-4 py-2 text-sm font-medium border border-input rounded-md hover:bg-accent hover:text-accent-foreground transition-colors"
                                >
                                    <x-hugeicons-link-square-01 class="mr-2 h-4 w-4 text-muted-foreground" />
                                    {{ __('settings.google_analytics') }}
                                </a>
                                <a
                                    href="https://console.cloud.google.com/apis/library/analyticsdata.googleapis.com"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center justify-start w-full px-4 py-2 text-sm font-medium border border-input rounded-md hover:bg-accent hover:text-accent-foreground transition-colors"
                                >
                                    <x-hugeicons-link-square-01 class="mr-2 h-4 w-4 text-muted-foreground" />
                                    {{ __('settings.enable_analytics_api') }}
                                </a>
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>
                </div>
            </div>

            {{-- Save Button --}}
            <div class="flex items-center gap-2 mt-6">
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
