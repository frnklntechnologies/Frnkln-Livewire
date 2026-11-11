@php
    $settingsService = app(\App\Services\SettingsService::class);
    $captcha = $settingsService->get('captcha', []);
    $captchaEnabled = !empty($captcha['enabled']) && !empty($captcha['enable_forgot_password']);
    $captchaType = $captcha['type'] ?? 'v2';
    $captchaSiteKey = $captcha['site_key'] ?? '';
@endphp

<x-layouts.auth
    :title="__('auth.forgot_password_title')"
    :description="__('auth.forgot_password_description')"
>
    @if(session('status'))
        <x-ui.alert variant="success" class="mb-4">
            <x-hugeicons-checkmark-badge-01 class="h-4 w-4" />
            <x-ui.alert-description>{{ session('status') }}</x-ui.alert-description>
        </x-ui.alert>
    @endif

    <div
        x-data="{
            isSubmitting: false,

            init() {
                window.onCaptchaVerified = (token) => {
                    const input = document.getElementById('captcha_token_forgot');
                    if (input) input.value = token;
                };

                @if(session('status'))
                    window.showToast('{{ session('status') }}', 'success');
                @endif
                @if(isset($errors) && $errors->has('email'))
                    window.showToast('{{ $errors->first('email') }}', 'destructive');
                @endif
            },

            handleSubmit(e) {
                @if($captchaEnabled && $captchaType === 'v3')
                    e.preventDefault();
                    if (this.isSubmitting) return;
                    this.isSubmitting = true;
                    if (window.grecaptcha) {
                        grecaptcha.ready(() => {
                            grecaptcha.execute('{{ $captchaSiteKey }}', {action: 'forgot_password'}).then((token) => {
                                const input = document.getElementById('captcha_token_forgot');
                                if (input) input.value = token;
                                e.target.submit();
                            }).catch(() => {
                                e.target.submit();
                            });
                        });
                    } else {
                        e.target.submit();
                    }
                @else
                    this.isSubmitting = true;
                @endif
            }
        }"
        class="space-y-4"
    >
        <form
            method="POST"
            action="{{ route('password.email') }}"
            class="flex flex-col gap-6"
            @submit="handleSubmit($event)"
            noValidate
        >
            @csrf

            <div class="grid gap-1.5">
                <label for="email" class="text-xs font-medium">{{ __('auth.email') }}</label>
                <div class="relative">
                    <x-hugeicons-mail-01 class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                    <x-ui.input
                        id="email"
                        type="email"
                        name="email"
                        :value="old('email')"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="{{ __('auth.placeholders.email') }}"
                        class="pl-9 h-9.5 text-sm" />
                </div>
                @if(isset($errors) && $errors->has('email'))
                    <p class="text-xs text-destructive font-medium">{{ $errors->first('email') }}</p>
                @endif
            </div>

            <x-ui.button type="submit" class="w-full" ::disabled="isSubmitting" data-test="email-password-reset-link-button">
                <template x-if="isSubmitting">
                    <span class="flex items-center justify-center gap-2">
                        <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>{{ __('common.sending') }}</span>
                    </span>
                </template>
                <template x-if="!isSubmitting">
                    <span>{{ __('auth.email_password_reset_link') }}</span>
                </template>
            </x-ui.button>

            {{-- Captcha Widget if enabled --}}
            @if($captchaEnabled)
                <div class="space-y-1">
                    @if($captchaType === 'turnstile')
                        <div class="cf-turnstile" data-sitekey="{{ $captchaSiteKey }}" data-callback="onCaptchaVerified"></div>
                        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                    @elseif($captchaType === 'v2')
                        <div class="g-recaptcha" data-sitekey="{{ $captchaSiteKey }}"></div>
                        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                    @elseif($captchaType === 'v3')
                        <input type="hidden" name="captcha_token" id="captcha_token_forgot" />
                        <script src="https://www.google.com/recaptcha/api.js?render={{ $captchaSiteKey }}"></script>
                    @endif
                    @if(isset($errors) && ($errors->has('captcha') || $errors->has('captcha_token')))
                        <p class="text-xs text-destructive text-center font-medium">{{ $errors->first('captcha') ?: $errors->first('captcha_token') }}</p>
                    @endif
                </div>
            @endif
        </form>

        <div class="text-center text-sm text-muted-foreground">
            <span>{{ __('auth.or_return_to') }}</span>
            <a
                href="{{ route('login') }}"
                class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500 font-medium"
            >
                {{ __('auth.login') }}
            </a>
        </div>
    </div>
</x-layouts.auth>
