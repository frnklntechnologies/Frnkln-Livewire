<?php

namespace Plugins\Blog\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Blog\Models\Post;

class PostSearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'blog.posts.view';
    }

    public function search(string $query): array
    {
        return Post::with('categories')
            ->whereSearch(['title', 'description', 'content'], $query)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (Post $post): array {
                $category = $post->categories->first()?->name ?? __('search.no_category');
                $date = ($post->published_at ?? $post->created_at)?->format('d/m/Y');
                $isPublished = $post->status === 'published';

                return [
                    'type' => __('search.types.blog_post'),
                    'title' => $post->title,
                    'subtitle' => implode(' • ', array_filter([__('search.category', ['category' => $category]), $date])),
                    'url' => route('blog.posts.edit', $post->uuid ?: $post->id),
                    'icon' => 'NewsIcon',
                    'badge' => $isPublished ? __('common.published') : __('common.draft'),
                    'badge_variant' => $isPublished ? 'success' : 'secondary',
                    'category' => 'blog',
                ];
            })->toArray();
    }
}
