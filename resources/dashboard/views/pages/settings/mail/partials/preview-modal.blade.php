{{-- Preview Modal Dialog --}}
<div
    x-show="previewModalOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-2 sm:p-4"
    @keydown.escape.window="previewModalOpen = false"
>
    <div
        @click.outside="previewModalOpen = false"
        class="sm:max-w-5xl md:max-w-6xl w-[95vw] sm:w-[90vw] max-w-6xl h-[90vh] max-h-[92vh] flex flex-col rounded-2xl bg-card shadow-2xl overflow-hidden p-1.5 sm:p-2 gap-2.5"
    >
        <div class="relative flex-1 min-h-0 flex flex-col rounded-xl border border-border/80 bg-card shadow-2xs overflow-hidden">
            {{-- Header --}}
            <div class="px-4 py-3 sm:px-5 border-b border-border/80 flex flex-wrap items-center justify-between gap-3 bg-card shrink-0">
                <div>
                    <h3 class="text-base font-semibold flex items-center gap-2 text-foreground">
                        <x-hugeicons-view class="h-4 w-4 text-primary" />
                        <span>{{ __('settings.preview_email_template') }}</span>
                    </h3>
                    <p class="text-xs text-muted-foreground mt-0.5">
                        <span x-text="previewTemplateName"></span> &bull; {{ __('settings.preview_email_description') }}
                    </p>
                </div>

                {{-- View Switcher, Refresh, and Close --}}
                <div class="flex items-center gap-2">
                    <div class="flex items-center rounded-lg border border-border/80 bg-background p-0.5 shadow-2xs">
                        <button
                            type="button"
                            @click="previewViewMode = 'desktop'"
                            :class="previewViewMode === 'desktop' ? 'bg-secondary text-secondary-foreground font-medium shadow-2xs' : 'text-muted-foreground hover:text-foreground'"
                            class="h-7 px-2.5 text-xs rounded-md transition-colors flex items-center cursor-pointer"
                        >
                            <x-hugeicons-computer class="h-3.5 w-3.5 mr-1.5" />
                            <span>{{ __('settings.desktop_view') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="previewViewMode = 'mobile'"
                            :class="previewViewMode === 'mobile' ? 'bg-secondary text-secondary-foreground font-medium shadow-2xs' : 'text-muted-foreground hover:text-foreground'"
                            class="h-7 px-2.5 text-xs rounded-md transition-colors flex items-center cursor-pointer"
                        >
                            <x-hugeicons-smart-phone-01 class="h-3.5 w-3.5 mr-1.5" />
                            <span>{{ __('settings.mobile_view') }}</span>
                        </button>
                    </div>

                    <x-ui.button variant="outline" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                        type="button"
                        @click="reloadPreview()"
                        data-tooltip="{{ __('settings.refresh_preview') }}" aria-label="{{ __('settings.refresh_preview') }}">
                        <x-hugeicons-refresh class="h-3.5 w-3.5" />
                    </x-ui.button>

                    <div class="mx-0.5 h-5 w-px bg-border/60"></div>

                    <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground"
                        type="button"
                        @click="previewModalOpen = false"
                        data-tooltip="{{ __('common.close') }}" aria-label="{{ __('common.close') }}">
                        <x-hugeicons-cancel-01 class="h-4 w-4" />
                    </x-ui.button>
                </div>
            </div>

            {{-- Preview Frame Body --}}
            <div class="flex-1 min-h-0 bg-muted/40 p-4 sm:p-6 overflow-auto flex items-center justify-center relative">
                <div
                    class="transition-all duration-300 h-full bg-white rounded-lg shadow-md border overflow-hidden flex flex-col"
                    :class="previewViewMode === 'desktop' ? 'w-full max-w-4xl' : 'w-[375px] max-w-full border-4 border-muted-foreground/30 rounded-2xl shadow-xl'"
                >
                    {{-- Mobile Header Bar Indicator --}}
                    <div x-show="previewViewMode === 'mobile'" class="h-5 bg-muted flex items-center justify-center border-b border-muted-foreground/10 shrink-0">
                        <div class="w-12 h-1 bg-muted-foreground/20 rounded-full"></div>
                    </div>

                    <template x-if="previewIframeUrl">
                        <iframe
                            :src="previewIframeUrl"
                            class="w-full flex-1 border-0"
                            frameborder="0"
                        ></iframe>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

