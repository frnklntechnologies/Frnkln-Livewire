<?php

namespace Plugins\MediaManager\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\MediaManager\Models\Folder;
use Plugins\MediaManager\Models\Media;
use Plugins\MediaManager\Services\ChunkUploadService;

class MediaApiController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('media.view');

        // Settings & Scoping
        $settings = Setting::group('media');
        $ownMediaOnly = filter_var($settings['media.own_media_only'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $maxUploadSize = (int) ($settings['media.max_upload_size'] ?? 10);
        $user = $request->user();
        $shouldScope = $ownMediaOnly && ! $user->hasAnyRole(['Super Admin', 'Admin']);

        $currentFolder = null;
        if ($request->filled('folder_id') && $request->folder_id !== 'null') {
            $currentFolder = Folder::findByIdentifier($request->folder_id);

            if ($shouldScope && $currentFolder && $currentFolder->user_id !== $user->id) {
                $currentFolder = null;
            }

            if ($currentFolder) {
                $currentFolder->recordAccess();
            }
        }

        $isFavorites = filter_var($request->get('favorites', false), FILTER_VALIDATE_BOOLEAN);

        // Media Query
        $mediaQuery = Media::query();

        if ($shouldScope) {
            $mediaQuery->where('user_id', $user->id);
        }

        if ($isFavorites) {
            $mediaQuery->where('is_favorite', true);
        } else {
            // Filter by folder
            if ($currentFolder) {
                $mediaQuery->where('media_folder_id', $currentFolder->id);
            } else {
                $mediaQuery->whereNull('media_folder_id'); // Root folder
            }
        }

        // Filter by type
        $type = $this->normalizeType($request->string('type')->toString());
        if ($type !== null) {
            $mediaQuery->where('type', $type);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $mediaQuery->where('name', 'like', '%'.$request->search.'%');
        }

        // Sort (whitelist to prevent SQL injection)
        $allowedSortFields = ['name', 'created_at', 'updated_at', 'size', 'type', 'favorite_access_count'];
        $sortField = in_array($request->get('sort_field'), $allowedSortFields)
            ? $request->get('sort_field')
            : ($isFavorites ? 'favorite_access_count' : 'created_at');
        $sortDirection = $request->get('sort_direction') === 'asc' ? 'asc' : 'desc';
        $mediaQuery->orderBy($sortField, $sortDirection);

        $media = $mediaQuery->paginate($request->get('per_page', 24));

        // Folder Query
        $foldersQuery = Folder::query();

        if ($isFavorites) {
            $foldersQuery->where('is_favorite', true);
        } else {
            if ($currentFolder) {
                $foldersQuery->where('parent_id', $currentFolder->id);
            } else {
                $foldersQuery->whereNull('parent_id');
            }
        }

        if ($shouldScope) {
            $foldersQuery->where('user_id', $user->id);
        }

        $folders = $foldersQuery->get();

        // Breadcrumbs / Folder hierarchy
        $breadcrumbs = [];
        if ($currentFolder) {
            $current = $currentFolder;
            while ($current) {
                array_unshift($breadcrumbs, [
                    'id' => $current->id,
                    'uuid' => $current->uuid,
                    'name' => $current->name,
                    'parent_id' => $current->parent_id,
                ]);
                $current = $current->parent;
            }
        }

        // All Folders (for Move Dialog / Sidebar)
        $allFoldersQuery = Folder::orderBy('name');
        if ($shouldScope) {
            $allFoldersQuery->where('user_id', $user->id);
        }
        $allFolders = $allFoldersQuery->get(['id', 'uuid', 'name', 'parent_id']);

        // Top Favorites
        $topFavoriteFoldersQuery = Folder::where('is_favorite', true)
            ->orderByDesc('favorite_access_count')
            ->orderBy('name');
        $topFavoriteMediaQuery = Media::where('is_favorite', true)
            ->orderByDesc('favorite_access_count')
            ->orderBy('name');

        if ($shouldScope) {
            $topFavoriteFoldersQuery->where('user_id', $user->id);
            $topFavoriteMediaQuery->where('user_id', $user->id);
        }

        $topFavorites = [
            'folders' => $topFavoriteFoldersQuery->limit(5)->get(),
            'media' => $topFavoriteMediaQuery->limit(5)->get(),
        ];

        return response()->json([
            'media' => $media,
            'folders' => $folders,
            'all_folders' => $allFolders,
            'top_favorites' => $topFavorites,
            'breadcrumbs' => $breadcrumbs,
            'current_folder' => $currentFolder ? [
                'id' => $currentFolder->id,
                'uuid' => $currentFolder->uuid,
                'name' => $currentFolder->name,
                'parent_id' => $currentFolder->parent?->uuid ?? $currentFolder->parent_id,
            ] : null,
            'max_upload_size' => $maxUploadSize,
            'chunk_upload' => [
                'enabled' => filter_var($settings['media.chunk_upload_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'chunk_size' => app(ChunkUploadService::class)->getEffectiveChunkSizeBytes(),
                'retention_hours' => (int) ($settings['media.chunk_retention_hours'] ?? 24),
                'max_size' => app(ChunkUploadService::class)->getChunkMaxFileSizeMb() * 1024 * 1024,
                'max_file_size_mb' => app(ChunkUploadService::class)->getChunkMaxFileSizeMb(),
            ],
        ]);
    }

    /**
     * Normalize the requested type filter, accepting plural aliases (e.g. "images").
     * Returns null when no type filter should be applied.
     */
    private function normalizeType(string $type): ?string
    {
        $type = strtolower(trim($type));

        if ($type === '' || in_array($type, ['everything', 'all'], true)) {
            return null;
        }

        return match ($type) {
            'images' => 'image',
            'videos' => 'video',
            'documents' => 'document',
            default => $type,
        };
    }
}
