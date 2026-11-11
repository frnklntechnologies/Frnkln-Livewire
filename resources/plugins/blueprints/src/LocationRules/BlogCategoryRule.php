<?php

namespace Plugins\Blueprints\LocationRules;

use Plugins\Blog\Models\Category;
use Plugins\Blueprints\Contracts\LocationRuleInterface;

class BlogCategoryRule implements LocationRuleInterface
{
    public function getSubject(): string
    {
        return 'blog_category';
    }

    public function getLabel(): string
    {
        return 'Category (Blog)';
    }

    public function getCategory(): string
    {
        return 'Blog';
    }

    public function getOperators(): array
    {
        return [
            '==' => 'Equal to',
            '!=' => 'Not equal to',
        ];
    }

    public function getAvailableValues(): array
    {
        if (! class_exists(Category::class)) {
            return [];
        }

        try {
            return Category::all()->map(fn ($cat) => [
                'value' => (string) $cat->id,
                'label' => $cat->name,
            ])->toArray();
        } catch (\Throwable) {
            return [];
        }
    }

    public function matches(string $operator, string $targetValue, array $context): bool
    {
        $entity = strtolower((string) ($context['entityType'] ?? ''));

        // Blog category rules only ever apply to blog posts.
        if ($entity !== '' && ! in_array($entity, ['blog_post', 'post', 'posts'], true)) {
            return false;
        }

        // When matching for entity form slots, include category-based blueprints for blog posts
        // so Alpine.js can dynamically toggle their visibility in the browser.
        if (! empty($context['for_form'])) {
            return true;
        }

        $categoryIds = $context['category_ids'] ?? [];

        if (empty($categoryIds) && isset($context['model'])) {
            if (is_object($context['model']) && method_exists($context['model'], 'categories')) {
                $categoryIds = $context['model']->categories()->pluck('blog_categories.id')->map(fn ($id) => (string) $id)->toArray();
            } elseif (is_array($context['model'])) {
                $categoryIds = $context['model']['category_ids'] ?? $context['model']['categories'] ?? [];
            }
        }

        if (empty($categoryIds)) {
            $categoryIds = old('category_ids', request('category_ids', old('categories', request('categories', []))));
        }

        $contains = in_array((string) $targetValue, array_map('strval', (array) $categoryIds), true);

        return $operator === '==' ? $contains : ! $contains;
    }
}
