<?php

namespace Plugins\Slider\Dashboard;

use App\Contracts\DashboardStatsProvider;
use Plugins\Slider\Models\Slider;
use Plugins\Slider\Models\SliderItem;

class SliderDashboardStats implements DashboardStatsProvider
{
    public function stats(): array
    {
        $sliders = Slider::withCount('items')->get();
        $totalSliders = $sliders->count();
        $activeSliders = $sliders->where('status', 'published')->count();
        $totalSlides = class_exists(SliderItem::class) ? SliderItem::count() : 0;

        $slidersSparkline = $sliders->pluck('items_count')->map(fn ($c) => (int) $c)->values()->toArray();

        $slidesSparkline = class_exists(SliderItem::class)
            ? SliderItem::selectRaw('COUNT(*) as count')
                ->groupBy('slider_id')
                ->pluck('count')
                ->map(fn ($c) => (int) $c)
                ->values()
                ->toArray()
            : [];

        return [
            'slider_stats' => [
                'total_sliders' => $totalSliders,
                'active_sliders' => $activeSliders,
                'total_slides' => $totalSlides,
                'sliders_sparkline' => $slidersSparkline,
                'slides_sparkline' => $slidesSparkline,
            ],
        ];
    }

    public function charts(int $year): array
    {
        return [];
    }

    public function recent(): array
    {
        $recent = Slider::latest()
            ->take(5)
            ->get()
            ->map(fn ($slider) => [
                'id' => $slider->uuid ?: $slider->id,
                'uuid' => $slider->uuid,
                'name' => $slider->name,
                'key' => $slider->key,
                'status' => $slider->status,
                'created_at' => $slider->created_at?->diffForHumans(),
            ]);

        return ['slider_recent' => $recent];
    }

    public function availableYears(): array
    {
        return [(int) date('Y')];
    }

    public function getRequiredPermission(): ?string
    {
        return 'slider.view';
    }

    public function cards(): array
    {
        return [
            [
                'id' => 'slider-dashboard-card',
                'type' => 'custom',
                'permission' => 'slider.view',
                'data_key' => 'slider',
                'title' => 'Sliders & Banners',
                'description' => 'Gerenciamento de carrosséis e banners visuais ativos',
                'component' => 'SliderDashboardCard',
                'view' => 'slider::dashboard.cards',
                'icon' => 'GalleryThumbnailsIcon',
                'color' => 'cyan',
                'order' => 30,
                'internal_cards' => [
                    [
                        'id' => 'registered_sliders',
                        'size' => '4',
                        'title' => 'slider::slider.dashboard.registered_sliders',
                        'icon' => 'GalleryThumbnailsIcon',
                        'color' => 'cyan',
                        'order' => 10,
                        'visible' => true,
                    ],
                    [
                        'id' => 'total_slides',
                        'size' => '4',
                        'title' => 'slider::slider.dashboard.total_slides_banners',
                        'icon' => 'Image01Icon',
                        'color' => 'blue',
                        'order' => 20,
                        'visible' => true,
                    ],
                    [
                        'id' => 'banner_status',
                        'size' => '4',
                        'title' => 'slider::slider.dashboard.banner_status',
                        'icon' => 'Analytics01Icon',
                        'color' => 'amber',
                        'order' => 30,
                        'visible' => true,
                    ],
                ],
            ],
        ];
    }

    public function pluginData(): array
    {
        $recent = Slider::withCount('items')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($slider) => [
                'id' => $slider->uuid ?: $slider->id,
                'uuid' => $slider->uuid,
                'name' => $slider->name,
                'key' => $slider->key,
                'status' => $slider->status,
                'items_count' => $slider->items_count ?? 0,
                'created_at' => $slider->created_at?->diffForHumans(),
            ]);

        return [
            'slider' => [
                'stats' => $this->stats()['slider_stats'],
                'slider_stats' => $this->stats()['slider_stats'],
                'recent' => $recent,
            ],
        ];
    }
}
