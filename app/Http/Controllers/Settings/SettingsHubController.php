<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\PluginManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SettingsHubController extends Controller
{
    /**
     * Display the settings hub index.
     */
    public function index(Request $request, PluginManager $pluginManager): View
    {
        $user = $request->user();

        $pluginSettings = $pluginManager->getSettingsItems();

        $hasPluginSettingsAccess = collect($pluginSettings)->contains(function ($item) use ($user) {
            $perm = $item['permission'] ?? null;

            return $perm
                ? $user->can($perm)
                : ($user->hasRole('Admin') || $user->hasRole('Super Admin') || $user->can('plugins.manage'));
        });

        $hasSettingsPermission = $user->hasRole('Admin')
            || $user->hasRole('Super Admin')
            || $user->getAllPermissions()->contains(fn ($p) => str_starts_with($p->name, 'settings.'))
            || $hasPluginSettingsAccess;

        abort_if(! $hasSettingsPermission, 403);

        return view('dashboard::pages.settings.index', [
            'panelSections' => PanelSection::getSections(),
            'pluginSettings' => $pluginSettings,
        ]);
    }

    /**
     * Display the appearance settings index.
     */
    public function appearance(Request $request): View
    {
        $user = $request->user();

        $hasAccess = $user->hasRole('Admin')
            || $user->hasRole('Super Admin')
            || $user->hasAnyPermission(['settings.custom_code', 'menus.view']);

        abort_if(! $hasAccess, 403);

        return view('dashboard::pages.settings.appearance.index');
    }
}
