{{-- Modal C: Move Dialog (Folder Tree) --}}
<template x-teleport="body">
    <div x-show="moveOpen" x-trap.noscroll="moveOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="moveOpen = false"></div>
        <div
            class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-xl rounded-2xl shadow-2xl duration-200 outline-none overflow-hidden bg-neutral-100 dark:bg-neutral-900 border border-neutral-200/80 dark:border-white/10 text-foreground gap-3.5 p-1.5 sm:p-2"
            @click.stop
        >
            <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                <button
                    type="button"
                    @click="moveOpen = false"
                    class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-10 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden disabled:pointer-events-none"
                    aria-label="{{ __('views.shared.close') }}"
                >
                    <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                </button>
                <div class="flex flex-col gap-1.5 text-left pr-7">
                    <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground">
                        <span x-text="config.translations.move"></span>
                        <span x-text="moveItems.length === 1 ? (moveItems[0].type === 'folder' ? config.translations.folder : config.translations.file) : '(' + moveItems.length + ' ' + config.translations.files + ')'"></span>
                    </h3>
                </div>
                <div class="space-y-3">
                    <label class="text-sm font-medium" x-text="config.translations.destination_folder"></label>
                    <div class="text-sm text-muted-foreground font-medium">
                        <span x-text="targetMoveFolderId === null ? config.translations.root : getFolderNameById(targetMoveFolderId)"></span>
                    </div>
                    <div class="h-[280px] w-full border rounded-md p-2 overflow-y-auto sidebar-scrollbar space-y-1">
                        {{-- Root option --}}
                        <button
                            type="button"
                            @click="targetMoveFolderId = null"
                            class="flex items-center w-full px-2 py-1.5 text-sm rounded-sm hover:bg-accent transition-colors cursor-pointer"
                            :class="targetMoveFolderId === null ? 'bg-accent font-semibold text-primary' : 'text-foreground'"
                        >
                            <x-hugeicons-folder-01 class="h-4 w-4 mr-2 text-muted-foreground" />
                            <span x-text="config.translations.root"></span>
                        </button>

                        {{-- Folder list --}}
                        <template x-for="f in config.allFoldersForMove" :key="'move-f-' + f.id">
                            <button
                                type="button"
                                @click="targetMoveFolderId = f.id"
                                :disabled="isFolderMoveDisabled(f)"
                                class="flex items-center w-full px-2 py-1.5 text-sm rounded-sm hover:bg-accent transition-colors cursor-pointer pl-6"
                                :class="{
                                    'bg-accent font-semibold text-primary': targetMoveFolderId === f.id,
                                    'opacity-40 cursor-not-allowed pointer-events-none': isFolderMoveDisabled(f)
                                }"
                            >
                                <x-hugeicons-folder-01 class="h-4 w-4 mr-2 text-muted-foreground" />
                                <span class="truncate" x-text="f.name"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="moveOpen = false"
                    x-bind:disabled="processing"
                >
                    <span x-text="config.translations.cancel || '{{ __('media::media.actions.cancel') }}'">{{ __('media::media.actions.cancel') }}</span>
                </x-ui.button>
                <x-ui.button
                    type="button"
                    @click="submitMove()"
                    x-bind:disabled="processing"
                >
                    <x-hugeicons-folder-export class="h-4 w-4 mr-2" x-show="!processing" />
                    <x-hugeicons-loading-03 class="h-4 w-4 animate-spin mr-2" x-show="processing" />
                    <span x-text="processing ? (config.translations.moving || '{{ __('media::media.messages.moving') }}') : (config.translations.move || '{{ __('media::media.actions.move') }}')">{{ __('media::media.actions.move') }}</span>
                </x-ui.button>
            </div>
        </div>
    </div>
</template>
