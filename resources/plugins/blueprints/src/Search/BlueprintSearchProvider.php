<?php

namespace Plugins\Blueprints\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Blueprints\Models\Blueprint;

class BlueprintSearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'blueprints.view';
    }

    public function search(string $query): array
    {
        return Blueprint::query()
            ->whereSearch(['title', 'slug', 'description'], $query)
            ->orderBy('order')
            ->limit(5)
            ->get()
            ->map(fn (Blueprint $blueprint): array => [
                'type' => __('search.types.blueprint'),
                'title' => $blueprint->title,
                'subtitle' => $blueprint->slug,
                'url' => route('blueprints.edit', $blueprint->uuid ?: $blueprint->id),
                'icon' => 'CustomFieldIcon',
                'badge' => __('search.types.blueprint'),
                'badge_variant' => 'info',
                'category' => 'blueprints',
            ])->toArray();
    }
}
