@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $settingsService = app(\App\Services\SettingsService::class);
    $captcha = $settingsService->get('captcha', []);
    $socialLogin = $settingsService->get('social_login', []);

    $providers = [];
    if (!empty($socialLogin['enabled'])) {
        if (!empty($socialLogin['google_enabled'])) {
            $providers[] = ['name' => 'Google', 'key' => 'google'];
        }
        if (!empty($socialLogin['facebook_enabled'])) {
            $providers[] = ['name' => 'Facebook', 'key' => 'facebook'];
        }
        if (!empty($socialLogin['twitter_enabled'])) {
            $providers[] = ['name' => 'X', 'key' => 'twitter'];
        }
        if (!empty($socialLogin['apple_enabled'])) {
            $providers[] = ['name' => 'Apple', 'key' => 'apple'];
        }
    }

    $captchaEnabled = !empty($captcha['enabled']) && !empty($captcha['enable_login']);
    $captchaType = $captcha['type'] ?? 'v2';
    $captchaSiteKey = $captcha['site_key'] ?? '';
@endphp

<x-layouts.auth
    :title="__('auth.login_title')"
    :description="__('auth.login_description')"
>
    @if(session('status'))
        <x-ui.alert variant="success" class="mb-4">
            <x-hugeicons-checkmark-badge-01 class="h-4 w-4" />
            <x-ui.alert-description>{{ session('status') }}</x-ui.alert-description>
        </x-ui.alert>
    @endif

    <div
        x-data="{
            showPassword: false,
            isSubmitting: false,
            isPasskeyLoading: false,
            captchaToken: '',

            init() {
                window.onCaptchaVerified = (token) => {
                    this.captchaToken = token;
                    const input = document.getElementById('captcha_token');
                    if (input) input.value = token;
                };
            },

            async handlePasskeyLogin() {
                if (!window.webauthn || !window.webauthn.supported()) {
                    window.showToast('{{ __('auth.passkey_not_supported') }}', 'destructive');
                    return;
                }

                this.isPasskeyLoading = true;
                try {
                    const optionsRes = await window.http.raw('{{ route('passkey.login-options') }}', {
                        headers: { 'Accept': 'application/json' }
                    });
                    const resJson = await optionsRes.json();
                    const options = resJson.options;

                    if (!options) {
                        throw new Error('Não foi possível obter as opções de autenticação.');
                    }

                    let credential;
                    try {
                        credential = await window.webauthn.get({ publicKey: options });
                    } catch (err) {
                        if (err.name === 'NotAllowedError') {
                            console.info('[Passkey] Operação cancelada ou nenhuma chave encontrada.');
                            return;
                        }
                        if (err.name === 'AbortError') return;
                        throw err;
                    }

                    if (!credential) return;

                    const loginRes = await window.http.raw('{{ route('passkey.login') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                        },
                        body: JSON.stringify({
                            credential: credential,
                            remember: document.getElementById('remember')?.checked ? 1 : 0
                        })
                    });

                    const loginJson = await loginRes.json();
                    if (loginRes.ok) {
                        window.location.href = loginJson.redirect || '/{{ $adminDir }}';
                    } else {
                        window.showToast(loginJson.message || '{{ __('auth.failed') }}', 'destructive');
                    }
                } catch (e) {
                    console.error('[Passkey Error]', e);
                    window.showToast(e.message || '{{ __('auth.failed') }}', 'destructive');
                } finally {
                    this.isPasskeyLoading = false;
                }
            },

            handleSubmit(e) {
                @if($captchaEnabled && $captchaType === 'v3')
                    e.preventDefault();
                    if (this.isSubmitting) return;
                    this.isSubmitting = true;
                    if (window.grecaptcha) {
                        grecaptcha.ready(() => {
                            grecaptcha.execute('{{ $captchaSiteKey }}', {action: 'login'}).then((token) => {
                                const input = document.getElementById('captcha_token');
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
    >
        <form
            method="POST"
            action="{{ route('login') }}"
            class="flex flex-col gap-6"
            @submit="handleSubmit($event)"
            noValidate
        >
            @csrf

            <div class="grid gap-6">
                {{-- Email --}}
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

                {{-- Password --}}
                <div class="grid gap-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password" class="text-xs font-medium">{{ __('auth.password_label') }}</label>
                        @if(Route::has('password.request'))
                            <a
                                href="{{ route('password.request') }}"
                                class="text-xs text-muted-foreground hover:text-foreground transition-colors"
                            >
                                {{ __('auth.forgot_password') }}
                            </a>
                        @endif
                    </div>

                    <div class="relative">
                        <x-hugeicons-lock-key class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="password"
                            ::type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="{{ __('auth.placeholders.password_login') }}"
                            class="pl-9 pr-9 h-9.5 text-sm" />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                            tabindex="-1"
                        >
                            <template x-if="showPassword">
                                <x-hugeicons-view-off class="size-4" />
                            </template>
                            <template x-if="!showPassword">
                                <x-hugeicons-view class="size-4" />
                            </template>
                        </button>
                    </div>
                    @if(isset($errors) && $errors->has('password'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('password') }}</p>
                    @endif
                </div>

                {{-- Remember Me --}}
                <div class="flex items-center space-x-3">
                    <x-ui.checkbox
                        id="remember"
                        name="remember"
                        value="1"
                        :label="__('auth.remember_me')" />
                </div>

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
                            <input type="hidden" name="captcha_token" id="captcha_token" />
                            <script src="https://www.google.com/recaptcha/api.js?render={{ $captchaSiteKey }}"></script>
                        @endif
                        @if(isset($errors) && ($errors->has('captcha') || $errors->has('captcha_token')))
                            <p class="text-xs text-destructive text-center font-medium">{{ $errors->first('captcha') ?: $errors->first('captcha_token') }}</p>
                        @endif
                    </div>
                @endif

                {{-- Submit Button --}}
                <x-ui.button type="submit" class="w-full" ::disabled="isSubmitting">
                    <template x-if="isSubmitting">
                        <span class="flex items-center justify-center gap-2">
                            <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ __('auth.login_loading') }}</span>
                        </span>
                    </template>
                    <template x-if="!isSubmitting">
                        <span>{{ __('auth.login') }}</span>
                    </template>
                </x-ui.button>

                {{-- Passkey Login Button --}}
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="handlePasskeyLogin()"
                    ::disabled="isPasskeyLoading || isSubmitting"
                    class="w-full flex items-center justify-center gap-2 border-border/80 hover:bg-accent/60 transition-all cursor-pointer"
                >
                    <template x-if="isPasskeyLoading">
                        <svg class="animate-spin size-4 text-primary shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <template x-if="!isPasskeyLoading">
                        <x-hugeicons-key-01 class="size-4 text-primary shrink-0" />
                    </template>
                    <span x-text="isPasskeyLoading ? '{{ __('auth.passkey_waiting_biometrics') }}' : '{{ __('auth.login_with_passkey') }}'"></span>
                </x-ui.button>
            </div>

            {{-- Social Login Buttons --}}
            @if(count($providers) > 0)
                <div class="flex items-center gap-3">
                    <span class="h-px flex-1 bg-border"></span>
                    <span class="text-xs uppercase text-muted-foreground font-medium">
                        {{ __('auth.social_login_or') }}
                    </span>
                    <span class="h-px flex-1 bg-border"></span>
                </div>

                <div class="flex flex-col gap-3">
                    @foreach($providers as $provider)
                        <x-ui.button
                            variant="outline"
                            as-child
                            class="w-full"
                        >
                            <a href="{{ route('social.redirect', $provider['key']) }}">
                                @if($provider['key'] === 'google')
                                    <svg class="mr-2 h-4 w-4 shrink-0" viewBox="0 0 24 24">
                                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" />
                                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" />
                                    </svg>
                                @elseif($provider['key'] === 'facebook')
                                    <svg class="mr-2 h-4 w-4 shrink-0 fill-[#1877F2]" viewBox="0 0 24 24">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                                    </svg>
                                @elseif($provider['key'] === 'twitter')
                                    <svg class="mr-2 h-3.5 w-3.5 shrink-0 fill-current" viewBox="0 0 24 24">
                                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 24.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                    </svg>
                                @elseif($provider['key'] === 'apple')
                                    <svg class="mr-2 h-4 w-4 shrink-0 fill-current" viewBox="0 0 24 24">
                                        <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.63-.78 1.07-1.85.95-2.94-.93.04-2.07.63-2.73 1.4-.58.67-1.09 1.76-.95 2.82 1.04.08 2.1-.5 2.73-1.28z" />
                                    </svg>
                                @endif
                                <span>{{ __('auth.connect_with', ['provider' => $provider['name']]) ?: "Conectar com {$provider['name']}" }}</span>
                            </a>
                        </x-ui.button>
                    @endforeach
                </div>
            @endif

            {{-- Register Link --}}
            @if(Route::has('register') && ($canRegister ?? false))
                <div class="text-center text-sm text-muted-foreground">
                    <span>{{ __('auth.dont_have_account') }}</span>
                    <a
                        href="{{ route('register') }}"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        {{ __('auth.register') }}
                    </a>
                </div>
            @endif
        </form>
    </div>
</x-layouts.auth>
