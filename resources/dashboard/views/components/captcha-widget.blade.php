{{--
    Captcha widget for any form, rendered only when CaptchaService would enforce it, so the UI and
    the server always agree. Place it inside the <form>; errors are reported under the `captcha` key.

    <x-captcha-widget toggle="members.enable_captcha_login" :default="true" action="member_login" />
--}}
@props([
    'toggle',
    'default' => false,
    'action' => 'submit',
])

@php
    $captchaService = app(\App\Services\CaptchaService::class);
    $captchaRequired = $captchaService->isRequiredFor($toggle, (bool) $default);
    $captchaType = (string) \App\Models\Setting::getValue('captcha.type', 'v2');
    $captchaSiteKey = (string) \App\Models\Setting::getValue('captcha.site_key', '');
    $captchaInputId = 'captcha-token-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
@endphp

@if($captchaRequired)
    <div {{ $attributes->merge(['class' => 'frnkln-captcha']) }} data-captcha-type="{{ $captchaType }}">
        @if($captchaType === 'turnstile')
            <div class="cf-turnstile" data-sitekey="{{ $captchaSiteKey }}"></div>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @elseif($captchaType === 'v3')
            <input type="hidden" name="captcha_token" id="{{ $captchaInputId }}" />
            <script src="https://www.google.com/recaptcha/api.js?render={{ $captchaSiteKey }}"></script>
            <script>
                (() => {
                    const input = document.getElementById(@js($captchaInputId));
                    const form = input ? input.closest('form') : null;
                    if (!form) return;
                    form.addEventListener('submit', (event) => {
                        if (input.value || !window.grecaptcha) return;
                        event.preventDefault();
                        grecaptcha.ready(() => {
                            grecaptcha.execute(@js($captchaSiteKey), { action: @js($action) })
                                .then((token) => { input.value = token; form.submit(); })
                                .catch(() => form.submit());
                        });
                    });
                })();
            </script>
        @else
            <div class="g-recaptcha" data-sitekey="{{ $captchaSiteKey }}"></div>
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        @endif
    </div>
@endif
