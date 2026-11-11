@props([
    'media' => [],
    'folders' => [],
    'allFolders' => [],
    'allFoldersForMove' => [],
    'topFavorites' => ['folders' => [], 'media' => []],
    'currentFolderId' => null,
    'currentFolder' => null,
    'breadcrumbs' => [],
    'filters' => [],
    'isTrash' => false,
    'isFavorites' => false,
    'editItem' => null,
    'maxUploadSize' => 10,
    'chunkUpload' => ['enabled' => false, 'chunkSize' => 2097152, 'maxSize' => 524288000, 'maxFileSizeMb' => 500],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $mediaData = is_array($media) ? ($media['data'] ?? $media) : ($media->items() ?? []);
    $mediaPaginator = is_object($media) && method_exists($media, 'total') ? $media : null;
    
    $pagination = [
        'current_page' => $mediaPaginator ? $mediaPaginator->currentPage() : ($media['current_page'] ?? 1),
        'last_page' => $mediaPaginator ? $mediaPaginator->lastPage() : ($media['last_page'] ?? 1),
        'total' => $mediaPaginator ? $mediaPaginator->total() : ($media['total'] ?? count($mediaData)),
        'from' => $mediaPaginator ? $mediaPaginator->firstItem() : ($media['from'] ?? 1),
        'to' => $mediaPaginator ? $mediaPaginator->lastItem() : ($media['to'] ?? count($mediaData)),
        'per_page' => $mediaPaginator ? $mediaPaginator->perPage() : ($media['per_page'] ?? 24),
    ];

    $foldersData = is_array($folders) ? ($folders['data'] ?? $folders) : $folders->toArray();
    $allFoldersForMoveData = is_array($allFoldersForMove) ? $allFoldersForMove : $allFoldersForMove->toArray();
    $topFavFolders = is_array($topFavorites['folders'] ?? null) ? $topFavorites['folders'] : ($topFavorites['folders']->toArray() ?? []);
    $topFavMedia = is_array($topFavorites['media'] ?? null) ? $topFavorites['media'] : ($topFavorites['media']->toArray() ?? []);

    $currFolderId = $currentFolder['id'] ?? $currentFolderId ?? null;
    $currFolderUuid = $currentFolder['uuid'] ?? $currentFolderId ?? null;
    $currFolderName = $currentFolder['name'] ?? __('media::media.title');

    $layoutStyle = $layoutStyle ?? app(\App\Services\SettingsService::class)->get('general.layout_style', 'sidebar');

    $breadcrumbsTrail = array_merge(
        [['title' => __('media::media.title'), 'href' => route('media.index')]],
        array_map(fn($b) => [
            'title' => $b['name'],
            'href' => route('media.index', ['folder_id' => $b['uuid'] ?? $b['id']])
        ], $breadcrumbs ?? [])
    );

    $appConfig = [
        'routes' => [
            'index' => route('media.index'),
            'favorites' => route('media.favorites'),
            'trash' => route('media.trash'),
            'store' => route('media.store'),
            'uploadChunk' => route('media.upload-chunk'),
            'bulkFavorite' => route('media.bulk.favorite'),
            'bulkDownload' => route('media.bulk.download'),
            'bulkDestroy' => route('media.bulk.destroy'),
            'bulkForceDestroy' => route('media.bulk.force-delete'),
            'bulkRestore' => route('media.bulk.restore'),
            'bulkUpdate' => route('media.bulk.update'),
            'emptyTrash' => route('media.trash.empty'),
            'trackAccess' => route('media.track-access'),
            'createFolder' => route('media.folders.create'),
        ],
        'currentFolderId' => $currFolderUuid,
        'currentFolder' => $currentFolder,
        'breadcrumbs' => $breadcrumbs ?? [],
        'isTrash' => (bool)$isTrash,
        'isFavorites' => (bool)$isFavorites,
        'filters' => [
            'search' => $filters['search'] ?? '',
            'type' => $filters['type'] ?? 'everything',
            'sort_field' => $filters['sort_field'] ?? ($isTrash ? 'deleted_at' : 'created_at'),
            'sort_direction' => $filters['sort_direction'] ?? 'desc',
            'per_page' => $filters['per_page'] ?? 24,
        ],
        'pagination' => $pagination,
        'files' => $mediaData,
        'folders' => $foldersData,
        'allFoldersForMove' => $allFoldersForMoveData,
        'topFavorites' => [
            'folders' => $topFavFolders,
            'media' => $topFavMedia,
        ],
        'maxUploadSize' => $maxUploadSize,
        'chunkUpload' => $chunkUpload,
        'permissions' => [
            'view' => auth()->user()?->can('media.view') ?? false,
            'upload' => auth()->user()?->can('media.files.upload') ?? false,
            'foldersCreate' => auth()->user()?->can('media.folders.create') ?? false,
            'filesEdit' => auth()->user()?->can('media.files.edit') ?? false,
            'foldersEdit' => auth()->user()?->can('media.folders.edit') ?? false,
            'filesDelete' => auth()->user()?->can('media.files.delete') ?? false,
            'foldersDelete' => auth()->user()?->can('media.folders.delete') ?? false,
            'filesRestore' => auth()->user()?->can('media.files.restore') ?? false,
            'filesForceDelete' => auth()->user()?->can('media.files.force_delete') ?? false,
            'filesDownload' => auth()->user()?->can('media.files.download') ?? false,
        ],
        'translations' => [
            'all' => __('media::media.menu.all'),
            'favorites' => __('media::media.menu.favorites'),
            'trash' => __('media::media.menu.trash'),
            'top_favorites' => __('media::media.menu.top_favorites'),
            'root' => __('media::media.menu.root'),
            'parent_folder' => __('media::media.menu.parent_folder'),
            'folders' => __('media::media.folders'),
            'files' => __('media::media.files'),
            'folder' => __('media::media.messages.folder'),
            'file' => __('media::media.messages.file'),
            'sort' => __('media::media.actions.sort'),
            'bulk_actions' => __('media::media.actions.bulk_actions'),
            'select_all' => __('media::media.actions.select_all'),
            'favorite' => __('media::media.actions.favorite'),
            'unfavorite' => __('media::media.actions.unfavorite'),
            'download' => __('media::media.actions.download'),
            'move_to' => __('media::media.actions.move_to'),
            'delete' => __('media::media.actions.delete'),
            'restore' => __('media::media.actions.restore'),
            'delete_permanently' => __('media::media.actions.delete_permanently'),
            'empty_trash' => __('media::media.actions.empty_trash'),
            'new_folder' => __('media::media.actions.new_folder'),
            'upload' => __('media::media.actions.upload'),
            'open' => __('media::media.actions.open'),
            'edit' => __('media::media.actions.edit'),
            'rename' => __('media::media.actions.rename'),
            'move' => __('media::media.actions.move'),
            'details' => __('media::media.actions.details'),
            'copy_link' => __('media::media.actions.copy_link'),
            'cancel' => __('media::media.actions.cancel'),
            'moving' => __('media::media.messages.moving'),
            'deleting' => __('media::media.messages.deleting'),
            'renaming' => __('media::media.messages.renaming'),
            'uploading' => __('media::media.messages.uploading'),
            'saving' => __('media::media.actions.saving'),
            'save_changes' => __('media::media.actions.save_changes'),
            'link_copied' => __('media::media.messages.link_copied'),
            'copy_failed' => __('media::media.messages.copy_failed'),
            'no_items_found' => __('media::media.messages.no_items_found'),
            'filter_by_type' => __('media::media.messages.filter_by_type'),
            'everything' => __('media::media.messages.everything'),
            'image' => __('media::media.messages.image'),
            'video' => __('media::media.messages.video'),
            'document' => __('media::media.messages.document'),
            'toggle_view' => __('media::media.messages.toggle_view'),
            'grid_size' => __('media::media.actions.grid_size'),
            'rows_per_page' => __('media::media.messages.rows_per_page'),
            'of' => __('media::media.messages.of'),
            'go_to_first' => __('media::media.messages.go_to_first'),
            'go_to_previous' => __('media::media.messages.go_to_previous'),
            'go_to_next' => __('media::media.messages.go_to_next'),
            'go_to_last' => __('media::media.messages.go_to_last'),
            'empty_trash_confirm_title' => __('media::media.messages.empty_trash_confirm_title'),
            'empty_trash_confirm_desc' => __('media::media.messages.empty_trash_confirm_desc'),
            'delete_confirm_title' => __('media::media.messages.delete_confirm_title'),
            'delete_confirm_desc' => __('media::media.messages.delete_confirm_desc'),
            'restore_confirm_title' => __('media::media.messages.restore_confirm_title'),
            'restore_confirm_desc' => __('media::media.messages.restore_confirm_desc'),
            'restoring' => __('media::media.messages.restoring'),
            'delete_permanent_title' => __('media::media.messages.delete_permanent_title'),
            'delete_permanent_desc' => __('media::media.messages.delete_permanent_desc'),
            'upload_title' => __('media::media.messages.upload_title'),
            'upload_description' => __('media::media.messages.upload_description'),
            'upload_files' => __('media::media.messages.upload_files'),
            'drag_drop' => __('media::media.messages.drag_drop'),
            'max_size' => __('media::media.messages.max_size', ['size' => ($chunkUpload['enabled'] ? ($chunkUpload['maxFileSizeMb'] ?? 500) : $maxUploadSize) . 'MB']),
            'start_upload' => __('media::media.messages.start_upload'),
            'create_folder_title' => __('media::media.messages.create_folder_title'),
            'create_folder_desc' => __('media::media.messages.create_folder_desc'),
            'folder_name' => __('media::media.messages.folder_name'),
            'folder_name_placeholder' => __('media::media.messages.folder_name_placeholder'),
            'create_folder' => __('media::media.messages.create_folder'),
            'creating' => __('media::media.messages.creating'),
            'destination_folder' => __('media::media.messages.destination_folder'),
            'move_to_trash' => __('media::media.messages.move_to_trash'),
        ]
    ];
@endphp

<x-layouts.app :breadcrumbs="$breadcrumbsTrail" :title="__('media::media.title')">
    <div
        class="{{ $layoutStyle === 'header' ? 'container my-0 px-0 mx-auto' : 'container-fluid' }}"
        x-data="mediaManagerApp({{ json_encode($appConfig) }})"
        x-init="initApp()"
        @keydown.window.escape="handleEscape()"
    >
        <div class="{{ $layoutStyle === 'header' ? 'p-[1px]' : '' }}">
            <div class="flex overflow-hidden bg-background {{ $layoutStyle === 'header' ? 'h-[calc(94vh-4rem)] rounded-[calc(0.75rem-1px)]' : 'h-[calc(98vh-4rem)] rounded-b-xl' }}">
                
                {{-- 1. Left Collapsible Sidebar --}}
                @include('media-manager::components.sidebar')

                {{-- 2. Main Content Pane --}}
                <div class="flex flex-1 overflow-hidden">
                    <div class="flex flex-1 flex-col overflow-hidden">
                        {{-- Top Toolbar --}}
                        @include('media-manager::components.toolbar')

                        {{-- Breadcrumbs / Path Navigation Bar --}}
                        @include('media-manager::components.breadcrumbs')

                        {{-- Canvas Body (Grid & List Views + Empty State) --}}
                        <div class="flex-1 overflow-auto p-6 relative select-none">
                            @include('media-manager::components.grid-view')
                            @include('media-manager::components.list-view')
                            @include('media-manager::components.empty-state')
                        </div>

                        {{-- Pagination Bar --}}
                        @include('media-manager::components.pagination')
                    </div>

                    {{-- 3. Right Details Drawer (MediaDetails) --}}
                    @include('media-manager::components.media-details')
                </div>

            </div>
        </div>

        {{-- 4. Context Menu (Custom Floating Right-Click Menu) --}}
        @include('media-manager::components.context-menu')

        {{-- 5. Modals & Dialogs --}}
        @include('media-manager::components.dialogs.index')

    </div>

    {{-- 6. Alpine.js Application Logic (mediaManagerApp) --}}
    @include('media-manager::components.scripts')
</x-layouts.app>
