<?php

namespace Plugins\Slider\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SliderSettingsController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user();
        if (! $user || (! $user->hasRole('Super Admin') && ! $user->hasRole('Admin') && ! $user->can('slider.settings.view') && ! $user->can('plugins.manage'))) {
            abort(403);
        }

        $settings = Setting::group('slider');

        $get = fn (string $key, mixed $default = null) => $settings["slider.{$key}"] ?? $default;

        return view('slider::settings', [
            'settings' => [
                'autoplay' => filter_var($get('autoplay', true), FILTER_VALIDATE_BOOLEAN),
                'speed' => (int) $get('speed', 4000),
                'animation_effect' => (string) $get('animation_effect', 'slide'),
                'pause_on_hover' => filter_var($get('pause_on_hover', true), FILTER_VALIDATE_BOOLEAN),
                'show_arrows' => filter_var($get('show_arrows', true), FILTER_VALIDATE_BOOLEAN),
                'show_dots' => filter_var($get('show_dots', true), FILTER_VALIDATE_BOOLEAN),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->hasRole('Super Admin') && ! $user->hasRole('Admin') && ! $user->can('slider.settings.update') && ! $user->can('plugins.manage'))) {
            abort(403);
        }

        $validated = $request->validate([
            'autoplay' => 'required|boolean',
            'speed' => 'required|integer|min:500|max:30000',
            'animation_effect' => 'required|string|in:slide,fade,zoom',
            'pause_on_hover' => 'required|boolean',
            'show_arrows' => 'required|boolean',
            'show_dots' => 'required|boolean',
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue("slider.{$key}", is_bool($value) ? ($value ? '1' : '0') : (string) $value);
        }

        Setting::clearRuntimeCache();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => 'slider_settings_updated',
            'new_values' => [
                'plugin_id' => 'slider',
                'keys' => array_keys($validated),
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', __('slider::slider.flash_updated'));
    }
}
