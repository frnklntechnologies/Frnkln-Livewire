<?php

namespace Plugins\Faq\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Faq\Models\FaqItem;

class FaqItemSearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'faq.items.view';
    }

    public function search(string $query): array
    {
        return FaqItem::with('category')
            ->whereSearch(['question', 'answer'], $query)
            ->orderBy('order')
            ->limit(5)
            ->get()
            ->map(fn (FaqItem $item): array => [
                'type' => __('search.types.faq_item'),
                'title' => $item->question,
                'subtitle' => __('search.category', ['category' => $item->category?->name ?? __('search.no_category')]),
                'url' => route('faq.items.edit', $item->uuid ?: $item->id),
                'icon' => 'HelpCircleIcon',
                'badge' => $item->status === 'published' ? __('common.published') : __('common.draft'),
                'badge_variant' => $item->status === 'published' ? 'success' : 'secondary',
                'category' => 'faq',
            ])->toArray();
    }
}
