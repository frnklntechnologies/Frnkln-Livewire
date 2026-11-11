<?php

namespace Frnkln\Plugins\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Frnkln\Plugins\Forms\PluginSettingsForm;
use Frnkln\Plugins\PluginManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PluginSettingsController extends Controller
{
    public function __construct(
        protected PluginManager $pluginManager
    ) {}

    /**
     * Show the schema-driven settings page for the specified plugin.
     */
    public function edit(Request $request, string $plugin): View|RedirectResponse
    {
        if (! $this->pluginManager->isEnabled($plugin)) {
            abort(404, "Plugin [{$plugin}] is not enabled.");
        }

        if (! PluginSettingsForm::hasSchema($plugin)) {
            abort(404, "Plugin [{$plugin}] does not have a declarative settings schema.");
        }

        $this->authorizeView($plugin);

        if ($plugin === 'contacts' && $request->routeIs('plugins.settings.edit')) {
            return redirect()->route('settings.contacts', status: 301);
        }

        $pluginData = $this->pluginManager->get($plugin);
        $form = new PluginSettingsForm($plugin);

        return view('dashboard::pages.plugins.settings', [
            'plugin' => $pluginData,
            'pluginId' => $plugin,
            'title' => $form->getSchemaTitle(),
            'description' => $form->getSchemaDescription(),
            'form' => $form->toArray(),
        ]);
    }

    /**
     * Update settings for the specified plugin.
     */
    public function update(Request $request, string $plugin)
    {
        if (! $this->pluginManager->isEnabled($plugin)) {
            abort(404, "Plugin [{$plugin}] is not enabled.");
        }

        if (! PluginSettingsForm::hasSchema($plugin)) {
            abort(404, "Plugin [{$plugin}] does not have a declarative settings schema.");
        }

        $this->authorizeUpdate($plugin);

        $form = new PluginSettingsForm($plugin);
        $savedValues = $form->saveFromRequest($request);

        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => 'plugin_settings_updated',
            'new_values' => [
                'plugin_id' => $plugin,
                'keys' => array_keys($savedValues),
            ],
            'url' => request()->fullUrl(),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return back()->with('success', __('plugins.flash_settings_updated', ['name' => $form->getSchemaTitle()]));
    }

    protected function authorizeView(string $plugin): void
    {
        $user = Auth::user();

        if (! $user) {
            abort(401);
        }

        if ($user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->can('plugins.manage') || $user->can("{$plugin}.settings.view") || $user->can("{$plugin}.settings.edit")) {
            return;
        }

        abort(403, 'Unauthorized access to plugin settings.');
    }

    protected function authorizeUpdate(string $plugin): void
    {
        $user = Auth::user();

        if (! $user) {
            abort(401);
        }

        if ($user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->can('plugins.manage') || $user->can("{$plugin}.settings.edit")) {
            return;
        }

        abort(403, 'Unauthorized access to update plugin settings.');
    }
}
