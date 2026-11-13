<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingsService;
use App\Support\Registration;
use DateTimeZone;
use Frnkln\Plugins\PluginManager;
use Frnkln\Themes\View\AdminBar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GeneralController extends Controller
{
    public function __construct(
        protected SettingsService $settings,
        protected PluginManager $pluginManager
    ) {}

    public function edit(Request $request): View
    {
        Gate::authorize('settings.general');

        $rawAdminEmail = $this->settings->get('general.admin_email');
        $adminEmails = is_string($rawAdminEmail) && str_starts_with(trim($rawAdminEmail), '[')
            ? json_decode($rawAdminEmail, true)
            : ($rawAdminEmail ? (array) $rawAdminEmail : []);
        $adminEmails = is_array($adminEmails) ? array_values(array_filter($adminEmails)) : [];

        return view('dashboard::pages.settings.general', [
            'settings' => [
                'admin_title' => $this->settings->get('general.admin_title'),
                'admin_email' => $adminEmails,
                'timezone' => (string) $this->settings->get('general.timezone', config('app.timezone', 'UTC')),
                'default_locale' => (string) $this->settings->get('general.default_locale', config('app.locale', 'en')),
                'enable_locale_selector' => filter_var($this->settings->get('general.enable_locale_selector', true), FILTER_VALIDATE_BOOLEAN),
                'allow_registration' => filter_var($this->settings->get(Registration::SETTING_KEY, false), FILTER_VALIDATE_BOOLEAN),
                'show_admin_bar' => AdminBar::isEnabled(),
                'enable_visual_builder' => filter_var($this->settings->get('general.enable_visual_builder', true), FILTER_VALIDATE_BOOLEAN),
                'default_visual_builder' => filter_var($this->settings->get('general.default_visual_builder', false), FILTER_VALIDATE_BOOLEAN),
                'layout_style' => (string) $this->settings->get('general.layout_style', 'sidebar'),
                'auth_layout' => (string) $this->settings->get('general.auth_layout', 'split'),
                'login_backgrounds' => json_decode((string) $this->settings->get('general.login_backgrounds', '[]'), true) ?: [],
                'error_reporting' => filter_var($this->settings->get('general.error_reporting', false), FILTER_VALIDATE_BOOLEAN),
                'enable_idle_timeout' => filter_var($this->settings->get('general.enable_idle_timeout', false), FILTER_VALIDATE_BOOLEAN),
                'idle_timeout_minutes' => (int) $this->settings->get('general.idle_timeout_minutes', 15),
            ],
            'timezones' => DateTimeZone::listIdentifiers(),
            'locales' => [
                ['code' => 'en', 'label' => 'English'],
                ['code' => 'pt_BR', 'label' => 'Português (Brasil)'],
            ],
            'isMediaManagerEnabled' => $this->pluginManager->isEnabled('media-manager'),
            'initialTab' => (string) $request->query('tab', 'general'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.general');

        $validated = $request->validate([
            'admin_title' => 'nullable|string|max:255',
            'admin_email' => 'nullable|array|max:4',
            'admin_email.*' => 'required|email|max:255',
            'timezone' => 'required|string|timezone',
            'default_locale' => 'required|string|in:en,pt_BR',
            'enable_locale_selector' => 'required|boolean',
            'allow_registration' => 'boolean',
            'show_admin_bar' => 'boolean',
            'enable_visual_builder' => 'boolean',
            'default_visual_builder' => 'boolean',
            'layout_style' => 'required|string|in:sidebar,header',
            'auth_layout' => 'nullable|string|in:split,simple,card',
            'login_backgrounds' => 'nullable|array',
            'error_reporting' => 'boolean',
            'enable_idle_timeout' => 'boolean',
            'idle_timeout_minutes' => 'nullable|integer|min:1|max:1440',
        ]);

        $fields = [
            'admin_title' => $validated['admin_title'] ?? null,
            'admin_email' => json_encode(array_values(array_filter($validated['admin_email'] ?? []))),
            'timezone' => $validated['timezone'],
            'default_locale' => $validated['default_locale'],
            'enable_locale_selector' => $validated['enable_locale_selector'],
            'allow_registration' => $validated['allow_registration'] ?? false,
            'show_admin_bar' => (bool) ($validated['show_admin_bar'] ?? true),
            'enable_visual_builder' => $validated['enable_visual_builder'] ?? true,
            'default_visual_builder' => $validated['default_visual_builder'] ?? false,
            'layout_style' => $validated['layout_style'],
            'auth_layout' => $validated['auth_layout'] ?? 'split',
            'login_backgrounds' => json_encode($validated['login_backgrounds'] ?? []),
            'error_reporting' => $validated['error_reporting'] ?? false,
            'enable_idle_timeout' => $validated['enable_idle_timeout'] ?? false,
            'idle_timeout_minutes' => $validated['idle_timeout_minutes'] ?? 15,
        ];

        $changesWholePanel = collect(['admin_title', 'default_locale', 'layout_style'])
            ->contains(fn (string $key): bool => (string) Setting::getValue("general.{$key}") !== (string) $fields[$key]);

        foreach ($fields as $key => $value) {
            Setting::setValue("general.{$key}", $value);
        }

        Setting::clearRuntimeCache();
        config(['app.timezone' => $validated['timezone']]);
        date_default_timezone_set($validated['timezone']);
        $request->session()->put('dashboard_last_activity', time());

        $response = back()->with('success', __('settings.flash_general_updated'));

        // Title, language and layout are part of every dashboard page: a background save would leave them stale.
        return $changesWholePanel ? $response->with('reload', true) : $response;
    }
}
