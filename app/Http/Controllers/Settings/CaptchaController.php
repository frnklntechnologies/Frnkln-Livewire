<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CaptchaController extends Controller
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    public function edit(): View
    {
        Gate::authorize('settings.captcha');

        $secretKey = (string) $this->settings->get('captcha.secret_key', '');

        return view('dashboard::pages.settings.captcha', [
            'settings' => [
                'enabled' => filter_var($this->settings->get('captcha.enabled', false), FILTER_VALIDATE_BOOLEAN),
                'type' => (string) $this->settings->get('captcha.type', 'v2'),
                'site_key' => (string) $this->settings->get('captcha.site_key', ''),
                'secret_key' => $this->maskSecret($secretKey),
                'has_secret_key' => $secretKey !== '',
                'score' => (string) $this->settings->get('captcha.score', '0.5'),
                'hide_badge' => filter_var($this->settings->get('captcha.hide_badge', false), FILTER_VALIDATE_BOOLEAN),
                'show_disclaimer' => filter_var($this->settings->get('captcha.show_disclaimer', false), FILTER_VALIDATE_BOOLEAN),
                'enable_login' => filter_var($this->settings->get('captcha.enable_login', false), FILTER_VALIDATE_BOOLEAN),
                'enable_forgot_password' => filter_var($this->settings->get('captcha.enable_forgot_password', false), FILTER_VALIDATE_BOOLEAN),
                'enable_register' => filter_var($this->settings->get('captcha.enable_register', false), FILTER_VALIDATE_BOOLEAN),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.captcha');

        $validated = $request->validate([
            'enabled' => 'boolean',
            'type' => 'required|in:v2,v3,turnstile',
            'site_key' => 'nullable|string',
            'secret_key' => 'nullable|string',
            'score' => 'nullable|numeric|min:0|max:1',
            'hide_badge' => 'boolean',
            'show_disclaimer' => 'boolean',
            'enable_login' => 'boolean',
            'enable_forgot_password' => 'boolean',
            'enable_register' => 'boolean',
        ]);

        $fields = [
            'enabled' => $validated['enabled'] ?? false,
            'type' => $validated['type'] ?? 'v2',
            'site_key' => $validated['site_key'] ?? '',
            'score' => $validated['score'] ?? '0.5',
            'hide_badge' => $validated['hide_badge'] ?? false,
            'show_disclaimer' => $validated['show_disclaimer'] ?? false,
            'enable_login' => $validated['enable_login'] ?? false,
            'enable_forgot_password' => $validated['enable_forgot_password'] ?? false,
            'enable_register' => $validated['enable_register'] ?? false,
        ];

        foreach ($fields as $key => $value) {
            Setting::updateOrCreate(
                ['key' => "captcha.{$key}"],
                ['value' => $value]
            );
        }

        $secretKey = $validated['secret_key'] ?? null;
        if ($secretKey === null || ! str_contains($secretKey, '•')) {
            Setting::updateOrCreate(
                ['key' => 'captcha.secret_key'],
                ['value' => $secretKey ?? '']
            );
        }

        return back()->with('success', __('settings.flash_captcha_updated'));
    }
}
