{{-- Floating Right-Click Context Menu --}}
<div
    x-show="contextMenu.open"
    @click.outside="contextMenu.open = false"
    @keydown.escape.window="contextMenu.open = false"
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="transform opacity-0 scale-95"
    x-transition:enter-end="transform opacity-100 scale-100"
    x-transition:leave="transition ease-in duration-100"
    x-transition:leave-start="transform opacity-100 scale-100"
    x-transition:leave-end="transform opacity-0 scale-95" x-cloak
    :style="'position: fixed; left: ' + contextMenu.x + 'px; top: ' + contextMenu.y + 'px;'"
    class="z-50 w-56 rounded-2xl shadow-2xl backdrop-blur-md overflow-hidden bg-muted/40 dark:bg-muted/20 text-foreground p-1.5 select-none"
>
    <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-1 space-y-0.5">
        <template x-if="config.isTrash">
            <div class="space-y-0.5">
                <template x-if="config.permissions.filesRestore">
                    <button
                        type="button"
                        @click="openRestoreDialog(contextMenu.item, contextMenu.type); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-refresh class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.restore"></span>
                    </button>
                </template>

                <div class="h-px bg-border/60 my-1 mx-1"></div>

                <template x-if="config.permissions.filesForceDelete">
                    <button
                        type="button"
                        @click="openForceDeleteDialog([contextMenu.item]); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-destructive hover:bg-destructive/10 hover:text-destructive active:bg-destructive/15 transition-all select-none"
                    >
                        <x-hugeicons-delete-02 class="mr-2.5 h-4 w-4 shrink-0 text-destructive transition-colors" />
                        <span x-text="config.translations.delete_permanently"></span>
                    </button>
                </template>
            </div>
        </template>

        <template x-if="!config.isTrash">
            <div class="space-y-0.5">
                <template x-if="contextMenu.type === 'folder'">
                    <button
                        type="button"
                        @click="goToFolder(contextMenu.item); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-folder-01 class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.open"></span>
                    </button>
                </template>

                <template x-if="contextMenu.type === 'file' && contextMenu.item?.type === 'image' && config.permissions.filesEdit">
                    <button
                        type="button"
                        @click="openImageEditor(contextMenu.item); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-pencil-edit-01 class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.edit"></span>
                    </button>
                </template>

                <template x-if="contextMenu.type === 'file'">
                    <button
                        type="button"
                        @click="selectDetail(contextMenu.item); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-view class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.details"></span>
                    </button>
                </template>

                <template x-if="config.permissions.filesEdit">
                    <button
                        type="button"
                        @click="toggleFavorite(contextMenu.item, contextMenu.type); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-star
                            class="mr-2.5 h-4 w-4 shrink-0 transition-colors"
                            ::class="contextMenu.item?.is_favorite ? 'text-amber-500 fill-amber-500' : 'text-muted-foreground group-hover:text-amber-500'"
                        />
                        <span x-text="contextMenu.item?.is_favorite ? config.translations.unfavorite : config.translations.favorite"></span>
                    </button>
                </template>

                <template x-if="config.permissions.filesEdit">
                    <button
                        type="button"
                        @click="openRenameDialog(contextMenu.item, contextMenu.type); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-pencil-edit-01 class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.rename"></span>
                    </button>
                </template>

                <template x-if="config.permissions.filesEdit">
                    <button
                        type="button"
                        @click="openMoveDialog([contextMenu.item]); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-folder-01 class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.move"></span>
                    </button>
                </template>

                <template x-if="contextMenu.type === 'file'">
                    <button
                        type="button"
                        @click="copyUrl(contextMenu.item?.url); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-copy-01 class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.copy_link"></span>
                    </button>
                </template>

                <template x-if="contextMenu.type === 'file' && config.permissions.filesDownload">
                    <button
                        type="button"
                        @click="downloadFile(contextMenu.item); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-foreground hover:bg-accent hover:text-accent-foreground active:bg-accent/80 transition-all select-none"
                    >
                        <x-hugeicons-download-01 class="mr-2.5 h-4 w-4 shrink-0 text-muted-foreground group-hover:text-foreground transition-colors" />
                        <span x-text="config.translations.download"></span>
                    </button>
                </template>

                <div class="h-px bg-border/60 my-1 mx-1"></div>

                <template x-if="(contextMenu.type === 'file' && config.permissions.filesDelete) || (contextMenu.type === 'folder' && config.permissions.foldersDelete)">
                    <button
                        type="button"
                        @click="openDeleteDialog([contextMenu.item]); contextMenu.open = false"
                        class="group flex w-full cursor-pointer items-center rounded-lg px-2.5 py-1.5 text-sm font-medium text-destructive hover:bg-destructive/10 hover:text-destructive active:bg-destructive/15 transition-all select-none"
                    >
                        <x-hugeicons-delete-02 class="mr-2.5 h-4 w-4 shrink-0 text-destructive transition-colors" />
                        <span x-text="config.translations.delete"></span>
                    </button>
                </template>
            </div>
        </template>
    </div>
</div>
