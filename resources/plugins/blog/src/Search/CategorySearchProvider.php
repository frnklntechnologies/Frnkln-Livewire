<?php

namespace Plugins\Blog\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Blog\Models\Category;

class CategorySearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'blog.categories.view';
    }

    public function search(string $query): array
    {
        return Category::withCount('posts')
            ->whereSearch(['name', 'slug', 'description'], $query)
            ->limit(5)
            ->get()
            ->map(fn (Category $category): array => [
                'type' => __('search.types.blog_category'),
                'title' => $category->name,
                'subtitle' => "/{$category->slug}",
                'url' => route('blog.categories.edit', $category->uuid ?: $category->id),
                'icon' => 'Folder01Icon',
                'badge' => __('search.posts_count', ['count' => $category->posts_count]),
                'badge_variant' => 'info',
                'category' => 'blog',
            ])->toArray();
    }
}
