<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingsService;
use Frnkln\Plugins\PluginManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SocialLoginSettingsController extends Controller
{
    public function __construct(
        protected SettingsService $settings,
        protected PluginManager $pluginManager
    ) {}

    public function edit(): View
    {
        Gate::authorize('settings.social_login');

        return view('dashboard::pages.settings.social-login', [
            'settings' => [
                'google' => $this->getProviderSettings('google'),
                'facebook' => $this->getProviderSettings('facebook'),
                'twitter' => $this->getProviderSettings('twitter'),
                'apple' => $this->getProviderSettings('apple'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.social_login');

        $validated = $request->validate([
            'google.client_id' => 'nullable|string',
            'google.client_secret' => 'nullable|string',
            'google.enabled' => 'boolean',
            'facebook.client_id' => 'nullable|string',
            'facebook.client_secret' => 'nullable|string',
            'facebook.enabled' => 'boolean',
            'twitter.client_id' => 'nullable|string',
            'twitter.client_secret' => 'nullable|string',
            'twitter.enabled' => 'boolean',
            'apple.client_id' => 'nullable|string',
            'apple.client_secret' => 'nullable|string',
            'apple.enabled' => 'boolean',
        ]);

        foreach ($validated as $provider => $config) {
            foreach ($config as $key => $value) {
                if ($key === 'client_secret' && $value !== null && str_contains($value, '•')) {
                    continue;
                }
                Setting::updateOrCreate(
                    ['key' => "social_login.{$provider}.{$key}"],
                    ['value' => $value]
                );
            }
        }

        Setting::clearRuntimeCache();

        return back()->with('success', __('settings.flash_social_login_updated'));
    }

    /**
     * Retrieve and mask provider settings for frontend consumption.
     *
     * @return array{client_id: ?string, client_secret: ?string, has_secret: bool, enabled: bool}
     */
    protected function getProviderSettings(string $provider): array
    {
        $secret = (string) $this->settings->get("social_login.{$provider}.client_secret", '');

        return [
            'client_id' => $this->settings->get("social_login.{$provider}.client_id"),
            'client_secret' => $this->maskSecret($secret),
            'has_secret' => $secret !== '',
            'enabled' => filter_var($this->settings->get("social_login.{$provider}.enabled", false), FILTER_VALIDATE_BOOLEAN),
        ];
    }
}
