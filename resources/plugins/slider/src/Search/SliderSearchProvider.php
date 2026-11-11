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
            ->where('name', 'like', "%{$query}%")
            ->orWhere('key', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->limit(5)
            ->get()
            ->map(fn ($s) => [
                'type' => 'Slider',
                'title' => $s->name,
                'subtitle' => "Chave: [slider alias=\"{$s->key}\"] • {$s->items_count} slides",
                'url' => route('slider.edit', $s->uuid ?: $s->id),
                'icon' => 'GalleryThumbnailsIcon',
                'badge' => $s->status === 'published' ? 'Publicado' : 'Rascunho',
                'badge_variant' => $s->status === 'published' ? 'success' : 'secondary',
                'category' => 'slider',
            ])->toArray();
    }
}
