@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $startDate = $date_range['start'] ?? now()->subDays(27)->format('Y-m-d');
    $endDate = $date_range['end'] ?? now()->format('Y-m-d');

    $translateLabel = function($label) {
        return match($label) {
            'Bounce Rate' => __('analytics.bounce_rate'),
            'Avg. Session Duration' => __('analytics.avg_session_duration'),
            'Engaged Sessions' => __('analytics.engaged_sessions'),
            'Engagement Rate' => __('analytics.engagement_rate'),
            'Mobile' => __('analytics.device_types.mobile'),
            'Desktop' => __('analytics.device_types.desktop'),
            'Tablet' => __('analytics.device_types.tablet'),
            default => $label,
        };
    };
@endphp

<x-layouts.app
    :title="__('analytics.title')"
    :breadcrumbs="[
        ['title' => __('analytics.title'), 'href' => '#'],
    ]"
>
    @frnklnAssets('vendor/libs/flag-icons/css/flag-icons.min.css')

    @if(!$isEnabled)
        <div class="flex flex-col items-center justify-center min-h-[75vh] space-y-4 px-4">
            <div class="flex items-center justify-center p-4">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="26 -29 310 60" class="h-10 w-auto">
                    <g fill="#757575">
                        <path d="M211.1-6.54l4.116 10.806h-7.976L211.1-6.54zm-1.544-3.602l-9.005 23.67h3.345l2.316-6.432h10.034l2.316 6.432h3.345l-9.005-23.67h-3.345zm48.624 23.67h3.087v-23.67h-3.087v23.67zM226.525-.366c1.03-1.544 3.087-2.83 5.146-2.83 4.116 0 6.175 2.83 6.175 6.947v10.034h-3.087v-9.52c0-3.345-1.8-4.63-4.116-4.63-2.573 0-4.374 2.573-4.374 4.888v9.005h-3.087V-2.938h3.087l.257 2.573zM240.42 8.64c0-3.602 3.345-5.66 7.204-5.66 2.316 0 3.86.515 4.374 1.03v-.515c0-2.573-2.058-3.86-4.116-3.86-1.8 0-3.345.772-3.86 2.316L241.2.663c.515-1.544 2.573-3.86 6.7-3.86 3.86 0 7.204 2.316 7.204 6.947v9.777h-2.83V11.2h-.257c-.772 1.286-2.573 2.83-5.403 2.83-3.345 0-6.175-2.058-6.175-5.403m11.578-2.058s-1.286-1.03-3.86-1.03c-3.087 0-4.374 1.8-4.374 3.087 0 1.8 1.8 2.573 3.345 2.573 2.316 0 4.888-2.058 4.888-4.63" />
                        <path d="M265.632 20.73l3.602-8.5-6.432-14.922h3.087l4.888 11.32 4.888-11.32h3.087L268.72 20.73h-3.087zm45.28-18.008c-.773-2.06-2.573-3.345-4.373-3.345-2.573 0-4.888 2.316-4.888 5.66s2.316 5.66 4.888 5.66c1.8 0 3.602-1.286 4.374-3.087l2.573 1.544c-1.286 2.83-3.86 4.63-6.947 4.63-4.374 0-7.976-3.86-7.976-8.747 0-5.146 3.602-8.748 7.976-8.748 3.087 0 5.66 1.8 6.947 4.63l-2.573 1.8z" fill-rule="evenodd" />
                        <path d="M321.976 14.042c4.116 0 6.175-2.316 6.175-5.146 0-6.175-9.005-3.86-9.005-7.46 0-1.286 1.03-2.058 2.83-2.058s3.602.772 4.374 2.058l1.8-1.8c-1.03-1.286-3.86-3.087-6.432-3.087-3.86 0-5.917 2.316-5.917 5.146 0 5.917 9.262 3.86 9.262 6.947 0 1.544-1.03 2.573-3.087 2.573s-3.087-1.286-4.116-2.573l-2.316 1.8c1.544 1.544 3.86 3.602 6.432 3.602zm-29.33-.515h3.087V-2.938h-3.087v16.466z" />
                        <path d="M293.933-10.914c1.286 0 2.058 1.03 2.058 2.058 0 1.286-1.03 2.058-2.058 2.058s-2.058-1.03-2.058-2.058 1.03-2.058 2.058-2.058zm-4.373 21.87l.515 2.316h-3.087c-2.83 0-4.116-2.058-4.116-5.146V.15h-3.087v-3.087h3.087v-4.888h3.087v4.888h3.602V.15h-3.602v8.5c0 2.316 1.8 2.316 3.602 2.316z" fill-rule="evenodd" />
                        <path d="M99.944-.623v3.86h9.005c-.257 2.058-1.03 3.602-2.058 4.63-1.286 1.286-3.345 2.83-6.947 2.83-5.403 0-9.777-4.374-9.777-10.034 0-5.403 4.374-10.034 9.777-10.034 3.087 0 5.146 1.286 6.7 2.573l2.573-2.573c-2.316-2.058-5.146-3.86-9.262-3.86-7.46 0-13.893 6.175-13.893 13.636S92.484 14.04 99.945 14.04c4.116 0 7.204-1.286 9.52-3.86 2.573-2.573 3.345-5.917 3.345-8.748 0-.772 0-1.8-.257-2.316h-12.6zM122.842-3.7c-4.888 0-8.748 3.602-8.748 8.748s3.86 8.747 8.748 8.747 8.748-3.86 8.748-8.747c0-5.146-3.86-8.748-8.748-8.748zm0 14.15c-2.573 0-4.888-2.316-4.888-5.403s2.316-5.403 4.888-5.403 4.888 2.058 4.888 5.403-2.316 5.403-4.888 5.403zM165.036-1.9c-1.03-1.03-2.573-2.058-4.888-2.058-4.374 0-8.233 3.86-8.233 8.748s3.86 8.747 8.233 8.747c2.058 0 3.86-1.03 4.63-2.058h.257v1.286c0 3.345-1.8 5.146-4.63 5.146-2.316 0-3.86-1.8-4.374-3.087l-3.345 1.286c1.03 2.316 3.602 5.146 7.718 5.146 4.63 0 8.5-2.573 8.5-9.262v-15.95h-3.602v2.058zm-4.374 12.35c-2.573 0-4.63-2.316-4.63-5.403s2.058-5.403 4.63-5.403 4.63 2.316 4.63 5.403-2.058 5.403-4.63 5.403zM141.88-3.7c-4.888 0-8.748 3.602-8.748 8.748s3.86 8.747 8.748 8.747 8.748-3.86 8.748-8.747c.257-5.146-3.86-8.748-8.748-8.748zm0 14.15c-2.573 0-4.888-2.316-4.888-5.403s2.316-5.403 4.888-5.403 4.888 2.058 4.888 5.403-2.316 5.403-4.888 5.403zm29.845-23.422h3.86v26.757h-3.86v-26.757zm14.408 23.412c-2.058 0-3.345-1.03-4.374-2.573l11.835-4.888-.515-1.03c-.772-2.058-3.087-5.66-7.46-5.66-4.63 0-8.233 3.602-8.233 8.748 0 4.888 3.86 8.747 8.748 8.747 4.116 0 6.432-2.573 7.46-3.86l-3.087-2.058c-1.03 1.544-2.316 2.573-4.374 2.573zm-.257-10.806c1.544 0 2.83.772 3.345 2.058l-7.976 3.345c0-3.86 2.573-5.403 4.63-5.403z" />
                    </g>
                    <g transform="matrix(.264928 0 0 .264927 28.551061 -25.049684)">
                        <path d="M130 29v132c0 14.77 10.2 23 21 23 10 0 21-7 21-23V30c0-13.54-10-22-21-22s-21 9.33-21 21z" fill="#f9ab00" />
                        <g fill="#e37400">
                            <path d="M75 96v65c0 14.77 10.2 23 21 23 10 0 21-7 21-23V97c0-13.54-10-22-21-22s-21 9.33-21 21z" />
                            <circle r="21" cy="163" cx="41" />
                        </g>
                    </g>
                </svg>
            </div>
            <p class="text-muted-foreground text-center max-w-lg text-sm">
                {{ __('analytics.messages.disabled') }}
            </p>
            <a href="/{{ $adminDir }}/settings/google-analytics" wire:navigate>
                <x-ui.button variant="outline">
                    {{ __('analytics.messages.go_to_settings_enable') }}
                </x-ui.button>
            </a>
        </div>
    @elseif(!$isConfigured)
        <div class="flex flex-col items-center justify-center min-h-[75vh] space-y-4 px-4">
            <div class="flex items-center justify-center p-4">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="26 -29 310 60" class="h-10 w-auto">
                    <g fill="#757575">
                        <path d="M211.1-6.54l4.116 10.806h-7.976L211.1-6.54zm-1.544-3.602l-9.005 23.67h3.345l2.316-6.432h10.034l2.316 6.432h3.345l-9.005-23.67h-3.345zm48.624 23.67h3.087v-23.67h-3.087v23.67zM226.525-.366c1.03-1.544 3.087-2.83 5.146-2.83 4.116 0 6.175 2.83 6.175 6.947v10.034h-3.087v-9.52c0-3.345-1.8-4.63-4.116-4.63-2.573 0-4.374 2.573-4.374 4.888v9.005h-3.087V-2.938h3.087l.257 2.573zM240.42 8.64c0-3.602 3.345-5.66 7.204-5.66 2.316 0 3.86.515 4.374 1.03v-.515c0-2.573-2.058-3.86-4.116-3.86-1.8 0-3.345.772-3.86 2.316L241.2.663c.515-1.544 2.573-3.86 6.7-3.86 3.86 0 7.204 2.316 7.204 6.947v9.777h-2.83V11.2h-.257c-.772 1.286-2.573 2.83-5.403 2.83-3.345 0-6.175-2.058-6.175-5.403m11.578-2.058s-1.286-1.03-3.86-1.03c-3.087 0-4.374 1.8-4.374 3.087 0 1.8 1.8 2.573 3.345 2.573 2.316 0 4.888-2.058 4.888-4.63" />
                        <path d="M265.632 20.73l3.602-8.5-6.432-14.922h3.087l4.888 11.32 4.888-11.32h3.087L268.72 20.73h-3.087zm45.28-18.008c-.773-2.06-2.573-3.345-4.373-3.345-2.573 0-4.888 2.316-4.888 5.66s2.316 5.66 4.888 5.66c1.8 0 3.602-1.286 4.374-3.087l2.573 1.544c-1.286 2.83-3.86 4.63-6.947 4.63-4.374 0-7.976-3.86-7.976-8.747 0-5.146 3.602-8.748 7.976-8.748 3.087 0 5.66 1.8 6.947 4.63l-2.573 1.8z" fill-rule="evenodd" />
                        <path d="M321.976 14.042c4.116 0 6.175-2.316 6.175-5.146 0-6.175-9.005-3.86-9.005-7.46 0-1.286 1.03-2.058 2.83-2.058s3.602.772 4.374 2.058l1.8-1.8c-1.03-1.286-3.86-3.087-6.432-3.087-3.86 0-5.917 2.316-5.917 5.146 0 5.917 9.262 3.86 9.262 6.947 0 1.544-1.03 2.573-3.087 2.573s-3.087-1.286-4.116-2.573l-2.316 1.8c1.544 1.544 3.86 3.602 6.432 3.602zm-29.33-.515h3.087V-2.938h-3.087v16.466z" />
                        <path d="M293.933-10.914c1.286 0 2.058 1.03 2.058 2.058 0 1.286-1.03 2.058-2.058 2.058s-2.058-1.03-2.058-2.058 1.03-2.058 2.058-2.058zm-4.373 21.87l.515 2.316h-3.087c-2.83 0-4.116-2.058-4.116-5.146V.15h-3.087v-3.087h3.087v-4.888h3.087v4.888h3.602V.15h-3.602v8.5c0 2.316 1.8 2.316 3.602 2.316z" fill-rule="evenodd" />
                        <path d="M99.944-.623v3.86h9.005c-.257 2.058-1.03 3.602-2.058 4.63-1.286 1.286-3.345 2.83-6.947 2.83-5.403 0-9.777-4.374-9.777-10.034 0-5.403 4.374-10.034 9.777-10.034 3.087 0 5.146 1.286 6.7 2.573l2.573-2.573c-2.316-2.058-5.146-3.86-9.262-3.86-7.46 0-13.893 6.175-13.893 13.636S92.484 14.04 99.945 14.04c4.116 0 7.204-1.286 9.52-3.86 2.573-2.573 3.345-5.917 3.345-8.748 0-.772 0-1.8-.257-2.316h-12.6zM122.842-3.7c-4.888 0-8.748 3.602-8.748 8.748s3.86 8.747 8.748 8.747 8.748-3.86 8.748-8.747c0-5.146-3.86-8.748-8.748-8.748zm0 14.15c-2.573 0-4.888-2.316-4.888-5.403s2.316-5.403 4.888-5.403 4.888 2.058 4.888 5.403-2.316 5.403-4.888 5.403zM165.036-1.9c-1.03-1.03-2.573-2.058-4.888-2.058-4.374 0-8.233 3.86-8.233 8.748s3.86 8.747 8.233 8.747c2.058 0 3.86-1.03 4.63-2.058h.257v1.286c0 3.345-1.8 5.146-4.63 5.146-2.316 0-3.86-1.8-4.374-3.087l-3.345 1.286c1.03 2.316 3.602 5.146 7.718 5.146 4.63 0 8.5-2.573 8.5-9.262v-15.95h-3.602v2.058zm-4.374 12.35c-2.573 0-4.63-2.316-4.63-5.403s2.058-5.403 4.63-5.403 4.63 2.316 4.63 5.403-2.058 5.403-4.63 5.403zM141.88-3.7c-4.888 0-8.748 3.602-8.748 8.748s3.86 8.747 8.748 8.747 8.748-3.86 8.748-8.747c.257-5.146-3.86-8.748-8.748-8.748zm0 14.15c-2.573 0-4.888-2.316-4.888-5.403s2.316-5.403 4.888-5.403 4.888 2.058 4.888 5.403-2.316 5.403-4.888 5.403zm29.845-23.422h3.86v26.757h-3.86v-26.757zm14.408 23.412c-2.058 0-3.345-1.03-4.374-2.573l11.835-4.888-.515-1.03c-.772-2.058-3.087-5.66-7.46-5.66-4.63 0-8.233 3.602-8.233 8.748 0 4.888 3.86 8.747 8.748 8.747 4.116 0 6.432-2.573 7.46-3.86l-3.087-2.058c-1.03 1.544-2.316 2.573-4.374 2.573zm-.257-10.806c1.544 0 2.83.772 3.345 2.058l-7.976 3.345c0-3.86 2.573-5.403 4.63-5.403z" />
                    </g>
                    <g transform="matrix(.264928 0 0 .264927 28.551061 -25.049684)">
                        <path d="M130 29v132c0 14.77 10.2 23 21 23 10 0 21-7 21-23V30c0-13.54-10-22-21-22s-21 9.33-21 21z" fill="#f9ab00" />
                        <g fill="#e37400">
                            <path d="M75 96v65c0 14.77 10.2 23 21 23 10 0 21-7 21-23V97c0-13.54-10-22-21-22s-21 9.33-21 21z" />
                            <circle r="21" cy="163" cx="41" />
                        </g>
                    </g>
                </svg>
            </div>
            <p class="text-muted-foreground text-center max-w-lg text-sm">
                {{ __('analytics.messages.not_configured') }}
            </p>
            <a href="/{{ $adminDir }}/settings/google-analytics" wire:navigate>
                <x-ui.button variant="outline">
                    {{ __('analytics.messages.go_to_settings_configure') }}
                </x-ui.button>
            </a>
        </div>
    @elseif($error)
        <div class="container py-6 px-4 mx-auto">
            <x-ui.alert variant="destructive">
                <x-hugeicons-alert-circle class="h-4 w-4" />
                <x-ui.alert-title>{{ __('analytics.messages.error') }}</x-ui.alert-title>
                <x-ui.alert-description>{{ $error }}</x-ui.alert-description>
            </x-ui.alert>
        </div>
    @else
        <div
            x-data="{
                startDate: '{{ $startDate }}',
                endDate: '{{ $endDate }}',
                isBusy: false,
                chartInstance: null,

                init() {
                    this.$nextTick(() => {
                        this.initChart();
                    });
                },

                initChart() {
                    const el = this.$refs.chartContainer;
                    if (!el) return;

                    const trendData = @js($traffic_trend ?? []);
                    if (!trendData || trendData.length === 0) return;

                    const categories = trendData.map(d => d.date);
                    const seriesData = trendData.map(d => d.sessions);

                    const isDark = document.documentElement.classList.contains('dark');

                    const options = {
                        series: [{
                            name: '{{ __('analytics.sessions') }}',
                            data: seriesData
                        }],
                        chart: {
                            type: 'area',
                            height: 280,
                            toolbar: { show: false },
                            zoom: { enabled: false },
                            background: 'transparent'
                        },
                        colors: ['#2b7fff'],
                        dataLabels: { enabled: false },
                        stroke: {
                            curve: 'smooth',
                            width: 2.5
                        },
                        fill: {
                            type: 'gradient',
                            gradient: {
                                shadeIntensity: 1,
                                opacityFrom: 0.45,
                                opacityTo: 0.05,
                                stops: [0, 95, 100]
                            }
                        },
                        grid: {
                            borderColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)',
                            strokeDashArray: 4,
                            xaxis: { lines: { show: false } },
                            yaxis: { lines: { show: true } }
                        },
                        xaxis: {
                            categories: categories,
                            labels: {
                                style: {
                                    colors: isDark ? '#9ca3af' : '#6b7280',
                                    fontSize: '11px'
                                },
                                rotate: -45,
                                rotateAlways: false
                            },
                            axisBorder: { show: false },
                            axisTicks: { show: false }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    colors: isDark ? '#9ca3af' : '#6b7280',
                                    fontSize: '11px'
                                }
                            }
                        },
                        tooltip: {
                            theme: isDark ? 'dark' : 'light',
                            y: {
                                formatter: (val) => val + ' {{ __('analytics.sessions') }}'
                            }
                        }
                    };

                    if (this.chartInstance && typeof this.chartInstance.destroy === 'function') {
                        this.chartInstance.destroy();
                    }
                    if (typeof window.renderApexChart === 'function') {
                        this.chartInstance = window.renderApexChart(el, options);
                    } else if (window.ApexCharts) {
                        const Apex = window.ApexCharts.default || window.ApexCharts;
                        this.chartInstance = new Apex(el, options);
                        this.chartInstance.render();
                    }
                },

                handleRangeChange(start, end) {
                    this.startDate = start;
                    this.endDate = end;
                    this.isBusy = true;
                    window.location.href = '?start_date=' + start + '&end_date=' + end;
                },

                refresh() {
                    this.isBusy = true;
                    window.location.href = '?refresh=1&start_date=' + this.startDate + '&end_date=' + this.endDate;
                }
            }"
            class="container py-6 px-4 mx-auto space-y-6"
        >
            {{-- Header & Date Picker --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-foreground">{{ __('analytics.title') }}</h2>
                    <p class="text-xs text-muted-foreground mt-0.5">{{ __('analytics.description') }}</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <x-date-range-picker
                        :start="$startDate"
                        :end="$endDate"
                        class="w-auto"
                        @range-changed="handleRangeChange($event.detail.start, $event.detail.end)"
                    />
                    <x-ui.button
                        variant="outline"
                        size="icon"
                        class="w-9 shrink-0 hover:bg-accent/60"
                        @click="refresh()"
                        x-bind:disabled="isBusy"
                        data-tooltip="{{ __('analytics.refresh') }}" aria-label="{{ __('analytics.refresh') }}"
                    >
                        <x-hugeicons-refresh class="h-4 w-4 text-muted-foreground" x-bind:class="isBusy ? 'animate-spin text-primary' : ''" />
                    </x-ui.button>
                </div>
            </div>

            <div class="space-y-6" x-bind:class="isBusy ? 'opacity-70 pointer-events-none' : ''">
                {{-- Stats Grid (4 Cards) --}}
                <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                    {{-- Active Users --}}
                    @php $change = $overview['activeUsers']['change'] ?? 0; @endphp
                    <x-ui.card class="shadow-xs transition-all h-full flex flex-col">
                        <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                            <h3 class="text-sm font-medium text-foreground">{{ __('analytics.active_users') }}</h3>
                            <x-hugeicons-user-group class="h-5 w-5 text-muted-foreground" />
                        </x-ui.card-header>
                        <x-ui.card-content class="flex-1 flex flex-col justify-between">
                            <div class="text-2xl font-bold tracking-tight text-foreground">{{ number_format($overview['activeUsers']['value'] ?? 0) }}</div>
                            <p class="text-xs text-muted-foreground flex items-center mt-1">
                                @if($change > 0)
                                    <span class="text-emerald-500 dark:text-emerald-400 flex items-center font-bold mr-1">+{{ $change }}%</span>
                                @elseif($change < 0)
                                    <span class="text-rose-500 dark:text-rose-400 flex items-center font-bold mr-1">{{ $change }}%</span>
                                @else
                                    <span class="text-muted-foreground flex items-center font-bold mr-1">0%</span>
                                @endif
                                <span class="opacity-70">{{ __('analytics.messages.vs_prev_period') }}</span>
                            </p>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Sessions --}}
                    @php $change = $overview['sessions']['change'] ?? 0; @endphp
                    <x-ui.card class="shadow-xs transition-all h-full flex flex-col">
                        <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                            <h3 class="text-sm font-medium text-foreground">{{ __('analytics.sessions') }}</h3>
                            <x-hugeicons-cursor-pointer-01 class="h-5 w-5 text-muted-foreground" />
                        </x-ui.card-header>
                        <x-ui.card-content class="flex-1 flex flex-col justify-between">
                            <div class="text-2xl font-bold tracking-tight text-foreground">{{ number_format($overview['sessions']['value'] ?? 0) }}</div>
                            <p class="text-xs text-muted-foreground flex items-center mt-1">
                                @if($change > 0)
                                    <span class="text-emerald-500 dark:text-emerald-400 flex items-center font-bold mr-1">+{{ $change }}%</span>
                                @elseif($change < 0)
                                    <span class="text-rose-500 dark:text-rose-400 flex items-center font-bold mr-1">{{ $change }}%</span>
                                @else
                                    <span class="text-muted-foreground flex items-center font-bold mr-1">0%</span>
                                @endif
                                <span class="opacity-70">{{ __('analytics.messages.vs_prev_period') }}</span>
                            </p>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Page Views --}}
                    @php $change = $overview['pageViews']['change'] ?? 0; @endphp
                    <x-ui.card class="shadow-xs transition-all h-full flex flex-col">
                        <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                            <h3 class="text-sm font-medium text-foreground">{{ __('analytics.page_views') }}</h3>
                            <x-hugeicons-view class="h-5 w-5 text-muted-foreground" />
                        </x-ui.card-header>
                        <x-ui.card-content class="flex-1 flex flex-col justify-between">
                            <div class="text-2xl font-bold tracking-tight text-foreground">{{ number_format($overview['pageViews']['value'] ?? 0) }}</div>
                            <p class="text-xs text-muted-foreground flex items-center mt-1">
                                @if($change > 0)
                                    <span class="text-emerald-500 dark:text-emerald-400 flex items-center font-bold mr-1">+{{ $change }}%</span>
                                @elseif($change < 0)
                                    <span class="text-rose-500 dark:text-rose-400 flex items-center font-bold mr-1">{{ $change }}%</span>
                                @else
                                    <span class="text-muted-foreground flex items-center font-bold mr-1">0%</span>
                                @endif
                                <span class="opacity-70">{{ __('analytics.messages.vs_prev_period') }}</span>
                            </p>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Conversion Rate --}}
                    @php $change = $overview['conversionRate']['change'] ?? 0; @endphp
                    <x-ui.card class="shadow-xs transition-all h-full flex flex-col">
                        <x-ui.card-header class="flex flex-row items-center justify-between space-y-0 pb-2">
                            <h3 class="text-sm font-medium text-foreground">{{ __('analytics.conversion_rate') }}</h3>
                            <x-hugeicons-shopping-cart-01 class="h-5 w-5 text-muted-foreground" />
                        </x-ui.card-header>
                        <x-ui.card-content class="flex-1 flex flex-col justify-between">
                            <div class="text-2xl font-bold tracking-tight text-foreground">{{ ($overview['conversionRate']['value'] ?? 0) }}%</div>
                            <p class="text-xs text-muted-foreground flex items-center mt-1">
                                @if($change > 0)
                                    <span class="text-emerald-500 dark:text-emerald-400 flex items-center font-bold mr-1">+{{ $change }}%</span>
                                @elseif($change < 0)
                                    <span class="text-rose-500 dark:text-rose-400 flex items-center font-bold mr-1">{{ $change }}%</span>
                                @else
                                    <span class="text-muted-foreground flex items-center font-bold mr-1">0%</span>
                                @endif
                                <span class="opacity-70">{{ __('analytics.messages.vs_prev_period') }}</span>
                            </p>
                        </x-ui.card-content>
                    </x-ui.card>
                </div>

                {{-- Traffic Overview Area Chart & Acquisition Channels --}}
                <div class="grid gap-6 grid-cols-1 lg:grid-cols-3">
                    {{-- ApexCharts Area Chart --}}
                    <x-ui.card class="col-span-1 lg:col-span-2 shadow-xs flex flex-col">
                        <x-ui.card-header class="p-5 pb-3">
                            <h3 class="text-base font-bold text-foreground">{{ __('analytics.traffic_overview') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('analytics.daily_sessions') }} ({{ $startDate }} — {{ $endDate }})</p>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-5 pt-0 flex-1 flex flex-col justify-center">
                            @if(!empty($traffic_trend) && count($traffic_trend) > 0)
                                <div x-ref="chartContainer" class="w-full min-h-[280px]"></div>
                            @else
                                <div class="py-16 text-center text-muted-foreground text-sm">
                                    {{ __('analytics.messages.no_data') }}
                                </div>
                            @endif
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Channels with Progress Bars (Emerald) --}}
                    @php
                        $maxChannel = !empty($channels) ? max(array_column($channels, 'sessions')) ?: 1 : 1;
                    @endphp
                    <x-ui.card class="col-span-1 shadow-xs flex flex-col">
                        <x-ui.card-header class="p-5 pb-3">
                            <h3 class="text-base font-bold text-foreground">{{ __('analytics.website_analytics') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('analytics.performance_by_channel') }}</p>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-5 space-y-4 flex-1 flex flex-col justify-start">
                            @forelse($channels as $channel)
                                @php
                                    $pct = min(100, round(($channel['sessions'] / $maxChannel) * 100));
                                @endphp
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-medium text-foreground truncate">{{ $channel['channel'] }}</span>
                                        <span class="text-muted-foreground ml-2 whitespace-nowrap">{{ number_format($channel['sessions']) }}</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-secondary overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full transition-all duration-300" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="flex-1 flex items-center justify-center min-h-[120px] py-4">
                                    <p class="text-sm text-muted-foreground text-center">{{ __('analytics.messages.no_data') }}</p>
                                </div>
                            @endforelse
                        </x-ui.card-content>
                    </x-ui.card>
                </div>

                {{-- Row 2: Top Pages & Countries with flags --}}
                <div class="grid gap-6 grid-cols-1 lg:grid-cols-2">
                    {{-- Top Pages (Primary Blue) --}}
                    @php
                        $maxPageViews = !empty($top_pages) ? max(array_column($top_pages, 'views')) ?: 1 : 1;
                    @endphp
                    <x-ui.card class="shadow-xs flex flex-col">
                        <x-ui.card-header class="p-5 pb-3">
                            <h3 class="text-base font-bold text-foreground">{{ __('analytics.top_pages') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('analytics.messages.top_pages_desc') }}</p>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-5 space-y-4 flex-1 flex flex-col justify-start">
                            @forelse($top_pages as $page)
                                @php
                                    $pct = min(100, round(($page['views'] / $maxPageViews) * 100));
                                @endphp
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-sm">
                                        <div class="font-medium flex items-center truncate max-w-[250px] lg:max-w-[350px]" data-tooltip="{{ $page['path'] }}">
                                            <x-hugeicons-file-01 class="mr-2 h-4 w-4 text-muted-foreground shrink-0" />
                                            <span class="truncate font-mono text-xs">{{ $page['path'] }}</span>
                                        </div>
                                        <div class="text-muted-foreground whitespace-nowrap ml-2 text-xs">
                                            {{ number_format($page['views']) }} views
                                        </div>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-secondary overflow-hidden">
                                        <div class="h-full bg-primary rounded-full transition-all duration-300" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="flex-1 flex items-center justify-center min-h-[120px] py-4">
                                    <p class="text-sm text-muted-foreground text-center">{{ __('analytics.messages.no_data') }}</p>
                                </div>
                            @endforelse
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Countries with Flags (Orange) --}}
                    @php
                        $maxCountrySessions = !empty($countries) ? max(array_column($countries, 'sessions')) ?: 1 : 1;
                    @endphp
                    <x-ui.card class="shadow-xs flex flex-col">
                        <x-ui.card-header class="p-5 pb-3">
                            <h3 class="text-base font-bold text-foreground">{{ __('analytics.countries') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('analytics.messages.countries_desc') }}</p>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-5 space-y-4 flex-1 flex flex-col justify-start">
                            @forelse($countries as $country)
                                @php
                                    $pct = min(100, round(($country['sessions'] / $maxCountrySessions) * 100));
                                    $code = strtolower($country['country_id'] ?? ($country['code'] ?? ''));
                                @endphp
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-sm">
                                        <div class="font-medium flex items-center truncate">
                                            @if($code)
                                                <span class="fi fi-{{ $code }} mr-2 rounded-xs shadow-2xs"></span>
                                            @else
                                                <x-hugeicons-globe-02 class="mr-2 h-4 w-4 text-muted-foreground shrink-0" />
                                            @endif
                                            <span class="truncate">{{ $country['country'] }}</span>
                                        </div>
                                        <div class="text-muted-foreground whitespace-nowrap ml-2 text-xs">
                                            {{ number_format($country['sessions']) }} sessões
                                        </div>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-secondary overflow-hidden">
                                        <div class="h-full bg-orange-500 rounded-full transition-all duration-300" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="flex-1 flex items-center justify-center min-h-[120px] py-4">
                                    <p class="text-sm text-muted-foreground text-center">{{ __('analytics.messages.no_data') }}</p>
                                </div>
                            @endforelse
                        </x-ui.card-content>
                    </x-ui.card>
                </div>

                {{-- Row 3: Engagement, Devices, Top Referrers --}}
                <div class="grid gap-6 grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
                    {{-- Devices (Blue) --}}
                    @php
                        $maxDeviceSessions = !empty($devices) ? max(array_column($devices, 'sessions')) ?: 1 : 1;
                    @endphp
                    <x-ui.card class="shadow-xs flex flex-col">
                        <x-ui.card-header class="p-5 pb-3">
                            <h3 class="text-base font-bold text-foreground">{{ __('analytics.devices') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('analytics.device_types.title') }}</p>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-5 space-y-4 flex-1 flex flex-col justify-start">
                            @forelse($devices as $device)
                                @php
                                    $pct = min(100, round(($device['sessions'] / $maxDeviceSessions) * 100));
                                    $devType = strtolower($device['device'] ?? '');
                                    $devIcon = match($devType) {
                                        'mobile' => 'smart-phone-01',
                                        'tablet' => 'tablet-01',
                                        default => 'laptop',
                                    };
                                @endphp
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-sm">
                                        <div class="font-medium flex items-center truncate">
                                            <x-dynamic-component :component="'hugeicons-' . \App\Services\IconService::toHugeIcon($devIcon)" class="mr-2 h-4 w-4 text-muted-foreground shrink-0" />
                                            <span>{{ $translateLabel($device['device']) }}</span>
                                        </div>
                                        <div class="text-muted-foreground whitespace-nowrap ml-2 text-xs">
                                            {{ number_format($device['sessions']) }}
                                        </div>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-secondary overflow-hidden">
                                        <div class="h-full bg-blue-500 rounded-full transition-all duration-300" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="flex-1 flex items-center justify-center min-h-[120px] py-4">
                                    <p class="text-sm text-muted-foreground text-center">{{ __('analytics.messages.no_data') }}</p>
                                </div>
                            @endforelse
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Top Referrers (Purple) --}}
                    @php
                        $maxRefSessions = !empty($referrers) ? max(array_column($referrers, 'sessions')) ?: 1 : 1;
                    @endphp
                    <x-ui.card class="shadow-xs flex flex-col">
                        <x-ui.card-header class="p-5 pb-3">
                            <h3 class="text-base font-bold text-foreground">{{ __('analytics.referrers') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('analytics.messages.referrers_desc') }}</p>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-5 space-y-4 flex-1 flex flex-col justify-start">
                            @forelse($referrers as $ref)
                                @php
                                    $pct = min(100, round(($ref['sessions'] / $maxRefSessions) * 100));
                                @endphp
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="font-medium text-foreground truncate max-w-[200px]" data-tooltip="{{ $ref['referrer'] }}">{{ $ref['referrer'] }}</span>
                                        <span class="text-muted-foreground whitespace-nowrap ml-2 text-xs">{{ number_format($ref['sessions']) }}</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-secondary overflow-hidden">
                                        <div class="h-full bg-purple-500 rounded-full transition-all duration-300" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <div class="flex-1 flex items-center justify-center min-h-[120px] py-4">
                                    <p class="text-sm text-muted-foreground text-center">{{ __('analytics.messages.no_data') }}</p>
                                </div>
                            @endforelse
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Engagement Metrics --}}
                    <x-ui.card class="shadow-xs flex flex-col">
                        <x-ui.card-header class="p-5 pb-3">
                            <h3 class="text-base font-bold text-foreground">{{ __('analytics.engagement') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('analytics.user_behavior') }}</p>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-5  space-y-3 flex-1 flex flex-col justify-around">
                            @forelse($engagement as $item)
                                <div class="flex items-center justify-between border-b border-border/50 pb-2 last:border-0 last:pb-0 text-sm">
                                    <span class="text-muted-foreground">{{ $translateLabel($item['label'] ?? '') }}</span>
                                    <span class="font-bold text-primary">{{ $item['value'] ?? '' }}</span>
                                </div>
                            @empty
                                <div class="flex-1 flex items-center justify-center min-h-[120px] py-4">
                                    <p class="text-sm text-muted-foreground text-center">{{ __('analytics.messages.no_data') }}</p>
                                </div>
                            @endforelse
                        </x-ui.card-content>
                    </x-ui.card>
                </div>
            </div>
        </div>
    @endif
</x-layouts.app>
