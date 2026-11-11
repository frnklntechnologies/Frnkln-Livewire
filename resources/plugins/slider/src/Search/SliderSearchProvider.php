<?php

namespace Plugins\Slider\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Slider\Models\Slider;

class SliderSearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'slider.view';
    }

    public function search(string $query): array
    {
        return Slider::withCount('items')
            ->whereSearch(['name', 'key', 'description'], $query)
            ->limit(5)
            ->get()
            ->map(fn (Slider $slider): array => [
                'type' => __('search.types.slider'),
                'title' => $slider->name,
                'subtitle' => __('search.slider_key', ['key' => $slider->key]).' • '.__('search.slides_count', ['count' => $slider->items_count]),
                'url' => route('slider.edit', $slider->uuid ?: $slider->id),
                'icon' => 'GalleryThumbnailsIcon',
                'badge' => $slider->status === 'published' ? __('common.published') : __('common.draft'),
                'badge_variant' => $slider->status === 'published' ? 'success' : 'secondary',
                'category' => 'slider',
            ])->toArray();
    }
}
