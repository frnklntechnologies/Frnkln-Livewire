<?php

namespace Plugins\Blueprints\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Models\BlueprintField;
use Plugins\Blueprints\Services\BlueprintsManager;

class BlueprintSettingsController extends Controller
{
    /**
     * Display the Blueprint settings page.
     */
    public function edit(): View
    {
        $user = Auth::user();
        if (! $user || (! $user->hasRole('Super Admin') && ! $user->hasRole('Admin') && ! $user->can('blueprints.settings.view') && ! $user->can('plugins.manage') && ! $user->can('blueprints.view'))) {
            abort(403);
        }

        $settings = [
            'enable_caching' => filter_var(Setting::getValue('blueprints.enable_caching', false), FILTER_VALIDATE_BOOLEAN),
            'cache_ttl' => (int) Setting::getValue('blueprints.cache_ttl', 3600),
            'auto_clear_cache' => filter_var(Setting::getValue('blueprints.auto_clear_cache', true), FILTER_VALIDATE_BOOLEAN),
            'hide_empty_blueprints' => filter_var(Setting::getValue('blueprints.hide_empty_blueprints', true), FILTER_VALIDATE_BOOLEAN),
            'default_placement' => (string) Setting::getValue('blueprints.default_placement', 'main'),
            'show_required_indicators' => filter_var(Setting::getValue('blueprints.show_required_indicators', true), FILTER_VALIDATE_BOOLEAN),
        ];

        $stats = [
            'total_blueprints' => Blueprint::count(),
            'active_blueprints' => Blueprint::where('status', 'active')->count(),
            'draft_blueprints' => Blueprint::where('status', 'draft')->count(),
            'total_fields' => BlueprintField::count(),
            'is_cached' => Cache::has('blueprints.active_definitions'),
            'cache_driver' => config('cache.default', 'file'),
        ];

        return view('blueprints::settings', [
            'settings' => $settings,
            'stats' => $stats,
        ]);
    }

    /**
     * Update Blueprint settings.
     */
    public function update(Request $request, BlueprintsManager $manager): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->hasAnyRole(['Super Admin', 'Admin']) && ! $user->can('blueprints.settings.update') && ! $user->can('plugins.manage') && ! $user->can('blueprints.edit'))) {
            abort(403);
        }

        $validated = $request->validate([
            'enable_caching' => ['required', 'boolean'],
            'cache_ttl' => ['required', 'integer', 'min:60', 'max:604800'],
            'auto_clear_cache' => ['required', 'boolean'],
            'hide_empty_blueprints' => ['required', 'boolean'],
            'default_placement' => ['required', 'string', 'in:main,sidebar'],
            'show_required_indicators' => ['required', 'boolean'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue("blueprints.{$key}", is_bool($value) ? ($value ? '1' : '0') : (string) $value);
        }

        Setting::clearRuntimeCache();
        $manager->clearCache();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => 'blueprints_settings_updated',
            'new_values' => [
                'plugin_id' => 'blueprints',
                'keys' => array_keys($validated),
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', __('blueprints::blueprints.messages.updated') ?: 'Configurações de blueprints atualizadas com sucesso.');
    }

    /**
     * Manually clear active blueprints cache.
     */
    public function clearCache(Request $request, BlueprintsManager $manager): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->hasAnyRole(['Super Admin', 'Admin']) && ! $user->can('blueprints.settings.update') && ! $user->can('plugins.manage') && ! $user->can('blueprints.edit'))) {
            abort(403);
        }

        $manager->clearCache();

        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => 'blueprints_cache_cleared',
            'new_values' => [
                'plugin_id' => 'blueprints',
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->back()->with('success', __('blueprints::blueprints.settings.cache_cleared_success') ?: 'Cache de blueprints limpo com sucesso.');
    }
}
