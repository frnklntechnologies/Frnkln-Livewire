{{-- Modal H: Image Editor Dialog (Full Screen Feature-Rich Parity) --}}
<template x-teleport="body">
    <div x-show="imageEditorOpen" x-trap.noscroll="imageEditorOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4">
        <div class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="closeImageEditor()"></div>
        <div
            class="relative z-50 flex flex-col w-[95vw] max-w-[95vw] h-[92vh] sm:max-w-[95vw] rounded-2xl shadow-2xl duration-200 outline-none overflow-hidden bg-neutral-100 dark:bg-neutral-900 border border-neutral-200/80 dark:border-white/10 text-foreground gap-2.5 p-1.5 sm:p-2"
            @click.stop
        >
            <div class="relative flex-1 min-h-0 flex flex-col rounded-xl border border-border/80 bg-card shadow-2xs overflow-hidden">
                {{-- Editor Header --}}
                <div class="flex items-center justify-between px-4 py-2.5 border-b border-border/80 bg-card shrink-0">
                    <div class="flex items-center gap-2 overflow-hidden">
                        <x-hugeicons-image-01 class="h-4 w-4 text-primary shrink-0" />
                        <span class="font-medium truncate text-sm" x-text="editFile?.name"></span>
                    </div>
                    <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground/80 hover:text-foreground shrink-0"
                        type="button"
                        @click="closeImageEditor()"
                       
                        aria-label="{{ __('views.shared.close') }}">
                        <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                    </x-ui.button>
                </div>

                {{-- Split Content Area --}}
                <div class="flex flex-1 min-h-0 w-full overflow-hidden">
                    {{-- Left Panel: Canvas + Top Subtoolbar --}}
                    <div class="flex flex-col flex-1 bg-card min-w-0 min-h-0">
                        {{-- Top Subtoolbar --}}
                        <div class="flex items-center gap-1.5 px-4 py-2 border-b bg-muted/20 shrink-0">
                            <button
                                type="button"
                                @click="toggleCropMode()"
                                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all cursor-pointer"
                                :class="editorMode === 'crop' ? 'bg-primary text-primary-foreground font-semibold' : 'text-muted-foreground hover:bg-muted border border-border/60 bg-background'"
                            >
                                <x-hugeicons-crop class="h-3.5 w-3.5" />
                                <span>{{ __('media::media.image_editor.crop') }}</span>
                            </button>
                            <button
                                type="button"
                                @click="editorMode = (editorMode === 'effects' ? 'alttext' : 'effects')"
                                class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-md text-xs sm:text-sm font-medium transition-all cursor-pointer"
                                :class="editorMode === 'effects' ? 'bg-primary text-primary-foreground font-semibold' : 'text-muted-foreground hover:bg-muted border border-border/60 bg-background'"
                            >
                                <x-hugeicons-sliders-horizontal class="h-3.5 w-3.5" />
                                <span>{{ __('media::media.image_editor.effects') }}</span>
                            </button>

                            <template x-if="config.permissions.filesEdit">
                                <div class="contents">
                                    <x-ui.button variant="outline" size="sm" class="text-muted-foreground"
                                        type="button"
                                        @click="openRenameDialog(editFile, 'file')">
                                        <x-hugeicons-pencil-edit-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('media::media.actions.rename') }}</span>
                                    </x-ui.button>
                                    <x-ui.button variant="outline" size="sm" class="text-muted-foreground"
                                        type="button"
                                        @click="openMoveDialog([editFile])">
                                        <x-hugeicons-folder-01 class="h-3.5 w-3.5" />
                                        <span>{{ __('media::media.actions.move') }}</span>
                                    </x-ui.button>
                                </div>
                            </template>

                            <template x-if="config.permissions.filesDownload">
                                <x-ui.button variant="outline" size="sm" class="text-muted-foreground"
                                    type="button"
                                    @click="downloadFile(editFile)">
                                    <x-hugeicons-download-01 class="h-3.5 w-3.5" />
                                    <span>{{ __('media::media.actions.download') }}</span>
                                </x-ui.button>
                            </template>

                            <x-ui.button variant="outline" size="sm" class="text-muted-foreground ml-auto"
                                type="button"
                                @click="resetEffects(); cropBox = null; isDirty = false;">
                                <x-hugeicons-refresh class="h-3.5 w-3.5" />
                                <span>{{ __('media::media.image_editor.reset') }}</span>
                            </x-ui.button>
                        </div>

                        {{-- Image Canvas Area --}}
                        <div
                            x-ref="cropContainer"
                            class="relative flex-1 flex items-center justify-center overflow-hidden select-none min-h-0 p-6 bg-neutral-950/95"
                        >
                            <img
                                x-ref="editorImg"
                                :src="editFile?.url"
                                :alt="altTextValue || editFile?.name"
                                :style="computedEffectsFilterStyle()"
                                class="max-h-full max-w-full object-contain rounded"
                                draggable="false"
                                @load="onEditorImageLoad($event)" />

                            {{-- Crop Box Overlay --}}
                            <div
                                x-show="editorMode === 'crop' && cropBox"
                                class="absolute pointer-events-none"
                                :style="cropBoxStyle()"
                            >
                                <div
                                    class="absolute inset-0 pointer-events-auto cursor-move"
                                    style="box-shadow: 0 0 0 9999px rgba(0,0,0,0.55);"
                                    @mousedown="startCropDrag($event, 'move')"
                                >
                                    {{-- Rule of thirds grid --}}
                                    <div class="absolute inset-0 grid grid-cols-3 grid-rows-3 pointer-events-none">
                                        <div class="border border-white/20"></div><div class="border border-white/20"></div><div class="border border-white/20"></div>
                                        <div class="border border-white/20"></div><div class="border border-white/20"></div><div class="border border-white/20"></div>
                                        <div class="border border-white/20"></div><div class="border border-white/20"></div><div class="border border-white/20"></div>
                                    </div>
                                    <div class="absolute inset-0 border-2 border-white rounded-sm pointer-events-none"></div>
                                </div>
                                {{-- Resize Handles --}}
                                <div class="absolute w-3 h-3 bg-white rounded-sm border border-white/60 shadow pointer-events-auto cursor-nw-resize -top-1 -left-1" @mousedown="startCropDrag($event, 'nw')"></div>
                                <div class="absolute w-3 h-3 bg-white rounded-sm border border-white/60 shadow pointer-events-auto cursor-ne-resize -top-1 -right-1" @mousedown="startCropDrag($event, 'ne')"></div>
                                <div class="absolute w-3 h-3 bg-white rounded-sm border border-white/60 shadow pointer-events-auto cursor-sw-resize -bottom-1 -left-1" @mousedown="startCropDrag($event, 'sw')"></div>
                                <div class="absolute w-3 h-3 bg-white rounded-sm border border-white/60 shadow pointer-events-auto cursor-se-resize -bottom-1 -right-1" @mousedown="startCropDrag($event, 'se')"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Right Panel: Alt text / Crop options / Effects sliders --}}
                    <div class="w-80 shrink-0 flex flex-col border-l border-border bg-card overflow-y-auto sidebar-scrollbar">
                        <div class="px-4 py-2.5 border-b bg-card shrink-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground" x-text="editorMode === 'alttext' ? '{{ __('media::media.image_editor.alt_text') }}' : (editorMode === 'crop' ? '{{ __('media::media.image_editor.crop') }}' : '{{ __('media::media.image_editor.effects') }}')"></p>
                        </div>

                        <div class="flex-1 p-4 space-y-5">
                            {{-- Mode 1: Alt Text --}}
                            <div x-show="editorMode === 'alttext'" class="space-y-3">
                                <div class="space-y-1.5">
                                    <x-ui.textarea x-model="altTextValue" @input="isDirty = true" rows="3" placeholder="{{ __('media::media.image_editor.placeholder_description') }}" />
                                </div>
                                <div class="border rounded-lg p-3 space-y-2 bg-muted/40 text-xs">
                                    <p class="font-medium text-muted-foreground uppercase tracking-wide pb-2 mb-2 border-b">{{ __('media::media.image_editor.file_info') }}</p>
                                    <div class="flex justify-between pb-2 mb-2 border-b">
                                        <span class="text-muted-foreground">{{ __('media::media.image_editor.name') }}</span>
                                        <span class="font-medium truncate max-w-[140px]" x-text="editFile?.name"></span>
                                    </div>
                                    <div class="flex justify-between pb-2 mb-2 border-b">
                                        <span class="text-muted-foreground">{{ __('media::media.image_editor.type') }}</span>
                                        <span class="font-medium" x-text="editFile?.mime_type"></span>
                                    </div>
                                    <template x-if="naturalWidth > 0">
                                        <div class="flex justify-between pb-2 mb-2 border-b">
                                            <span class="text-muted-foreground">{{ __('media::media.image_editor.dimensions') }}</span>
                                            <span class="font-medium" x-text="naturalWidth + ' × ' + naturalHeight"></span>
                                        </div>
                                    </template>
                                    <div class="flex justify-between">
                                        <span class="text-muted-foreground">{{ __('media::media.image_editor.size') }}</span>
                                        <span class="font-medium" x-text="formatFileSize(editFile?.size || 0)"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Mode 2: Crop --}}
                            <div x-show="editorMode === 'crop'" class="space-y-4">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">{{ __('media::media.image_editor.aspect_ratio') }}</label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <button
                                            type="button"
                                            @click="applyRatioCrop(null)"
                                            class="py-1.5 px-2 text-sm rounded-md border transition-all font-medium cursor-pointer"
                                            :class="cropRatio === null && cropBox ? 'border-primary bg-primary/10 text-primary font-semibold' : 'border-border bg-background hover:bg-accent'"
                                        >
                                            {{ __('media::media.image_editor.free') }}
                                        </button>
                                        <button
                                            type="button"
                                            @click="applyRatioCrop(1)"
                                            class="py-1.5 px-2 text-sm rounded-md border transition-all font-medium cursor-pointer"
                                            :class="cropRatio === 1 ? 'border-primary bg-primary/10 text-primary font-semibold' : 'border-border bg-background hover:bg-accent'"
                                        >
                                            1:1
                                        </button>
                                        <button
                                            type="button"
                                            @click="applyRatioCrop(16/9)"
                                            class="py-1.5 px-2 text-sm rounded-md border transition-all font-medium cursor-pointer"
                                            :class="cropRatio === (16/9) ? 'border-primary bg-primary/10 text-primary font-semibold' : 'border-border bg-background hover:bg-accent'"
                                        >
                                            16:9
                                        </button>
                                        <button
                                            type="button"
                                            @click="applyRatioCrop(4/3)"
                                            class="py-1.5 px-2 text-sm rounded-md border transition-all font-medium cursor-pointer"
                                            :class="cropRatio === (4/3) ? 'border-primary bg-primary/10 text-primary font-semibold' : 'border-border bg-background hover:bg-accent'"
                                        >
                                            4:3
                                        </button>
                                        <button
                                            type="button"
                                            @click="applyRatioCrop(3/2)"
                                            class="py-1.5 px-2 text-sm rounded-md border transition-all font-medium cursor-pointer"
                                            :class="cropRatio === (3/2) ? 'border-primary bg-primary/10 text-primary font-semibold' : 'border-border bg-background hover:bg-accent'"
                                        >
                                            3:2
                                        </button>
                                    </div>
                                </div>

                                <template x-if="cropBox">
                                    <div class="rounded-lg bg-muted/40 border p-3 space-y-1 text-xs">
                                        <p class="font-medium text-muted-foreground uppercase tracking-wide pb-2 mb-2 border-b">{{ __('media::media.image_editor.selection') }}</p>
                                        <div class="flex justify-between pb-1 border-b">
                                            <span class="text-muted-foreground">W</span>
                                            <span x-text="Math.round(cropBox.width) + 'px'"></span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-muted-foreground">H</span>
                                            <span x-text="Math.round(cropBox.height) + 'px'"></span>
                                        </div>
                                    </div>
                                </template>

                                <button
                                    type="button"
                                    @click="cropBox = null; isDirty = false;"
                                    class="w-full px-3 py-2 text-sm font-medium border rounded-md bg-background hover:bg-accent transition-colors cursor-pointer"
                                >
                                    {{ __('media::media.image_editor.clear_crop') }}
                                </button>
                            </div>

                            {{-- Mode 3: Effects --}}
                            <div x-show="editorMode === 'effects'" class="space-y-5">
                                {{-- Brightness --}}
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span>{{ __('media::media.image_editor.brightness') }}</span>
                                        <span class="font-mono text-muted-foreground" x-text="effects.brightness + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="200" step="1" x-model.number="effects.brightness" @input="isDirty = true" class="w-full accent-primary" />
                                </div>
                                {{-- Contrast --}}
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span>{{ __('media::media.image_editor.contrast') }}</span>
                                        <span class="font-mono text-muted-foreground" x-text="effects.contrast + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="200" step="1" x-model.number="effects.contrast" @input="isDirty = true" class="w-full accent-primary" />
                                </div>
                                {{-- Saturate --}}
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span>{{ __('media::media.image_editor.saturate') }}</span>
                                        <span class="font-mono text-muted-foreground" x-text="effects.saturate + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="300" step="1" x-model.number="effects.saturate" @input="isDirty = true" class="w-full accent-primary" />
                                </div>
                                {{-- Sepia --}}
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span>{{ __('media::media.image_editor.sepia') }}</span>
                                        <span class="font-mono text-muted-foreground" x-text="effects.sepia + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="100" step="1" x-model.number="effects.sepia" @input="isDirty = true" class="w-full accent-primary" />
                                </div>
                                {{-- Grayscale --}}
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span>{{ __('media::media.image_editor.grayscale') }}</span>
                                        <span class="font-mono text-muted-foreground" x-text="effects.grayscale + '%'"></span>
                                    </div>
                                    <input type="range" min="0" max="100" step="1" x-model.number="effects.grayscale" @input="isDirty = true" class="w-full accent-primary" />
                                </div>
                                {{-- Blur --}}
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span>{{ __('media::media.image_editor.blur') }}</span>
                                        <span class="font-mono text-muted-foreground" x-text="effects.blur + 'px'"></span>
                                    </div>
                                    <input type="range" min="0" max="20" step="1" x-model.number="effects.blur" @input="isDirty = true" class="w-full accent-primary" />
                                </div>

                                <button
                                    type="button"
                                    @click="resetEffects()"
                                    class="w-full px-3 py-2 text-sm font-medium border rounded-md bg-background hover:bg-accent transition-colors cursor-pointer"
                                >
                                    {{ __('media::media.image_editor.reset_effects') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Editor Footer --}}
                <div class="flex items-center justify-between shrink-0 px-4 py-2 border-t bg-muted/40 text-sm">
                    <div class="flex items-center gap-2">
                        <template x-if="naturalWidth > 0">
                            <x-ui.badge variant="neutral" class="font-mono" x-text="naturalWidth + ' × ' + naturalHeight + 'px'"></x-ui.badge>
                        </template>
                        <x-ui.badge variant="neutral" class="font-mono" x-text="formatFileSize(editFile?.size || 0)"></x-ui.badge>
                    </div>
                    <div class="flex items-center gap-2">
                        <template x-if="config.permissions.filesEdit">
                            <x-ui.button
                                type="button"
                                @click="confirmSaveOpen = true"
                                x-bind:disabled="isSaving"
                            >
                                <x-hugeicons-loading class="h-3.5 w-3.5 animate-spin mr-1.5" x-show="isSaving" />
                                <x-hugeicons-tick-02 class="h-3.5 w-3.5 mr-1.5" x-show="!isSaving" />
                                <span x-text="isSaving ? config.translations.saving : config.translations.save_changes"></span>
                            </x-ui.button>
                        </template>
                    </div>
                </div>

                {{-- Save Confirmation Dialog --}}
                <div
                    x-show="confirmSaveOpen" x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                >
                    <div class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="confirmSaveOpen = false"></div>
                    <div
                        class="relative z-50 flex flex-col w-full max-w-[calc(100%-2rem)] sm:max-w-md rounded-2xl shadow-2xl duration-200 outline-none overflow-hidden bg-neutral-100 dark:bg-neutral-900 border border-neutral-200/80 dark:border-white/10 text-foreground gap-3.5 p-1.5 sm:p-2"
                        @click.stop
                    >
                        <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs p-5 sm:p-6 space-y-4">
                            <button
                                type="button"
                                @click="confirmSaveOpen = false"
                                class="cursor-pointer absolute top-3.5 right-3.5 sm:top-4 sm:right-4 z-10 size-7 rounded-lg flex items-center justify-center text-muted-foreground/80 hover:text-foreground hover:bg-muted active:bg-muted/80 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-hidden disabled:pointer-events-none"
                                aria-label="{{ __('views.shared.close') }}"
                            >
                                <x-hugeicons-cancel-01 class="size-4 shrink-0" />
                            </button>
                            <div class="flex flex-col gap-1.5 text-left pr-7">
                                <h3 class="text-base font-semibold leading-tight tracking-tight text-foreground">{{ __('media::media.image_editor.confirm_save_title') }}</h3>
                                <p class="text-sm text-muted-foreground">{{ __('media::media.image_editor.confirm_save_desc') }}</p>
                            </div>
                        </div>
                        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5 pt-1 pb-2 px-1">
                            <x-ui.button
                                type="button"
                                variant="outline"
                                @click="confirmSaveOpen = false"
                            >
                                {{ __('media::media.actions.cancel') }}
                            </x-ui.button>
                            <x-ui.button
                                type="button"
                                variant="outline"
                                @click="confirmSaveOpen = false; saveImageEdit(true)"
                            >
                                {{ __('media::media.image_editor.save_as_copy') }}
                            </x-ui.button>
                            <x-ui.button
                                type="button"
                                @click="confirmSaveOpen = false; saveImageEdit(false)"
                            >
                                {{ __('media::media.image_editor.replace_original') }}
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
