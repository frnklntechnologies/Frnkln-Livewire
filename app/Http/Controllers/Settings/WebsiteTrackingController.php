<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WebsiteTrackingController extends Controller
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    public function edit(): View
    {
        Gate::authorize('settings.google_analytics');

        return view('dashboard::pages.settings.website-tracking', [
            'settings' => [
                'measurement_id' => (string) $this->settings->get('website_tracking.measurement_id', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.google_analytics');

        $validated = $request->validate([
            'measurement_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]+$/'],
        ], [
            'measurement_id.regex' => __('validation.measurement_id_format', ['default' => 'The Measurement ID must start with "G-" followed by alphanumeric characters.']),
        ]);

        $this->settings->set('website_tracking.measurement_id', $validated['measurement_id'] ?? '');

        return back()->with('success', __('settings.flash_tracking_updated'));
    }
}
