<div class="flex items-center justify-between gap-3 px-6 py-2.5 border-b bg-muted/20 text-sm">
    <div class="flex items-center gap-1.5 min-w-0 overflow-x-auto no-scrollbar py-0.5">
        {{-- Back to Parent Button --}}
        <template x-if="config.currentFolderId || config.isFavorites || config.isTrash">
            <x-ui.button variant="outline" size="icon-sm" class="mr-1 shrink-0"
                type="button"
                @click="navigateBack()"
               
                x-tooltip="config.translations.parent_folder">
                <x-hugeicons-arrow-left-01 class="h-3.5 w-3.5" />
            </x-ui.button>
        </template>

        {{-- Root item --}}
        <button
            type="button"
            @click="goToUrl(config.routes.index)"
            class="h-7 px-2 text-xs font-medium inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
            :class="!config.currentFolderId && !config.isFavorites && !config.isTrash ? 'text-accent-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
        >
            <x-hugeicons-home class="h-3.5 w-3.5 mr-2" />
            <span x-text="config.translations.root"></span>
        </button>

        {{-- Favorites Crumb --}}
        <template x-if="config.isFavorites">
            <div class="flex items-center gap-1.5 shrink-0">
                <x-hugeicons-chevron-right class="h-3.5 w-3.5 text-muted-foreground/50 shrink-0" />
                <x-ui.badge variant="warning" class="gap-1.5 shrink-0">
                    <x-hugeicons-star class="h-3.5 w-3.5 text-amber-500 fill-amber-500" />
                    <span x-text="config.translations.favorites"></span>
                </x-ui.badge>
            </div>
        </template>

        {{-- Trash Crumb --}}
        <template x-if="config.isTrash">
            <div class="flex items-center gap-1.5 shrink-0">
                <x-hugeicons-chevron-right class="h-3.5 w-3.5 text-muted-foreground/50 shrink-0" />
                <x-ui.badge variant="danger" class="gap-1.5 shrink-0">
                    <x-hugeicons-delete-02 class="h-3.5 w-3.5 text-rose-600" />
                    <span x-text="config.translations.trash"></span>
                </x-ui.badge>
            </div>
        </template>

        {{-- Breadcrumbs Trail --}}
        <template x-if="!config.isFavorites && !config.isTrash && config.breadcrumbs && config.breadcrumbs.length > 0">
            <div class="flex items-center gap-1.5 shrink-0">
                <template x-for="(crumb, idx) in config.breadcrumbs" :key="crumb.uuid || crumb.id">
                    <div class="flex items-center gap-1.5 shrink-0">
                        <x-hugeicons-chevron-right class="h-3.5 w-3.5 text-muted-foreground/50 shrink-0" />
                        <template x-if="idx === config.breadcrumbs.length - 1">
                            <x-ui.badge variant="primary" class="gap-1.5 shrink-0">
                                <x-hugeicons-folder-02 class="h-3.5 w-3.5 text-primary fill-primary/20" />
                                <span class="max-w-[160px] sm:max-w-[240px] truncate" x-text="crumb.name"></span>
                            </x-ui.badge>
                        </template>
                        <template x-if="idx !== config.breadcrumbs.length - 1">
                            <x-ui.button variant="ghost" size="sm" class="text-muted-foreground hover:text-foreground shrink-0"
                                type="button"
                                @click="goToUrl(config.routes.index + '?folder_id=' + (crumb.uuid || crumb.id))">
                                <x-hugeicons-folder-01 class="h-3.5 w-3.5 mr-2 text-amber-500 fill-amber-500/30" />
                                <span class="max-w-[120px] sm:max-w-[180px] truncate" x-text="crumb.name"></span>
                            </x-ui.button>
                        </template>
                    </div>
                </template>
            </div>
        </template>
    </div>

    {{-- Stats Info --}}
    <div class="text-xs text-muted-foreground shrink-0 hidden sm:flex items-center gap-2">
        <template x-if="config.folders.length > 0">
            <span x-text="config.folders.length + ' ' + (config.folders.length === 1 ? config.translations.folder : config.translations.folders)"></span>
        </template>
        <template x-if="config.folders.length > 0 && config.pagination.total > 0">
            <span>•</span>
        </template>
        <template x-if="config.pagination.total > 0">
            <span x-text="config.pagination.total + ' ' + (config.pagination.total === 1 ? config.translations.file : config.translations.files)"></span>
        </template>
    </div>
</div>
