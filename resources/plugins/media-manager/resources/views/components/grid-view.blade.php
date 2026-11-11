{{-- Grid Mode --}}
<div x-show="viewMode === 'grid' && (config.files.length > 0 || config.folders.length > 0)" class="space-y-8">
    {{-- Folders in Grid --}}
    <template x-if="config.folders.length > 0">
        <div>
            <h2 class="mb-4 text-sm font-semibold tracking-tight" x-text="config.translations.folders"></h2>
            <div :class="folderGridColsClass()">
                <template x-for="folder in config.folders" :key="'grid-folder-' + (folder.uuid || folder.id)">
                    <div
                        class="group relative isolate flex cursor-pointer items-center rounded-xl border bg-card transition-all duration-200 hover:bg-accent/50 hover:shadow-sm"
                        :class="folderCardClass(folder)"
                        @click="goToFolder(folder)"
                        @contextmenu.prevent="openContextMenu($event, folder, 'folder')"
                        :draggable="!config.isTrash && config.permissions.foldersEdit"
                        @dragstart="handleDragStart($event, folder, 'folder')"
                        @dragend="handleDragEnd()"
                        @dragover.prevent="handleDragOver($event, folder.id)"
                        @dragleave="handleDragLeave()"
                        @drop.prevent="handleDrop($event, folder.id)"
                    >
                        {{-- Top-left checkbox --}}
                        <div
                            @click.stop
                            class="absolute top-2 left-2 z-2 transition-opacity"
                            :class="isItemSelected(folder, 'folder') ? 'opacity-100' : 'opacity-0 group-hover:opacity-100'"
                        >
                            <x-ui.checkbox
                                x-bind:checked="isItemSelected(folder, 'folder')"
                                @change="toggleItemSelection(folder, 'folder')"
                                class="bg-background/90 backdrop-blur-xs" />
                        </div>

                        {{-- Top-right favorite star --}}
                        <template x-if="!config.isTrash && config.permissions.filesEdit">
                            <div
                                @click.stop="toggleFavorite(folder, 'folder')"
                                class="absolute top-2 right-2 z-2 p-1 rounded-md transition-all cursor-pointer"
                                :class="folder.is_favorite ? 'text-amber-500 opacity-100' : 'text-muted-foreground opacity-0 group-hover:opacity-100 hover:text-amber-500'"
                                x-tooltip="folder.is_favorite ? config.translations.unfavorite : config.translations.favorite"
                            >
                                <x-hugeicons-star class="h-4 w-4" ::class="folder.is_favorite ? 'text-amber-500 fill-amber-500' : ''" />
                            </div>
                        </template>

                        {{-- Folder Icon --}}
                        <div
                            :class="gridSize <= 2 ? 'pl-3' : 'pl-6'"
                            class="cursor-grab active:cursor-grabbing select-none"
                        >
                            <x-hugeicons-folder-01 class="text-amber-400 pointer-events-none select-none" ::class="folderIconSizeClass()" />
                        </div>
                        <span class="font-medium truncate pr-6 select-none" x-text="folder.name"></span>
                    </div>
                </template>
            </div>
        </div>
    </template>

    {{-- Files in Grid --}}
    <template x-if="config.files.length > 0">
        <div>
            <h2 class="mb-4 text-sm font-semibold tracking-tight" x-text="config.translations.files"></h2>
            <div :class="fileGridColsClass()">
                <template x-for="file in config.files" :key="'grid-file-' + (file.uuid || file.id)">
                    <div
                        class="group relative isolate cursor-pointer rounded-xl border bg-card transition-all duration-200 hover:bg-accent/50 hover:shadow-sm"
                        :class="fileCardClass(file)"
                        @click="selectDetail(file)"
                        @contextmenu.prevent="openContextMenu($event, file, 'file')"
                        :draggable="!config.isTrash && config.permissions.filesEdit"
                        @dragstart="handleDragStart($event, file, 'file')"
                        @dragend="handleDragEnd()"
                    >
                        {{-- Top-left checkbox --}}
                        <div
                            @click.stop
                            class="absolute left-2 top-2 z-2 transition-opacity"
                            :class="isItemSelected(file, 'file') ? 'opacity-100' : 'opacity-0 group-hover:opacity-100'"
                        >
                            <x-ui.checkbox
                                x-bind:checked="isItemSelected(file, 'file')"
                                @change="toggleItemSelection(file, 'file')"
                                class="bg-background/90 backdrop-blur-xs" />
                        </div>

                        {{-- Top-right favorite star --}}
                        <template x-if="!config.isTrash && config.permissions.filesEdit">
                            <div
                                @click.stop="toggleFavorite(file, 'file')"
                                class="absolute top-2 right-2 z-2 p-1 rounded-md transition-all cursor-pointer"
                                :class="file.is_favorite ? 'text-amber-500 opacity-100' : 'text-muted-foreground opacity-0 group-hover:opacity-100 hover:text-amber-500'"
                                x-tooltip="file.is_favorite ? config.translations.unfavorite : config.translations.favorite"
                            >
                                <x-hugeicons-star class="h-4 w-4" ::class="file.is_favorite ? 'text-amber-500 fill-amber-500' : ''" />
                            </div>
                        </template>

                        {{-- Content block --}}
                        <div class="flex flex-col gap-2">
                            <div
                                :class="fileImageContainerClass()"
                                class="cursor-grab active:cursor-grabbing select-none overflow-hidden"
                            >
                                <template x-if="file.type === 'image'">
                                    <img
                                        :src="file.url"
                                        :alt="file.name"
                                        draggable="false"
                                        class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105 pointer-events-none select-none" />
                                </template>
                                <template x-if="file.type === 'video'">
                                    <div class="flex h-full w-full items-center justify-center text-muted-foreground pointer-events-none select-none">
                                        <x-hugeicons-video class="h-10 w-10" />
                                    </div>
                                </template>
                                <template x-if="file.type !== 'image' && file.type !== 'video'">
                                    <div class="flex h-full w-full items-center justify-center text-muted-foreground pointer-events-none select-none">
                                        <x-hugeicons-file-01 class="h-10 w-10" />
                                    </div>
                                </template>
                            </div>

                            <div class="space-y-1 px-1">
                                <p :class="fileTitleClass()" x-tooltip="file.name" x-text="file.name"></p>
                                <p :class="fileSizeClass()" x-text="formatFileSize(file.size)"></p>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
