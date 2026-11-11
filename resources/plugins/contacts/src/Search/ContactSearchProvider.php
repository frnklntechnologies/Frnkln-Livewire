<?php

namespace Plugins\Contacts\Search;

use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Plugins\Contacts\Models\Contact;

class ContactSearchProvider implements SearchProviderInterface
{
    public function getPermission(): ?string
    {
        return 'contacts.view';
    }

    public function search(string $query): array
    {
        return Contact::query()
            ->whereSearch(['name', 'email', 'subject'], $query)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Contact $contact): array => [
                'type' => __('search.types.contact'),
                'title' => $contact->subject ?: $contact->name,
                'subtitle' => implode(' • ', array_filter([$contact->name, $contact->email, $contact->created_at?->format('d/m/Y')])),
                'url' => route('contacts.show', $contact->uuid ?: $contact->id),
                'icon' => 'Mail01Icon',
                'badge' => $contact->is_read ? __('notifications.filters.read') : __('notifications.filters.unread'),
                'badge_variant' => $contact->is_read ? 'secondary' : 'info',
                'category' => 'contacts',
            ])->toArray();
    }
}
