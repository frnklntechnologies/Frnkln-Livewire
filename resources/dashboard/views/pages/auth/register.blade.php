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

    $captchaEnabled = !empty($captcha['enabled']) && !empty($captcha['enable_register']);
    $captchaType = $captcha['type'] ?? 'v2';
    $captchaSiteKey = $captcha['site_key'] ?? '';

    $hasStep1Errors = isset($errors) && ($errors->has('name') || $errors->has('email') || $errors->has('phone'));
    $hasStep2Errors = isset($errors) && ($errors->has('password') || $errors->has('password_confirmation'));
    $initialStep = $hasStep2Errors && !$hasStep1Errors ? 2 : 1;
@endphp

<x-layouts.auth
    :title="__('auth.register_title')"
    :description="__('auth.register_description')"
>
    <div
        x-data="{
            step: {{ $initialStep }},
            name: @js(old('name', '')),
            email: @js(old('email', '')),
            phone: @js(old('phone', '')),
            password: '',
            password_confirmation: '',
            showPassword: false,
            showConfirmPassword: false,
            isValidatingEmail: false,
            isSubmitting: false,
            step1Errors: {},

            maskPhone(v) {
                const clean = (v || '').replace(/\D/g, '');
                if (!clean) return '';
                if (clean.length <= 10) {
                    return clean.replace(/^(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3').replace(/-$/, '');
                }
                return clean.slice(0, 11).replace(/^(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3').replace(/-$/, '');
            },

            onPhoneInput(e) {
                this.phone = this.maskPhone(e.target.value);
            },

            async handleNext() {
                this.step1Errors = {};

                if (!this.name.trim()) {
                    this.step1Errors.name = '{{ __('auth.validation.name_required') }}';
                }

                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!this.email.trim()) {
                    this.step1Errors.email = '{{ __('auth.validation.email_required') }}';
                } else if (!emailRegex.test(this.email)) {
                    this.step1Errors.email = '{{ __('auth.validation.email_invalid') }}';
                }

                const phoneDigits = (this.phone || '').replace(/\D/g, '');
                if (!this.phone.trim()) {
                    this.step1Errors.phone = '{{ __('auth.validation.phone_required') }}';
                } else if (phoneDigits.length < 10) {
                    this.step1Errors.phone = '{{ __('auth.validation.phone_invalid') }}';
                }

                if (Object.keys(this.step1Errors).length > 0) {
                    return;
                }

                this.isValidatingEmail = true;
                try {
                    const res = await window.http.raw('{{ route('auth.check_email') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({ email: this.email.trim() })
                    });
                    const result = await res.json().catch(() => ({}));

                    if (!res.ok || !result.available) {
                        this.step1Errors.email = result.message || '{{ __('auth.validation.email_already_registered') }}';
                        return;
                    }

                    this.step = 2;
                } catch (e) {
                    this.step = 2;
                } finally {
                    this.isValidatingEmail = false;
                }
            }
        }"
    >
        {{-- Premium Wizard Step Indicator --}}
        <div class="mb-6 space-y-3">
            <div class="grid grid-cols-2 gap-2">
                {{-- Step 1 Pill --}}
                <button
                    type="button"
                    @click="step = 1"
                    :class="step === 1 ? 'bg-primary/10 border-primary/40 text-primary shadow-xs' : 'bg-muted/40 border-border/60 hover:bg-muted/70 text-muted-foreground'"
                    class="group flex items-center gap-2.5 p-2 rounded-lg border text-left transition-all duration-200 cursor-pointer"
                >
                    <div
                        :class="step === 1 ? 'bg-primary text-primary-foreground shadow-xs' : (step === 2 ? 'bg-primary/80 text-primary-foreground' : 'bg-muted text-muted-foreground')"
                        class="flex items-center justify-center size-6 rounded-md text-xs font-bold transition-all"
                    >
                        <template x-if="step === 2">
                            <x-hugeicons-checkmark-badge-01 class="size-3.5 stroke-[2.5]" />
                        </template>
                        <template x-if="step !== 2">
                            <span>1</span>
                        </template>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-semibold leading-tight truncate">
                            {{ __('auth.step_personal') }}
                        </p>
                        <p class="text-[10px] text-muted-foreground/80 leading-none">
                            <span x-text="step === 2 ? '{{ __('auth.step_completed') }}' : '{{ __('auth.step_in_progress') }}'"></span>
                        </p>
                    </div>
                </button>

                {{-- Step 2 Pill --}}
                <button
                    type="button"
                    @click="handleNext()"
                    :disabled="isValidatingEmail"
                    :class="step === 2 ? 'bg-primary/10 border-primary/40 text-primary shadow-xs' : 'bg-muted/40 border-border/60 hover:bg-muted/70 text-muted-foreground'"
                    class="group flex items-center gap-2.5 p-2 rounded-lg border text-left transition-all duration-200 cursor-pointer"
                >
                    <div
                        :class="step === 2 ? 'bg-primary text-primary-foreground shadow-xs' : 'bg-muted text-muted-foreground'"
                        class="flex items-center justify-center size-6 rounded-md text-xs font-bold transition-all"
                    >
                        <span>2</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-semibold leading-tight truncate">
                            {{ __('auth.step_security') }}
                        </p>
                        <p class="text-[10px] text-muted-foreground/80 leading-none">
                            <span x-text="step === 2 ? '{{ __('auth.step_define_password') }}' : '{{ __('auth.step_next') }}'"></span>
                        </p>
                    </div>
                </button>
            </div>

            {{-- Progress Line --}}
            <div class="w-full bg-muted/60 h-1 rounded-full overflow-hidden">
                <div
                    class="h-full bg-primary transition-all duration-300 ease-out"
                    :style="'width: ' + (step === 1 ? '50%' : '100%')"
                ></div>
            </div>
        </div>

        <form
            method="POST"
            action="{{ route('register') }}"
            class="flex flex-col gap-4"
            @submit="isSubmitting = true"
            noValidate
        >
            @csrf

            {{-- STEP 1: Personal Information --}}
            <div x-show="step === 1" class="grid gap-3.5">
                {{-- Name --}}
                <div class="grid gap-1.5">
                    <label for="name" class="text-xs font-medium">
                        {{ __('auth.name') }} <span class="text-destructive">*</span>
                    </label>
                    <div class="relative">
                        <x-hugeicons-user class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="name"
                            type="text"
                            name="name"
                            x-model="name"
                            required
                            autofocus
                            autocomplete="name"
                            placeholder="{{ __('auth.placeholders.name') }}"
                            class="pl-9 h-9.5 text-sm" />
                    </div>
                    <template x-if="step1Errors.name">
                        <p class="text-xs text-destructive font-medium" x-text="step1Errors.name"></p>
                    </template>
                    @if(isset($errors) && $errors->has('name'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('name') }}</p>
                    @endif
                </div>

                {{-- Email --}}
                <div class="grid gap-1.5">
                    <label for="email" class="text-xs font-medium">
                        {{ __('auth.email') }} <span class="text-destructive">*</span>
                    </label>
                    <div class="relative">
                        <x-hugeicons-mail-01 class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="email"
                            type="email"
                            name="email"
                            x-model="email"
                            required
                            autocomplete="email"
                            placeholder="{{ __('auth.placeholders.email') }}"
                            class="pl-9 h-9.5 text-sm" />
                    </div>
                    <template x-if="step1Errors.email">
                        <p class="text-xs text-destructive font-medium" x-text="step1Errors.email"></p>
                    </template>
                    @if(isset($errors) && $errors->has('email'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('email') }}</p>
                    @endif
                </div>

                {{-- Phone --}}
                <div class="grid gap-1.5">
                    <label for="phone" class="text-xs font-medium">
                        {{ __('auth.phone') }} <span class="text-destructive">*</span>
                    </label>
                    <div class="relative">
                        <x-hugeicons-call-02 class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="phone"
                            type="text"
                            name="phone"
                            x-model="phone"
                            @input="onPhoneInput($event)"
                            required
                            placeholder="{{ __('auth.placeholders.phone') }}"
                            class="pl-9 h-9.5 text-sm" />
                    </div>
                    <template x-if="step1Errors.phone">
                        <p class="text-xs text-destructive font-medium" x-text="step1Errors.phone"></p>
                    </template>
                    @if(isset($errors) && $errors->has('phone'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('phone') }}</p>
                    @endif
                </div>

                {{-- Extensible Plugin Hook --}}
                @hook('auth.register.step1.fields')

                <x-ui.button
                    type="button"
                    @click="handleNext()"
                    ::disabled="isValidatingEmail"
                    class="mt-2 w-full h-10 flex items-center justify-center gap-2 font-medium shadow-xs transition-all cursor-pointer"
                >
                    <template x-if="isValidatingEmail">
                        <span class="flex items-center gap-2">
                            <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ __('auth.verifying_email') }}</span>
                        </span>
                    </template>
                    <template x-if="!isValidatingEmail">
                        <span class="flex items-center gap-2">
                            <span>{{ __('auth.next_step') }}</span>
                            <x-hugeicons-arrow-right-01 class="size-4" />
                        </span>
                    </template>
                </x-ui.button>
            </div>

            {{-- STEP 2: Passwords & Captcha --}}
            <div x-show="step === 2" class="grid gap-3.5">
                {{-- Password --}}
                <div class="grid gap-1.5">
                    <label for="password" class="text-xs font-medium">
                        {{ __('auth.password_label') }} <span class="text-destructive">*</span>
                    </label>
                    <div class="relative">
                        <x-hugeicons-lock-key class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="password"
                            ::type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            autocomplete="new-password"
                            placeholder="{{ __('auth.placeholders.password') }}"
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

                {{-- Password Confirmation --}}
                <div class="grid gap-1.5">
                    <label for="password_confirmation" class="text-xs font-medium">
                        {{ __('auth.confirm_password') }} <span class="text-destructive">*</span>
                    </label>
                    <div class="relative">
                        <x-hugeicons-shield-key class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
                        <x-ui.input
                            id="password_confirmation"
                            ::type="showConfirmPassword ? 'text' : 'password'"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="{{ __('auth.placeholders.password_confirmation') }}"
                            class="pl-9 pr-9 h-9.5 text-sm" />
                        <button
                            type="button"
                            @click="showConfirmPassword = !showConfirmPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
                            tabindex="-1"
                        >
                            <template x-if="showConfirmPassword">
                                <x-hugeicons-view-off class="size-4" />
                            </template>
                            <template x-if="!showConfirmPassword">
                                <x-hugeicons-view class="size-4" />
                            </template>
                        </button>
                    </div>
                    @if(isset($errors) && $errors->has('password_confirmation'))
                        <p class="text-xs text-destructive font-medium">{{ $errors->first('password_confirmation') }}</p>
                    @endif
                </div>

                {{-- Extensible Plugin Hook --}}
                @hook('register.step2.after_password')

                {{-- Captcha Widget if enabled --}}
                @if($captchaEnabled)
                    <div class="space-y-1">
                        @if($captchaType === 'turnstile')
                            <div class="cf-turnstile" data-sitekey="{{ $captchaSiteKey }}"></div>
                            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                        @elseif($captchaType === 'v2')
                            <div class="g-recaptcha" data-sitekey="{{ $captchaSiteKey }}"></div>
                            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
                        @elseif($captchaType === 'v3')
                            <input type="hidden" name="captcha_token" id="captcha_token_reg" />
                            <script src="https://www.google.com/recaptcha/api.js?render={{ $captchaSiteKey }}"></script>
                            <script>
                                grecaptcha.ready(function() {
                                    grecaptcha.execute('{{ $captchaSiteKey }}', {action: 'register'}).then(function(token) {
                                        document.getElementById('captcha_token_reg').value = token;
                                    });
                                });
                            </script>
                        @endif
                        @if(isset($errors) && ($errors->has('captcha') || $errors->has('captcha_token')))
                            <p class="text-xs text-destructive text-center font-medium">{{ $errors->first('captcha') ?: $errors->first('captcha_token') }}</p>
                        @endif
                    </div>
                @endif

                {{-- Action Buttons --}}
                <div class="flex items-center gap-2.5 mt-2">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="step = 1"
                        class="w-1/3 h-10 flex items-center justify-center gap-1.5 text-sm font-medium cursor-pointer"
                    >
                        <x-hugeicons-arrow-left-01 class="size-4" />
                        <span>{{ __('auth.previous_step') }}</span>
                    </x-ui.button>

                    <x-ui.button
                        type="submit"
                        class="flex-1 h-10 flex items-center justify-center gap-2 text-sm font-medium shadow-xs transition-all cursor-pointer"
                        ::disabled="isSubmitting"
                    >
                        <template x-if="isSubmitting">
                            <span class="flex items-center gap-2">
                                <svg class="animate-spin size-4 text-current" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>{{ __('auth.register_loading') }}</span>
                            </span>
                        </template>
                        <template x-if="!isSubmitting">
                            <span class="flex items-center gap-2">
                                <x-hugeicons-checkmark-badge-01 class="size-4 stroke-[2.5]" />
                                <span>{{ __('auth.create_account') }}</span>
                            </span>
                        </template>
                    </x-ui.button>
                </div>
            </div>

            {{-- Social Login Buttons --}}
            @if(count($providers) > 0)
                <div class="flex items-center gap-3 my-2">
                    <span class="h-px flex-1 bg-border/70"></span>
                    <span class="text-xs uppercase text-muted-foreground font-medium">
                        {{ __('auth.social_login_or') }}
                    </span>
                    <span class="h-px flex-1 bg-border/70"></span>
                </div>

                <div class="flex flex-col gap-2.5">
                    @foreach($providers as $provider)
                        <x-ui.button
                            variant="outline"
                            as-child
                            class="w-full h-9.5 text-sm"
                        >
                            <a href="{{ route('social.redirect', $provider['key']) }}">
                                @if($provider['key'] === 'google')
                                    <svg class="mr-2 size-4 shrink-0" viewBox="0 0 24 24">
                                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" />
                                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" />
                                    </svg>
                                @elseif($provider['key'] === 'facebook')
                                    <svg class="mr-2 size-4 shrink-0 fill-[#1877F2]" viewBox="0 0 24 24">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" />
                                    </svg>
                                @elseif($provider['key'] === 'twitter')
                                    <svg class="mr-2 size-3.5 shrink-0 fill-current" viewBox="0 0 24 24">
                                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 24.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                    </svg>
                                @elseif($provider['key'] === 'apple')
                                    <svg class="mr-2 size-4 shrink-0 fill-current" viewBox="0 0 24 24">
                                        <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.97 6.37c.63-.78 1.07-1.85.95-2.94-.93.04-2.07.63-2.73 1.4-.58.67-1.09 1.76-.95 2.82 1.04.08 2.1-.5 2.73-1.28z" />
                                    </svg>
                                @endif
                                <span>{{ __('auth.register_with', ['provider' => $provider['name']]) ?: "Cadastrar com {$provider['name']}" }}</span>
                            </a>
                        </x-ui.button>
                    @endforeach
                </div>
            @endif

            {{-- Already registered link --}}
            <div class="text-center text-xs text-muted-foreground mt-2">
                <span>{{ __('auth.already_registered') }}</span>
                <a
                    href="{{ route('login') }}"
                    class="font-semibold text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                >
                    {{ __('auth.login') }}
                </a>
            </div>
        </form>
    </div>
</x-layouts.auth>
