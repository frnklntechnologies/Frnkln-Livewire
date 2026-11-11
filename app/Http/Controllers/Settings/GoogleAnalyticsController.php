<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AnalyticsService;
use App\Services\SettingsService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class GoogleAnalyticsController extends Controller
{
    public function __construct(
        protected SettingsService $settings
    ) {}

    public function edit(): View
    {
        Gate::authorize('settings.google_analytics');

        $credentials = (string) $this->settings->get('google_analytics.service_account_credentials', '');

        return view('dashboard::pages.settings.ga-settings', [
            'settings' => [
                'enabled' => filter_var($this->settings->get('google_analytics.enabled', false), FILTER_VALIDATE_BOOLEAN),
                'ga4_property_id' => (string) $this->settings->get('google_analytics.ga4_property_id', ''),
                'service_account_credentials' => $credentials !== '' ? '••••••••' : '',
                'has_credentials' => $credentials !== '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.google_analytics');

        $validated = $request->validate([
            'enabled' => 'boolean',
            'ga4_property_id' => 'nullable|numeric|digits_between:5,12',
            'service_account_credentials' => 'nullable|string',
        ]);

        $fields = [
            'enabled' => $validated['enabled'] ?? false,
            'ga4_property_id' => $validated['ga4_property_id'] ?? '',
        ];

        foreach ($fields as $key => $value) {
            Setting::updateOrCreate(
                ['key' => "google_analytics.{$key}"],
                ['value' => $value]
            );
        }

        $credentials = $validated['service_account_credentials'] ?? null;
        if ($credentials === null || ! str_contains($credentials, '•')) {
            Setting::updateOrCreate(
                ['key' => 'google_analytics.service_account_credentials'],
                ['value' => $credentials ?? '']
            );
        }

        return back()->with('success', __('settings.flash_ga_updated'));
    }

    public function test(Request $request): JsonResponse
    {
        Gate::authorize('settings.google_analytics');

        $propertyId = (string) ($request->input('ga4_property_id') ?: $this->settings->get('google_analytics.ga4_property_id', ''));
        $credentialsJson = (string) $request->input('service_account_credentials');

        if ($credentialsJson === '' || str_contains($credentialsJson, '•')) {
            $credentialsJson = (string) $this->settings->get('google_analytics.service_account_credentials', '');
        }

        if ($propertyId === '' || $credentialsJson === '') {
            return response()->json([
                'success' => false,
                'message' => __('settings.ga_incomplete_config'),
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $service = new AnalyticsService($propertyId, $credentialsJson);

            if ($service->testConnection()) {
                return response()->json([
                    'success' => true,
                    'message' => __('settings.ga_connection_success'),
                ]);
            }

            $errorDetails = $service->getLastError() ?: __('settings.ga_fetch_error');

            return response()->json([
                'success' => false,
                'message' => __('settings.ga_connection_failed', ['error' => $errorDetails]),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (Exception $e) {
            Log::error('GA connection test failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => __('settings.ga_test_error', ['error' => $e->getMessage()]),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
