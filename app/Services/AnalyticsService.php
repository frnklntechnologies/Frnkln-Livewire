<?php

namespace App\Services;

use Carbon\Carbon;
use Google\Analytics\Data\V1beta\BatchRunReportsRequest;
use Google\Analytics\Data\V1beta\Client\BetaAnalyticsDataClient;
use Google\Analytics\Data\V1beta\DateRange;
use Google\Analytics\Data\V1beta\Dimension;
use Google\Analytics\Data\V1beta\Metric;
use Google\Analytics\Data\V1beta\OrderBy;
use Google\Analytics\Data\V1beta\RunReportRequest;
use Google\Analytics\Data\V1beta\RunReportResponse;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyticsService
{
    protected ?BetaAnalyticsDataClient $client = null;

    protected string $propertyId;

    protected ?string $lastError = null;

    public function __construct(string $propertyId, string $credentialsJson)
    {
        $this->propertyId = trim($propertyId);

        if ($this->propertyId && $credentialsJson) {
            try {
                $credentials = json_decode($credentialsJson, true);

                if (! is_array($credentials)) {
                    $this->lastError = 'JSON de credenciais inválido.';
                    $this->client = null;

                    return;
                }

                // Normalize private_key newlines if escaped as literal \n
                if (isset($credentials['private_key']) && is_string($credentials['private_key'])) {
                    $credentials['private_key'] = str_replace('\\n', "\n", $credentials['private_key']);
                }

                $this->client = new BetaAnalyticsDataClient([
                    'credentials' => $credentials,
                    'transport' => 'rest',
                    'transportConfig' => [
                        'rest' => [
                            'httpHandler' => function ($request, $options = []) {
                                $client = new Client(['verify' => ! app()->isLocal()]);

                                return $client->sendAsync($request, $options);
                            },
                        ],
                    ],
                ]);
            } catch (\Exception $e) {
                $this->lastError = $e->getMessage();
                Log::error('AnalyticsService init error: '.$e->getMessage());
                $this->client = null;
            }
        } else {
            if (! $this->propertyId) {
                $this->lastError = 'ID da Propriedade GA4 não informado.';
            } elseif (! $credentialsJson) {
                $this->lastError = 'Credenciais JSON não informadas.';
            }
        }
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function getDashboardData($startDate = null, $endDate = null): ?array
    {
        if (! $this->client) {
            return null;
        }

        // Default to last 28 days if not provided
        $end = $endDate ? Carbon::parse($endDate) : Carbon::today();
        $start = $startDate ? Carbon::parse($startDate) : Carbon::today()->subDays(27);

        // Calculate comparison period (previous period of same duration)
        $diffInDays = $start->diffInDays($end) + 1;
        $prevEnd = $start->copy()->subDay();
        $prevStart = $prevEnd->copy()->subDays($diffInDays - 1);

        $dateRanges = [
            'current' => ['start' => $start->format('Y-m-d'), 'end' => $end->format('Y-m-d')],
            'previous' => ['start' => $prevStart->format('Y-m-d'), 'end' => $prevEnd->format('Y-m-d')],
        ];

        // Try high-performance batch requests (2 HTTP requests instead of 8)
        try {
            return $this->fetchDataInBatches($dateRanges);
        } catch (Throwable $e) {
            Log::warning('Analytics batchRunReports failed, falling back to individual calls: '.$e->getMessage());

            return [
                'overview' => $this->getOverviewStats($dateRanges),
                'traffic_trend' => $this->getTrafficTrend($dateRanges),
                'top_pages' => $this->getTopPages($dateRanges),
                'countries' => $this->getSessionsByCountry($dateRanges),
                'devices' => $this->getSessionsByDevice($dateRanges),
                'channels' => $this->getSessionsByChannel($dateRanges),
                'referrers' => $this->getTopReferrers($dateRanges),
                'engagement' => $this->getEngagementMetrics($dateRanges),
            ];
        }
    }

    /**
     * Executes queries via Google Analytics batchRunReports in 2 parallel requests
     * reducing HTTP roundtrips from 8 to 2.
     */
    protected function fetchDataInBatches(array $dateRanges): array
    {
        $property = 'properties/'.$this->propertyId;

        // 1. Overview Request
        $reqOverview = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [
                new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']]),
                new DateRange(['start_date' => $dateRanges['previous']['start'], 'end_date' => $dateRanges['previous']['end']]),
            ],
            'metrics' => [
                new Metric(['name' => 'activeUsers']),
                new Metric(['name' => 'sessions']),
                new Metric(['name' => 'screenPageViews']),
                new Metric(['name' => 'sessionConversionRate']),
            ],
        ]);

        // 2. Traffic Trend Request
        $reqTrafficTrend = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'date'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'order_bys' => [new OrderBy(['dimension' => new OrderBy\DimensionOrderBy(['dimension_name' => 'date'])])],
        ]);

        // 3. Top Pages Request
        $reqTopPages = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'pagePath'])],
            'metrics' => [new Metric(['name' => 'screenPageViews'])],
            'limit' => 5,
            'order_bys' => [new OrderBy(['metric' => new OrderBy\MetricOrderBy(['metric_name' => 'screenPageViews']), 'desc' => true])],
        ]);

        // 4. Countries Request
        $reqCountries = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'country'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'limit' => 5,
            'order_bys' => [new OrderBy(['metric' => new OrderBy\MetricOrderBy(['metric_name' => 'sessions']), 'desc' => true])],
        ]);

        // 5. Devices Request
        $reqDevices = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'deviceCategory'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
        ]);

        // Execute Batch 1 (up to 5 requests per batch)
        $batch1 = $this->client->batchRunReports(new BatchRunReportsRequest([
            'property' => $property,
            'requests' => [$reqOverview, $reqTrafficTrend, $reqTopPages, $reqCountries, $reqDevices],
        ]));
        $reports1 = $batch1->getReports();

        // 6. Channels Request
        $reqChannels = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'sessionDefaultChannelGroup'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'limit' => 5,
            'order_bys' => [new OrderBy(['metric' => new OrderBy\MetricOrderBy(['metric_name' => 'sessions']), 'desc' => true])],
        ]);

        // 7. Referrers Request
        $reqReferrers = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'pageReferrer'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'limit' => 5,
            'order_bys' => [new OrderBy(['metric' => new OrderBy\MetricOrderBy(['metric_name' => 'sessions']), 'desc' => true])],
        ]);

        // 8. Engagement Request
        $reqEngagement = new RunReportRequest([
            'property' => $property,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'metrics' => [
                new Metric(['name' => 'bounceRate']),
                new Metric(['name' => 'averageSessionDuration']),
                new Metric(['name' => 'engagedSessions']),
                new Metric(['name' => 'engagementRate']),
            ],
        ]);

        // Execute Batch 2 (3 requests)
        $batch2 = $this->client->batchRunReports(new BatchRunReportsRequest([
            'property' => $property,
            'requests' => [$reqChannels, $reqReferrers, $reqEngagement],
        ]));
        $reports2 = $batch2->getReports();

        return [
            'overview' => $this->parseOverviewReport($reports1[0]),
            'traffic_trend' => $this->parseTrafficTrendReport($reports1[1]),
            'top_pages' => $this->parseTopPagesReport($reports1[2]),
            'countries' => $this->parseCountriesReport($reports1[3]),
            'devices' => $this->parseDevicesReport($reports1[4]),
            'channels' => $this->parseChannelsReport($reports2[0]),
            'referrers' => $this->parseReferrersReport($reports2[1]),
            'engagement' => $this->parseEngagementReport($reports2[2]),
        ];
    }

    protected function getOverviewStats(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [
                new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']]),
                new DateRange(['start_date' => $dateRanges['previous']['start'], 'end_date' => $dateRanges['previous']['end']]),
            ],
            'metrics' => [
                new Metric(['name' => 'activeUsers']),
                new Metric(['name' => 'sessions']),
                new Metric(['name' => 'screenPageViews']),
                new Metric(['name' => 'sessionConversionRate']),
            ],
        ]));

        return $this->parseOverviewReport($response);
    }

    protected function parseOverviewReport(RunReportResponse $response): array
    {
        $rows = $response->getRows();

        if (count($rows) === 0) {
            return [
                'activeUsers' => ['value' => 0, 'change' => 0],
                'sessions' => ['value' => 0, 'change' => 0],
                'pageViews' => ['value' => 0, 'change' => 0],
                'conversionRate' => ['value' => 0, 'change' => 0],
            ];
        }

        $currentData = [];
        $previousData = [];

        foreach ($rows as $row) {
            $dimValues = $row->getDimensionValues();
            $range = count($dimValues) > 0 ? $dimValues[0]->getValue() : 'date_range_0';
            $metrics = $row->getMetricValues();

            $data = [
                'activeUsers' => $metrics[0]->getValue(),
                'sessions' => $metrics[1]->getValue(),
                'pageViews' => $metrics[2]->getValue(),
                'conversionRate' => $metrics[3]->getValue(),
            ];

            if ($range === 'date_range_0') {
                $currentData = $data;
            } else {
                $previousData = $data;
            }
        }

        if (empty($previousData) && ! empty($currentData)) {
            $previousData = array_fill_keys(array_keys($currentData), 0);
        }

        return $this->calculateChanges($currentData, $previousData);
    }

    protected function calculateChanges(array $current, array $previous): array
    {
        $stats = [];
        $keys = ['activeUsers', 'sessions', 'pageViews', 'conversionRate'];

        foreach ($keys as $key) {
            $value = $current[$key] ?? 0;
            $prev = $previous[$key] ?? 0;
            $diff = $value - $prev;
            $percentage = $prev > 0 ? ($diff / $prev) * 100 : 0;

            $stats[$key] = [
                'value' => $key === 'conversionRate' ? round((float) $value, 2) : (int) $value,
                'change' => round($percentage, 1),
            ];
        }

        return $stats;
    }

    protected function getTrafficTrend(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'date'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'order_bys' => [new OrderBy(['dimension' => new OrderBy\DimensionOrderBy(['dimension_name' => 'date'])])],
        ]));

        return $this->parseTrafficTrendReport($response);
    }

    protected function parseTrafficTrendReport(RunReportResponse $response): array
    {
        $data = [];
        foreach ($response->getRows() as $row) {
            $date = \DateTime::createFromFormat('Ymd', $row->getDimensionValues()[0]->getValue());
            $data[] = [
                'date' => $date ? $date->format('M j') : $row->getDimensionValues()[0]->getValue(),
                'sessions' => (int) $row->getMetricValues()[0]->getValue(),
            ];
        }

        return $data;
    }

    protected function getTopPages(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'pagePath'])],
            'metrics' => [new Metric(['name' => 'screenPageViews'])],
            'limit' => 5,
            'order_bys' => [new OrderBy([
                'metric' => new OrderBy\MetricOrderBy(['metric_name' => 'screenPageViews']),
                'desc' => true,
            ])],
        ]));

        return $this->parseTopPagesReport($response);
    }

    protected function parseTopPagesReport(RunReportResponse $response): array
    {
        $data = [];
        foreach ($response->getRows() as $row) {
            $data[] = [
                'path' => $row->getDimensionValues()[0]->getValue(),
                'views' => (int) $row->getMetricValues()[0]->getValue(),
            ];
        }

        return $data;
    }

    protected function getSessionsByCountry(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'country'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'limit' => 5,
            'order_bys' => [new OrderBy([
                'metric' => new OrderBy\MetricOrderBy(['metric_name' => 'sessions']),
                'desc' => true,
            ])],
        ]));

        return $this->parseCountriesReport($response);
    }

    protected function parseCountriesReport(RunReportResponse $response): array
    {
        $data = [];
        foreach ($response->getRows() as $row) {
            $data[] = [
                'country' => $row->getDimensionValues()[0]->getValue(),
                'sessions' => (int) $row->getMetricValues()[0]->getValue(),
            ];
        }

        return $data;
    }

    protected function getSessionsByDevice(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'deviceCategory'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
        ]));

        return $this->parseDevicesReport($response);
    }

    protected function parseDevicesReport(RunReportResponse $response): array
    {
        $data = [];
        foreach ($response->getRows() as $row) {
            $data[] = [
                'device' => ucfirst($row->getDimensionValues()[0]->getValue()),
                'sessions' => (int) $row->getMetricValues()[0]->getValue(),
            ];
        }

        return $data;
    }

    protected function getTopReferrers(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'pageReferrer'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'limit' => 5,
            'order_bys' => [new OrderBy([
                'metric' => new OrderBy\MetricOrderBy(['metric_name' => 'sessions']),
                'desc' => true,
            ])],
        ]));

        return $this->parseReferrersReport($response);
    }

    protected function parseReferrersReport(RunReportResponse $response): array
    {
        $data = [];
        foreach ($response->getRows() as $row) {
            $referrer = $row->getDimensionValues()[0]->getValue();
            if (empty($referrer) || $referrer === '(direct)') {
                continue;
            }

            $data[] = [
                'referrer' => $referrer,
                'sessions' => (int) $row->getMetricValues()[0]->getValue(),
            ];
        }

        return $data;
    }

    protected function getEngagementMetrics(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'metrics' => [
                new Metric(['name' => 'bounceRate']),
                new Metric(['name' => 'averageSessionDuration']),
                new Metric(['name' => 'engagedSessions']),
                new Metric(['name' => 'engagementRate']),
            ],
        ]));

        return $this->parseEngagementReport($response);
    }

    protected function parseEngagementReport(RunReportResponse $response): array
    {
        $rows = $response->getRows();
        if (count($rows) === 0) {
            return [];
        }

        $metrics = $rows[0]->getMetricValues();
        $duration = (float) $metrics[1]->getValue();
        $minutes = floor($duration / 60);
        $seconds = round($duration % 60);
        $durationStr = $minutes > 0 ? "{$minutes}m {$seconds}s" : "{$seconds}s";

        return [
            ['label' => 'Bounce Rate', 'value' => round((float) $metrics[0]->getValue() * 100, 1).'%'],
            ['label' => 'Avg. Session Duration', 'value' => $durationStr],
            ['label' => 'Engaged Sessions', 'value' => (int) $metrics[2]->getValue()],
            ['label' => 'Engagement Rate', 'value' => round((float) $metrics[3]->getValue() * 100, 1).'%'],
        ];
    }

    protected function getSessionsByChannel(array $dateRanges): array
    {
        $response = $this->client->runReport(new RunReportRequest([
            'property' => 'properties/'.$this->propertyId,
            'date_ranges' => [new DateRange(['start_date' => $dateRanges['current']['start'], 'end_date' => $dateRanges['current']['end']])],
            'dimensions' => [new Dimension(['name' => 'sessionDefaultChannelGroup'])],
            'metrics' => [new Metric(['name' => 'sessions'])],
            'limit' => 5,
            'order_bys' => [new OrderBy([
                'metric' => new OrderBy\MetricOrderBy(['metric_name' => 'sessions']),
                'desc' => true,
            ])],
        ]));

        return $this->parseChannelsReport($response);
    }

    protected function parseChannelsReport(RunReportResponse $response): array
    {
        $data = [];
        foreach ($response->getRows() as $row) {
            $data[] = [
                'channel' => $row->getDimensionValues()[0]->getValue(),
                'sessions' => (int) $row->getMetricValues()[0]->getValue(),
            ];
        }

        return $data;
    }

    public function testConnection(): bool
    {
        if (! $this->client) {
            return false;
        }

        try {
            $this->client->runReport(new RunReportRequest([
                'property' => 'properties/'.$this->propertyId,
                'date_ranges' => [new DateRange(['start_date' => 'today', 'end_date' => 'today'])],
                'metrics' => [new Metric(['name' => 'activeUsers'])],
                'limit' => 1,
            ]));

            return true;
        } catch (\Exception $e) {
            $this->lastError = $e->getMessage();
            Log::error('GA testConnection failed: '.$e->getMessage());

            return false;
        }
    }
}
