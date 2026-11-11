<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class CaptchaService
{
    /**
     * Request fields that may carry the captcha token: our own hidden input (v3 and callbacks),
     * then the fields reCAPTCHA v2 and Cloudflare Turnstile inject automatically.
     */
    public const TOKEN_FIELDS = ['captcha_token', 'g-recaptcha-response', 'cf-turnstile-response'];

    /**
     * Whether a captcha must be solved for the form guarded by the given setting toggle
     * (e.g. `captcha.enable_login`, `members.enable_captcha_register`).
     * Requires the global switch and both keys, so a half-configured provider never locks users out.
     */
    public function isRequiredFor(string $toggleKey, bool $default = false): bool
    {
        return filter_var(Setting::getValue('captcha.enabled', false), FILTER_VALIDATE_BOOLEAN)
            && filter_var(Setting::getValue($toggleKey, $default), FILTER_VALIDATE_BOOLEAN)
            && (string) Setting::getValue('captcha.site_key', '') !== ''
            && (string) Setting::getValue('captcha.secret_key', '') !== '';
    }

    /**
     * Read the captcha token from whichever field the active provider uses.
     */
    public function tokenFrom(Request $request): ?string
    {
        foreach (self::TOKEN_FIELDS as $field) {
            $value = $request->input($field);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        $header = $request->header('X-Captcha-Token');

        return is_string($header) && $header !== '' ? $header : null;
    }

    /**
     * Enforce the captcha for the given toggle, throwing a `captcha` validation error on failure.
     *
     * @throws ValidationException
     */
    public function ensureValid(Request $request, string $toggleKey, bool $default = false): void
    {
        if (! $this->isRequiredFor($toggleKey, $default)) {
            return;
        }

        $token = $this->tokenFrom($request);

        if ($token === null) {
            throw ValidationException::withMessages(['captcha' => [__('validation.captcha_required')]]);
        }

        if (! $this->verify($token)) {
            throw ValidationException::withMessages(['captcha' => [__('validation.captcha')]]);
        }
    }

    /**
     * Verify a token against the configured provider.
     */
    public function verify(string $token): bool
    {
        $secretKey = Setting::getValue('captcha.secret_key');
        $type = Setting::getValue('captcha.type') ?? 'v2';
        $score = (float) (Setting::getValue('captcha.score') ?? 0.5);

        if (! $secretKey) {
            return false;
        }

        $url = $type === 'turnstile'
            ? 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            : 'https://www.google.com/recaptcha/api/siteverify';

        try {
            $request = Http::timeout(5)->asForm();

            if (app()->environment('local')) {
                $request->withoutVerifying();
            }

            $body = $request->post($url, [
                'secret' => $secretKey,
                'response' => $token,
            ])->json();

            if (! ($body['success'] ?? false)) {
                return false;
            }

            if ($type === 'v3' && ($body['score'] ?? 0) < $score) {
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            logger()->error('Captcha verification failed with exception: '.$e->getMessage());

            return false;
        }
    }
}
