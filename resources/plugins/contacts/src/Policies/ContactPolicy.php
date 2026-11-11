<?php

namespace Plugins\Contacts\Policies;

use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Plugins\Contacts\Models\Contact;

class ContactPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('contacts.view');
    }

    public function view(User $user, Contact $contact): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('contacts.view');
    }

    public function create(?User $user): bool
    {
        return true;
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('contacts.update');
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('contacts.delete');
    }

    public function reply(User $user, Contact $contact): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('contacts.reply');
    }

    public function privateNotes(User $user, Contact $contact): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Admin']) || $user->can('contacts.private_notes');
    }
}
