{{-- Modal G: Upload Files Dialog --}}
<template x-teleport="body">
    <div x-show="uploadOpen" x-trap.noscroll="uploadOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="!isUploading && (uploadOpen = false)"></div>
        <div
            class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-xl rounded-2xl shadow-2xl duration-200 outline-none overflow-hidden bg-neutral-100 dark:bg-neutral-900 border border-neutral-200/80 dark:border-white/10 text-foreground gap-3.5 p-1.5 sm:p-2"
            @click.stop
        >
            <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                <button
                    type="button"
                    @click="!isUploading && (uploadOpen = false)"
                    class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-10 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden disabled:pointer-events-none"
                    aria-label="{{ __('views.shared.close') }}"
                >
                    <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                </button>
                <div class="flex flex-col gap-1.5 text-left pr-7">
                    <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground" x-text="config.translations.upload_title"></h3>
                    <p class="text-sm text-muted-foreground" x-text="config.translations.upload_description"></p>
                </div>

                <div class="grid gap-4 py-2">
                    {{-- Drop Area --}}
                    <div
                        class="flex h-48 flex-col items-center justify-center rounded-lg border border-dashed transition-colors cursor-pointer"
                        :class="{
                            'border-primary bg-primary/10': uploadDragActive,
                            'border-muted-foreground/25 hover:border-muted-foreground/50': !uploadDragActive,
                            'pointer-events-none opacity-50': isUploading
                        }"
                        @dragenter.prevent="uploadDragActive = true"
                        @dragover.prevent="uploadDragActive = true"
                        @dragleave.prevent="uploadDragActive = false"
                        @drop.prevent="handleUploadDrop($event)"
                        @click="$refs.uploadFileInput.click()"
                    >
                        <x-hugeicons-upload-01 class="mb-2 h-10 w-10 text-muted-foreground" />
                        <p class="mb-0 text-sm font-medium text-muted-foreground">
                            <span class="text-primary underline" x-text="config.translations.upload_files"></span>
                            <span x-text="' ' + config.translations.drag_drop"></span>
                        </p>
                        <p class="text-xs text-muted-foreground mt-1" x-text="config.translations.max_size"></p>
                        <input
                            type="file"
                            x-ref="uploadFileInput"
                            multiple
                            class="hidden"
                            :disabled="isUploading"
                            @change="handleUploadFileSelect($event)" />
                    </div>

                    {{-- Selected files list --}}
                    <div x-show="uploadFiles.length > 0" class="max-h-[200px] overflow-y-auto sidebar-scrollbar space-y-2 pr-1">
                        <template x-for="(file, idx) in uploadFiles" :key="idx">
                            <div class="flex items-center justify-between rounded-lg border p-2 text-sm bg-card">
                                <div class="flex items-center gap-2 overflow-hidden">
                                    <x-hugeicons-file-01 class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <span class="truncate font-medium" x-text="file.name"></span>
                                    <span class="text-xs text-muted-foreground shrink-0" x-text="formatFileSize(file.size)"></span>
                                </div>
                                <x-ui.button variant="ghost" size="icon-xs" class="text-muted-foreground hover:text-foreground"
                                    type="button"
                                    x-show="!isUploading"
                                    @click="removeUploadFile(idx)">
                                    <x-hugeicons-cancel-01 class="h-3 w-3" />
                                </x-ui.button>
                            </div>
                        </template>
                    </div>

                    {{-- Upload Progress --}}
                    <div x-show="isUploading" class="space-y-1.5 rounded-lg bg-muted/40 p-3 border">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium truncate text-foreground/80" x-text="uploadStatusMessage || config.translations.uploading"></span>
                            <span class="text-muted-foreground font-mono" x-text="uploadProgress + '%'"></span>
                        </div>
                        <div class="w-full bg-muted rounded-full h-2 overflow-hidden">
                            <div class="bg-primary h-2 rounded-full transition-all duration-300" :style="'width: ' + uploadProgress + '%;'"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="cancelUpload()"
                    x-bind:disabled="isUploading"
                >
                    <span x-text="config.translations.cancel || '{{ __('media::media.actions.cancel') }}'">{{ __('media::media.actions.cancel') }}</span>
                </x-ui.button>
                <x-ui.button
                    type="button"
                    @click="submitUpload()"
                    x-bind:disabled="uploadFiles.length === 0 || isUploading"
                >
                    <x-hugeicons-cloud-upload class="h-4 w-4 mr-2" x-show="!isUploading" />
                    <x-hugeicons-loading-03 class="h-4 w-4 animate-spin mr-2" x-show="isUploading" />
                    <span x-text="isUploading ? (config.translations.uploading || '{{ __('media::media.messages.uploading') }}') : (config.translations.start_upload || '{{ __('media::media.messages.start_upload') }}')">{{ __('media::media.messages.start_upload') }}</span>
                </x-ui.button>
            </div>
        </div>
    </div>
</template>
