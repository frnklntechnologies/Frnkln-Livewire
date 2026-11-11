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
        return Media::where('name', 'like', "%{$query}%")
            ->orWhere('file_name', 'like', "%{$query}%")
            ->orWhere('alt', 'like', "%{$query}%")
            ->limit(5)
            ->get()
            ->map(function ($m) {
                $ext = strtoupper(pathinfo($m->file_name ?? $m->name, PATHINFO_EXTENSION) ?: $m->mime_type ?? 'ARQUIVO');
                $size = $m->size ? number_format($m->size / 1024, 1).' KB' : null;
                $details = array_filter([$ext, $size]);

                return [
                    'type' => 'Mídia',
                    'title' => $m->name,
                    'subtitle' => implode(' • ', $details),
                    'url' => route('media.index').'?search='.urlencode($m->name),
                    'icon' => 'Image01Icon',
                    'badge' => $ext,
                    'badge_variant' => 'secondary',
                    'category' => 'media',
                ];
            })->toArray();
    }
}
