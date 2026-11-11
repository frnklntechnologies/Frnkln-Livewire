<?php

namespace Plugins\MediaManager\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Plugins\MediaManager\Models\Folder;
use Plugins\MediaManager\Models\Media;

class FavoriteService
{
    /** How many favorites of each kind the sidebar shows. */
    public const LIMIT = 5;

    /**
     * Most used favorite folders and files for the sidebar, respecting the "own media only" scope.
     *
     * @return array{folders: Collection<int, Folder>, media: Collection<int, Media>}
     */
    public function topFavorites(User $user): array
    {
        $scopeToUser = filter_var(Setting::getValue('media.own_media_only', true), FILTER_VALIDATE_BOOLEAN)
            && ! $user->hasAnyRole(['Super Admin', 'Admin']);

        $folders = Folder::where('is_favorite', true)
            ->when($scopeToUser, fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('favorite_access_count')
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();

        $media = Media::where('is_favorite', true)
            ->when($scopeToUser, fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('favorite_access_count')
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();

        return ['folders' => $folders, 'media' => $media];
    }
}
