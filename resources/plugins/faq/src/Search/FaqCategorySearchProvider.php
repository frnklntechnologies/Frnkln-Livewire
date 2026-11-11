<?php

namespace Plugins\Faq\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Faq\Models\FaqCategory;

class FaqCategorySearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'faq.categories.view';
    }

    public function search(string $query): array
    {
        return FaqCategory::query()
            ->whereSearch(['name', 'slug', 'description'], $query)
            ->orderBy('order')
            ->limit(5)
            ->get()
            ->map(fn (FaqCategory $category): array => [
                'type' => __('search.types.faq_category'),
                'title' => $category->name,
                'subtitle' => "/{$category->slug}",
                'url' => route('faq.categories.edit', $category->uuid ?: $category->id),
                'icon' => 'Folder01Icon',
                'badge' => $category->status === 'published' ? __('common.published') : __('common.draft'),
                'badge_variant' => $category->status === 'published' ? 'success' : 'secondary',
                'category' => 'faq',
            ])->toArray();
    }
}
