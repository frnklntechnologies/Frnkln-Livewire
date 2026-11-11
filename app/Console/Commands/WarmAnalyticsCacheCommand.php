<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\AnalyticsService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class WarmAnalyticsCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'analytics:warm-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pre-fetch and cache Google Analytics dashboard data for common date presets in the background';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $enabled = filter_var(Setting::getValue('google_analytics.enabled', false), FILTER_VALIDATE_BOOLEAN);
        $propertyId = Setting::getValue('google_analytics.ga4_property_id');
        $credentials = Setting::getValue('google_analytics.service_account_credentials');

        if (! $enabled || empty($propertyId) || empty($credentials)) {
            $this->info('Google Analytics is not enabled or not configured. Skipping cache warm-up.');

            return self::SUCCESS;
        }

        $this->info("Warming Analytics Cache for Property ID: {$propertyId}...");

        $today = Carbon::today();

        $presets = [
            'Last 28 Days' => [
                'start' => $today->copy()->subDays(27)->format('Y-m-d'),
                'end' => $today->format('Y-m-d'),
                'ttl' => 7200,
            ],
            'Last 7 Days' => [
                'start' => $today->copy()->subDays(6)->format('Y-m-d'),
                'end' => $today->format('Y-m-d'),
                'ttl' => 7200,
            ],
            'This Month' => [
                'start' => $today->copy()->startOfMonth()->format('Y-m-d'),
                'end' => $today->format('Y-m-d'),
                'ttl' => 7200,
            ],
            'Yesterday' => [
                'start' => $today->copy()->subDay()->format('Y-m-d'),
                'end' => $today->copy()->subDay()->format('Y-m-d'),
                'ttl' => 604800,
            ],
            'Last Month' => [
                'start' => $today->copy()->subMonth()->startOfMonth()->format('Y-m-d'),
                'end' => $today->copy()->subMonth()->endOfMonth()->format('Y-m-d'),
                'ttl' => 604800,
            ],
        ];

        try {
            $service = new AnalyticsService($propertyId, $credentials);
        } catch (Throwable $e) {
            $this->error('Failed to initialize AnalyticsService: '.$e->getMessage());

            return self::FAILURE;
        }

        foreach ($presets as $name => $preset) {
            $start = $preset['start'];
            $end = $preset['end'];
            $ttl = $preset['ttl'];
            $cacheKey = 'ga4_dashboard_'.md5($propertyId.'_'.$start.'_'.$end);

            $this->line("Fetching [{$name}] ({$start} to {$end})...");

            try {
                $data = $service->getDashboardData($start, $end);
                if ($data) {
                    Cache::put($cacheKey, $data, $ttl);
                    $this->info("Cached [{$name}] (TTL: {$ttl}s)");
                } else {
                    $this->warn("No data returned for [{$name}]");
                }
            } catch (Throwable $e) {
                $this->error("Failed to warm [{$name}]: ".$e->getMessage());
            }
        }

        $this->info('Analytics cache warm-up completed successfully.');

        return self::SUCCESS;
    }
}
