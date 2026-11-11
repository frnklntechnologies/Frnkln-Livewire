@props([
    'stats' => [],
    'viewsByCategory' => [],
    'postsByCategory' => [],
    'topPostsTable' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $postsByCategory = $postsByCategory instanceof \Illuminate\Support\Collection ? $postsByCategory->toArray() : (array) $postsByCategory;
    $viewsByCategory = $viewsByCategory instanceof \Illuminate\Support\Collection ? $viewsByCategory->toArray() : (array) $viewsByCategory;

    $breadcrumbs = [
        ['title' => __('blog::blog.title'), 'href' => url("/{$adminDir}/blog/posts")],
        ['title' => __('blog::reports.title'), 'href' => '#'],
    ];

    $totalPosts = (int) ($stats['totalPosts'] ?? 0);
    $publishedPosts = (int) ($stats['publishedPosts'] ?? 0);
    $draftPosts = (int) ($stats['draftPosts'] ?? 0);
    $archivedPosts = (int) ($stats['archivedPosts'] ?? 0);

    $totalViews = (int) ($stats['totalViews'] ?? 0);
    $avgViewsPerPost = (int) ($stats['avgViewsPerPost'] ?? 0);
    $viewsChange = (float) ($stats['viewsChange'] ?? 0);
    $topCategory = $stats['topCategory'] ?? null;

    $maxCategoryPosts = 1;
    foreach ($postsByCategory as $cat) {
        if (($cat['value'] ?? 0) > $maxCategoryPosts) {
            $maxCategoryPosts = $cat['value'];
        }
    }

    $maxCategoryViews = 1;
    foreach ($viewsByCategory as $cat) {
        if (($cat['views'] ?? 0) > $maxCategoryViews) {
            $maxCategoryViews = $cat['views'];
        }
    }
@endphp

<x-layouts.app :breadcrumbs="$breadcrumbs">
    <div class="container py-6 px-4 mx-auto space-y-6">
        <x-heading
            variant="small"
            :title="__('blog::reports.title')"
            :description="__('blog::reports.description')" />

        {{-- 1. Metric Cards Grid --}}
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            {{-- Card 1: Total Posts --}}
            <x-ui.card class="shadow-xs h-full">
                <x-card-head icon="news-01" :title="__('blog::reports.metrics.total_posts')" />
                <x-ui.card-content class="flex-1 space-y-1">
                    <div class="text-2xl font-bold tracking-tight text-foreground">{{ number_format($totalPosts) }}</div>
                    <p class="text-xs text-muted-foreground">
                        {{ __('blog::reports.metrics.published', ['count' => $publishedPosts]) }},
                        {{ __('blog::reports.metrics.drafts', ['count' => $draftPosts]) }},
                        {{ __('blog::reports.metrics.archived', ['count' => $archivedPosts]) }}
                    </p>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Card 2: Total Views --}}
            <x-ui.card class="shadow-xs h-full">
                <x-card-head icon="view" :title="__('blog::reports.metrics.total_views')" />
                <x-ui.card-content class="flex-1 space-y-1">
                    <div class="text-2xl font-bold tracking-tight text-foreground">{{ number_format($totalViews) }}</div>
                    <p class="text-xs text-muted-foreground flex items-center gap-1">
                        @if($viewsChange > 0)
                            <x-hugeicons-analytics-01 class="h-3 w-3 text-emerald-500" />
                            <span class="text-emerald-500 font-semibold">+{{ $viewsChange }}%</span>
                        @elseif($viewsChange < 0)
                            <x-hugeicons-analytics-01 class="h-3 w-3 text-destructive rotate-180" />
                            <span class="text-destructive font-semibold">{{ $viewsChange }}%</span>
                        @else
                            <span class="text-muted-foreground font-semibold">0%</span>
                        @endif
                        <span>{{ __('blog::reports.metrics.views_change') }}</span>
                    </p>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Card 3: Avg Views per Post --}}
            <x-ui.card class="shadow-xs h-full">
                <x-card-head icon="analytics-01" :title="__('blog::reports.metrics.avg_views')" />
                <x-ui.card-content class="flex-1 space-y-1">
                    <div class="text-2xl font-bold tracking-tight text-foreground">{{ number_format($avgViewsPerPost) }}</div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Card 4: Top Category --}}
            <x-ui.card class="shadow-xs h-full">
                <x-card-head icon="tag-01" :title="__('blog::reports.metrics.top_category')" />
                <x-ui.card-content class="flex-1 space-y-1">
                    <div class="text-2xl font-bold tracking-tight text-foreground truncate">
                        {{ $topCategory['name'] ?? __('blog::reports.charts.no_data') }}
                    </div>
                    @if($topCategory)
                        <p class="text-xs text-muted-foreground">
                            {{ __('blog::reports.metrics.posts_count', ['count' => $topCategory['posts_count'] ?? 0]) }}
                        </p>
                    @endif
                </x-ui.card-content>
            </x-ui.card>
        </div>

        {{-- 2. Category Distribution Charts Grid --}}
        <div class="grid gap-6 md:grid-cols-2">
            {{-- Chart 1: Posts by Category (Bar Chart) --}}
            <x-ui.card class="shadow-xs">
                <x-card-head
                    icon="layers-01"
                    :title="__('blog::reports.charts.posts_by_category.title')"
                    :description="__('blog::reports.charts.posts_by_category.description')" />
                <x-ui.card-content class="pt-0">
                    @if(empty($postsByCategory) || count($postsByCategory) === 0)
                        <div class="h-[300px] flex items-center justify-center text-sm text-muted-foreground">
                            {{ __('blog::reports.charts.no_data') }}
                        </div>
                    @else
                        <div
                            class="w-full h-[300px]"
                            x-data="{
                                chart: null,
                                init() {
                                    this.$nextTick(() => {
                                        const categories = @js(array_column($postsByCategory, 'name'));
                                        const data = @js(array_map('intval', array_column($postsByCategory, 'value')));
                                        const isDark = document.documentElement.classList.contains('dark');

                                        const options = {
                                            series: [{
                                                name: '{{ __('blog::reports.metrics.total_posts') }}',
                                                data: data
                                            }],
                                            chart: {
                                                type: 'bar',
                                                height: 300,
                                                toolbar: { show: false },
                                                background: 'transparent'
                                            },
                                            plotOptions: {
                                                bar: {
                                                    borderRadius: 4,
                                                    columnWidth: '45%',
                                                    distributed: false
                                                }
                                            },
                                            colors: ['#3b82f6'],
                                            dataLabels: { enabled: false },
                                            grid: {
                                                borderColor: isDark ? 'hsl(var(--border) / 0.5)' : '#f1f5f9',
                                                strokeDashArray: 3
                                            },
                                            xaxis: {
                                                categories: categories,
                                                labels: {
                                                    style: {
                                                        colors: isDark ? '#94a3b8' : '#64748b',
                                                        fontSize: '12px'
                                                    }
                                                },
                                                axisBorder: { show: false },
                                                axisTicks: { show: false }
                                            },
                                            yaxis: {
                                                labels: {
                                                    style: {
                                                        colors: isDark ? '#94a3b8' : '#64748b',
                                                        fontSize: '12px'
                                                    }
                                                }
                                            },
                                            tooltip: {
                                                theme: isDark ? 'dark' : 'light'
                                            }
                                        };

                                        if (typeof window.renderApexChart === 'function') {
                                            this.chart = window.renderApexChart(this.$el, options);
                                        } else if (window.ApexCharts) {
                                            const Apex = window.ApexCharts.default || window.ApexCharts;
                                            this.chart = new Apex(this.$el, options);
                                            this.chart.render();
                                        }
                                    });
                                }
                            }"
                        ></div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>

            {{-- Chart 2: Views by Category (Area Chart Gradient) --}}
            <x-ui.card class="shadow-xs">
                <x-card-head
                    icon="view"
                    :title="__('blog::reports.charts.views_by_category.title')"
                    :description="__('blog::reports.charts.views_by_category.description')" />
                <x-ui.card-content class="pt-0">
                    @if(empty($viewsByCategory) || count($viewsByCategory) === 0)
                        <div class="h-[300px] flex items-center justify-center text-sm text-muted-foreground">
                            {{ __('blog::reports.charts.no_data') }}
                        </div>
                    @else
                        <div
                            class="w-full h-[300px]"
                            x-data="{
                                chart: null,
                                init() {
                                    this.$nextTick(() => {
                                        const categories = @js(array_column($viewsByCategory, 'name'));
                                        const data = @js(array_map('intval', array_column($viewsByCategory, 'views')));
                                        const isDark = document.documentElement.classList.contains('dark');

                                        const options = {
                                            series: [{
                                                name: '{{ __('blog::reports.metrics.total_views') }}',
                                                data: data
                                            }],
                                            chart: {
                                                type: 'area',
                                                height: 300,
                                                toolbar: { show: false },
                                                background: 'transparent'
                                            },
                                            colors: ['#2563eb'],
                                            fill: {
                                                type: 'gradient',
                                                gradient: {
                                                    shadeIntensity: 1,
                                                    opacityFrom: 0.7,
                                                    opacityTo: 0.1,
                                                    stops: [0, 95, 100]
                                                }
                                            },
                                            dataLabels: { enabled: false },
                                            stroke: {
                                                curve: 'smooth',
                                                width: 2
                                            },
                                            grid: {
                                                borderColor: isDark ? 'hsl(var(--border) / 0.5)' : '#f1f5f9',
                                                strokeDashArray: 3
                                            },
                                            xaxis: {
                                                categories: categories,
                                                labels: {
                                                    style: {
                                                        colors: isDark ? '#94a3b8' : '#64748b',
                                                        fontSize: '12px'
                                                    }
                                                },
                                                axisBorder: { show: false },
                                                axisTicks: { show: false }
                                            },
                                            yaxis: {
                                                labels: {
                                                    style: {
                                                        colors: isDark ? '#94a3b8' : '#64748b',
                                                        fontSize: '12px'
                                                    }
                                                }
                                            },
                                            tooltip: {
                                                theme: isDark ? 'dark' : 'light'
                                            }
                                        };

                                        if (typeof window.renderApexChart === 'function') {
                                            this.chart = window.renderApexChart(this.$el, options);
                                        } else if (window.ApexCharts) {
                                            const Apex = window.ApexCharts.default || window.ApexCharts;
                                            this.chart = new Apex(this.$el, options);
                                            this.chart.render();
                                        }
                                    });
                                }
                            }"
                        ></div>
                    @endif
                </x-ui.card-content>
            </x-ui.card>
        </div>

        {{-- 3. Top Posts Table --}}
        <x-ui.card class="shadow-xs">
            <x-card-head
                icon="newspaper"
                :title="__('blog::reports.top_posts.title')"
                :description="__('blog::reports.top_posts.description')" />
            <x-ui.card-content class="p-0">
                <x-smart-table
                    :table="$topPostsTable"
                    wrap-in-card="false" />
            </x-ui.card-content>
        </x-ui.card>
    </div>
</x-layouts.app>
