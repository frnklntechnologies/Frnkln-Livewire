@props([
    'data' => [],
    'card' => [],
    'internalCards' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $stats = $data['stats'] ?? $data['slider_stats'] ?? ['total_sliders' => 0, 'active_sliders' => 0, 'total_slides' => 0];
    $recentSliders = $data['slider_recent'] ?? [];

    $sections = ! empty($internalCards) ? $internalCards : [
        ['id' => 'registered_sliders', 'size' => '4'],
        ['id' => 'total_slides', 'size' => '4'],
        ['id' => 'banner_status', 'size' => '4'],
    ];
@endphp

<div class="space-y-6">
    {{-- Internal cards in the user's order and width (see DashboardService::internalCardClass) --}}
    <div class="grid grid-cols-12 gap-4 items-stretch">
        @foreach($sections as $section)
            @continue(! ($section['visible'] ?? true))
            <div class="{{ \App\Services\DashboardService::internalCardClass($section['size'] ?? null) }}">
                @switch($section['id'] ?? '')
                    @case('registered_sliders')
                        <x-ui.card class="shadow-2xs h-full flex flex-col justify-between">
                            <x-ui.card-header class="flex flex-row items-center justify-between gap-4 p-5 pb-3">
                                <div>
                                    <x-ui.card-title class="text-base font-semibold">{{ __('slider::views.dashboard_cards.registered_sliders') }}</x-ui.card-title>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        {{ $stats['active_sliders'] ?? 0 }} {{ __('slider::views.dashboard_cards.active_in_theme') }}
                                    </p>
                                </div>
                                <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-cyan-500/10 text-cyan-600 dark:text-cyan-400 ring-1 ring-cyan-500/15">
                                    <x-hugeicons-image-01 class="size-4.5" />
                                </div>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-5 flex items-end justify-between gap-4">
                                <div class="flex items-baseline gap-2">
                                    <div class="text-2xl font-bold tracking-tight text-foreground">{{ $stats['total_sliders'] ?? 0 }}</div>
                                    <span class="text-xs font-semibold text-cyan-600 dark:text-cyan-400">
                                        {{ $stats['active_sliders'] ?? 0 }} ativos
                                    </span>
                                </div>
                                <x-ui.sparkline-bars :values="$stats['sliders_sparkline'] ?? []" color="cyan" />
                            </x-ui.card-content>
                        </x-ui.card>
                        @break

                    @case('total_slides')
                        <x-ui.card class="shadow-2xs h-full flex flex-col justify-between">
                            <x-ui.card-header class="flex flex-row items-center justify-between gap-4 p-5 pb-3">
                                <div>
                                    <x-ui.card-title class="text-base font-semibold">{{ __('slider::views.dashboard_cards.total_slides') }}</x-ui.card-title>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        {{ __('slider::views.dashboard_cards.image_and_cta_items') }}
                                    </p>
                                </div>
                                <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400 ring-1 ring-blue-500/15">
                                    <x-hugeicons-folder-01 class="size-4.5" />
                                </div>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-5 flex items-end justify-between gap-4">
                                <div class="flex items-baseline gap-2">
                                    <div class="text-2xl font-bold tracking-tight text-foreground">{{ $stats['total_slides'] ?? 0 }}</div>
                                    <span class="text-[11px] text-muted-foreground font-normal">
                                        banners ativos
                                    </span>
                                </div>
                                <x-ui.sparkline-bars :values="$stats['slides_sparkline'] ?? []" color="blue" />
                            </x-ui.card-content>
                        </x-ui.card>
                        @break

                    @case('banner_status')
                        <x-ui.card class="shadow-2xs h-full flex flex-col justify-between">
                            <x-ui.card-header class="flex flex-row items-center justify-between gap-4 p-5 pb-3">
                                <div>
                                    <x-ui.card-title class="text-base font-semibold">{{ __('slider::views.dashboard_cards.module_status') }}</x-ui.card-title>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        {{ __('slider::views.dashboard_cards.shortcodes_ready') }}
                                    </p>
                                </div>
                                <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/15">
                                    <x-hugeicons-tick-02 class="size-4.5" />
                                </div>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-5 flex items-end justify-between gap-4">
                                <div class="flex items-center gap-1.5 pt-0.5">
                                    <span class="size-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span class="text-base font-bold text-emerald-600 dark:text-emerald-400">{{ __('Operacional') }}</span>
                                </div>
                                <x-ui.sparkline-bars :values="[100, 100, 100, 100, 100, 100, 100, 100]" color="emerald" />
                            </x-ui.card-content>
                        </x-ui.card>
                        @break

                @endswitch
            </div>
        @endforeach
    </div>

    {{-- Recent Sliders List --}}
    @if(!empty($recentSliders))
        <x-ui.card class="shadow-2xs">
            <x-card-head
                icon="image-01"
                title="{{ __('slider::views.dashboard_cards.recent_carousels') }}"
                description="{{ __('slider::views.dashboard_cards.recent_carousels_description') }}" />
            <x-ui.card-content class="p-0 sm:p-0 overflow-hidden">
                <div class="divide-y divide-border/60">
                    @foreach($recentSliders as $slider)
                        <div class="flex items-center justify-between p-3.5 hover:bg-muted/40 transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-8 w-8 rounded-lg bg-cyan-500/10 text-cyan-600 flex items-center justify-center shrink-0">
                                    <x-hugeicons-image-01 class="h-4 w-4" />
                                </div>
                                <div class="min-w-0">
                                    <span class="font-medium text-xs text-foreground block truncate">{{ $slider['name'] }}</span>
                                    <span class="font-mono text-[10px] text-muted-foreground">[{{ $slider['key'] }}]</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-[11px] text-muted-foreground">{{ $slider['created_at'] ?? '' }}</span>
                                <x-ui.badge :variant="($slider['status'] ?? '') === 'published' ? 'success' : 'neutral'">
                                    {{ ($slider['status'] ?? '') === 'published' ? __('Ativo') : __('Rascunho') }}
                                </x-ui.badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card-content>
        </x-ui.card>
    @endif
</div>
