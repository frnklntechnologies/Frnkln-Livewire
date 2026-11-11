<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;
use Plugins\MediaManager\Models\Media;

class MediaPolicy
{
    /**
     * Perform pre-authorization checks.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('media.view');
    }

    /**
     * Determine whether the user can view or download the model.
     */
    public function view(User $user, Media $media): bool
    {
        if (! $user->can('media.view') && ! $user->can('media.files.download')) {
            return false;
        }

        return $this->canAccessMedia($user, $media);
    }

    /**
     * Determine whether the user can download the model.
     */
    public function download(User $user, Media $media): bool
    {
        if (! $user->can('media.files.download')) {
            return false;
        }

        return $this->canAccessMedia($user, $media);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('media.files.upload');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Media $media): bool
    {
        if (! $user->can('media.files.edit')) {
            return false;
        }

        return $this->canManageMedia($user, $media);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Media $media): bool
    {
        if (! $user->can('media.files.delete')) {
            return false;
        }

        return $this->canManageMedia($user, $media);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Media $media): bool
    {
        if (! $user->can('media.files.delete')) {
            return false;
        }

        return $this->canManageMedia($user, $media);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Media $media): bool
    {
        if (! $user->can('media.files.delete')) {
            return false;
        }

        return $this->canManageMedia($user, $media);
    }

    /**
     * Determine whether the user can manage (update/delete) the media item.
     * By default, restricted to file author, except for Admin and Super Admin.
     */
    protected function canManageMedia(User $user, Media $media): bool
    {
        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return true;
        }

        return (int) $media->user_id === (int) $user->id;
    }

    /**
     * Check if user is allowed to access this specific media item based on ownership settings.
     */
    protected function canAccessMedia(User $user, Media $media): bool
    {
        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return true;
        }

        $ownMediaOnly = filter_var(Setting::getValue('media.own_media_only', true), FILTER_VALIDATE_BOOLEAN);

        if (! $ownMediaOnly) {
            return true;
        }

        return (int) $media->user_id === (int) $user->id;
    }
}
