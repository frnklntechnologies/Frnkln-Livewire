<?php

namespace Plugins\Members\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberSettingsController extends Controller
{
    /**
     * Display the member settings page.
     */
    public function index(): View
    {
        $user = Auth::user();
        if (! $user || (! $user->hasRole('Super Admin') && ! $user->hasRole('Admin') && ! $user->can('members.settings') && ! $user->can('members.settings.view') && ! $user->can('plugins.manage'))) {
            abort(403);
        }

        $settings = [
            'allow_registration' => filter_var(Setting::getValue('members.allow_registration', true), FILTER_VALIDATE_BOOLEAN),
            'require_email_verification' => filter_var(Setting::getValue('members.require_email_verification', false), FILTER_VALIDATE_BOOLEAN),
            'default_active' => filter_var(Setting::getValue('members.default_active', true), FILTER_VALIDATE_BOOLEAN),
            'enable_captcha_login' => filter_var(Setting::getValue('members.enable_captcha_login', true), FILTER_VALIDATE_BOOLEAN),
            'enable_captcha_register' => filter_var(Setting::getValue('members.enable_captcha_register', true), FILTER_VALIDATE_BOOLEAN),
            'enable_captcha_forgot_password' => filter_var(Setting::getValue('members.enable_captcha_forgot_password', true), FILTER_VALIDATE_BOOLEAN),
        ];

        return view('members::admin.settings', [
            'settings' => $settings,
        ]);
    }

    /**
     * Update member settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->hasRole('Super Admin') && ! $user->hasRole('Admin') && ! $user->can('members.settings') && ! $user->can('plugins.manage'))) {
            abort(403);
        }

        $validated = $request->validate([
            'allow_registration' => ['required', 'boolean'],
            'require_email_verification' => ['required', 'boolean'],
            'default_active' => ['required', 'boolean'],
            'enable_captcha_login' => ['required', 'boolean'],
            'enable_captcha_register' => ['required', 'boolean'],
            'enable_captcha_forgot_password' => ['required', 'boolean'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue("members.{$key}", $value);
        }

        Setting::clearRuntimeCache();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => 'members_settings_updated',
            'new_values' => [
                'plugin_id' => 'members',
                'keys' => array_keys($validated),
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', __('members::members.flash.settings_saved') ?: 'Configurações de membros salvas com sucesso.');
    }
}
