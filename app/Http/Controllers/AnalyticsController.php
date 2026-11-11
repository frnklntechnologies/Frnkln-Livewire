<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyticsController extends Controller
{
    public function __construct(
        protected SettingsService $settingsService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('settings.google_analytics');

        $propertyId = $this->settingsService->get('google_analytics.ga4_property_id');
        $credentials = $this->settingsService->get('google_analytics.service_account_credentials');
        $enabled = filter_var($this->settingsService->get('google_analytics.enabled', false), FILTER_VALIDATE_BOOLEAN);

        $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $startDate = (string) $request->input('start_date', now()->subDays(27)->format('Y-m-d'));
        $endDate = (string) $request->input('end_date', now()->format('Y-m-d'));
        $forceRefresh = filter_var($request->input('refresh', false), FILTER_VALIDATE_BOOLEAN);

        [$data, $error] = $this->fetchDashboardData($propertyId, $credentials, $enabled, $startDate, $endDate, $forceRefresh);

        return view('dashboard::pages.analytics.index', [
            'overview' => $data['overview'] ?? null,
            'traffic_trend' => $data['traffic_trend'] ?? [],
            'top_pages' => $data['top_pages'] ?? [],
            'countries' => $data['countries'] ?? [],
            'devices' => $data['devices'] ?? [],
            'channels' => $data['channels'] ?? [],
            'referrers' => $data['referrers'] ?? [],
            'engagement' => $data['engagement'] ?? [],
            'error' => $error,
            'isConfigured' => ! empty($propertyId) && ! empty($credentials),
            'isEnabled' => $enabled,
            'date_range' => [
                'start' => $startDate,
                'end' => $endDate,
            ],
        ]);
    }

    /**
     * Fetch dashboard data from GA4 or cache.
     *
     * @return array{0: ?array<string, mixed>, 1: ?string}
     */
    protected function fetchDashboardData(?string $propertyId, ?string $credentials, bool $enabled, string $startDate, string $endDate, bool $forceRefresh): array
    {
        if (! $enabled || empty($propertyId) || empty($credentials)) {
            return [null, null];
        }

        $cacheKey = 'ga4_dashboard_'.md5($propertyId.'_'.$startDate.'_'.$endDate);

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        // Past closed ranges never change -> cache for 7 days (604800s).
        // Ranges that include today evolve -> cache for 2 hours (7200s).
        $isPastRange = Carbon::parse($endDate)->lt(Carbon::today());
        $ttl = $isPastRange ? 604800 : 7200;

        try {
            $data = Cache::remember($cacheKey, $ttl, function () use ($propertyId, $credentials, $startDate, $endDate) {
                $service = new AnalyticsService($propertyId, $credentials);

                return $service->getDashboardData($startDate, $endDate);
            });

            return [$data, null];
        } catch (Throwable $e) {
            Log::error('Analytics data fetch failed: '.$e->getMessage());

            return [null, __('analytics.messages.fetch_error')];
        }
    }
}
