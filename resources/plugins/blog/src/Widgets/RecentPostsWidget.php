<?php

namespace Plugins\Blog\Widgets;

use Frnkln\Themes\Widgets\AbstractWidget;
use Plugins\Blog\Models\Post;

/**
 * Latest published posts (title, date and image) for theme widget areas.
 */
class RecentPostsWidget extends AbstractWidget
{
    public function key(): string
    {
        return 'blog_recent_posts';
    }

    public function name(): string
    {
        return __('blog::blog.widgets.recent_posts.name');
    }

    public function description(): ?string
    {
        return __('blog::blog.widgets.recent_posts.description');
    }

    public function fields(): array
    {
        return [
            ...parent::fields(),
            ['name' => 'limit', 'label' => __('blog::blog.widgets.fields.limit'), 'type' => 'number', 'default' => 3, 'min' => 1, 'max' => 12],
        ];
    }

    public function data(array $settings): array
    {
        $posts = Post::query()->published()
            ->when(request()->route('slug'), fn ($query, $slug) => $query->where('slug', '!=', $slug))
            ->latest('published_at')
            ->take(max(1, min(12, (int) ($settings['limit'] ?? 3))))
            ->get(['id', 'title', 'slug', 'image', 'published_at', 'created_at']);

        return ['posts' => $posts];
    }

    public function defaultView(): string
    {
        return 'blog::theme-widgets.recent-posts';
    }

    public function icon(): string
    {
        return 'news';
    }
}
