<?php

namespace App\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateNotificationPreferencesRequest;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationPreferencesController extends Controller
{
    /**
     * Build default notification preferences dynamically.
     *
     * @return array<string, mixed>
     */
    protected function getDefaultPreferences(): array
    {
        $modules = [];
        foreach (NotificationService::getNotificationModulesDefinition() as $def) {
            $modules[$def['id']] = [
                'in_app' => (bool) ($def['default_in_app'] ?? true),
                'email' => (bool) ($def['default_email'] ?? false),
            ];
        }

        return [
            'enabled' => true,
            'channels' => [
                'in_app' => true,
                'email' => true,
                'sound' => true,
            ],
            'categories' => [
                'security' => true,
                'system' => true,
                'content' => true,
            ],
            'modules' => $modules,
        ];
    }

    /**
     * Show the user's notification preferences page.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $stored = $user->notification_preferences ?? [];

        $preferences = array_replace_recursive($this->getDefaultPreferences(), $stored);
        $modules = NotificationService::getNotificationModulesDefinition();

        return view('dashboard::pages.account.notifications', [
            'preferences' => $preferences,
            'modules' => $modules,
        ]);
    }

    /**
     * Update the user's notification preferences.
     */
    public function update(UpdateNotificationPreferencesRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $stored = $request->user()->notification_preferences ?? [];

        $modulesInput = $validated['modules'] ?? [];
        $modules = [];
        $modulesDefinition = NotificationService::getNotificationModulesDefinition();

        foreach ($modulesDefinition as $def) {
            $id = $def['id'];
            $modules[$id] = [
                'in_app' => isset($modulesInput[$id]['in_app'])
                    ? (bool) $modulesInput[$id]['in_app']
                    : ($stored['modules'][$id]['in_app'] ?? (bool) $def['default_in_app']),
                'email' => isset($modulesInput[$id]['email'])
                    ? (bool) $modulesInput[$id]['email']
                    : ($stored['modules'][$id]['email'] ?? (bool) $def['default_email']),
            ];
        }

        $preferences = [
            'enabled' => (bool) ($validated['enabled'] ?? true),
            'channels' => [
                'in_app' => (bool) ($validated['channels']['in_app'] ?? $stored['channels']['in_app'] ?? true),
                'email' => (bool) ($validated['channels']['email'] ?? $stored['channels']['email'] ?? true),
                'sound' => (bool) ($validated['channels']['sound'] ?? $stored['channels']['sound'] ?? true),
            ],
            'categories' => [
                'security' => (bool) ($validated['categories']['security'] ?? $stored['categories']['security'] ?? true),
                'system' => (bool) ($validated['categories']['system'] ?? $stored['categories']['system'] ?? true),
                'content' => (bool) ($validated['categories']['content'] ?? $stored['categories']['content'] ?? true),
            ],
            'modules' => $modules,
        ];

        $request->user()->update([
            'notification_preferences' => $preferences,
        ]);

        return to_route('account.notifications.edit')->with('success', __('profile.updated_success'));
    }
}
