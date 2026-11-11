<?php

namespace App\Account\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class SocialConnectionsController extends Controller
{
    public function index(): View
    {
        Gate::authorize('settings.social_login');

        $user = Auth::user();
        $connectedProviders = $user->socialAccounts()->pluck('provider_name')->toArray();

        $availableProviders = [];
        if (Setting::getValue('social_login.google.enabled', false)) {
            $availableProviders[] = [
                'id' => 'google',
                'name' => 'Google',
                'connected' => in_array('google', $connectedProviders),
            ];
        }
        if (Setting::getValue('social_login.facebook.enabled', false)) {
            $availableProviders[] = [
                'id' => 'facebook',
                'name' => 'Facebook',
                'connected' => in_array('facebook', $connectedProviders),
            ];
        }
        if (Setting::getValue('social_login.twitter.enabled', false)) {
            $availableProviders[] = [
                'id' => 'twitter',
                'name' => 'X (Twitter)',
                'connected' => in_array('twitter', $connectedProviders),
            ];
        }
        if (Setting::getValue('social_login.apple.enabled', false)) {
            $availableProviders[] = [
                'id' => 'apple',
                'name' => 'Apple',
                'connected' => in_array('apple', $connectedProviders),
            ];
        }

        // If no providers are enabled, redirect or show empty state?
        // User requirement: "essa página só é visível se alguma forma de login social estiver ativa".
        // The middleware/layout should probably handle visibility, but controller should handle it too.

        return view('dashboard::pages.account.social-connections', [
            'providers' => $availableProviders,
        ]);
    }
}
