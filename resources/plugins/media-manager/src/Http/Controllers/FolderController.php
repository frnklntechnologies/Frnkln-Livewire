<?php

namespace Plugins\MediaManager\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Services\SettingsService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Plugins\MediaManager\Models\Folder;
use Plugins\MediaManager\Models\Media;
use Plugins\MediaManager\Services\FavoriteService;

class FolderController extends Controller
{
    /**
     * Store a newly created folder.
     */
    public function store(Request $request)
    {
        Gate::authorize('media.folders.create');

        $request->validate([
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable',
        ]);

        $parentId = null;
        $parentFolder = null;
        if ($request->filled('parent_id')) {
            $parentFolder = Folder::findByIdentifier($request->parent_id);
            if ($parentFolder) {
                $this->authorizeFolderAccess($parentFolder, 'media.folders.create');
            }
            $parentId = $parentFolder?->id;
        }

        $folderName = $request->name;
        $counter = 1;

        while (Folder::where('parent_id', $parentId)->where('name', $folderName)->exists()) {
            $folderName = $request->name.'-'.$counter;
            $counter++;
        }

        $folder = Folder::create([
            'user_id' => $request->user()->id,
            'parent_id' => $parentId,
            'name' => $folderName,
        ]);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.folder_created',
                    title: __('media::media.notifications.folder_created_title'),
                    message: __('media::media.notifications.folder_created_message', ['name' => $folder->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconFolderPlus',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media".($folder->uuid ? "?folder_id={$folder->uuid}" : ''),
                    plugin: 'media-manager',
                    entityType: Folder::class,
                    entityId: $folder->id,
                    data: ['folder_id' => $folder->id, 'folder_name' => $folder->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Folder created successfully']);
        }

        $redirectFolderId = $parentFolder?->uuid ?? $parentId;

        return redirect()->route('media.index', $redirectFolderId ? ['folder_id' => $redirectFolderId] : [])->with('success', __('media::media.flash_folder_created'));
    }

    /**
     * Update the specified folder.
     */
    public function update(Request $request, Folder $folder)
    {
        $this->authorizeFolderAccess($folder, 'media.folders.edit');

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'parent_id' => 'nullable',
        ]);

        $targetParentId = $folder->parent_id;
        $targetParent = null;
        if (array_key_exists('parent_id', $validated)) {
            if (! empty($validated['parent_id'])) {
                $targetParent = Folder::findByIdentifier($validated['parent_id']);
                if ($targetParent) {
                    $this->authorizeFolderAccess($targetParent, 'media.folders.edit');
                }
                $targetParentId = $targetParent?->id;
            } else {
                $targetParentId = null;
            }
            $validated['parent_id'] = $targetParentId;
        }

        if (isset($validated['parent_id']) && $validated['parent_id'] !== null) {
            $isCircular = $validated['parent_id'] == $folder->id;
            if (! $isCircular && $targetParent) {
                $ancestor = $targetParent->parent;
                while ($ancestor) {
                    if ($ancestor->id === $folder->id) {
                        $isCircular = true;
                        break;
                    }
                    $ancestor = $ancestor->parent;
                }
            }

            if ($isCircular) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Cannot move folder into itself or its descendant.'], 422);
                }

                return redirect()->route('media.index')->withErrors(['parent_id' => 'Cannot move folder into itself or its descendant.']);
            }
        }

        $targetName = array_key_exists('name', $validated) ? $validated['name'] : $folder->name;

        // Ensure unique folder name in the target parent
        $counter = 1;
        $originalName = $targetName;

        while (Folder::where('parent_id', $targetParentId)
            ->where('name', $targetName)
            ->where('id', '!=', $folder->id)
            ->exists()) {
            $targetName = $originalName.'-'.$counter;
            $counter++;
        }

        if ($targetName !== ($validated['name'] ?? $folder->name)) {
            $validated['name'] = $targetName;
        }

        $folder->update($validated);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.folder_updated',
                    title: __('media::media.notifications.folder_updated_title'),
                    message: __('media::media.notifications.folder_updated_message', ['name' => $folder->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'CameraLensIcon',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media".($folder->uuid ? "?folder_id={$folder->uuid}" : ''),
                    plugin: 'media-manager',
                    entityType: Folder::class,
                    entityId: $folder->id,
                    data: ['folder_id' => $folder->id, 'folder_name' => $folder->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        $parentUuid = $folder->parent?->uuid;

        if (isset($validated['name'])) {
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Folder renamed successfully']);
            }

            return redirect()->route('media.index', $parentUuid ? ['folder_id' => $parentUuid] : [])->with('success', __('media::media.flash_folder_renamed'));
        }
        if (array_key_exists('parent_id', $validated)) {
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Folder moved successfully']);
            }

            return redirect()->route('media.index', $parentUuid ? ['folder_id' => $parentUuid] : [])->with('success', __('media::media.flash_folder_moved'));
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Folder updated successfully']);
        }

        return redirect()->route('media.index', $parentUuid ? ['folder_id' => $parentUuid] : [])->with('success', __('media::media.flash_folder_updated'));
    }

    /**
     * Toggle favorite status for the specified folder.
     */
    public function toggleFavorite(Folder $folder)
    {
        $this->authorizeFolderAccess($folder, 'media.folders.edit');

        $folder->is_favorite = ! $folder->is_favorite;
        if ($folder->is_favorite) {
            $folder->favorite_accessed_at = now();
        }
        $folder->save();

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json([
                'success' => true,
                'is_favorite' => $folder->is_favorite,
                'top_favorites' => app(FavoriteService::class)->topFavorites(request()->user()),
                'message' => $folder->is_favorite ? __('media::media.messages.favorited_success') : __('media::media.messages.unfavorited_success'),
            ]);
        }

        return back()->with('success', $folder->is_favorite ? __('media::media.messages.favorited_success') : __('media::media.messages.unfavorited_success'));
    }

    /**
     * Remove the specified folder.
     */
    public function destroy(Folder $folder)
    {
        $this->authorizeFolderAccess($folder, 'media.folders.delete');
        // Move files to root before deleting folder
        Media::where('media_folder_id', $folder->id)->update(['media_folder_id' => null]);

        $folderName = $folder->name;
        $folderId = $folder->id;
        $folder->delete();

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.folder_trashed',
                    title: __('media::media.notifications.folder_trashed_title'),
                    message: __('media::media.notifications.folder_trashed_message', ['name' => $folderName, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconFolderMinus',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/media?trash=true",
                    plugin: 'media-manager',
                    entityType: Folder::class,
                    entityId: $folderId,
                    data: ['folder_id' => $folderId, 'folder_name' => $folderName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Folder moved to trash']);
        }

        return redirect()->route('media.index')->with('success', __('media::media.flash_folder_trashed'));
    }

    public function restore($id)
    {
        $folder = Folder::onlyTrashed()->byIdentifier($id)->firstOrFail();
        $this->authorizeFolderAccess($folder, 'media.folders.restore');
        $folder->restore();

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.folder_restored',
                    title: __('media::media.notifications.folder_restored_title'),
                    message: __('media::media.notifications.folder_restored_message', ['name' => $folder->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconFolderCheck',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media".($folder->uuid ? "?folder_id={$folder->uuid}" : ''),
                    plugin: 'media-manager',
                    entityType: Folder::class,
                    entityId: $folder->id,
                    data: ['folder_id' => $folder->id, 'folder_name' => $folder->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Folder restored successfully']);
        }

        return redirect()->back(fallback: route('media.index'))->with('success', __('media::media.flash_folder_restored'));
    }

    public function forceDestroy($id)
    {
        $folder = Folder::onlyTrashed()->byIdentifier($id)->firstOrFail();
        $this->authorizeFolderAccess($folder, 'media.folders.force_delete');
        $folderName = $folder->name;
        $folderId = $folder->id;
        $folder->forceDelete();

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.folder_deleted',
                    title: __('media::media.notifications.folder_deleted_title'),
                    message: __('media::media.notifications.folder_deleted_message', ['name' => $folderName, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconFolderX',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    entityType: Folder::class,
                    entityId: $folderId,
                    data: ['folder_id' => $folderId, 'folder_name' => $folderName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Folder permanently deleted']);
        }

        return redirect()->back(fallback: route('media.index'))->with('success', __('media::media.flash_folder_deleted'));
    }

    /**
     * Display the specified folder (graceful redirect to its parent context).
     */
    public function show(Folder $folder)
    {
        $this->authorizeFolderAccess($folder, 'media.view');

        $folder->recordAccess();

        return redirect()->route('media.index', [
            'folder_id' => $folder->uuid,
        ]);
    }

    /**
     * Authorize folder access and verify owner when own_media_only is set.
     */
    protected function authorizeFolderAccess(Folder $folder, string $permission): void
    {
        Gate::authorize($permission);

        $settings = app(SettingsService::class);
        $ownMediaOnly = $settings->bool('media.own_media_only', true);
        $user = request()->user();

        if ($ownMediaOnly && ! $user->hasAnyRole(['Super Admin', 'Admin']) && $folder->user_id !== $user->id) {
            abort(403, 'Unauthorized access to folder.');
        }
    }
}
