<div
    class="relative flex flex-col bg-background transition-all duration-300 {{ $layoutStyle === 'header' ? '' : 'border-r' }}"
    :class="isSidebarCollapsed ? 'w-[60px]' : 'w-64'"
>
    @if($layoutStyle === 'header')
        <div class="absolute right-0 top-0 bottom-0 w-[1px] bg-gradient-to-b from-black/15 via-black/10 via-[85%] to-transparent dark:from-white/15 dark:via-white/[0.08] dark:via-[85%] dark:to-transparent pointer-events-none"></div>
    @endif

    <div class="flex-1 overflow-y-auto py-4 h-full sidebar-scrollbar">
        {{-- Main Navigation --}}
        <div class="px-3 mb-6 space-y-1">
            {{-- All / Home --}}
            <button
                type="button"
                @click="goToUrl(config.routes.index)"
                class="w-full flex items-center transition-all duration-200 rounded-lg text-sm font-medium py-2 px-3 text-left cursor-pointer"
                :class="{
                    'bg-secondary text-secondary-foreground shadow-xs': !config.currentFolderId && !config.isTrash && !config.isFavorites,
                    'hover:bg-accent hover:text-accent-foreground text-muted-foreground': config.currentFolderId || config.isTrash || config.isFavorites,
                    'justify-center px-2': isSidebarCollapsed,
                    'bg-amber-500/15 text-amber-600 font-semibold border border-amber-500/30 shadow-[0_0_12px_rgba(245,158,11,0.2)] scale-[1.02] ring-1 ring-amber-400': dragOverFolderId === 'root'
                }"
                @dragover.prevent="handleDragOver($event, 'root')"
                @dragleave="handleDragLeave()"
                @drop.prevent="handleDrop($event, null)"
                x-tooltip.right="isSidebarCollapsed ? config.translations.all : ''"
            >
                <x-hugeicons-home class="h-4 w-4 shrink-0" ::class="!isSidebarCollapsed ? 'mr-2' : ''" />
                <span x-show="!isSidebarCollapsed" class="truncate" x-text="config.translations.all"></span>
            </button>

            {{-- Favorites --}}
            <button
                type="button"
                @click="goToUrl(config.routes.favorites)"
                class="w-full flex items-center transition-all duration-200 rounded-lg text-sm font-medium py-2 px-3 text-left cursor-pointer"
                :class="{
                    'bg-secondary text-secondary-foreground shadow-xs': config.isFavorites,
                    'hover:bg-accent hover:text-accent-foreground text-muted-foreground': !config.isFavorites,
                    'justify-center px-2': isSidebarCollapsed
                }"
                x-tooltip.right="isSidebarCollapsed ? config.translations.favorites : ''"
            >
                <x-hugeicons-star class="h-4 w-4 shrink-0" ::class="{ 'mr-2': !isSidebarCollapsed, 'text-amber-500 fill-amber-500': config.isFavorites }" />
                <span x-show="!isSidebarCollapsed" class="truncate" x-text="config.translations.favorites"></span>
            </button>

            {{-- Trash --}}
            <template x-if="config.permissions.view">
                <button
                    type="button"
                    @click="goToUrl(config.routes.trash)"
                    class="w-full flex items-center transition-all duration-200 rounded-lg text-sm font-medium py-2 px-3 text-left cursor-pointer"
                    :class="{
                        'bg-secondary text-secondary-foreground shadow-xs': config.isTrash,
                        'hover:bg-accent hover:text-accent-foreground text-muted-foreground': !config.isTrash,
                        'justify-center px-2': isSidebarCollapsed
                    }"
                    x-tooltip.right="isSidebarCollapsed ? config.translations.trash : ''"
                >
                    <x-hugeicons-delete-02 class="h-4 w-4 shrink-0" ::class="!isSidebarCollapsed ? 'mr-2' : ''" />
                    <span x-show="!isSidebarCollapsed" class="truncate" x-text="config.translations.trash"></span>
                </button>
            </template>
        </div>

        {{-- Top Favorites Section --}}
        <template x-if="(config.topFavorites.folders && config.topFavorites.folders.length > 0) || (config.topFavorites.media && config.topFavorites.media.length > 0)">
            <div class="px-3 mb-6">
                <div x-show="!isSidebarCollapsed" class="text-xs font-semibold text-muted-foreground tracking-wider mb-2 px-2 flex items-center justify-between">
                    <span x-text="config.translations.top_favorites"></span>
                    <x-hugeicons-star class="h-3.5 w-3.5 text-amber-500 fill-amber-500" />
                </div>
                <div class="space-y-1">
                    {{-- Favorite Folders --}}
                    <template x-for="favFolder in config.topFavorites.folders" :key="'fav-folder-' + favFolder.id">
                        <button
                            type="button"
                            @click="goToFolder(favFolder)"
                            class="w-full flex items-center transition-all duration-200 rounded-lg text-xs font-medium py-1.5 px-3 text-left cursor-pointer"
                            :class="{
                                'bg-secondary text-secondary-foreground font-semibold': config.currentFolderId === (favFolder.uuid || favFolder.id),
                                'hover:bg-accent hover:text-accent-foreground text-muted-foreground': config.currentFolderId !== (favFolder.uuid || favFolder.id),
                                'justify-center px-2': isSidebarCollapsed
                            }"
                            x-tooltip.right="isSidebarCollapsed ? favFolder.name : ''"
                        >
                            <x-hugeicons-folder-01 class="h-4 w-4 shrink-0 text-amber-500 fill-amber-500/20" ::class="!isSidebarCollapsed ? 'mr-2' : ''" />
                            <span x-show="!isSidebarCollapsed" class="truncate" x-text="favFolder.name"></span>
                        </button>
                    </template>

                    {{-- Favorite Files --}}
                    <template x-for="favFile in config.topFavorites.media" :key="'fav-file-' + favFile.id">
                        <button
                            type="button"
                            @click="selectDetail(favFile); trackFileAccess(favFile)"
                            class="w-full flex items-center transition-all duration-200 rounded-lg text-xs font-medium py-1.5 px-3 text-left cursor-pointer"
                            :class="{
                                'bg-secondary text-secondary-foreground font-semibold': selectedDetailFile && selectedDetailFile.id === favFile.id,
                                'hover:bg-accent hover:text-accent-foreground text-muted-foreground': !selectedDetailFile || selectedDetailFile.id !== favFile.id,
                                'justify-center px-2': isSidebarCollapsed
                            }"
                            x-tooltip.right="isSidebarCollapsed ? favFile.name : ''"
                        >
                            <span class="inline-flex shrink-0 items-center" :class="!isSidebarCollapsed ? 'mr-2' : ''">
                                <template x-if="favFile.type === 'image'">
                                    <x-hugeicons-image-01 class="h-4 w-4 shrink-0 text-amber-500" />
                                </template>
                                <template x-if="favFile.type === 'video'">
                                    <x-hugeicons-video class="h-4 w-4 shrink-0 text-amber-500" />
                                </template>
                                <template x-if="favFile.type !== 'image' && favFile.type !== 'video'">
                                    <x-hugeicons-file-01 class="h-4 w-4 shrink-0 text-amber-500" />
                                </template>
                            </span>
                            <span x-show="!isSidebarCollapsed" class="truncate" x-text="favFile.name"></span>
                        </button>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Sidebar Collapse Toggle Button --}}
    <div
        class="relative mt-auto {{ $layoutStyle === 'header' ? '' : 'border-t' }}"
        :class="isSidebarCollapsed ? 'p-2.5 flex justify-center' : 'p-2.5 text-right'"
    >
        @if($layoutStyle === 'header')
            <div class="absolute top-0 left-0 right-0 h-[1px] bg-gradient-to-r from-transparent via-black/[0.06] to-black/15 dark:via-white/[0.06] dark:to-white/15 pointer-events-none"></div>
        @endif
        <button
            type="button"
            @click="toggleSidebar()"
            class="inline-flex items-center justify-center rounded-md p-1.5 text-muted-foreground hover:bg-accent hover:text-foreground transition-colors cursor-pointer"
            :class="isSidebarCollapsed ? 'w-10 h-9' : 'h-9 px-3'"
            x-tooltip.right="isSidebarCollapsed ? 'Expandir barra lateral' : 'Recolher barra lateral'"
        >
            <x-hugeicons-sidebar-left class="h-4 w-4" />
        </button>
    </div>
</div>
