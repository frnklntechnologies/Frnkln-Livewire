@props([
    'id' => 'global-media-picker',
    'type' => 'everything',
    'multiple' => false,
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
@endphp

<div
    id="{{ $id }}"
    x-ignore
    data-alpine-lazy="mediaPicker"
    x-data="mediaPicker({
        pickerId: @js($id),
        isMultiple: @js((bool) $multiple),
        filterType: @js($type),
        csrfToken: @js(csrf_token()),
        urls: @js(['index' => route('media.api.index', [], false), 'store' => route('media.store', [], false), 'createFolder' => route('media.folders.create', [], false)]),
        adminDir: @js($adminDir),
        i18n: @js([
            'upload_success' => __('client.upload_success'),
            'connection_error_upload' => __('client.connection_error_upload'),
            'link_copied' => __('client.link_copied'),
            'deleted_success' => __('client.deleted_success'),
        ]),
    })"
    x-show="isOpen"
    x-cloak
    class="fixed inset-0 z-[70] flex items-center justify-center p-2 sm:p-4 md:p-6"
    @keydown.escape.window="close()"
    @click.window="closeContextMenu()"
>
    {{-- Floating Backdrop --}}
    <div
        class="fixed inset-0 backdrop-blur-sm transition-opacity"
        @click="close()"
    ></div>

    {{-- Dialog Box --}}
    <div
        class="relative w-[95vw] max-w-[95vw] h-[92vh] bg-muted/40 dark:bg-muted/20 text-foreground border border-border/80 rounded-2xl sm:rounded-3xl shadow-2xl p-1.5 sm:p-2 flex flex-col z-10 animate-in fade-in zoom-in-95 duration-150"
        @dragover.prevent="isDragging = true"
        @dragleave.prevent="isDragging = false"
        @drop.prevent="isDragging = false; addFilesToUpload($event.dataTransfer.files); uploadModalOpen = true;"
    >
        <div class="relative flex-1 min-h-0 flex flex-col rounded-xl sm:rounded-2xl bg-card shadow-2xs overflow-hidden">
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-border/80 flex items-center justify-between shrink-0 bg-card">
                <div class="flex items-center gap-3.5">
                    <div class="h-10 w-10 rounded-xl border border-border/80 bg-background flex items-center justify-center shrink-0 shadow-2xs">
                        <x-hugeicons-image-01 class="h-5 w-5 text-foreground" />
                    </div>
                    <div>
                        <h3 class="font-bold text-base leading-tight text-foreground tracking-tight">{{ __('views.ui_media_picker_modal.media_library') }}</h3>
                        <p class="text-xs text-muted-foreground mt-0.5">{{ __('views.ui_media_picker_modal.select_upload_or_organize_your_media') }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    {{-- Action: Upload (Opens Upload Modal) --}}
                    <x-ui.button
                        type="button"
                        @click="openUploadModal()"
                        class="h-9 px-4"
                    >
                        <x-hugeicons-cloud-upload class="h-4 w-4 mr-2" />
                        <span>{{ __('views.ui_media_picker_modal.upload') }}</span>
                    </x-ui.button>

                    {{-- Action: New Folder (Opens Create Folder Modal) --}}
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="newFolderOpen = true; newFolderName = ''"
                        class="h-9 px-4"
                    >
                        <x-hugeicons-folder-add class="h-4 w-4 mr-2" />
                        <span>{{ __('views.ui_media_picker_modal.new_folder') }}</span>
                    </x-ui.button>

                    {{-- Close button --}}
                    <button
                        type="button"
                        @click="close()"
                        class="h-9 w-9 rounded-md hover:bg-accent text-muted-foreground hover:text-foreground flex items-center justify-center cursor-pointer transition ml-1"
                        data-tooltip="{{ __('views.shared.close') }}" aria-label="{{ __('views.shared.close') }}"
                    >
                        <x-hugeicons-cancel-01 class="h-4 w-4" />
                    </button>
                </div>
            </div>

            {{-- Toolbar: Breadcrumbs, Search, Type Filter, View Mode --}}
            <div class="px-6 py-3 border-b border-border/80 bg-background/50 flex flex-wrap items-center justify-between gap-3 shrink-0">
                {{-- Breadcrumbs Navigation --}}
                <nav class="flex items-center gap-1.5 text-xs text-muted-foreground flex-wrap">
                    <button
                        type="button"
                        @click="navigateBreadcrumb(null)"
                        class="hover:text-foreground font-semibold flex items-center gap-1.5 cursor-pointer transition-colors"
                        :class="!currentFolderId ? 'text-foreground font-bold' : ''"
                    >
                        <x-hugeicons-home-01 class="h-4 w-4" />
                        <span>{{ __('views.ui_media_picker_modal.home') }}</span>
                    </button>

                    <template x-for="(b, idx) in breadcrumbs" :key="b.id || idx">
                        <div class="flex items-center gap-1.5">
                            <span class="opacity-40">/</span>
                            <button
                                type="button"
                                @click="navigateBreadcrumb(b)"
                                class="hover:text-foreground font-medium cursor-pointer transition-colors"
                                :class="idx === breadcrumbs.length - 1 ? 'text-foreground font-semibold' : ''"
                                x-text="b.name"
                            ></button>
                        </div>
                    </template>
                </nav>

                {{-- Right Filters --}}
                <div class="flex items-center gap-2.5 ml-auto">
                    {{-- Search --}}
                    <div class="relative w-56 sm:w-64">
                        <x-hugeicons-search-01 class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground pointer-events-none" />
                        <input
                            type="search"
                            placeholder="{{ __('views.ui_media_picker_modal.search_by_name') }}"
                            x-model="search"
                            @input.debounce.350ms="fetchMedia(currentFolderId)"
                            class="w-full h-9 pl-9 pr-3 rounded-md border border-input bg-background text-xs placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-primary shadow-2xs" />
                    </div>

                    {{-- Type Filter --}}
                    <div class="w-36 sm:w-44">
                        <x-ui.combobox
                            x-model="filterType"
                            @change="fetchMedia(currentFolderId)"
                            :options="[
                                ['value' => 'everything', 'label' => __('client.media_all_types')],
                                ['value' => 'image', 'label' => __('client.media_images')],
                                ['value' => 'document', 'label' => __('client.media_documents')],
                                ['value' => 'video', 'label' => __('client.media_videos')],
                            ]"
                            :searchable="false"
                            class="h-9 text-xs"
                        />
                    </div>

                    {{-- View Mode Toggle --}}
                    <div class="flex items-center border border-border/80 rounded-md p-0.5 bg-muted/40 shadow-2xs">
                        <button
                            type="button"
                            @click="viewMode = 'grid'"
                            :class="viewMode === 'grid' ? 'bg-background text-foreground shadow-2xs border border-border/60' : 'text-muted-foreground hover:text-foreground'"
                            class="h-8 w-8 flex items-center justify-center rounded-sm transition cursor-pointer"
                            data-tooltip="{{ __('views.ui_media_picker_modal.grid_view') }}" aria-label="{{ __('views.ui_media_picker_modal.grid_view') }}"
                        >
                            <x-hugeicons-dashboard-square-01 class="h-4 w-4" />
                        </button>
                        <button
                            type="button"
                            @click="viewMode = 'list'"
                            :class="viewMode === 'list' ? 'bg-background text-foreground shadow-2xs border border-border/60' : 'text-muted-foreground hover:text-foreground'"
                            class="h-8 w-8 flex items-center justify-center rounded-lg transition cursor-pointer"
                            data-tooltip="{{ __('views.ui_media_picker_modal.list_view') }}" aria-label="{{ __('views.ui_media_picker_modal.list_view') }}"
                        >
                            <x-hugeicons-list-view class="h-4 w-4" />
                        </button>
                    </div>
                </div>
            </div>

            {{-- Drag & Drop Overlay Indicator --}}
            <div
                x-show="isDragging"
                x-cloak
                class="absolute inset-0 bg-primary/10 backdrop-blur-xs border-2 border-dashed border-primary z-20 flex flex-col items-center justify-center gap-3 pointer-events-none"
            >
                <div class="w-16 h-16 rounded-full bg-primary/20 text-primary flex items-center justify-center animate-bounce">
                    <x-hugeicons-cloud-upload class="h-8 w-8" />
                </div>
                <p class="font-bold text-base text-primary">{{ __('views.ui_media_picker_modal.drop_files_here_to_upload_immediately') }}</p>
            </div>

            {{-- Content Area: Folders & Media Grid --}}
            <div class="flex-1 overflow-y-auto p-6 space-y-6 sidebar-scrollbar">
                {{-- Loading Skeletons --}}
                <template x-if="loading">
                    <div class="space-y-8 animate-pulse">
                        <div>
                            <x-ui.skeleton class="mb-4 h-4 w-20 rounded" />
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                                @for($i = 0; $i < 8; $i++)
                                    <div class="flex items-center gap-2.5 rounded-xl border bg-card p-2.5">
                                        <div class="pl-3"><x-ui.skeleton class="h-6 w-6 rounded" /></div>
                                        <x-ui.skeleton class="h-3.5 w-24 rounded" />
                                    </div>
                                @endfor
                            </div>
                        </div>
                        <div>
                            <x-ui.skeleton class="mb-4 h-4 w-24 rounded" />
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                                @for($i = 0; $i < 16; $i++)
                                    <div class="flex flex-col gap-2 rounded-xl border bg-card p-2.5">
                                        <x-ui.skeleton class="aspect-square w-full rounded-md" />
                                        <div class="space-y-1 px-1">
                                            <x-ui.skeleton class="h-3.5 w-3/4 rounded" />
                                            <x-ui.skeleton class="h-3 w-1/2 rounded" />
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Main Items Display (same cards as the Media page grid at its compact size) --}}
                <div x-show="!loading" class="space-y-8">
                    {{-- Folders Section (Grid View) --}}
                    <template x-if="folders.length > 0 && viewMode === 'grid'">
                        <div>
                            <h2 class="mb-4 text-sm font-semibold tracking-tight">{{ __('views.ui_media_picker_modal.folders') }}</h2>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                                <template x-for="folder in folders" :key="folder.id || folder.uuid">
                                    <div
                                        @click="openFolder(folder)"
                                        @contextmenu.prevent.stop="openContextMenu($event, folder, 'folder')"
                                        class="group relative flex cursor-pointer items-center gap-2.5 rounded-xl border bg-card p-2.5 text-xs transition-all duration-200 select-none hover:bg-accent/50 hover:shadow-sm"
                                    >
                                        <template x-if="folder.is_favorite">
                                            <div class="absolute top-2 right-2 z-10 p-1 text-amber-500">
                                                <x-hugeicons-star class="h-4 w-4 fill-amber-500 text-amber-500" />
                                            </div>
                                        </template>

                                        <div class="pl-3">
                                            <x-hugeicons-folder-01 class="h-6 w-6 text-amber-400 pointer-events-none" />
                                        </div>
                                        <span class="font-medium truncate pr-6" x-text="folder.name"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- Files Section: Grid View --}}
                    <template x-if="viewMode === 'grid'">
                        <div>
                            <template x-if="items.length > 0">
                                <div>
                                <h2 class="mb-4 text-sm font-semibold tracking-tight">{{ __('views.ui_media_picker_modal.files') }}</h2>
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                                    <template x-for="file in items" :key="file.id || file.uuid || file.url">
                                        <div
                                            @click="selectItem(file)"
                                            @dblclick.stop="insertItem(file)"
                                            @contextmenu.prevent.stop="openContextMenu($event, file, 'file')"
                                            class="group relative cursor-pointer rounded-xl border bg-card p-2.5 transition-all duration-200 select-none hover:bg-accent/50 hover:shadow-sm"
                                            :class="isItemSelected(file) ? 'border-primary bg-accent ring-2 ring-primary shadow-sm' : ''"
                                        >
                                            {{-- Top-left selection checkbox --}}
                                            <div
                                                @click.stop
                                                class="absolute left-2 top-2 z-10 transition-opacity"
                                                :class="isItemSelected(file) ? 'opacity-100' : 'opacity-0 group-hover:opacity-100'"
                                            >
                                                <x-ui.checkbox
                                                    x-bind:checked="isItemSelected(file)"
                                                    @change="selectItem(file)"
                                                    class="bg-background/90 backdrop-blur-xs" />
                                            </div>

                                            {{-- Top-right favorite star --}}
                                            <template x-if="file.is_favorite">
                                                <div class="absolute top-2 right-2 z-10 p-1 text-amber-500">
                                                    <x-hugeicons-star class="h-4 w-4 fill-amber-500 text-amber-500" />
                                                </div>
                                            </template>

                                            <div class="flex flex-col gap-2">
                                                <div class="aspect-square w-full overflow-hidden rounded-md bg-muted/50">
                                                    <template x-if="file.type === 'image' || file.mime_type?.startsWith('image/') || file.url?.match(/\.(jpeg|jpg|gif|png|webp|svg)$/i)">
                                                        <img
                                                            :src="file.url || ('/storage/' + file.path)"
                                                            :alt="file.name"
                                                            draggable="false"
                                                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105 pointer-events-none"
                                                            loading="lazy" />
                                                    </template>
                                                    <template x-if="file.type === 'video'">
                                                        <div class="flex h-full w-full items-center justify-center text-muted-foreground pointer-events-none">
                                                            <x-hugeicons-video class="h-10 w-10" />
                                                        </div>
                                                    </template>
                                                    <template x-if="file.type !== 'video' && !(file.type === 'image' || file.mime_type?.startsWith('image/') || file.url?.match(/\.(jpeg|jpg|gif|png|webp|svg)$/i))">
                                                        <div class="flex h-full w-full items-center justify-center text-muted-foreground pointer-events-none">
                                                            <x-hugeicons-file-01 class="h-10 w-10" />
                                                        </div>
                                                    </template>
                                                </div>

                                                <div class="space-y-1 px-1">
                                                    <p class="truncate text-xs font-semibold leading-tight" x-tooltip="file.name" x-text="file.name"></p>
                                                    <p class="text-[11px] text-muted-foreground" x-text="formatSize(file.size)"></p>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                                </div>
                            </template>

                            {{-- Empty Files State --}}
                            <template x-if="items.length === 0 && folders.length === 0">
                                <div class="text-center py-20 text-muted-foreground border-2 border-dashed border-border/80 rounded-2xl bg-muted/10 space-y-3">
                                    <div class="w-12 h-12 rounded-2xl bg-muted/60 text-muted-foreground flex items-center justify-center mx-auto">
                                        <x-hugeicons-image-01 class="h-6 w-6 stroke-1 opacity-60" />
                                    </div>
                                    <div>
                                        <p class="font-medium text-sm text-foreground">{{ __('views.ui_media_picker_modal.no_files_in_this_folder') }}</p>
                                        <p class="text-xs text-muted-foreground mt-0.5">{{ __('views.ui_media_picker_modal.drag_and_drop_files_here_or') }}</p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Files Section: List View --}}
                    <template x-if="viewMode === 'list'">
                        <div class="space-y-4">
                            {{-- Folders in List View --}}
                            <template x-if="folders.length > 0">
                                <div class="space-y-2">
                                    <template x-for="folder in folders" :key="folder.id || folder.uuid">
                                        <div
                                            @click="openFolder(folder)"
                                            @contextmenu.prevent.stop="openContextMenu($event, folder, 'folder')"
                                            class="flex items-center gap-3 p-3 rounded-xl border border-border/80 bg-card hover:bg-muted/40 transition cursor-pointer select-none"
                                        >
                                            <x-hugeicons-folder-02 class="h-5 w-5 text-amber-500 shrink-0" />
                                            <span class="text-sm font-semibold text-foreground truncate flex-1" x-text="folder.name"></span>
                                            <span class="text-xs text-muted-foreground uppercase font-mono">{{ __('views.ui_media_picker_modal.folder') }}</span>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- Files in List View --}}
                            <template x-if="items.length > 0">
                                <div class="rounded-2xl bg-card overflow-hidden shadow-2xs">
                                    <table class="w-full text-left text-xs">
                                        <thead class="bg-muted/40 border-b border-border/80 text-muted-foreground uppercase font-medium">
                                            <tr>
                                                <th class="py-2.5 px-4">{{ __('views.ui_media_picker_modal.name') }}</th>
                                                <th class="py-2.5 px-3">{{ __('views.ui_media_picker_modal.type') }}</th>
                                                <th class="py-2.5 px-3">{{ __('views.ui_media_picker_modal.size') }}</th>
                                                <th class="py-2.5 px-4 text-right">{{ __('views.ui_media_picker_modal.date') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-border/60">
                                            <template x-for="file in items" :key="file.id || file.uuid || file.url">
                                                <tr
                                                    @click="selectItem(file)"
                                                    @dblclick.stop="insertItem(file)"
                                                    @contextmenu.prevent.stop="openContextMenu($event, file, 'file')"
                                                    class="hover:bg-muted/40 transition-colors cursor-pointer select-none"
                                                    :class="isItemSelected(file) ? 'bg-primary/5 text-primary' : ''"
                                                >
                                                    <td class="py-2.5 px-4 font-medium flex items-center gap-3 text-foreground">
                                                        <div class="w-8 h-8 rounded-lg bg-muted/60 overflow-hidden flex items-center justify-center shrink-0 border border-border/60">
                                                            <template x-if="file.type === 'image' || file.mime_type?.startsWith('image/')">
                                                                <img :src="file.url || ('/storage/' + file.path)" :alt="file.name" class="w-full h-full object-cover">
                                                            </template>
                                                            <template x-if="!(file.type === 'image' || file.mime_type?.startsWith('image/'))">
                                                                <x-hugeicons-file-01 class="h-4 w-4 text-muted-foreground" />
                                                            </template>
                                                        </div>
                                                        <span class="truncate max-w-sm" x-text="file.name"></span>
                                                    </td>
                                                    <td class="py-2.5 px-3 uppercase font-mono text-[11px] text-muted-foreground" x-text="file.type || (file.name || '').split('.').pop()"></td>
                                                    <td class="py-2.5 px-3 text-muted-foreground" x-text="formatSize(file.size)"></td>
                                                    <td class="py-2.5 px-4 text-right text-muted-foreground" x-text="file.created_at ? new Date(file.created_at).toLocaleDateString('pt-BR') : '-'"></td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-4 border-t border-border/80 bg-card flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <template x-if="isMultiple && selectedItems.length > 0">
                        <span class="text-xs font-medium text-foreground" x-text="selectedItems.length + ' item(s) selecionado(s)'"></span>
                    </template>
                    <template x-if="!isMultiple && selectedItem">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg border border-border overflow-hidden bg-muted shrink-0">
                                <img :src="selectedItem.url || ('/storage/' + selectedItem.path)" alt="{{ __('client.preview') }}" class="w-full h-full object-cover" />
                            </div>
                            <span class="text-xs text-foreground font-semibold truncate max-w-xs" x-text="selectedItem.name"></span>
                            <span class="text-xs text-muted-foreground" x-text="'(' + formatSize(selectedItem.size) + ')'"></span>
                        </div>
                    </template>
                    <template x-if="(!isMultiple && !selectedItem) || (isMultiple && selectedItems.length === 0)">
                        <span class="text-xs text-muted-foreground" x-text="items.length + ' arquivo(s) encontrado(s)'"></span>
                    </template>
                </div>

                <div class="flex items-center gap-3">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="close()"
                        class="h-9 px-4"
                    >
                        <span>{{ __('views.shared.cancel') }}</span>
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        x-bind:disabled="isMultiple ? selectedItems.length === 0 : !selectedItem"
                        @click="confirmSelection()"
                        class="h-9 px-4"
                    >
                        <x-hugeicons-tick-02 class="h-4 w-4 mr-2" />
                        <span x-text="isMultiple && selectedItems.length > 1 ? ('Inserir (' + selectedItems.length + ') Mídias') : 'Inserir Mídia Selecionada'"></span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL 1: Create Folder Dialog --}}
    <template x-teleport="body">
        <div x-show="newFolderOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/10 backdrop-blur-xs transition-opacity" @click="newFolderOpen = false"></div>
            <div
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-[500px] rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                @click.stop
            >
                <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                    <button
                        type="button"
                        @click="newFolderOpen = false"
                        class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-10 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors"
                        aria-label="{{ __('views.shared.close') }}"
                    >
                        <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                    </button>
                    <div class="flex flex-col gap-1.5 text-left pr-7">
                        <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground">{{ __('views.ui_media_picker_modal.create_folder') }}</h3>
                        <p class="text-sm text-muted-foreground">{{ __('views.ui_media_picker_modal.create_a_new_folder_to_organize') }}</p>
                    </div>
                    <div class="space-y-2 py-2">
                        <label for="picker_new_folder_name" class="block text-sm font-medium text-foreground">{{ __('views.ui_media_picker_modal.folder_name') }}</label>
                        <input
                            id="picker_new_folder_name"
                            type="text"
                            x-model="newFolderName"
                            @keydown.enter.prevent="createFolder()"
                            placeholder="{{ __('views.ui_media_picker_modal.enter_the_folder_name') }}"
                            class="w-full h-9 px-3 text-sm rounded-md border border-input bg-background text-foreground focus:outline-none focus:ring-1 focus:ring-primary shadow-xs"
                            autofocus />
                    </div>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="newFolderOpen = false; newFolderName = ''"
                    >
                        <span>{{ __('views.shared.cancel') }}</span>
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        @click="createFolder()"
                        x-bind:disabled="!newFolderName.trim()"
                    >
                        <x-hugeicons-folder-add class="h-4 w-4 mr-2" />
                        <span>{{ __('views.ui_media_picker_modal.create_folder') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL 2: Upload Files Dialog --}}
    <template x-teleport="body">
        <div x-show="uploadModalOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/10 backdrop-blur-xs transition-opacity" @click="if(!isUploading) uploadModalOpen = false"></div>
            <div
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-[580px] rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                @click.stop
            >
                <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                    <button
                        type="button"
                        @click="if(!isUploading) uploadModalOpen = false"
                        class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-10 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors"
                        aria-label="{{ __('views.shared.close') }}"
                    >
                        <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                    </button>
                    <div class="flex flex-col gap-1.5 text-left pr-7">
                        <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground">{{ __('views.ui_media_picker_modal.file_upload') }}</h3>
                        <p class="text-sm text-muted-foreground">{{ __('views.ui_media_picker_modal.drag_and_drop_files_here_or_2') }}</p>
                    </div>

                    {{-- Dropzone Area --}}
                    <div
                        @dragover.prevent="isDragOverUploadZone = true"
                        @dragleave.prevent="isDragOverUploadZone = false"
                        @drop.prevent="isDragOverUploadZone = false; addFilesToUpload($event.dataTransfer.files)"
                        :class="isDragOverUploadZone ? 'border-primary bg-primary/10' : 'border-muted-foreground/25 hover:border-primary/50'"
                        class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed p-6 text-center transition-colors cursor-pointer bg-muted/20"
                        @click="$refs.uploadModalInput.click()"
                    >
                        <x-hugeicons-cloud-upload class="h-10 w-10 text-muted-foreground mb-2" />
                        <p class="text-sm font-medium text-foreground">
                            <span class="text-primary hover:underline font-semibold">{{ __('views.ui_media_picker_modal.choose_files') }}</span> {{ __('views.ui_media_picker_modal.or_drag_and_drop_here') }}
                        </p>
                        <p class="text-xs text-muted-foreground mt-1">
                            {{ __('views.ui_media_picker_modal.maximum_allowed_size') }} <span x-text="maxUploadSizeMb + 'MB'"></span>
                        </p>
                        <input
                            x-ref="uploadModalInput"
                            type="file"
                            multiple
                            class="hidden"
                            @change="addFilesToUpload($event.target.files); $event.target.value = ''"
                        />
                    </div>

                    {{-- Files List Queue --}}
                    <template x-if="filesToUpload.length > 0">
                        <div class="space-y-2 max-h-48 overflow-y-auto sidebar-scrollbar pr-1">
                            <div class="flex items-center justify-between text-xs font-semibold text-muted-foreground">
                                <span>{{ __('views.ui_media_picker_modal.selected_files') }}<span x-text="filesToUpload.length"></span>)</span>
                                <button type="button" @click="filesToUpload = []" class="text-destructive hover:underline cursor-pointer">{{ __('views.ui_media_picker_modal.clear_all') }}</button>
                            </div>
                            <template x-for="(file, idx) in filesToUpload" :key="idx">
                                <div class="flex items-center justify-between p-2.5 rounded-lg border border-border/80 bg-background text-xs">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <x-hugeicons-file-01 class="h-4 w-4 text-muted-foreground shrink-0" />
                                        <span class="font-medium text-foreground truncate max-w-[260px] sm:max-w-xs" x-text="file.name"></span>
                                        <span class="text-muted-foreground shrink-0" x-text="'(' + (file.size / 1024 / 1024).toFixed(2) + ' MB)'"></span>
                                    </div>
                                    <button
                                        type="button"
                                        @click="removeFileFromUpload(idx)"
                                        class="p-1 rounded-md text-muted-foreground hover:text-destructive hover:bg-muted cursor-pointer transition-colors"
                                        data-tooltip="{{ __('views.shared.remove') }}" aria-label="{{ __('views.shared.remove') }}"
                                    >
                                        <x-hugeicons-cancel-01 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Uploading Progress Bar --}}
                    <div x-show="isUploading" x-cloak class="space-y-1.5 rounded-lg bg-muted/40 p-3 border border-primary/20">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-foreground truncate" x-text="statusMessage || 'Enviando arquivos...'"></span>
                            <span class="font-mono text-muted-foreground" x-text="uploadProgress + '%'"></span>
                        </div>
                        <div class="h-2 w-full bg-secondary rounded-full overflow-hidden">
                            <div class="h-full bg-primary rounded-full transition-all duration-300" :style="'width: ' + uploadProgress + '%'"></div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="uploadModalOpen = false; filesToUpload = []"
                        x-bind:disabled="isUploading"
                    >
                        <span>{{ __('views.shared.cancel') }}</span>
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        @click="submitUpload()"
                        x-bind:disabled="filesToUpload.length === 0 || isUploading"
                    >
                        <x-hugeicons-cloud-upload class="h-4 w-4 mr-2" />
                        <span x-text="isUploading ? 'Enviando...' : 'Iniciar Upload'"></span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL 3: Rename Dialog --}}
    <template x-teleport="body">
        <div x-show="renameModalOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/10 backdrop-blur-xs transition-opacity" @click="renameModalOpen = false"></div>
            <div
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-[460px] rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                @click.stop
            >
                <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col gap-1.5 text-left">
                        <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground" x-text="renameType === 'folder' ? 'Renomear Pasta' : 'Renomear Arquivo'"></h3>
                        <p class="text-sm text-muted-foreground">{{ __('views.ui_media_picker_modal.change_the_name_displayed_for_this') }}</p>
                    </div>
                    <div class="space-y-2 py-2">
                        <label class="block text-sm font-medium text-foreground">{{ __('views.ui_media_picker_modal.new_name') }}</label>
                        <input
                            type="text"
                            x-model="renameNewName"
                            @keydown.enter.prevent="executeRename()"
                            class="w-full h-9 px-3 text-sm rounded-md border border-input bg-background text-foreground focus:outline-none focus:ring-1 focus:ring-primary shadow-xs"
                            autofocus />
                    </div>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="renameModalOpen = false"
                    >
                        <span>{{ __('views.shared.cancel') }}</span>
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        @click="executeRename()"
                        x-bind:disabled="!renameNewName.trim()"
                    >
                        <x-hugeicons-pencil-edit-01 class="h-4 w-4 mr-2" />
                        <span>{{ __('views.ui_media_picker_modal.save') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL 4: Move Item Dialog --}}
    <template x-teleport="body">
        <div x-show="moveModalOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/10 backdrop-blur-xs transition-opacity" @click="moveModalOpen = false"></div>
            <div
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-[480px] rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                @click.stop
            >
                <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col gap-1.5 text-left">
                        <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground">{{ __('views.ui_media_picker_modal.move_to_folder') }}</h3>
                        <p class="text-sm text-muted-foreground">{{ __('views.ui_media_picker_modal.select_the_destination_for_this_item') }}</p>
                    </div>
                    <div class="space-y-2 py-2">
                        <label class="block text-sm font-medium text-foreground">{{ __('views.ui_media_picker_modal.destination_folder') }}</label>
                        <div
                            class="relative w-full"
                            x-data="{
                                open: false,
                                get selectedLabel() {
                                    if (!moveTargetFolderId) return '📁 Pasta Raiz (Início)';
                                    const f = (allFolders || []).find(x => String(x.uuid || x.id) === String(moveTargetFolderId));
                                    return f ? '📁 ' + f.name : '📁 Pasta Raiz (Início)';
                                }
                            }"
                            @click.away="open = false"
                        >
                            <button
                                type="button"
                                @click="open = !open"
                                class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-ring text-left transition-colors cursor-pointer"
                            >
                                <span class="truncate flex items-center gap-2 flex-1 mr-2 text-foreground font-medium" x-text="selectedLabel"></span>
                                <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50" />
                            </button>
                            <div
                                x-show="open"
                                x-cloak
                                class="absolute left-0 top-full mt-1.5 w-full min-w-[200px] rounded-lg border border-border bg-popover text-popover-foreground shadow-lg z-50 overflow-hidden"
                            >
                                <div class="max-h-60 overflow-y-auto p-1 text-sm space-y-0.5">
                                    <button
                                        type="button"
                                        @click="moveTargetFolderId = ''; open = false"
                                        class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground outline-none transition-colors hover:bg-accent hover:text-accent-foreground text-left"
                                        :class="!moveTargetFolderId ? 'bg-primary/10 text-primary font-medium' : ''"
                                    >
                                        <div class="w-4 h-4 mr-2 flex items-center justify-center shrink-0">
                                            <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="!moveTargetFolderId" />
                                        </div>
                                        <span class="flex-1 truncate">{{ __('views.ui_media_picker_modal.root_folder_home') }}</span>
                                    </button>
                                    <template x-for="f in allFolders" :key="f.id || f.uuid">
                                        <button
                                            type="button"
                                            @click="moveTargetFolderId = String(f.uuid || f.id); open = false"
                                            class="relative flex w-full cursor-pointer select-none items-center rounded-md px-2 py-1.5 text-foreground outline-none transition-colors hover:bg-accent hover:text-accent-foreground text-left"
                                            :class="String(moveTargetFolderId) === String(f.uuid || f.id) ? 'bg-primary/10 text-primary font-medium' : ''"
                                        >
                                            <div class="w-4 h-4 mr-2 flex items-center justify-center shrink-0">
                                                <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="String(moveTargetFolderId) === String(f.uuid || f.id)" />
                                            </div>
                                            <span class="flex-1 truncate" x-text="'📁 ' + f.name"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                    <x-ui.button
                        type="button"
                        variant="outline"
                        @click="moveModalOpen = false"
                    >
                        <span>{{ __('views.shared.cancel') }}</span>
                    </x-ui.button>
                    <x-ui.button
                        type="button"
                        @click="executeMove()"
                    >
                        <x-hugeicons-folder-export class="h-4 w-4 mr-2" />
                        <span>{{ __('views.ui_media_picker_modal.move') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL 5: Delete Confirm Dialog --}}
    <template x-teleport="body">
        <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/10 backdrop-blur-xs transition-opacity" @click="deleteModalOpen = false"></div>
            <div
                class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none backdrop-blur-sm overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground gap-3.5 p-1.5 sm:p-2"
                @click.stop
            >
                <div class="relative rounded-xl border border-border/80 bg-card p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="h-10 w-10 rounded-full bg-destructive/10 text-destructive flex items-center justify-center shrink-0">
                            <x-hugeicons-delete-02 class="h-5 w-5" />
                        </div>
                        <div class="space-y-1">
                            <h3 class="font-bold text-base text-foreground" x-text="deleteType === 'folder' ? 'Excluir Pasta' : 'Excluir Arquivo'"></h3>
                            <p class="text-xs text-muted-foreground leading-relaxed">
                                {{ __('views.ui_media_picker_modal.are_you_sure_you_want_to') }} <strong class="text-foreground" x-text="deleteItem?.name"></strong>{{ __('views.ui_media_picker_modal.this_action_will_move_the_item') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 px-1 pb-1">
                    <x-ui.button type="button" variant="outline" @click="deleteModalOpen = false">
                        <span>{{ __('views.shared.cancel') }}</span>
                    </x-ui.button>
                    <x-ui.button type="button" variant="destructive" @click="executeDelete()">
                        <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                        <span>{{ __('views.shared.delete') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </template>

    {{-- ContextMenu Flutuante Radix Parity --}}
    <template x-teleport="body">
        <div
            x-show="contextMenu.open"
            x-cloak
            @click.outside="closeContextMenu()"
            @keydown.escape.window="closeContextMenu()"
            :style="`top: ${contextMenu.y}px; left: ${contextMenu.x}px;`"
            class="fixed z-50 w-52 rounded-xl border border-border/80 bg-popover/95 backdrop-blur-md p-1.5 shadow-xl text-popover-foreground text-xs select-none animate-in fade-in zoom-in-95 duration-100"
            @click.stop
        >
            <template x-if="contextMenu.type === 'file' && contextMenu.item">
                <div class="space-y-0.5">
                    <button
                        type="button"
                        @click="copyLink(contextMenu.item.url || ('/storage/' + contextMenu.item.path))"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-accent hover:text-accent-foreground cursor-pointer transition-colors"
                    >
                        <x-hugeicons-copy-01 class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('views.ui_media_picker_modal.copy_link') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="downloadItem(contextMenu.item)"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-accent hover:text-accent-foreground cursor-pointer transition-colors"
                    >
                        <x-hugeicons-download-01 class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('views.ui_media_picker_modal.download') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="openRename(contextMenu.item, 'file')"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-accent hover:text-accent-foreground cursor-pointer transition-colors"
                    >
                        <x-hugeicons-pencil-edit-01 class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('views.ui_media_picker_modal.rename') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="openMove(contextMenu.item, 'file')"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-accent hover:text-accent-foreground cursor-pointer transition-colors"
                    >
                        <x-hugeicons-folder-export class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('views.ui_media_picker_modal.move') }}</span>
                    </button>
                    <div class="h-px bg-border/60 my-1"></div>
                    <button
                        type="button"
                        @click="openDelete(contextMenu.item, 'file')"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left text-destructive hover:bg-destructive/10 cursor-pointer transition-colors"
                    >
                        <x-hugeicons-delete-02 class="h-4 w-4 shrink-0 text-destructive" />
                        <span>{{ __('views.shared.delete') }}</span>
                    </button>
                </div>
            </template>

            <template x-if="contextMenu.type === 'folder' && contextMenu.item">
                <div class="space-y-0.5">
                    <button
                        type="button"
                        @click="openFolder(contextMenu.item); closeContextMenu()"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-accent hover:text-accent-foreground cursor-pointer transition-colors"
                    >
                        <x-hugeicons-folder-02 class="h-4 w-4 shrink-0 text-amber-500" />
                        <span>{{ __('views.ui_media_picker_modal.open_folder') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="openRename(contextMenu.item, 'folder')"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-accent hover:text-accent-foreground cursor-pointer transition-colors"
                    >
                        <x-hugeicons-pencil-edit-01 class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('views.ui_media_picker_modal.rename') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="openMove(contextMenu.item, 'folder')"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-accent hover:text-accent-foreground cursor-pointer transition-colors"
                    >
                        <x-hugeicons-folder-export class="h-4 w-4 shrink-0 text-muted-foreground" />
                        <span>{{ __('views.ui_media_picker_modal.move') }}</span>
                    </button>
                    <div class="h-px bg-border/60 my-1"></div>
                    <button
                        type="button"
                        @click="openDelete(contextMenu.item, 'folder')"
                        class="w-full flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left text-destructive hover:bg-destructive/10 cursor-pointer transition-colors"
                    >
                        <x-hugeicons-delete-02 class="h-4 w-4 shrink-0 text-destructive" />
                        <span>{{ __('views.shared.delete') }}</span>
                    </button>
                </div>
            </template>
        </div>
    </template>
</div>
