{{-- Modal F: Empty Trash Dialog --}}
<template x-teleport="body">
    <div x-show="emptyTrashModalOpen" x-trap.noscroll="emptyTrashModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="emptyTrashModalOpen = false"></div>
        <div
            class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-lg rounded-2xl shadow-2xl duration-200 outline-none overflow-hidden bg-neutral-100 dark:bg-neutral-900 border border-neutral-200/80 dark:border-white/10 text-foreground gap-3.5 p-1.5 sm:p-2"
            @click.stop
        >
            <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                <button
                    type="button"
                    @click="emptyTrashModalOpen = false"
                    class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-10 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden disabled:pointer-events-none"
                    aria-label="{{ __('views.shared.close') }}"
                >
                    <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                </button>
                <div class="flex flex-col gap-1.5 text-left pr-7">
                    <h3 class="text-base font-semibold leading-tight tracking-tight text-destructive" x-text="config.translations.empty_trash_confirm_title"></h3>
                    <p class="text-sm text-muted-foreground" x-text="config.translations.empty_trash_confirm_desc"></p>
                </div>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="emptyTrashModalOpen = false"
                    x-bind:disabled="processing"
                >
                    <span x-text="config.translations.cancel || '{{ __('media::media.actions.cancel') }}'">{{ __('media::media.actions.cancel') }}</span>
                </x-ui.button>
                <x-ui.button
                    type="button"
                    variant="destructive"
                    @click="submitEmptyTrash()"
                    x-bind:disabled="processing"
                >
                    <x-hugeicons-delete-02 class="h-4 w-4 mr-2" x-show="!processing" />
                    <x-hugeicons-loading-03 class="h-4 w-4 animate-spin mr-2" x-show="processing" />
                    <span x-text="processing ? '{{ __('media::media.actions.emptying') }}' : (config.translations.empty_trash || '{{ __('media::media.actions.empty_trash') }}')">{{ __('media::media.actions.empty_trash') }}</span>
                </x-ui.button>
            </div>
        </div>
    </div>
</template>
