@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $enabled = (bool) old('enabled', $settings['enabled'] ?? false);
    $type = old('type', $settings['type'] ?? 'v2');
    $siteKey = old('site_key', $settings['site_key'] ?? '');
    $secretKey = old('secret_key', $settings['secret_key'] ?? '');
    $score = old('score', $settings['score'] ?? '0.5');
    $hideBadge = (bool) old('hide_badge', $settings['hide_badge'] ?? false);
    $showDisclaimer = (bool) old('show_disclaimer', $settings['show_disclaimer'] ?? false);
    $enableLogin = (bool) old('enable_login', $settings['enable_login'] ?? false);
    $enableForgot = (bool) old('enable_forgot_password', $settings['enable_forgot_password'] ?? false);
    $enableRegister = (bool) old('enable_register', $settings['enable_register'] ?? false);
@endphp

<x-layouts.system-settings current="captcha">
    <div
        class="space-y-6"
        x-data="{
            enabled: {{ $enabled ? 'true' : 'false' }},
            type: '{{ $type }}',
            score: '{{ $score }}',
            hideBadge: {{ $hideBadge ? 'true' : 'false' }},
            showDisclaimer: {{ $showDisclaimer ? 'true' : 'false' }},
            isSubmitting: false
        }"
    >
        <form method="POST" action="/{{ $adminDir }}/settings/captcha" @submit="isSubmitting = true" @ajax-form-done="isSubmitting = false" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Enable Toggle Card --}}
            <x-ui.card>
                <x-ui.card-content class="p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <x-hugeicons-refresh-03 class="h-5 w-5" />
                            </div>
                            <div>
                                <x-ui.label for="enabled" class="text-base font-medium cursor-pointer">
                                    {{ __('settings.enable_captcha') }}
                                </x-ui.label>
                                <p class="text-sm text-muted-foreground">
                                    {{ __('settings.captcha_provider_settings_desc') }}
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

            {{-- Captcha Configuration Card --}}
            <div x-show="enabled" x-cloak class="space-y-6">
                <x-ui.card>
                    <x-ui.card-head
                        icon="refresh-03"
                        title="{{ __('settings.captcha_settings_title') }}"
                        description="{{ __('settings.captcha_provider_settings_desc') }}" />
                    <x-ui.card-content class="space-y-6">
                        <x-ui.alert variant="warning">
                            <x-hugeicons-information-diamond class="h-4 w-4" />
                            <x-ui.alert-description>
                                {{ __('settings.captcha_warning') }}
                            </x-ui.alert-description>
                        </x-ui.alert>

                        {{-- Provider Selection Cards --}}
                        <div class="space-y-3">
                            <x-ui.label class="text-base font-semibold">
                                {{ __('settings.provider') }}
                            </x-ui.label>
                            <input type="hidden" name="type" x-model="type" />
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                {{-- reCAPTCHA v2 --}}
                                <button
                                    type="button"
                                    @click="type = 'v2'"
                                    class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                                    :class="type === 'v2' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                                >
                                    <div x-show="type === 'v2'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                        <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                                    </div>
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                                        :class="type === 'v2' ? 'bg-primary/10 dark:bg-primary/20' : 'bg-muted text-muted-foreground'"
                                    >
                                        <svg viewBox="0 0 256 195" class="h-5 w-5">
                                            <path fill="#1c3aa9" d="M211.3 84.966a87 87 0 0 0-.087-3.653V12.251l-19.092 19.093C176.494 12.217 152.723 0 126.096 0C98.387 0 73.77 13.226 58.21 33.71l31.295 31.624a41.46 41.46 0 0 1 12.677-14.224c5.464-4.263 13.205-7.75 23.914-7.75c1.294 0 2.293.152 3.026.436c13.269 1.048 24.77 8.37 31.541 18.998L138.51 84.946c28.059-.11 59.756-.174 72.788.015" />
                                            <path fill="#4285f4" d="M125.599.003a87 87 0 0 0-3.653.087H52.884l19.093 19.093C52.85 34.809 40.633 58.581 40.633 85.207c0 27.71 13.226 52.327 33.71 67.888l31.624-31.295a41.46 41.46 0 0 1-14.224-12.678c-4.263-5.463-7.75-13.205-7.75-23.914c0-1.293.152-2.292.436-3.026c1.048-13.268 8.37-24.769 18.998-31.54l22.152 22.152c-.11-28.06-.175-59.757.015-72.789" />
                                            <path fill="#ababab" d="M40.636 85.205q.005 1.835.087 3.653v69.062l19.093-19.093c15.626 19.127 39.398 31.344 66.024 31.344c27.71 0 52.327-13.226 67.888-33.71l-31.295-31.624a41.46 41.46 0 0 1-12.678 14.224c-5.463 4.263-13.205 7.75-23.914 7.75c-1.293 0-2.292-.152-3.026-.437c-13.268-1.047-24.769-8.37-31.54-18.997l22.152-22.153c-28.06.11-59.757.175-72.789-.014" />
                                        </svg>
                                    </div>
                                    <div class="font-semibold text-sm text-foreground mb-1">
                                        {{ __('settings.captcha_provider_v2') }}
                                    </div>
                                    <p class="text-xs text-muted-foreground line-clamp-2">
                                        {{ __('settings.captcha_provider_v2_desc') }}
                                    </p>
                                </button>

                                {{-- reCAPTCHA v3 --}}
                                <button
                                    type="button"
                                    @click="type = 'v3'"
                                    class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                                    :class="type === 'v3' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                                >
                                    <div x-show="type === 'v3'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                        <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                                    </div>
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                                        :class="type === 'v3' ? 'bg-primary/10 dark:bg-primary/20' : 'bg-muted text-muted-foreground'"
                                    >
                                        <svg viewBox="0 0 256 195" class="h-5 w-5">
                                            <path fill="#1c3aa9" d="M211.3 84.966a87 87 0 0 0-.087-3.653V12.251l-19.092 19.093C176.494 12.217 152.723 0 126.096 0C98.387 0 73.77 13.226 58.21 33.71l31.295 31.624a41.46 41.46 0 0 1 12.677-14.224c5.464-4.263 13.205-7.75 23.914-7.75c1.294 0 2.293.152 3.026.436c13.269 1.048 24.77 8.37 31.541 18.998L138.51 84.946c28.059-.11 59.756-.174 72.788.015" />
                                            <path fill="#4285f4" d="M125.599.003a87 87 0 0 0-3.653.087H52.884l19.093 19.093C52.85 34.809 40.633 58.581 40.633 85.207c0 27.71 13.226 52.327 33.71 67.888l31.624-31.295a41.46 41.46 0 0 1-14.224-12.678c-4.263-5.463-7.75-13.205-7.75-23.914c0-1.293.152-2.292.436-3.026c1.048-13.268 8.37-24.769 18.998-31.54l22.152 22.152c-.11-28.06-.175-59.757.015-72.789" />
                                            <path fill="#ababab" d="M40.636 85.205q.005 1.835.087 3.653v69.062l19.093-19.093c15.626 19.127 39.398 31.344 66.024 31.344c27.71 0 52.327-13.226 67.888-33.71l-31.295-31.624a41.46 41.46 0 0 1-12.678 14.224c-5.463 4.263-13.205 7.75-23.914 7.75c-1.293 0-2.292-.152-3.026-.437c-13.268-1.047-24.769-8.37-31.54-18.997l22.152-22.153c-28.06.11-59.757.175-72.789-.014" />
                                        </svg>
                                    </div>
                                    <div class="font-semibold text-sm text-foreground mb-1">
                                        {{ __('settings.captcha_provider_v3') }}
                                    </div>
                                    <p class="text-xs text-muted-foreground line-clamp-2">
                                        {{ __('settings.captcha_provider_v3_desc') }}
                                    </p>
                                </button>

                                {{-- Cloudflare Turnstile --}}
                                <button
                                    type="button"
                                    @click="type = 'turnstile'"
                                    class="relative flex flex-col items-start p-4 rounded-xl border-2 text-left transition-all duration-200 cursor-pointer hover:border-primary/50 hover:bg-accent/40"
                                    :class="type === 'turnstile' ? 'border-primary bg-primary/5 dark:bg-primary/10 shadow-sm' : 'border-border bg-card'"
                                >
                                    <div x-show="type === 'turnstile'" class="absolute top-3 right-3 flex h-5 w-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                        <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                                    </div>
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-lg mb-3"
                                        :class="type === 'turnstile' ? 'bg-primary/10 dark:bg-primary/20' : 'bg-muted text-muted-foreground'"
                                    >
                                        <svg viewBox="0 0 256 116" preserveAspectRatio="xMidYMid" class="h-5 w-5">
                                            <path fill="#FFF" d="m202.357 49.394-5.311-2.124C172.085 103.434 72.786 69.289 66.81 85.997c-.996 11.286 54.227 2.146 93.706 4.059 12.039.583 18.076 9.671 12.964 24.484l10.069.031c11.615-36.209 48.683-17.73 50.232-29.68-2.545-7.857-42.601 0-31.425-35.497Z" />
                                            <path fill="#F4811F" d="M176.332 108.348c1.593-5.31 1.062-10.622-1.593-13.809-2.656-3.187-6.374-5.31-11.154-5.842L71.17 87.634c-.531 0-1.062-.53-1.593-.53-.531-.532-.531-1.063 0-1.594.531-1.062 1.062-1.594 2.124-1.594l92.946-1.062c11.154-.53 22.839-9.56 27.087-20.182l5.312-13.809c0-.532.531-1.063 0-1.594C191.203 20.182 166.772 0 138.091 0 111.535 0 88.697 16.995 80.73 40.896c-5.311-3.718-11.684-5.843-19.12-5.31-12.747 1.061-22.838 11.683-24.432 24.43-.531 3.187 0 6.374.532 9.56C16.996 70.107 0 87.103 0 108.348c0 2.124 0 3.718.531 5.842 0 1.063 1.062 1.594 1.594 1.594h170.489c1.062 0 2.125-.53 2.125-1.594l1.593-5.842Z" />
                                            <path fill="#FAAD3F" d="M205.544 48.863h-2.656c-.531 0-1.062.53-1.593 1.062l-3.718 12.747c-1.593 5.31-1.062 10.623 1.594 13.809 2.655 3.187 6.373 5.31 11.153 5.843l19.652 1.062c.53 0 1.062.53 1.593.53.53.532.53 1.063 0 1.594-.531 1.063-1.062 1.594-2.125 1.594l-20.182 1.062c-11.154.53-22.838 9.56-27.087 20.182l-1.063 4.78c-.531.532 0 1.594 1.063 1.594h70.108c1.062 0 1.593-.531 1.593-1.593 1.062-4.25 2.124-9.03 2.124-13.81 0-27.618-22.838-50.456-50.456-50.456" />
                                        </svg>
                                    </div>
                                    <div class="font-semibold text-sm text-foreground mb-1">
                                        {{ __('settings.captcha_provider_turnstile') }}
                                    </div>
                                    <p class="text-xs text-muted-foreground line-clamp-2">
                                        {{ __('settings.captcha_provider_turnstile_desc') }}
                                    </p>
                                </button>
                            </div>
                        </div>

                        {{-- reCAPTCHA v3 Extra Options --}}
                        <div x-show="type === 'v3'" x-cloak>
                            <x-ui.card>
                                <x-ui.card-content class="space-y-4 p-4">
                                    <div class="flex items-center space-x-2">
                                        <x-ui.checkbox
                                            id="hide_badge"
                                            name="hide_badge"
                                            value="1"
                                            :checked="$hideBadge"
                                            x-model="hideBadge" />
                                        <x-ui.label for="hide_badge" class="font-normal cursor-pointer">
                                            {{ __('settings.hide_badge') }}
                                        </x-ui.label>
                                    </div>

                                    <div class="flex items-center space-x-2">
                                        <x-ui.checkbox
                                            id="show_disclaimer"
                                            name="show_disclaimer"
                                            value="1"
                                            :checked="$showDisclaimer"
                                            x-model="showDisclaimer" />
                                        <x-ui.label for="show_disclaimer" class="font-normal cursor-pointer">
                                            {{ __('settings.show_disclaimer') }}
                                        </x-ui.label>
                                    </div>

                                    <div class="space-y-2">
                                        <x-ui.label for="score">
                                            {{ __('settings.score') }}
                                        </x-ui.label>
                                        <x-ui.combobox
                                            id="score"
                                            name="score"
                                            :value="$score"
                                            x-model="score"
                                            :options="[
                                                ['value' => '0.1', 'label' => __('client.captcha_score_tolerant')],
                                                ['value' => '0.2', 'label' => '0.2'],
                                                ['value' => '0.3', 'label' => '0.3'],
                                                ['value' => '0.4', 'label' => '0.4'],
                                                ['value' => '0.5', 'label' => __('client.captcha_score_default')],
                                                ['value' => '0.6', 'label' => '0.6'],
                                                ['value' => '0.7', 'label' => '0.7'],
                                                ['value' => '0.8', 'label' => '0.8'],
                                                ['value' => '0.9', 'label' => '0.9'],
                                                ['value' => '1.0', 'label' => __('client.captcha_score_strict')],
                                            ]"
                                            placeholder="{{ __('settings.score_placeholder') }}"
                                            class="w-full bg-background" />
                                        <p class="text-sm text-muted-foreground">
                                            {{ __('settings.score_help') }}
                                        </p>
                                    </div>
                                </x-ui.card-content>
                            </x-ui.card>
                        </div>

                        {{-- API Keys --}}
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <x-ui.label for="site_key">{{ __('settings.site_key') }}</x-ui.label>
                                <x-ui.input
                                    id="site_key"
                                    name="site_key"
                                    value="{{ $siteKey }}"
                                    placeholder="{{ __('settings.site_key') }}"
                                    maxlength="120" />
                                @error('site_key')
                                    <p class="text-sm text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <x-ui.label for="secret_key">{{ __('settings.secret_key') }}</x-ui.label>
                                <x-ui.input
                                    id="secret_key"
                                    name="secret_key"
                                    value="{{ $secretKey }}"
                                    type="password"
                                    placeholder="{{ __('settings.secret_key') }}"
                                    maxlength="120" />
                                @error('secret_key')
                                    <p class="text-sm text-destructive">{{ $message }}</p>
                                @enderror
                            </div>

                            <p class="text-sm text-muted-foreground">
                                <span x-show="type === 'turnstile'">
                                    {{ __('settings.turnstile_help') }}
                                    <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">
                                        {{ __('common.here') }}.
                                    </a>
                                </span>
                                <span x-show="type !== 'turnstile'">
                                    {{ __('settings.recaptcha_help') }}
                                    <a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">
                                        {{ __('common.here') }}.
                                    </a>
                                </span>
                            </p>
                        </div>

                        {{-- Protected Forms Checklist Card --}}
                        <x-ui.card>
                            <x-ui.card-content class="space-y-4 p-4">
                                <div class="flex items-center space-x-2">
                                    <x-ui.checkbox
                                        id="enable_login"
                                        name="enable_login"
                                        value="1"
                                        :checked="$enableLogin" />
                                    <x-ui.label for="enable_login" class="font-normal cursor-pointer">
                                        {{ __('settings.enable_login') }}
                                    </x-ui.label>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <x-ui.checkbox
                                        id="enable_forgot_password"
                                        name="enable_forgot_password"
                                        value="1"
                                        :checked="$enableForgot" />
                                    <x-ui.label for="enable_forgot_password" class="font-normal cursor-pointer">
                                        {{ __('settings.enable_forgot_password') }}
                                    </x-ui.label>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <x-ui.checkbox
                                        id="enable_register"
                                        name="enable_register"
                                        value="1"
                                        :checked="$enableRegister" />
                                    <x-ui.label for="enable_register" class="font-normal cursor-pointer">
                                        {{ __('settings.enable_register') }}
                                    </x-ui.label>
                                </div>
                            </x-ui.card-content>
                        </x-ui.card>
                    </x-ui.card-content>
                </x-ui.card>
            </div>

            {{-- Save Button --}}
            <div class="flex items-center gap-2">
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
