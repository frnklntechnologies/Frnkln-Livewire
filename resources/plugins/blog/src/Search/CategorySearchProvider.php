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
            ->where('name', 'like', "%{$query}%")
            ->orWhere('slug', 'like', "%{$query}%")
            ->orWhere('description', 'like', "%{$query}%")
            ->limit(5)
            ->get()
            ->map(fn ($c) => [
                'type' => 'Categoria do Blog',
                'title' => $c->name,
                'subtitle' => "Slug: /{$c->slug} • {$c->posts_count} posts vinculados",
                'url' => route('blog.categories.edit', $c->uuid ?: $c->id),
                'icon' => 'Folder01Icon',
                'badge' => "{$c->posts_count} posts",
                'badge_variant' => 'info',
                'category' => 'blog',
            ])->toArray();
    }
}
