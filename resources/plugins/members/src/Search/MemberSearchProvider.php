<?php

namespace Plugins\Members\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Members\Models\Member;

class MemberSearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'members.view';
    }

    public function search(string $query): array
    {
        return Member::query()
            ->whereSearch(['name', 'email'], $query)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Member $member): array => [
                'type' => __('search.types.member'),
                'title' => $member->name,
                'subtitle' => $member->email,
                'url' => route('members.edit', $member->uuid ?: $member->id),
                'icon' => 'UserGroupIcon',
                'badge' => $member->is_active ? __('search.active') : __('search.inactive'),
                'badge_variant' => $member->is_active ? 'success' : 'secondary',
                'category' => 'members',
            ])->toArray();
    }
}
