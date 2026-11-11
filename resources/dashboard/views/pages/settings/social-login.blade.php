@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $providers = [
        'google' => [
            'name' => __('common.google'),
            'desc' => __('settings.google_desc'),
            'client_id_placeholder' => __('settings.google_client_id_placeholder'),
            'client_secret_placeholder' => __('settings.google_client_secret_placeholder'),
        ],
        'facebook' => [
            'name' => __('common.facebook'),
            'desc' => __('settings.facebook_desc'),
            'client_id_placeholder' => __('settings.facebook_client_id_placeholder'),
            'client_secret_placeholder' => __('settings.facebook_client_secret_placeholder'),
        ],
        'twitter' => [
            'name' => __('common.twitter'),
            'desc' => __('settings.twitter_desc'),
            'client_id_placeholder' => __('settings.twitter_client_id_placeholder'),
            'client_secret_placeholder' => __('settings.twitter_client_secret_placeholder'),
        ],
        'apple' => [
            'name' => __('common.apple'),
            'desc' => __('settings.apple_desc'),
            'client_id_placeholder' => __('settings.apple_client_id_placeholder'),
            'client_secret_placeholder' => __('settings.apple_client_secret_placeholder'),
        ],
    ];
@endphp

<x-layouts.system-settings current="social-login">
    <div class="space-y-6">
        <form method="POST" action="/{{ $adminDir }}/settings/social-login" x-data="{ isSubmitting: false }" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            <x-ui.card>
                <x-ui.card-head
                    icon="key-01"
                    title="{{ __('settings.social_login_section') }}"
                    description="{{ __('settings.social_login_section_description') }}" />
                <x-ui.card-content class="space-y-4">
                    @foreach($providers as $providerKey => $provider)
                        @php
                            $cfg = $settings[$providerKey] ?? [];
                            $enabled = !empty($cfg['enabled']);
                            $clientId = $cfg['client_id'] ?? '';
                            $clientSecret = $cfg['client_secret'] ?? '';
                            $callbackUrl = url("/auth/{$providerKey}/callback");
                        @endphp

                        <div
                            x-data="{
                                enabled: {{ $enabled ? 'true' : 'false' }},
                                showSecret: false,
                                copied: false,
                                copyCallback() {
                                    navigator.clipboard.writeText('{{ $callbackUrl }}');
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                    if (window.$toast) {
                                        window.$toast.success('{{ __('settings.redirect_copy_success') }}');
                                    }
                                }
                            }"
                            class="rounded-xl border border-border/80 p-5 sm:p-6 space-y-6 bg-card transition-colors"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-0">
                                <div class="flex items-center gap-4">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                        <x-ui.social-icon :provider="$providerKey" class="h-5 w-5" />
                                    </div>
                                    <div>
                                        <label for="{{ $providerKey }}_enabled" class="text-base font-medium text-foreground cursor-pointer">{{ $provider['name'] }}</label>
                                        <p class="text-sm text-muted-foreground">{{ $provider['desc'] }}</p>
                                    </div>
                                </div>
                                <x-ui.switch
                                    id="{{ $providerKey }}_enabled"
                                    name="{{ $providerKey }}[enabled]"
                                    value="1"
                                    x-model="enabled"
                                    :checked="$enabled" />
                            </div>

                            <div x-show="enabled" x-cloak class="space-y-4 pt-4 border-t border-border/60 mt-5">
                                <div class="grid gap-4 md:grid-cols-2">
                                    <div class="space-y-2">
                                        <x-ui.label for="{{ $providerKey }}_client_id">{{ __('settings.client_id') }}</x-ui.label>
                                        <x-ui.input
                                            id="{{ $providerKey }}_client_id"
                                            name="{{ $providerKey }}[client_id]"
                                            value="{{ $clientId }}"
                                            placeholder="{{ $provider['client_id_placeholder'] }}" />
                                        @error("{$providerKey}.client_id")
                                            <p class="text-sm text-destructive">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="space-y-2">
                                        <x-ui.label for="{{ $providerKey }}_client_secret">{{ __('settings.client_secret') }}</x-ui.label>
                                        <div class="relative">
                                            <x-ui.input
                                                id="{{ $providerKey }}_client_secret"
                                                name="{{ $providerKey }}[client_secret]"
                                                value="{{ $clientSecret }}"
                                                x-bind:type="showSecret ? 'text' : 'password'"
                                                placeholder="{{ $provider['client_secret_placeholder'] }}"
                                                class="pr-10" />
                                            <button
                                                type="button"
                                                @click="showSecret = !showSecret"
                                                class="absolute right-0 top-0 h-full px-3 py-2 text-muted-foreground hover:text-foreground cursor-pointer flex items-center justify-center"
                                            >
                                                <span x-show="showSecret" x-cloak><x-hugeicons-view-off class="h-4 w-4 text-muted-foreground" /></span><span x-show="!showSecret"><x-hugeicons-view class="h-4 w-4 text-muted-foreground" /></span>
                                            </button>
                                        </div>
                                        @error("{$providerKey}.client_secret")
                                            <p class="text-sm text-destructive">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <x-ui.label class="text-xs font-medium text-muted-foreground">
                                        {{ __('settings.redirect_uri') }}
                                    </x-ui.label>
                                    <div class="flex items-center space-x-2">
                                        <div class="flex-1 bg-muted p-2.5 rounded-md font-mono text-[10px] sm:text-xs break-all border border-input text-foreground">
                                            {{ $callbackUrl }}
                                        </div>
                                        <x-ui.button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            @click="copyCallback()"
                                            class="shrink-0"
                                            data-tooltip="{{ __('settings.copy_url') }}" aria-label="{{ __('settings.copy_url') }}"
                                        >
                                            <span x-show="copied" x-cloak><x-hugeicons-tick-02 class="h-4 w-4" x-bind:class="copied ? 'text-green-500' : ''" /></span><span x-show="!copied"><x-hugeicons-copy-01 class="h-4 w-4" x-bind:class="copied ? 'text-green-500' : ''" /></span>
                                        </x-ui.button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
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
</x-layouts.system-settings>
