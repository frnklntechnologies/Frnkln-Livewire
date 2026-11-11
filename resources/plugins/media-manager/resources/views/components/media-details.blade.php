<div
    x-show="selectedDetailFile"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="transform translate-x-full opacity-0"
    x-transition:enter-end="transform translate-x-0 opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="transform translate-x-0 opacity-100"
    x-transition:leave-end="transform translate-x-full opacity-0" x-cloak
    class="w-[350px] shrink-0 relative bg-background p-4 overflow-y-auto sidebar-scrollbar h-full border-l"
>
    @if($layoutStyle === 'header')
        <div class="absolute left-0 top-0 bottom-0 w-[1px] bg-gradient-to-b from-black/15 via-black/[0.06] to-transparent dark:from-white/15 dark:via-white/[0.04] dark:to-transparent pointer-events-none"></div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h3 class="font-semibold text-lg" x-text="config.translations.details"></h3>
        <div class="flex items-center gap-1">
            <template x-if="config.permissions.filesEdit">
                <x-ui.button variant="ghost" size="icon-sm" class="text-amber-500 hover:text-amber-600"
                    type="button"
                    @click="toggleFavorite(selectedDetailFile, 'file')"
                   
                    x-tooltip="selectedDetailFile?.is_favorite ? config.translations.unfavorite : config.translations.favorite">
                    <x-hugeicons-star class="h-4 w-4" ::class="selectedDetailFile?.is_favorite ? 'fill-amber-500 text-amber-500' : 'text-muted-foreground'" />
                </x-ui.button>
            </template>
            <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                type="button"
                @click="selectedDetailFile = null">
                <x-hugeicons-cancel-01 class="h-4 w-4" />
            </x-ui.button>
        </div>
    </div>

    {{-- Body --}}
    <div class="flex flex-col gap-6" x-show="selectedDetailFile">
        {{-- Preview Box --}}
        <div
            class="flex h-56 w-full items-center justify-center rounded-lg border bg-muted/50 overflow-hidden transition-opacity cursor-pointer hover:opacity-90"
            @click="handlePreviewClick(selectedDetailFile)"
        >
            <template x-if="selectedDetailFile?.type === 'image'">
                <img
                    :src="selectedDetailFile?.url"
                    :alt="selectedDetailFile?.name"
                    class="h-full w-full object-cover" />
            </template>
            <template x-if="selectedDetailFile?.type === 'video'">
                <div class="flex flex-col items-center gap-2">
                    <x-hugeicons-video class="h-12 w-12 text-muted-foreground" />
                </div>
            </template>
            <template x-if="selectedDetailFile?.type !== 'image' && selectedDetailFile?.type !== 'video'">
                <div class="flex flex-col items-center gap-2">
                    <x-hugeicons-file-01 class="h-12 w-12 text-muted-foreground" />
                </div>
            </template>
        </div>

        {{-- Metadata Table --}}
        <div class="space-y-4">
            <div class="grid grid-cols-[80px_1fr] gap-2 text-sm">
                <span class="text-xs text-muted-foreground uppercase">{{ __('media::media.messages.details.name') }}</span>
                <span class="text-xs break-all font-medium text-right" x-text="selectedDetailFile?.name"></span>

                <span class="text-xs text-muted-foreground uppercase">{{ __('media::media.messages.details.type') }}</span>
                <span class="text-xs font-medium text-right" x-text="selectedDetailFile?.mime_type"></span>

                <span class="text-xs text-muted-foreground uppercase">{{ __('media::media.messages.details.size') }}</span>
                <span class="text-xs font-medium text-right" x-text="formatFileSize(selectedDetailFile?.size || 0)"></span>

                <span class="text-xs text-muted-foreground uppercase">{{ __('media::media.messages.details.created_at') }}</span>
                <span class="text-xs font-medium text-right" x-text="formatDate(selectedDetailFile?.created_at)"></span>

                <template x-if="selectedDetailFile?.alt_text">
                    <div class="contents">
                        <span class="text-xs text-muted-foreground uppercase">Alt Text</span>
                        <span class="text-xs font-medium text-right italic" x-text="selectedDetailFile?.alt_text"></span>
                    </div>
                </template>
            </div>
        </div>

        {{-- Actions --}}
        <div class="space-y-2 border-t pt-4">
            <div class="space-y-2">
                <h4 class="text-xs text-muted-foreground uppercase mb-2">{{ __('media::media.messages.details.full_url') }}</h4>
                <div class="flex items-center gap-1 rounded-md border border-input bg-background p-1">
                    <x-ui.input type="text" readonly ::value="selectedDetailFile?.url" class="flex-1 text-xs font-mono" />
                    <x-ui.button variant="ghost" size="sm" class="text-muted-foreground hover:text-foreground"
                        type="button"
                        @click="copyUrl(selectedDetailFile?.url)"
                       
                        x-tooltip="copied ? 'Copiado!' : 'Copiar URL'">
                        <template x-if="copied">
                            <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-emerald-500" />
                        </template>
                        <template x-if="!copied">
                            <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                        </template>
                    </x-ui.button>
                </div>
            </div>

            <template x-if="!config.isTrash">
                <div class="space-y-2">
                    <template x-if="config.permissions.filesDownload">
                        <button
                            type="button"
                            @click="downloadFile(selectedDetailFile)"
                            class="w-full inline-flex items-center justify-start gap-2 px-3 py-2 text-sm font-normal border rounded-md hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-download-01 class="h-4 w-4 mr-2" />
                            <span x-text="config.translations.download"></span>
                        </button>
                    </template>

                    <template x-if="config.permissions.filesDelete">
                        <button
                            type="button"
                            @click="openDeleteDialog([selectedDetailFile])"
                            class="w-full inline-flex items-center justify-start gap-2 px-3 py-2 text-sm font-normal border rounded-md text-red-500 hover:text-red-700 hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                            <span x-text="config.translations.delete"></span>
                        </button>
                    </template>
                </div>
            </template>

            <template x-if="config.isTrash">
                <div class="space-y-2">
                    <template x-if="config.permissions.filesRestore">
                        <button
                            type="button"
                            @click="openRestoreDialog([selectedDetailFile])"
                            class="w-full inline-flex items-center justify-start gap-2 px-3 py-2 text-sm font-normal border rounded-md hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-refresh class="h-4 w-4 mr-2" />
                            <span x-text="config.translations.restore"></span>
                        </button>
                    </template>

                    <template x-if="config.permissions.filesForceDelete">
                        <button
                            type="button"
                            @click="openForceDeleteDialog([selectedDetailFile])"
                            class="w-full inline-flex items-center justify-start gap-2 px-3 py-2 text-sm font-normal border rounded-md text-red-500 hover:text-red-700 hover:bg-accent transition-colors cursor-pointer"
                        >
                            <x-hugeicons-delete-02 class="h-4 w-4 mr-2" />
                            <span x-text="config.translations.delete_permanently"></span>
                        </button>
                    </template>
                </div>
            </template>

            {{-- Usages section --}}
            <div class="border-t pt-4 mt-3 space-y-4">
                <h4 class="text-xs text-muted-foreground uppercase mb-2">{{ __('media::media.messages.details.used_in') }}</h4>
                <div x-show="loadingUsages" class="flex items-center gap-2 text-sm text-muted-foreground">
                    <x-hugeicons-loading class="h-4 w-4 animate-spin" />
                    <span>{{ __('media::media.messages.details.checking_usages') }}</span>
                </div>
                <div x-show="!loadingUsages && usages.length > 0" class="space-y-2">
                    <template x-for="(usage, i) in usages" :key="i">
                        <a
                            :href="usage.url"
                            target="_blank"
                            class="flex items-center justify-between p-2 border rounded-md bg-muted/50 hover:bg-muted transition-colors text-sm"
                        >
                            <div class="flex flex-col truncate">
                                <span class="font-medium truncate" x-text="usage.title"></span>
                                <span class="text-xs text-muted-foreground capitalize" x-text="usage.type + (usage.status ? ' - ' + usage.status : '')"></span>
                            </div>
                            <x-hugeicons-link-01 class="h-4 w-4 shrink-0 text-muted-foreground" />
                        </a>
                    </template>
                </div>
                <div x-show="!loadingUsages && usages.length === 0">
                    <p class="text-sm text-muted-foreground">{{ __('media::media.messages.details.not_used') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
