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
        return Post::with('category')
            ->where('title', 'like', "%{$query}%")
            ->orWhere('summary', 'like', "%{$query}%")
            ->orWhere('content', 'like', "%{$query}%")
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function ($p) {
                $cat = $p->category?->name ?? 'Sem categoria';
                $date = $p->published_at ? date('d/m/Y', strtotime($p->published_at)) : date('d/m/Y', strtotime($p->created_at));

                return [
                    'type' => 'Post do Blog',
                    'title' => $p->title,
                    'subtitle' => "Categoria: {$cat} • {$date}",
                    'url' => route('blog.posts.edit', $p->uuid ?: $p->id),
                    'icon' => 'NewsIcon',
                    'badge' => $p->status === 'published' ? 'Publicado' : 'Rascunho',
                    'badge_variant' => $p->status === 'published' ? 'success' : 'secondary',
                    'category' => 'blog',
                ];
            })->toArray();
    }
}
