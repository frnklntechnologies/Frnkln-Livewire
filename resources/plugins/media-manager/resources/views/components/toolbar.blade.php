<div class="flex items-center gap-2 p-4 relative {{ $layoutStyle === 'header' ? '' : 'border-b' }}">
    @if($layoutStyle === 'header')
        <div class="absolute bottom-0 left-0 right-0 h-[1px] bg-gradient-to-r from-black/15 via-black/[0.06] to-transparent dark:from-white/15 dark:via-white/[0.04] dark:to-transparent pointer-events-none"></div>
    @endif

    {{-- Select All Checkbox --}}
    <div class="flex items-center mr-2">
        <x-ui.checkbox
            x-bind:checked="isAllSelected()"
            @change="toggleSelectAll($event.target.checked)"
            x-bind:aria-label="config.translations.select_all" />
    </div>

    {{-- Sort Dropdown --}}
    <div class="relative" x-data="{ sortOpen: false }" @click.outside="sortOpen = false">
        <x-ui.button variant="outline" size="default"
            type="button"
            @click="sortOpen = !sortOpen">
            <x-hugeicons-unfold-more class="h-4 w-4 mr-2" />
            <span class="hidden sm:inline" x-text="config.translations.sort"></span>
            <x-hugeicons-chevron-down class="h-4 w-4 opacity-50 hidden sm:inline" />
        </x-ui.button>
        <div
            x-show="sortOpen"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-end="transform opacity-100 scale-100"
            x-transition:enter-start="transform opacity-0 scale-95"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="transform opacity-100 scale-100"
            x-transition:leave-end="transform opacity-0 scale-95" x-cloak
            class="absolute left-0 mt-2 w-56 rounded-md shadow-lg bg-popover border border-border py-1 z-50 text-sm"
        >
            <button
                type="button"
                @click="handleSortChange('name', 'asc'); sortOpen = false"
                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
            >
                <x-hugeicons-arrow-up-01 class="mr-2 h-4 w-4" />
                <span>{{ __('media::media.sort.name_asc') }}</span>
                <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.sort_field === 'name' && config.filters.sort_direction === 'asc'" />
            </button>
            <button
                type="button"
                @click="handleSortChange('name', 'desc'); sortOpen = false"
                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
            >
                <x-hugeicons-arrow-down-01 class="mr-2 h-4 w-4" />
                <span>{{ __('media::media.sort.name_desc') }}</span>
                <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.sort_field === 'name' && config.filters.sort_direction === 'desc'" />
            </button>
            <div class="h-px bg-border my-1"></div>
            <button
                type="button"
                @click="handleSortChange('created_at', 'asc'); sortOpen = false"
                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
            >
                <x-hugeicons-arrow-up-01 class="mr-2 h-4 w-4" />
                <span>{{ __('media::media.sort.date_asc') }}</span>
                <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.sort_field === 'created_at' && config.filters.sort_direction === 'asc'" />
            </button>
            <button
                type="button"
                @click="handleSortChange('created_at', 'desc'); sortOpen = false"
                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
            >
                <x-hugeicons-arrow-down-01 class="mr-2 h-4 w-4" />
                <span>{{ __('media::media.sort.date_desc') }}</span>
                <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.sort_field === 'created_at' && config.filters.sort_direction === 'desc'" />
            </button>
            <div class="h-px bg-border my-1"></div>
            <button
                type="button"
                @click="handleSortChange('size', 'asc'); sortOpen = false"
                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
            >
                <x-hugeicons-arrow-up-01 class="mr-2 h-4 w-4" />
                <span>{{ __('media::media.sort.size_asc') }}</span>
                <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.sort_field === 'size' && config.filters.sort_direction === 'asc'" />
            </button>
            <button
                type="button"
                @click="handleSortChange('size', 'desc'); sortOpen = false"
                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
            >
                <x-hugeicons-arrow-down-01 class="mr-2 h-4 w-4" />
                <span>{{ __('media::media.sort.size_desc') }}</span>
                <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.sort_field === 'size' && config.filters.sort_direction === 'desc'" />
            </button>
        </div>
    </div>

    {{-- Bulk Actions Dropdown (shown when items are selected) --}}
    <div class="relative" x-show="selectedItems.length > 0" x-data="{ bulkOpen: false }" @click.outside="bulkOpen = false">
        <x-ui.button variant="outline" size="default"
            type="button"
            @click="bulkOpen = !bulkOpen">
            <span x-text="config.translations.bulk_actions"></span>
            <span class="text-xs text-muted-foreground" x-text="'(' + selectedItems.length + ' ' + '{{ __('media::media.messages.selected') }}' + ')'"></span>
            <x-hugeicons-chevron-down class="h-4 w-4 opacity-50" />
        </x-ui.button>
        <div
            x-show="bulkOpen"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="transform opacity-0 scale-95"
            x-transition:enter-end="transform opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="transform opacity-100 scale-100"
            x-transition:leave-end="transform opacity-0 scale-95" x-cloak
            class="absolute left-0 mt-2 w-56 rounded-md shadow-lg bg-popover border border-border py-1 z-50 text-sm"
        >
            <template x-if="config.isTrash">
                <div>
                    <template x-if="config.permissions.filesRestore">
                        <button
                            type="button"
                            @click="openRestoreDialog(selectedItems); bulkOpen = false"
                            class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-refresh class="mr-2 h-4 w-4" />
                            <span x-text="config.translations.restore"></span>
                        </button>
                    </template>
                    <div class="h-px bg-border my-1"></div>
                    <template x-if="config.permissions.filesForceDelete">
                        <button
                            type="button"
                            @click="openForceDeleteDialog(selectedItems); bulkOpen = false"
                            class="w-full flex items-center px-3 py-1.5 text-left text-red-600 hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-delete-02 class="mr-2 h-4 w-4 text-red-600" />
                            <span x-text="config.translations.delete_permanently"></span>
                        </button>
                    </template>
                </div>
            </template>
            <template x-if="!config.isTrash">
                <div>
                    <template x-if="config.permissions.filesDownload">
                        <button
                            type="button"
                            @click="handleBulkDownload(); bulkOpen = false"
                            class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-download-01 class="mr-2 h-4 w-4" />
                            <span x-text="config.translations.download"></span>
                        </button>
                    </template>
                    <template x-if="config.permissions.filesEdit">
                        <div>
                            <button
                                type="button"
                                @click="handleBulkFavorite(true); bulkOpen = false"
                                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                            >
                                <x-hugeicons-star class="mr-2 h-4 w-4 text-amber-500 fill-amber-500" />
                                <span x-text="config.translations.favorite"></span>
                            </button>
                            <button
                                type="button"
                                @click="handleBulkFavorite(false); bulkOpen = false"
                                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                            >
                                <x-hugeicons-star class="mr-2 h-4 w-4 text-muted-foreground" />
                                <span x-text="config.translations.unfavorite"></span>
                            </button>
                            <button
                                type="button"
                                @click="openMoveDialog(selectedItems); bulkOpen = false"
                                class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                            >
                                <x-hugeicons-folder-01 class="mr-2 h-4 w-4" />
                                <span x-text="config.translations.move_to"></span>
                            </button>
                        </div>
                    </template>
                    <div class="h-px bg-border my-1"></div>
                    <template x-if="config.permissions.filesDelete">
                        <button
                            type="button"
                            @click="openDeleteDialog(selectedItems); bulkOpen = false"
                            class="w-full flex items-center px-3 py-1.5 text-left text-red-600 hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-delete-02 class="mr-2 h-4 w-4 text-red-600" />
                            <span x-text="config.translations.delete"></span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- Empty Trash Button (when in trash) --}}
    <template x-if="config.isTrash && config.permissions.filesForceDelete && (config.files.length > 0 || config.folders.length > 0)">
        <x-ui.button variant="outline" size="default" class="hidden text-red-600 hover:text-red-700"
            type="button"
            @click="emptyTrashModalOpen = true"
           
            ::disabled="processing">
            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
            <span x-text="config.translations.empty_trash"></span>
        </x-ui.button>
    </template>

    {{-- Search Input --}}
    <div class="relative flex-1 max-w-sm hidden sm:inline">
        <x-hugeicons-search-01 class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground pointer-events-none" />
        <x-ui.input type="text" x-model="searchQuery" @input.debounce.400ms="handleSearch($event.target.value)" @keydown.enter.prevent="handleSearch($event.target.value)" ::placeholder="config.translations.search_placeholder || '{{ __('media::media.messages.search_placeholder') }}'" class="w-full pl-9 pr-3 text-sm" />
    </div>

    {{-- Right Action Buttons --}}
    <div class="flex ml-auto items-center gap-2">
        {{-- Filter by Type Dropdown --}}
        <div class="relative" x-data="{ filterOpen: false }" @click.outside="filterOpen = false">
            <x-ui.button variant="outline" size="icon"
                type="button"
                @click="filterOpen = !filterOpen"
               
                x-tooltip="config.translations.filter_by_type">
                <x-hugeicons-filter class="h-4 w-4" />
            </x-ui.button>
            <div
                x-show="filterOpen"
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="transform opacity-0 scale-95"
                x-transition:enter-end="transform opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="transform opacity-100 scale-100"
                x-transition:leave-end="transform opacity-0 scale-95" x-cloak
                class="absolute right-0 mt-2 w-48 rounded-md shadow-lg bg-popover border border-border py-1 z-50 text-sm"
            >
                <button
                    type="button"
                    @click="handleFilterChange('everything'); filterOpen = false"
                    class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                >
                    <x-hugeicons-refresh class="mr-2 h-4 w-4" />
                    <span x-text="config.translations.everything"></span>
                    <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.type === 'everything'" />
                </button>
                <button
                    type="button"
                    @click="handleFilterChange('image'); filterOpen = false"
                    class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                >
                    <x-hugeicons-image-01 class="mr-2 h-4 w-4" />
                    <span x-text="config.translations.image"></span>
                    <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.type === 'image'" />
                </button>
                <button
                    type="button"
                    @click="handleFilterChange('video'); filterOpen = false"
                    class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                >
                    <x-hugeicons-video class="mr-2 h-4 w-4" />
                    <span x-text="config.translations.video"></span>
                    <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.type === 'video'" />
                </button>
                <button
                    type="button"
                    @click="handleFilterChange('document'); filterOpen = false"
                    class="w-full flex items-center px-3 py-1.5 text-left hover:bg-accent transition-colors cursor-pointer"
                >
                    <x-hugeicons-file-01 class="mr-2 h-4 w-4" />
                    <span x-text="config.translations.document"></span>
                    <x-hugeicons-tick-02 class="ml-auto h-4 w-4" x-show="config.filters.type === 'document'" />
                </button>
            </div>
        </div>

        {{-- Grid Size Slider (only in grid mode) --}}
        <div x-show="viewMode === 'grid'" class="flex items-center gap-2 px-2 border rounded-md h-9 bg-background shadow-xs select-none">
            <span class="text-xs text-muted-foreground font-medium hidden md:inline" x-text="config.translations.grid_size"></span>
            <input
                type="range"
                min="1"
                max="5"
                step="1"
                x-model.number="gridSize"
                @input="handleGridSizeChange($event.target.value)"
                class="w-16 md:w-20 cursor-pointer accent-primary" />
        </div>

        {{-- Toggle View Mode --}}
        <x-ui.button variant="outline" size="sm"
            type="button"
            @click="handleViewModeChange(viewMode === 'grid' ? 'list' : 'grid')"
           
            x-tooltip="config.translations.toggle_view">
            <template x-if="viewMode === 'grid'">
                <x-hugeicons-list-view class="h-4 w-4" />
            </template>
            <template x-if="viewMode === 'list'">
                <x-hugeicons-dashboard-square-01 class="h-4 w-4" />
            </template>
        </x-ui.button>

        {{-- New Folder Button --}}
        <template x-if="config.permissions.foldersCreate">
            <x-ui.button variant="outline" size="default"
                type="button"
                @click="createFolderOpen = true">
                <x-hugeicons-folder-add class="lg:mr-2 h-4 w-4" />
                <span class="hidden sm:inline" x-text="config.translations.new_folder"></span>
            </x-ui.button>
        </template>

        {{-- Upload Button --}}
        <template x-if="config.permissions.upload">
            <x-ui.button type="button" @click="uploadOpen = true">
                <x-hugeicons-upload-01 class="h-4 w-4" />
                <span class="hidden sm:inline" x-text="config.translations.upload"></span>
            </x-ui.button>
        </template>
    </div>
</div>
