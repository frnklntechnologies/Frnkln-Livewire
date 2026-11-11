{{-- List Mode --}}
<div x-show="viewMode === 'list' && (config.files.length > 0 || config.folders.length > 0)" class="space-y-2">
    {{-- Folders in List --}}
    <template x-for="folder in config.folders" :key="'list-folder-' + (folder.uuid || folder.id)">
        <div
            class="group flex cursor-pointer items-center gap-4 rounded-xl border bg-card/60 p-3.5 transition-all duration-200 hover:bg-accent/50 hover:border-border hover:shadow-sm mb-2 select-none cursor-grab active:cursor-grabbing"
            :class="folderListRowClass(folder)"
            @click="goToFolder(folder)"
            @contextmenu.prevent="openContextMenu($event, folder, 'folder')"
            :draggable="!config.isTrash && config.permissions.foldersEdit"
            @dragstart="handleDragStart($event, folder, 'folder')"
            @dragend="handleDragEnd()"
            @dragover.prevent="handleDragOver($event, folder.id)"
            @dragleave="handleDragLeave()"
            @drop.prevent="handleDrop($event, folder.id)"
        >
            <div @click.stop class="shrink-0">
                <x-ui.checkbox
                    x-bind:checked="isItemSelected(folder, 'folder')"
                    @change="toggleItemSelection(folder, 'folder')" />
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-amber-500/10 border border-amber-500/20 group-hover:bg-amber-500/15 group-hover:border-amber-500/30 transition-colors shrink-0">
                <x-hugeicons-folder-01 class="h-6 w-6 text-amber-400 pointer-events-none select-none" />
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-medium truncate" x-text="folder.name"></p>
                <p class="text-sm text-muted-foreground">-</p>
            </div>
            <template x-if="!config.isTrash && config.permissions.filesEdit">
                <div
                    @click.stop="toggleFavorite(folder, 'folder')"
                    class="p-1 rounded-md transition-all cursor-pointer"
                    :class="folder.is_favorite ? 'text-amber-500 opacity-100' : 'text-muted-foreground opacity-0 group-hover:opacity-100 hover:text-amber-500'"
                    x-tooltip="folder.is_favorite ? config.translations.unfavorite : config.translations.favorite"
                >
                    <x-hugeicons-star class="h-4 w-4" ::class="folder.is_favorite ? 'text-amber-500 fill-amber-500' : ''" />
                </div>
            </template>
            <p class="text-sm text-muted-foreground shrink-0" x-text="config.translations.folders"></p>
        </div>
    </template>

    {{-- Files in List --}}
    <template x-for="file in config.files" :key="'list-file-' + (file.uuid || file.id)">
        <div
            class="group flex cursor-pointer items-center gap-4 rounded-xl border bg-card/60 p-3.5 transition-all duration-200 hover:bg-accent/50 hover:border-border hover:shadow-sm mb-2 select-none cursor-grab active:cursor-grabbing"
            :class="fileListRowClass(file)"
            @click="selectDetail(file)"
            @contextmenu.prevent="openContextMenu($event, file, 'file')"
            :draggable="!config.isTrash && config.permissions.filesEdit"
            @dragstart="handleDragStart($event, file, 'file')"
            @dragend="handleDragEnd()"
        >
            <div @click.stop class="shrink-0">
                <x-ui.checkbox
                    x-bind:checked="isItemSelected(file, 'file')"
                    @change="toggleItemSelection(file, 'file')" />
            </div>
            <div class="shrink-0">
                <template x-if="file.type === 'image'">
                    <img
                        :src="file.url"
                        :alt="file.name"
                        draggable="false"
                        class="h-11 w-11 rounded-lg border border-border/50 object-cover pointer-events-none select-none" />
                </template>
                <template x-if="file.type === 'video'">
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-primary/10 border border-primary/20 text-primary pointer-events-none select-none">
                        <x-hugeicons-video class="h-6 w-6" />
                    </div>
                </template>
                <template x-if="file.type !== 'image' && file.type !== 'video'">
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-primary/10 border border-primary/20 text-primary pointer-events-none select-none">
                        <x-hugeicons-file-01 class="h-6 w-6" />
                    </div>
                </template>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-medium truncate" x-text="file.name"></p>
                <p class="text-sm text-muted-foreground" x-text="formatDate(file.created_at)"></p>
            </div>
            <template x-if="!config.isTrash && config.permissions.filesEdit">
                <div
                    @click.stop="toggleFavorite(file, 'file')"
                    class="p-1 rounded-md transition-all cursor-pointer"
                    :class="file.is_favorite ? 'text-amber-500 opacity-100' : 'text-muted-foreground opacity-0 group-hover:opacity-100 hover:text-amber-500'"
                    x-tooltip="file.is_favorite ? config.translations.unfavorite : config.translations.favorite"
                >
                    <x-hugeicons-star class="h-4 w-4" ::class="file.is_favorite ? 'text-amber-500 fill-amber-500' : ''" />
                </div>
            </template>
            <p class="text-sm text-muted-foreground shrink-0" x-text="formatFileSize(file.size)"></p>
        </div>
    </template>
</div>
