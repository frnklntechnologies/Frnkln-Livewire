@props([
    'data' => [],
    'card' => [],
    'internalCards' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $stats = $data['stats'] ?? [];
    $posts = $stats['posts'] ?? $data['posts'] ?? ['total' => 0, 'published' => 0, 'draft' => 0];
    $categories = $stats['categories'] ?? $data['categories'] ?? ['total' => 0, 'published' => 0];
    $charts = $data['charts'] ?? [];
    $activity = $charts['activity'] ?? $data['activity'] ?? [];
    $distribution = $charts['distribution'] ?? $data['distribution'] ?? [];
    $recentPosts = $data['recent']['posts'] ?? [];

    $sections = ! empty($internalCards) ? $internalCards : [
        ['id' => 'posts_stats', 'size' => '6'],
        ['id' => 'categories_stats', 'size' => '6'],
        ['id' => 'activity_chart', 'size' => '8'],
        ['id' => 'category_distribution_chart', 'size' => '4'],
    ];

    $currentYear = $data['filters']['year'] ?? date('Y');
@endphp

<div class="space-y-6" x-data="{
    activityData: @js($activity),
    distributionData: @js($distribution),
    currentYear: {{ (int) $currentYear }},
    prevYear: {{ (int) $currentYear - 1 }},
    init() {
        this.$nextTick(() => {
            this.renderActivity();
            this.renderDistribution();
        });
    },

    renderActivity() {
        const el = this.$refs.blogActivityChart;
        if (!el || !this.activityData || this.activityData.length === 0) return;

        const isDark = document.documentElement.classList.contains('dark');
        const currentYear = this.currentYear;
        const prevYear = this.prevYear;

        const options = {
            chart: {
                type: 'line',
                height: 260,
                toolbar: { show: false },
                parentHeightOffset: 0,
                background: 'transparent',
                zoom: { enabled: false }
            },
            stroke: {
                curve: 'smooth',
                width: [2.5, 1.5],
                dashArray: [0, 4]
            },
            colors: isDark ? ['#3b82f6', '#1d4ed8'] : ['#2563eb', '#93c5fd'],
            markers: {
                size: 0,
                hover: { size: 4 }
            },
            dataLabels: { enabled: false },
            series: [
                {
                    name: `${currentYear}`,
                    data: this.activityData.map(i => i.posts ?? i.value ?? 0)
                },
                {
                    name: `${prevYear}`,
                    data: this.activityData.map(i => i.previous ?? 0)
                }
            ],
            xaxis: {
                categories: this.activityData.map(i => i.name ?? i.label ?? ''),
                labels: { style: { colors: isDark ? '#94a3b8' : '#64748b', fontSize: '11px' } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: {
                    style: { colors: isDark ? '#94a3b8' : '#64748b', fontSize: '11px' },
                    formatter: function(val) {
                        if (val >= 1000) {
                            return (val / 1000).toFixed(val % 1000 === 0 ? 0 : 1) + 'k';
                        }
                        return Math.round(val);
                    }
                },
                min: 0,
                forceNiceScale: true
            },
            grid: {
                borderColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)',
                strokeDashArray: 0,
                xaxis: { lines: { show: false } },
                yaxis: { lines: { show: true } }
            },
            legend: {
                show: true,
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11px',
                labels: { colors: isDark ? '#94a3b8' : '#64748b' },
                markers: {
                    width: 14,
                    height: 3,
                    radius: 2
                }
            },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                shared: true,
                intersect: false,
                y: {
                    formatter: function(val) {
                        return (val ?? 0) + ' posts';
                    }
                }
            }
        };

        if (typeof window.renderApexChart === 'function') {
            window.renderApexChart(el, options);
        } else if (window.ApexCharts) {
            const Apex = window.ApexCharts.default || window.ApexCharts;
            const chart = new Apex(el, options);
            chart.render();
        }
    },

    renderDistribution() {
        const el = this.$refs.blogDistChart;
        if (!el || !this.distributionData || this.distributionData.length === 0) return;

        const isDark = document.documentElement.classList.contains('dark');
        const monoColors = ['#1e293b', '#334155', '#475569', '#64748b', '#94a3b8'];

        const distOptions = {
            chart: {
                type: 'bar',
                height: Math.max(160, this.distributionData.length * 36),
                toolbar: { show: false },
                parentHeightOffset: 0,
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    borderRadius: 4,
                    barHeight: '55%',
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            colors: isDark ? ['#818cf8'] : ['#4f46e5'],
            series: [{
                name: 'Posts',
                data: this.distributionData.map(i => i.value ?? i.posts ?? 0)
            }],
            xaxis: {
                categories: this.distributionData.map(i => i.name ?? i.label ?? ''),
                labels: { show: false },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: {
                    style: { colors: isDark ? '#94a3b8' : '#64748b', fontSize: '12px' },
                    maxWidth: 140
                }
            },
            dataLabels: {
                enabled: true,
                offsetX: 18,
                style: {
                    fontSize: '11px',
                    fontWeight: 600,
                    colors: [isDark ? '#e2e8f0' : '#1e293b']
                }
            },
            grid: { show: false },
            tooltip: { theme: isDark ? 'dark' : 'light' }
        };

        if (typeof window.renderApexChart === 'function') {
            window.renderApexChart(el, distOptions);
        } else if (window.ApexCharts) {
            const Apex = window.ApexCharts.default || window.ApexCharts;
            const distChart = new Apex(el, distOptions);
            distChart.render();
        }
    }
}">
    {{-- Internal cards in the user's order and width (see DashboardService::internalCardClass) --}}
    <div class="grid grid-cols-12 gap-4 lg:gap-6 items-stretch">
        @foreach($sections as $section)
            @continue(! ($section['visible'] ?? true))
            <div class="{{ \App\Services\DashboardService::internalCardClass($section['size'] ?? null) }}">
                @switch($section['id'] ?? '')
                    @case('posts_stats')
                        <x-ui.card class="shadow-2xs h-full flex flex-col justify-between">
                            <x-ui.card-header class="flex flex-row items-center justify-between gap-4 p-5 pb-3">
                                <div>
                                    <x-ui.card-title class="text-base font-semibold">{{ __('dashboard.stats.total_posts') }}</x-ui.card-title>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        {{ $posts['published'] ?? 0 }} {{ __('dashboard.stats.published') }}
                                    </p>
                                </div>
                                <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-purple-500/10 text-purple-600 dark:text-purple-400 ring-1 ring-purple-500/15">
                                    <x-hugeicons-file-01 class="size-4.5" />
                                </div>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-5 flex items-end justify-between gap-4">
                                <div class="flex items-baseline gap-2">
                                    <div class="text-2xl font-bold tracking-tight text-foreground">{{ $posts['total'] ?? 0 }}</div>
                                    @if(isset($posts['growth']) && $posts['growth'] !== 0)
                                        <span class="text-xs font-semibold {{ $posts['growth'] > 0 ? 'text-emerald-500 dark:text-emerald-400' : 'text-rose-500' }}">
                                            {{ $posts['growth'] > 0 ? '+' : '' }}{{ $posts['growth'] }}%
                                        </span>
                                    @endif
                                </div>
                                <x-ui.sparkline-bars :values="$posts['sparkline'] ?? []" color="purple" />
                            </x-ui.card-content>
                        </x-ui.card>
                        @break

                    @case('categories_stats')
                        <x-ui.card class="shadow-2xs h-full flex flex-col justify-between">
                            <x-ui.card-header class="flex flex-row items-center justify-between gap-4 p-5 pb-3">
                                <div>
                                    <x-ui.card-title class="text-base font-semibold">{{ __('dashboard.stats.total_categories') }}</x-ui.card-title>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        {{ $categories['published'] ?? 0 }} {{ __('dashboard.stats.published') }}
                                    </p>
                                </div>
                                <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 ring-1 ring-blue-500/15">
                                    <x-hugeicons-folder-01 class="size-4.5" />
                                </div>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-5 flex items-end justify-between gap-4">
                                <div class="flex items-baseline gap-2">
                                    <div class="text-2xl font-bold tracking-tight text-foreground">{{ $categories['total'] ?? 0 }}</div>
                                    <span class="text-[11px] text-blue-600 dark:text-blue-400 font-medium">
                                        {{ $categories['with_posts'] ?? $categories['published'] ?? 0 }} ativas
                                    </span>
                                </div>
                                <x-ui.sparkline-bars :values="$categories['sparkline'] ?? []" color="blue" />
                            </x-ui.card-content>
                        </x-ui.card>
                        @break

                    @case('activity_chart')
                        <x-ui.card class="shadow-2xs h-full flex flex-col justify-between">
                            <x-ui.card-header class="flex flex-row items-center justify-between gap-4 p-5 pb-3">
                                <div>
                                    <x-ui.card-title class="text-base font-semibold">{{ __('dashboard.charts.activity') }}</x-ui.card-title>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        {{ __('dashboard.charts.posts_in_year', ['year' => $currentYear]) }}
                                    </p>
                                </div>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-5 flex-1 flex flex-col justify-center">
                                <template x-if="!activityData || activityData.length === 0">
                                    <div class="min-h-[260px] h-full flex items-center justify-center text-sm text-muted-foreground">
                                        {{ __('dashboard.charts.no_data') }}
                                    </div>
                                </template>
                                <div x-show="activityData && activityData.length > 0" x-ref="blogActivityChart" class="w-full min-h-[260px]"></div>
                            </x-ui.card-content>
                        </x-ui.card>
                        @break

                    @case('category_distribution_chart')
                        <x-ui.card class="shadow-2xs h-full flex flex-col justify-between">
                            <x-ui.card-header class="flex flex-row items-center justify-between gap-4 p-5 pb-3">
                                <div>
                                    <x-ui.card-title class="text-base font-semibold">{{ __('dashboard.charts.category_distribution') }}</x-ui.card-title>
                                    <p class="text-xs text-muted-foreground mt-0.5">{{ __('dashboard.charts.posts_per_category') }}</p>
                                </div>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-5 flex-1 flex flex-col justify-center">
                                <template x-if="!distributionData || distributionData.length === 0">
                                    <div class="min-h-[160px] h-full flex items-center justify-center text-sm text-muted-foreground">
                                        {{ __('dashboard.charts.no_data') }}
                                    </div>
                                </template>
                                <div x-show="distributionData && distributionData.length > 0" x-ref="blogDistChart" class="w-full min-h-[160px]"></div>
                            </x-ui.card-content>
                            <x-ui.card-footer class="flex-col items-start !gap-0.5 text-xs pb-3 px-5">
                                <div class="font-medium text-foreground">
                                    {{ __('dashboard.charts.displaying_distribution') }}
                                </div>
                                <div class="text-muted-foreground">
                                    {{ __('dashboard.charts.across_categories', ['count' => count($distribution)]) }}
                                </div>
                            </x-ui.card-footer>
                        </x-ui.card>
                        @break
                @endswitch
            </div>
        @endforeach
    </div>
</div>
