<?php

namespace Plugins\MediaManager\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\MediaManager\Models\Media;

class MediaSearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'media.view';
    }

    public function search(string $query): array
    {
        return Media::query()
            ->whereSearch(['name', 'alt_text'], $query)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (Media $media): array {
                $extension = strtoupper(pathinfo($media->name ?: (string) $media->path, PATHINFO_EXTENSION) ?: (string) $media->mime_type);
                $size = $media->size ? number_format($media->size / 1024, 1).' KB' : null;

                return [
                    'type' => __('search.types.media'),
                    'title' => $media->name,
                    'subtitle' => implode(' • ', array_filter([$extension, $size])),
                    'url' => route('media.index', ['search' => $media->name]),
                    'icon' => 'Image01Icon',
                    'badge' => $extension ?: __('search.types.media'),
                    'badge_variant' => 'secondary',
                    'category' => 'media',
                ];
            })->toArray();
    }
}
