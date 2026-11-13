<?php

namespace Plugins\Blog\Widgets;

use Frnkln\Themes\Widgets\AbstractWidget;
use Plugins\Blog\Models\Category;

/**
 * Published blog categories for theme widget areas.
 */
class CategoriesWidget extends AbstractWidget
{
    public function key(): string
    {
        return 'blog_categories';
    }

    public function name(): string
    {
        return __('blog::blog.widgets.categories.name');
    }

    public function description(): ?string
    {
        return __('blog::blog.widgets.categories.description');
    }

    public function fields(): array
    {
        return [
            ...parent::fields(),
            ['name' => 'limit', 'label' => __('blog::blog.widgets.fields.limit'), 'type' => 'number', 'default' => 8, 'min' => 1, 'max' => 50],
        ];
    }

    public function data(array $settings): array
    {
        $categories = Category::query()
            ->where('status', 'published')
            ->orderBy('name')
            ->take(max(1, min(50, (int) ($settings['limit'] ?? 8))))
            ->get(['id', 'name', 'slug']);

        return ['categories' => $categories];
    }

    public function defaultView(): string
    {
        return 'blog::theme-widgets.categories';
    }

    public function icon(): string
    {
        return 'folder-01';
    }
}
