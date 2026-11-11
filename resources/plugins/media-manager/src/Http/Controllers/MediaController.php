<?php

namespace Plugins\MediaManager\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use App\Services\SettingsService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;
use Frnkln\Support\UploadSecurityGuard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Plugins\MediaManager\Models\Folder;
use Plugins\MediaManager\Models\Media;
use Plugins\MediaManager\Services\ChunkUploadService;
use Plugins\MediaManager\Services\FavoriteService;
use Plugins\MediaManager\Services\MediaImageEditorService;
use Plugins\MediaManager\Services\MediaStorageService;
use Plugins\MediaManager\Services\MediaUploadService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function __construct(
        protected SettingsService $settings,
        protected MediaStorageService $storageService,
        protected MediaUploadService $uploadService,
        protected MediaImageEditorService $imageEditorService,
        protected ChunkUploadService $chunkUploadService,
    ) {}

    /**
     * Retrieve all media settings as a key-value map.
     *
     * @return array<string, mixed>
     */
    protected function getMediaSettings(): array
    {
        return $this->settings->getByPrefix('media.');
    }

    /**
     * Determine whether queries should be scoped to the current user's own media.
     */
    protected function shouldScopeToUser(mixed $user): bool
    {
        $settings = $this->getMediaSettings();
        $ownMediaOnly = filter_var($settings['media.own_media_only'] ?? true, FILTER_VALIDATE_BOOLEAN);

        return $ownMediaOnly && ! $user->hasAnyRole(['Super Admin', 'Admin']);
    }

    /**
     * Display a listing of the media.
     */
    public function index(Request $request): View
    {
        Gate::authorize('media.view');

        $settings = $this->getMediaSettings();
        $maxUploadSize = (int) ($settings['media.max_upload_size'] ?? 10);
        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        $currentFolder = null;
        if ($request->filled('folder_id')) {
            $currentFolder = Folder::findByIdentifier($request->get('folder_id'));

            if ($shouldScope && $currentFolder && $currentFolder->user_id !== $user->id) {
                $currentFolder = null;
            }

            if ($currentFolder) {
                $currentFolder->recordAccess();
            }
        }

        $query = Media::query();

        if ($shouldScope) {
            $query->where('user_id', $user->id);
        }

        if ($currentFolder) {
            $query->where('media_folder_id', $currentFolder->id);
        } else {
            $query->whereNull('media_folder_id');
        }

        if ($request->has('type') && $request->type !== 'everything') {
            $query->where('type', $request->type);
        }

        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $allowedSortFields = ['created_at', 'name', 'size', 'type', 'updated_at', 'favorite_access_count'];
        $sortField = in_array($request->get('sort_field'), $allowedSortFields, true)
            ? $request->get('sort_field')
            : 'created_at';
        $sortDirection = $request->get('sort_direction') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortField, $sortDirection);

        $perPage = min((int) $request->get('per_page', 24), 100);
        $media = $query->paginate($perPage);

        $foldersQuery = $currentFolder
            ? Folder::where('parent_id', $currentFolder->id)
            : Folder::whereNull('parent_id');

        if ($shouldScope) {
            $foldersQuery->where('user_id', $user->id);
        }
        $folders = $foldersQuery->get();

        $allFoldersQuery = Folder::with('children')->whereNull('parent_id');
        if ($shouldScope) {
            $allFoldersQuery->where('user_id', $user->id);
        }
        $allFolders = $allFoldersQuery->get();

        $allFoldersForMoveQuery = Folder::orderBy('name');
        if ($shouldScope) {
            $allFoldersForMoveQuery->where('user_id', $user->id);
        }
        $allFoldersForMove = $allFoldersForMoveQuery->get(['id', 'uuid', 'name', 'parent_id']);

        $topFavorites = $this->getTopFavorites($user, $shouldScope);

        $breadcrumbs = [];
        if ($currentFolder) {
            $current = $currentFolder;
            while ($current) {
                array_unshift($breadcrumbs, [
                    'id' => $current->id,
                    'uuid' => $current->uuid,
                    'name' => $current->name,
                    'parent_id' => $current->parent?->uuid ?? $current->parent_id,
                ]);
                $current = $current->parent;
            }
        }

        return view('media-manager::index', [
            'media' => $media,
            'folders' => $folders,
            'allFolders' => $allFolders,
            'allFoldersForMove' => $allFoldersForMove,
            'topFavorites' => $topFavorites,
            'currentFolderId' => $currentFolder?->uuid ?? null,
            'currentFolder' => $currentFolder ? [
                'id' => $currentFolder->id,
                'uuid' => $currentFolder->uuid,
                'name' => $currentFolder->name,
                'parent_id' => $currentFolder->parent?->uuid ?? $currentFolder->parent_id,
            ] : null,
            'breadcrumbs' => $breadcrumbs,
            'editItem' => $request->has('edit') ? Media::byIdentifier($request->get('edit'))->where('type', 'image')->when($shouldScope, fn ($q) => $q->where('user_id', $user->id))->first() : null,
            'maxUploadSize' => $maxUploadSize,
            'chunkUpload' => [
                'enabled' => filter_var($settings['media.chunk_upload_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'chunkSize' => $this->chunkUploadService->getEffectiveChunkSizeBytes(),
                'retentionHours' => (int) ($settings['media.chunk_retention_hours'] ?? 24),
                'maxSize' => $this->chunkUploadService->getChunkMaxFileSizeMb() * 1024 * 1024,
                'maxFileSizeMb' => $this->chunkUploadService->getChunkMaxFileSizeMb(),
            ],
            'filters' => [
                'search' => $request->get('search'),
                'type' => $request->get('type', 'everything'),
                'sort_field' => $sortField,
                'sort_direction' => $sortDirection,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Display a listing of favorite media and folders.
     */
    public function favorites(Request $request): View
    {
        Gate::authorize('media.view');

        $settings = $this->getMediaSettings();
        $maxUploadSize = (int) ($settings['media.max_upload_size'] ?? 10);
        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        $query = Media::query()->where('is_favorite', true);

        if ($shouldScope) {
            $query->where('user_id', $user->id);
        }

        if ($request->has('type') && $request->type !== 'everything') {
            $query->where('type', $request->type);
        }

        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $allowedSortFields = ['created_at', 'name', 'size', 'type', 'updated_at', 'favorite_access_count'];
        $sortField = in_array($request->get('sort_field'), $allowedSortFields, true)
            ? $request->get('sort_field')
            : 'favorite_access_count';
        $sortDirection = $request->get('sort_direction') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortField, $sortDirection);

        $perPage = min((int) $request->get('per_page', 24), 100);
        $media = $query->paginate($perPage);

        $foldersQuery = Folder::where('is_favorite', true);
        if ($shouldScope) {
            $foldersQuery->where('user_id', $user->id);
        }
        if ($request->has('search') && $request->search) {
            $foldersQuery->where('name', 'like', '%'.$request->search.'%');
        }
        $foldersQuery->orderBy($sortField === 'favorite_access_count' ? 'favorite_access_count' : 'name', $sortDirection);
        $folders = $foldersQuery->get();

        $allFoldersQuery = Folder::with('children')->whereNull('parent_id');
        if ($shouldScope) {
            $allFoldersQuery->where('user_id', $user->id);
        }
        $allFolders = $allFoldersQuery->get();

        $allFoldersForMoveQuery = Folder::orderBy('name');
        if ($shouldScope) {
            $allFoldersForMoveQuery->where('user_id', $user->id);
        }
        $allFoldersForMove = $allFoldersForMoveQuery->get(['id', 'uuid', 'name', 'parent_id']);

        $topFavorites = $this->getTopFavorites($user, $shouldScope);

        return view('media-manager::index', [
            'media' => $media,
            'folders' => $folders,
            'allFolders' => $allFolders,
            'allFoldersForMove' => $allFoldersForMove,
            'topFavorites' => $topFavorites,
            'currentFolderId' => null,
            'isFavorites' => true,
            'editItem' => $request->has('edit') ? Media::byIdentifier($request->get('edit'))->where('type', 'image')->when($shouldScope, fn ($q) => $q->where('user_id', $user->id))->first() : null,
            'maxUploadSize' => $maxUploadSize,
            'filters' => [
                'search' => $request->get('search'),
                'type' => $request->get('type', 'everything'),
                'sort_field' => $sortField,
                'sort_direction' => $sortDirection,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Helper to retrieve top favorites for sidebar.
     *
     * @return array<string, mixed>
     */
    private function getTopFavorites(mixed $user, bool $shouldScope): array
    {
        return app(FavoriteService::class)->topFavorites($user);
    }

    /**
     * Store newly uploaded media files.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('media.files.upload');

        $settings = $this->getMediaSettings();
        $maxSize = (int) ($settings['media.max_upload_size'] ?? 10);

        $hasFiles = $request->hasFile('files');
        $hasSingleFile = $request->hasFile('file');

        if ($hasFiles) {
            $request->validate([
                'files' => 'required|array',
                'files.*' => [
                    'file',
                    'max:'.($maxSize * 1024),
                    'mimes:jpg,jpeg,png,gif,webp,svg,pdf,doc,docx,xls,xlsx,csv,txt,mp4,mov,mp3,zip',
                ],
                'folder_id' => 'nullable',
            ]);
            $files = $request->file('files');
            $uploadedFiles = is_array($files) ? $files : [$files];
        } elseif ($hasSingleFile) {
            $request->validate([
                'file' => [
                    'required',
                    'file',
                    'max:'.($maxSize * 1024),
                    'mimes:jpg,jpeg,png,gif,webp,svg,pdf,doc,docx,xls,xlsx,csv,txt,mp4,mov,mp3,zip',
                ],
                'folder_id' => 'nullable',
            ]);
            $f = $request->file('file');
            $uploadedFiles = is_array($f) ? $f : [$f];
        } else {
            $request->validate([
                'files' => 'required|array',
                'folder_id' => 'nullable',
            ]);
            $uploadedFiles = [];
        }

        $uploadedFiles = array_filter((array) $uploadedFiles);

        $targetFolder = null;
        $targetFolderId = null;
        if ($request->filled('folder_id')) {
            $targetFolder = Folder::findByIdentifier($request->folder_id);
            if ($targetFolder && $this->shouldScopeToUser($request->user()) && $targetFolder->user_id !== $request->user()->id) {
                $targetFolder = null;
            }
            $targetFolderId = $targetFolder?->id;
        }

        $mediaRecords = [];

        foreach ($uploadedFiles as $file) {
            UploadSecurityGuard::validate($file);

            $mediaRecords[] = $this->uploadService->processAndStoreMediaFile(
                $file,
                $file->getClientOriginalName(),
                $file->getMimeType(),
                $file->getSize(),
                $targetFolderId,
                $request->user()
            );
        }

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            $count = count($uploadedFiles);
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.uploaded',
                    title: __('media::media.notifications.uploaded_title'),
                    message: __('media::media.notifications.uploaded_message', ['count' => $count, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconPhoto',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    data: ['count' => $count, 'uploaded_by' => $user?->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            $mappedFiles = array_map(fn (Media $m) => [
                'id' => $m->id,
                'uuid' => $m->uuid,
                'name' => $m->name,
                'url' => $m->url,
                'path' => $m->path,
                'type' => $m->type,
                'mime_type' => $m->mime_type,
                'size' => $m->size,
            ], $mediaRecords);

            return response()->json([
                'success' => true,
                'message' => count($uploadedFiles).' file(s) uploaded successfully',
                'url' => $mediaRecords[0]->url ?? ($mappedFiles[0]['url'] ?? null),
                'file' => $mappedFiles[0] ?? null,
                'files' => $mappedFiles,
            ]);
        }

        $redirectFolderId = $targetFolder?->uuid ?? $targetFolderId;

        return redirect()->route('media.index', $redirectFolderId ? ['folder_id' => $redirectFolderId] : [])->with('success', __('media::media.flash_files_uploaded', ['count' => count($uploadedFiles)]));
    }

    /**
     * Handle single chunk upload and merge upon last chunk.
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        Gate::authorize('media.files.upload');

        $settings = $this->getMediaSettings();
        $chunkEnabled = filter_var($settings['media.chunk_upload_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (! $chunkEnabled) {
            return response()->json(['error' => 'Chunk upload is not enabled'], 403);
        }

        if (! $request->hasFile('chunk') || ! $request->file('chunk')->isValid()) {
            $error = $request->file('chunk')?->getError();
            $serverMax = ini_get('upload_max_filesize') ?: '2M';

            if ($error === \UPLOAD_ERR_INI_SIZE || $error === \UPLOAD_ERR_FORM_SIZE) {
                return response()->json([
                    'message' => "A parte do arquivo excedeu o upload_max_filesize do servidor ({$serverMax}). Ajuste o tamanho da parte em configurações.",
                    'error' => "A parte do arquivo excedeu o upload_max_filesize do servidor ({$serverMax}).",
                ], 422);
            }

            return response()->json([
                'message' => 'Falha no upload da parte do arquivo. Verifique a conexão e tente novamente.',
                'error' => 'Falha no upload da parte do arquivo.',
            ], 422);
        }

        $chunkMaxFileSizeMb = $this->chunkUploadService->getChunkMaxFileSizeMb();

        $request->validate([
            'chunk' => 'required|file',
            'upload_id' => 'required|string|max:100',
            'chunk_index' => 'required|integer|min:0',
            'total_chunks' => 'required|integer|min:1',
            'total_size' => 'required|integer|min:1|max:'.($chunkMaxFileSizeMb * 1024 * 1024),
            'file_name' => 'required|string|max:255',
            'folder_id' => 'nullable',
        ]);

        $fileName = $request->input('file_name');
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'mp4', 'mov', 'mp3', 'zip'];

        if (! in_array($extension, $allowedExtensions, true)) {
            return response()->json(['error' => 'File extension not allowed'], 422);
        }

        $result = $this->chunkUploadService->saveChunk(
            $request->file('chunk'),
            $request->input('upload_id'),
            (int) $request->input('chunk_index'),
            (int) $request->input('total_chunks'),
            (int) $request->input('total_size'),
            $fileName,
            $request->input('folder_id'),
            $request->user()->id
        );

        if ($result['status'] === 'completed') {
            $targetFolderId = null;
            if ($request->filled('folder_id')) {
                $targetFolder = Folder::findByIdentifier($request->folder_id);
                if ($targetFolder && $this->shouldScopeToUser($request->user()) && $targetFolder->user_id !== $request->user()->id) {
                    $targetFolder = null;
                }
                $targetFolderId = $targetFolder?->id;
            }

            try {
                $media = $this->uploadService->processAndStoreMediaFile(
                    $result['merged_path'],
                    $result['file_name'],
                    $result['mime_type'],
                    $result['size'],
                    $targetFolderId,
                    $request->user()
                );
            } finally {
                $this->chunkUploadService->cleanup($request->input('upload_id'));
            }

            try {
                $user = $request->user();
                $adminDir = Helpers::adminPrefix();
                app(NotificationService::class)->notifyAdminsAndActor(
                    $user,
                    NotificationData::make(
                        userId: 0,
                        type: 'content.media.uploaded',
                        title: __('media::media.notifications.uploaded_title'),
                        message: __('media::media.notifications.uploaded_message', ['count' => 1, 'user' => $user?->name ?? 'Usuário']),
                        icon: 'IconPhoto',
                        level: 'info',
                        actionUrl: "/{$adminDir}/media",
                        plugin: 'media-manager',
                        data: ['count' => 1, 'uploaded_by' => $user?->name]
                    )
                );
            } catch (\Throwable) {
                // Failsafe
            }

            return response()->json([
                'status' => 'completed',
                'success' => true,
                'media' => $media,
                'message' => 'Upload completed successfully',
            ]);
        }

        return response()->json([
            'status' => 'chunk_saved',
            'success' => true,
            'chunk_index' => $result['chunk_index'],
            'uploaded_chunks' => $result['uploaded_chunks'] ?? [],
        ]);
    }

    /**
     * Get chunk upload status for resuming.
     */
    public function chunkStatus(Request $request): JsonResponse
    {
        Gate::authorize('media.files.upload');

        $request->validate([
            'upload_id' => 'required|string|max:100',
        ]);

        $status = $this->chunkUploadService->getStatus($request->input('upload_id'), $request->user()->id);

        if (! $status) {
            return response()->json([
                'resumable' => false,
                'uploaded_chunks' => [],
            ]);
        }

        return response()->json([
            'resumable' => true,
            ...$status,
        ]);
    }

    /**
     * Cancel an in-progress chunk upload session.
     */
    public function cancelChunk(Request $request, string $uploadId): JsonResponse
    {
        Gate::authorize('media.files.upload');

        $this->chunkUploadService->cancelUpload($uploadId, $request->user()->id);

        return response()->json(['success' => true]);
    }

    /**
     * Download the specified media file.
     */
    public function download(Media $media): StreamedResponse
    {
        $this->authorize('download', $media);

        $media->recordAccess();

        return Storage::disk($this->storageService->getStorageDisk())->download($media->path, $media->name);
    }

    /**
     * Remove the specified media from storage.
     */
    public function destroy(Media $media): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $media);
        $mediaName = $media->name;
        $mediaId = $media->id;
        $media->delete();

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.trashed',
                    title: __('media::media.notifications.trashed_title'),
                    message: __('media::media.notifications.trashed_message', ['name' => $mediaName, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/media?trash=true",
                    plugin: 'media-manager',
                    entityType: Media::class,
                    entityId: $mediaId,
                    data: ['media_id' => $mediaId, 'media_name' => $mediaName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'File moved to trash']);
        }

        return redirect()->route('media.index')->with('success', __('media::media.flash_file_trashed'));
    }

    /**
     * Update the specified media (rename or move).
     */
    public function update(Request $request, Media $media): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $media);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'folder_id' => 'nullable',
            'alt_text' => 'sometimes|nullable|string|max:1000',
        ]);

        if (isset($validated['name'])) {
            $validated['name'] = preg_replace('/[\x00-\x1F\x7F]/', '', $validated['name']);
        }

        $targetFolderId = $media->media_folder_id;
        if (array_key_exists('folder_id', $validated)) {
            if (! empty($validated['folder_id'])) {
                $targetFolder = Folder::findByIdentifier($validated['folder_id']);
                if ($targetFolder && $this->shouldScopeToUser($request->user()) && $targetFolder->user_id !== $request->user()->id) {
                    abort(403, 'Unauthorized access to folder.');
                }
                $targetFolderId = $targetFolder?->id;
            } else {
                $targetFolderId = null;
            }
            $validated['media_folder_id'] = $targetFolderId;
            unset($validated['folder_id']);
        }

        $targetName = array_key_exists('name', $validated) ? $validated['name'] : $media->name;

        $counter = 1;
        $originalName = $targetName;
        $nameInfo = pathinfo($originalName);
        $filename = $nameInfo['filename'];
        $extension = $nameInfo['extension'] ?? '';
        $extSuffix = $extension ? '.'.$extension : '';

        while (Media::where('media_folder_id', $targetFolderId)
            ->where('name', $targetName)
            ->where('id', '!=', $media->id)
            ->exists()) {
            $targetName = $filename.'-'.$counter.$extSuffix;
            $counter++;
        }

        if ($targetName !== ($validated['name'] ?? $media->name)) {
            $validated['name'] = $targetName;
        }

        $isMoved = array_key_exists('media_folder_id', $validated);

        $media->update($validated);

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.updated',
                    title: __('media::media.notifications.updated_title'),
                    message: __('media::media.notifications.updated_message', ['name' => $media->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconPhotoEdit',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    entityType: Media::class,
                    entityId: $media->id,
                    data: ['media_id' => $media->id, 'media_name' => $media->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        $folderUuid = $media->fresh()->folder?->uuid;

        if (isset($validated['name'])) {
            if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
                return response()->json(['success' => true, 'message' => 'File renamed successfully']);
            }

            return redirect()->route('media.index', $folderUuid ? ['folder_id' => $folderUuid] : [])->with('success', __('media::media.flash_file_renamed'));
        }
        if ($isMoved) {
            if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
                return response()->json(['success' => true, 'message' => 'File moved successfully']);
            }

            return redirect()->route('media.index', $folderUuid ? ['folder_id' => $folderUuid] : [])->with('success', __('media::media.flash_file_moved'));
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'File updated successfully']);
        }

        return redirect()->route('media.index', $folderUuid ? ['folder_id' => $folderUuid] : [])->with('success', __('media::media.flash_file_updated'));
    }

    /**
     * Edit an image file: save canvas output (base64) and update alt_text.
     */
    public function editImage(Request $request, Media $media): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $media);

        $validated = $request->validate([
            'image' => 'sometimes|string',
            'alt_text' => 'sometimes|nullable|string|max:1000',
            'as_copy' => 'sometimes|boolean',
        ]);

        $asCopy = filter_var($request->input('as_copy', false), FILTER_VALIDATE_BOOLEAN);

        try {
            $targetMedia = $this->imageEditorService->applyEdit($media, $validated, $asCopy);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['image' => $e->getMessage()]);
        }

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.image_edited',
                    title: __('media::media.notifications.image_edited_title'),
                    message: __('media::media.notifications.image_edited_message', ['name' => $targetMedia->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconPhotoEdit',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    entityType: Media::class,
                    entityId: $targetMedia->id,
                    data: ['media_id' => $targetMedia->id, 'media_name' => $targetMedia->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json([
                'success' => true,
                'message' => $asCopy ? 'Copy created successfully' : 'Image updated successfully',
                'media' => $targetMedia->fresh(),
            ]);
        }

        return redirect()->route('media.index', ['folder_id' => $targetMedia->media_folder_id])
            ->with('success', $asCopy ? __('media::media.flash_copy_created') : __('media::media.flash_file_updated'));
    }

    /**
     * Display a listing of the trashed media.
     */
    public function trash(Request $request): View
    {
        Gate::authorize('media.view');

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        $query = Media::onlyTrashed();

        if ($shouldScope) {
            $query->where('user_id', $user->id);
        }

        if ($request->has('type') && $request->type !== 'everything') {
            $query->where('type', $request->type);
        }

        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        $allowedSortFields = ['deleted_at', 'created_at', 'name', 'size', 'type'];
        $sortField = in_array($request->get('sort_field'), $allowedSortFields, true)
            ? $request->get('sort_field')
            : 'deleted_at';
        $sortDirection = $request->get('sort_direction') === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortField, $sortDirection);

        $perPage = min((int) $request->get('per_page', 24), 100);
        $media = $query->paginate($perPage);

        $foldersQuery = Folder::onlyTrashed();
        if ($shouldScope) {
            $foldersQuery->where('user_id', $user->id);
        }
        $folders = $foldersQuery->get();

        $allFoldersQuery = Folder::with('children')->whereNull('parent_id');
        if ($shouldScope) {
            $allFoldersQuery->where('user_id', $user->id);
        }
        $allFolders = $allFoldersQuery->get();

        $allFoldersForMoveQuery = Folder::orderBy('name');
        if ($shouldScope) {
            $allFoldersForMoveQuery->where('user_id', $user->id);
        }
        $allFoldersForMove = $allFoldersForMoveQuery->get(['id', 'uuid', 'name', 'parent_id']);

        $topFavorites = $this->getTopFavorites($user, $shouldScope);

        return view('media-manager::index', [
            'media' => $media,
            'folders' => $folders,
            'allFolders' => $allFolders,
            'allFoldersForMove' => $allFoldersForMove,
            'topFavorites' => $topFavorites,
            'currentFolderId' => null,
            'isTrash' => true,
            'filters' => [
                'search' => $request->get('search'),
                'type' => $request->get('type', 'everything'),
                'sort_field' => $sortField,
                'sort_direction' => $sortDirection,
                'per_page' => $request->get('per_page', 24),
            ],
        ]);
    }

    public function emptyTrash(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('media.files.force_delete');

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        $mediaQuery = Media::onlyTrashed();
        if ($shouldScope) {
            $mediaQuery->where('user_id', $user->id);
        }
        $mediaItems = $mediaQuery->get();

        foreach ($mediaItems as $media) {
            $this->storageService->forceDeleteMedia($media);
        }

        $foldersQuery = Folder::onlyTrashed();
        if ($shouldScope) {
            $foldersQuery->where('user_id', $user->id);
        }
        $folders = $foldersQuery->get();

        foreach ($folders as $folder) {
            $folder->forceDelete();
        }

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.trash_emptied',
                    title: __('media::media.notifications.trash_emptied_title'),
                    message: __('media::media.notifications.trash_emptied_message', ['user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrashX',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    data: ['files_count' => count($mediaItems), 'folders_count' => count($folders)]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Trash emptied successfully']);
        }

        return redirect()->route('media.index')->with('success', __('media::media.flash_trash_emptied'));
    }

    public function restore(mixed $id): JsonResponse|RedirectResponse
    {
        $media = Media::onlyTrashed()->byIdentifier($id)->firstOrFail();
        $this->authorize('restore', $media);
        $media->restore();

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.restored',
                    title: __('media::media.notifications.restored_title'),
                    message: __('media::media.notifications.restored_message', ['name' => $media->name, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconRotateClockwise',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    entityType: Media::class,
                    entityId: $media->id,
                    data: ['media_id' => $media->id, 'media_name' => $media->name]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'File restored successfully']);
        }

        return redirect()->back(fallback: route('media.index'))->with('success', __('media::media.flash_file_restored'));
    }

    public function forceDestroy(mixed $id): JsonResponse|RedirectResponse
    {
        $media = Media::onlyTrashed()->byIdentifier($id)->firstOrFail();
        $this->authorize('forceDelete', $media);
        $mediaName = $media->name;
        $mediaId = $media->id;
        $this->storageService->forceDeleteMedia($media);

        try {
            $user = request()->user();
            $adminDir = Helpers::adminPrefix();
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.deleted',
                    title: __('media::media.notifications.deleted_title'),
                    message: __('media::media.notifications.deleted_message', ['name' => $mediaName, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrashX',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    entityType: Media::class,
                    entityId: $mediaId,
                    data: ['media_id' => $mediaId, 'media_name' => $mediaName]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'File permanently deleted']);
        }

        return redirect()->back(fallback: route('media.index'))->with('success', __('media::media.flash_file_deleted'));
    }

    public function bulkDestroy(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('media.files.delete');
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required',
            'items.*.type' => 'required|in:file,folder',
        ]);

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        foreach ($request->items as $item) {
            if ($item['type'] === 'folder') {
                $folder = Folder::findByIdentifier($item['id']);
                if ($folder && (! $shouldScope || $folder->user_id === $user->id)) {
                    Media::where('media_folder_id', $folder->id)->update(['media_folder_id' => null]);
                    $folder->delete();
                }
            } else {
                $media = Media::findByIdentifier($item['id']);
                if ($media && (! $shouldScope || $media->user_id === $user->id)) {
                    $media->delete();
                }
            }
        }

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            $count = count($request->items);
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.bulk_trashed',
                    title: __('media::media.notifications.bulk_trashed_title'),
                    message: __('media::media.notifications.bulk_trashed_message', ['count' => $count, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrash',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/media?trash=true",
                    plugin: 'media-manager',
                    data: ['count' => $count]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Items moved to trash']);
        }

        return redirect()->route('media.index')->with('success', __('media::media.flash_items_trashed'));
    }

    public function bulkUpdate(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('media.files.edit');
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required',
            'items.*.type' => 'required|in:file,folder',
            'parent_id' => 'nullable',
        ]);

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        $parentId = null;
        if ($request->filled('parent_id')) {
            $parentFolder = Folder::findByIdentifier($request->parent_id);
            if ($shouldScope && $parentFolder && $parentFolder->user_id !== $user->id) {
                abort(403, 'Unauthorized access to target folder.');
            }
            $parentId = $parentFolder?->id;
        }

        foreach ($request->items as $item) {
            if ($item['type'] === 'folder') {
                $folder = Folder::findByIdentifier($item['id']);
                if ($folder && (! $shouldScope || $folder->user_id === $user->id) && $folder->id !== $parentId) {
                    $folder->update(['parent_id' => $parentId]);
                }
            } else {
                $media = Media::findByIdentifier($item['id']);
                if ($media && (! $shouldScope || $media->user_id === $user->id)) {
                    $media->update(['media_folder_id' => $parentId]);
                }
            }
        }

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            $count = count($request->items);
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.bulk_updated',
                    title: __('media::media.notifications.bulk_updated_title'),
                    message: __('media::media.notifications.bulk_updated_message', ['count' => $count, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconFolderShare',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    data: ['count' => $count]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Items moved successfully']);
        }

        return redirect()->route('media.index')->with('success', __('media::media.flash_items_moved'));
    }

    public function bulkRestore(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('media.files.restore');
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required',
            'items.*.type' => 'required|in:file,folder',
        ]);

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        foreach ($request->items as $item) {
            if ($item['type'] === 'folder') {
                $folder = Folder::onlyTrashed()->byIdentifier($item['id'])->first();
                if ($folder && (! $shouldScope || $folder->user_id === $user->id)) {
                    $folder->restore();
                }
            } else {
                $media = Media::onlyTrashed()->byIdentifier($item['id'])->first();
                if ($media && (! $shouldScope || $media->user_id === $user->id)) {
                    $media->restore();
                }
            }
        }

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            $count = count($request->items);
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.bulk_restored',
                    title: __('media::media.notifications.bulk_restored_title'),
                    message: __('media::media.notifications.bulk_restored_message', ['count' => $count, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconRotateClockwise',
                    level: 'info',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    data: ['count' => $count]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Items restored successfully']);
        }

        return redirect()->route('media.index')->with('success', __('media::media.flash_items_restored'));
    }

    public function bulkForceDestroy(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('media.files.force_delete');
        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required',
            'items.*.type' => 'required|in:file,folder',
        ]);

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        foreach ($request->items as $item) {
            if ($item['type'] === 'folder') {
                $folder = Folder::onlyTrashed()->byIdentifier($item['id'])->first();
                if ($folder && (! $shouldScope || $folder->user_id === $user->id)) {
                    $folder->forceDelete();
                }
            } else {
                $media = Media::onlyTrashed()->byIdentifier($item['id'])->first();
                if ($media && (! $shouldScope || $media->user_id === $user->id)) {
                    $this->storageService->forceDeleteMedia($media);
                }
            }
        }

        try {
            $user = $request->user();
            $adminDir = Helpers::adminPrefix();
            $count = count($request->items);
            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: 'content.media.bulk_deleted',
                    title: __('media::media.notifications.bulk_deleted_title'),
                    message: __('media::media.notifications.bulk_deleted_message', ['count' => $count, 'user' => $user?->name ?? 'Usuário']),
                    icon: 'IconTrashX',
                    level: 'warning',
                    actionUrl: "/{$adminDir}/media",
                    plugin: 'media-manager',
                    data: ['count' => $count]
                )
            );
        } catch (\Throwable) {
            // Failsafe
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json(['success' => true, 'message' => 'Items permanently deleted']);
        }

        return redirect()->route('media.index')->with('success', __('media::media.flash_items_deleted'));
    }

    public function bulkDownload(Request $request): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('media.files.download');
        $request->validate([
            'items' => 'required|array|max:50',
        ]);

        $fileIds = collect($request->items)
            ->where('type', 'file')
            ->pluck('id')
            ->toArray();

        if (empty($fileIds)) {
            return redirect()->route('media.index')->withErrors(['items' => 'No files selected for download']);
        }

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        $query = Media::byIdentifiers($fileIds);
        if ($shouldScope) {
            $query->where('user_id', $user->id);
        }

        $files = $query->get();

        if ($files->isEmpty()) {
            return redirect()->route('media.index')->withErrors(['items' => 'No files found']);
        }

        $totalSize = $files->sum('size');
        if ($totalSize > 150 * 1024 * 1024) {
            return redirect()->route('media.index')->withErrors(['items' => 'Selected files exceed the maximum allowed download size of 150MB.']);
        }

        $archive = $this->storageService->createExportZip($files);
        if ($archive === null) {
            return redirect()->route('media.index')->withErrors(['items' => 'Failed to create ZIP file']);
        }

        return response()->download($archive['path'], $archive['filename'])->deleteFileAfterSend(true);
    }

    public function usages(Media $media): JsonResponse
    {
        $this->authorize('view', $media);

        return response()->json($this->storageService->findUsages($media));
    }

    /**
     * Handle direct URL access to editing an image by redirecting to the index with query param or returning JSON for AJAX.
     */
    public function edit(Request $request, Media $media): JsonResponse|View
    {
        $this->authorize('view', $media);

        if (($request->wantsJson() || $request->ajax()) && ! $request->hasHeader('X-Inertia')) {
            $allImages = Media::where('media_folder_id', $media->media_folder_id)
                ->where('type', 'image')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'media' => $media,
                'allImages' => $allImages,
            ]);
        }

        $request->merge([
            'folder_id' => $media->folder?->uuid ?? $media->media_folder_id,
            'edit' => $media->uuid ?? $media->id,
        ]);

        return $this->index($request);
    }

    /**
     * Display the specified media (graceful redirect to its folder context).
     */
    public function show(Media $media): RedirectResponse
    {
        $this->authorize('view', $media);

        return redirect()->route('media.index', [
            'folder_id' => $media->media_folder_id,
        ]);
    }

    /**
     * Toggle favorite status for a media item.
     */
    public function toggleFavorite(Media $media): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $media);

        $media->is_favorite = ! $media->is_favorite;
        if ($media->is_favorite) {
            $media->favorite_accessed_at = now();
        }
        $media->save();

        if (request()->wantsJson() && ! request()->hasHeader('X-Inertia')) {
            return response()->json([
                'success' => true,
                'is_favorite' => $media->is_favorite,
                'top_favorites' => app(FavoriteService::class)->topFavorites(request()->user()),
                'message' => $media->is_favorite ? __('media::media.messages.favorited_success') : __('media::media.messages.unfavorited_success'),
            ]);
        }

        return back()->with('success', $media->is_favorite ? __('media::media.messages.favorited_success') : __('media::media.messages.unfavorited_success'));
    }

    /**
     * Bulk favorite/unfavorite items.
     */
    public function bulkFavorite(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('media.files.edit');

        $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required',
            'items.*.type' => 'required|in:file,folder',
            'favorite' => 'required|boolean',
        ]);

        $user = $request->user();
        $shouldScope = $this->shouldScopeToUser($user);

        $fileIds = [];
        $folderIds = [];

        foreach ($request->items as $item) {
            if ($item['type'] === 'folder') {
                $folderIds[] = $item['id'];
            } else {
                $fileIds[] = $item['id'];
            }
        }

        if (! empty($fileIds)) {
            $mediaQuery = Media::byIdentifiers($fileIds);
            if ($shouldScope) {
                $mediaQuery->where('user_id', $user->id);
            }
            $mediaQuery->update([
                'is_favorite' => $request->favorite,
                'favorite_accessed_at' => $request->favorite ? now() : null,
            ]);
        }

        if (! empty($folderIds)) {
            $folderQuery = Folder::byIdentifiers($folderIds);
            if ($shouldScope) {
                $folderQuery->where('user_id', $user->id);
            }
            $folderQuery->update([
                'is_favorite' => $request->favorite,
                'favorite_accessed_at' => $request->favorite ? now() : null,
            ]);
        }

        if ($request->wantsJson() && ! $request->hasHeader('X-Inertia')) {
            return response()->json([
                'success' => true,
                'message' => $request->favorite ? __('media::media.messages.favorited_success') : __('media::media.messages.unfavorited_success'),
            ]);
        }

        return back()->with('success', $request->favorite ? __('media::media.messages.favorited_success') : __('media::media.messages.unfavorited_success'));
    }

    /**
     * Track access to favorite items to update usage metrics.
     */
    public function trackAccess(Request $request): JsonResponse
    {
        Gate::authorize('media.view');

        $request->validate([
            'id' => 'required',
            'type' => 'required|in:file,folder',
        ]);

        if ($request->type === 'folder') {
            $folder = Folder::findByIdentifier($request->id);
            $folder?->recordAccess();
        } else {
            $media = Media::findByIdentifier($request->id);
            $media?->recordAccess();
        }

        return response()->json(['success' => true]);
    }
}
