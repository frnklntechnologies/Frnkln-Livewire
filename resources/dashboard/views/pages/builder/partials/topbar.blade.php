{{-- Builder Topbar --}}
<header class="h-14 bg-card border-b border-border text-card-foreground flex items-center justify-between pl-4 pr-0 select-none z-50 shrink-0 overflow-hidden">
    {{-- Left: Back button, Logo, Page Title, Homepage Badge, Dirty Indicator --}}
    <div class="flex items-center gap-3">
        <a
            href="{{ route('pages.edit', $page['uuid'] ?? $page['id']) }}"
            class="inline-flex items-center justify-center rounded-md h-8 w-8 text-muted-foreground hover:text-foreground hover:bg-accent transition-colors cursor-pointer"
            data-tooltip="{{ __('pages.builder.back_to_editor') }}" aria-label="{{ __('pages.builder.back_to_editor') }}"
        >
            <x-hugeicons-arrow-left-01 class="w-4 h-4" />
        </a>

        <div class="flex items-center gap-2 border-l border-border pl-3">
            <span class="font-bold text-sm text-foreground flex items-center gap-1.5 group cursor-pointer select-none">
                <x-builder-logo class="h-5 w-auto me-1.5 shrink-0 text-foreground" color="currentColor" />
                <span class="text-foreground tracking-tight">{{ __('pages.builder.title') }}</span>
            </span>
            <span class="text-muted-foreground">/</span>
            <span
                class="font-semibold text-sm text-foreground truncate max-w-[220px]"
                x-text="pageMeta.title"
            ></span>
            <template x-if="pageMeta.is_homepage">
                <x-ui.badge variant="primary">
                    {{ __('pages.homepage_badge') }}
                </x-ui.badge>
            </template>
            <span
                x-show="isDirty"
                x-cloak
                class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse cursor-help inline-block shrink-0 ring-2 ring-amber-500/30"
                title="{{ __('pages.builder.unsaved_changes') }}"
            ></span>
        </div>
    </div>

    {{-- Center: Viewport Mode Switcher --}}
    <div class="flex items-center bg-muted/60 border border-border rounded-lg p-0.5">
        <button
            type="button"
            @click="viewport = 'desktop'"
            :class="viewport === 'desktop' ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
            class="cursor-pointer p-1.5 rounded flex items-center justify-center transition"
            data-tooltip="{{ __('pages.builder.viewport.desktop') }}" aria-label="{{ __('pages.builder.viewport.desktop') }}"
        >
            <x-icons.monitor class="w-5 h-5" />
        </button>
        <button
            type="button"
            @click="viewport = 'tablet'"
            :class="viewport === 'tablet' ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
            class="cursor-pointer p-1.5 rounded flex items-center justify-center transition"
            data-tooltip="{{ __('pages.builder.viewport.tablet') }}" aria-label="{{ __('pages.builder.viewport.tablet') }}"
        >
            <x-hugeicons-tablet-01 class="w-5 h-5" />
        </button>
        <button
            type="button"
            @click="viewport = 'mobile'"
            :class="viewport === 'mobile' ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'"
            class="cursor-pointer p-1.5 rounded flex items-center justify-center transition"
            data-tooltip="{{ __('pages.builder.viewport.mobile') }}" aria-label="{{ __('pages.builder.viewport.mobile') }}"
        >
            <x-hugeicons-smart-phone-01 class="w-5 h-5" />
        </button>
    </div>

    {{-- Right: Undo, Redo, Navigator, Preview, Revisions, Cancel, Flush Save Button --}}
    <div class="flex items-center h-full">
        <div class="flex items-center gap-2 pr-3">
            {{-- Undo --}}
            <button
                type="button"
                @click="undo()"
                :disabled="!canUndo"
                class="inline-flex items-center justify-center rounded-md h-8 w-8 text-muted-foreground hover:text-foreground hover:bg-accent disabled:opacity-30 disabled:pointer-events-none transition-colors cursor-pointer"
                data-tooltip="{{ __('pages.builder.undo') }}" aria-label="{{ __('pages.builder.undo') }}"
            >
                <x-hugeicons-undo class="w-4 h-4" />
            </button>

            {{-- Redo --}}
            <button
                type="button"
                @click="redo()"
                :disabled="!canRedo"
                class="inline-flex items-center justify-center rounded-md h-8 w-8 text-muted-foreground hover:text-foreground hover:bg-accent disabled:opacity-30 disabled:pointer-events-none transition-colors cursor-pointer"
                data-tooltip="{{ __('pages.builder.redo') }}" aria-label="{{ __('pages.builder.redo') }}"
            >
                <x-hugeicons-redo class="w-4 h-4" />
            </button>

            {{-- Navigator Toggle --}}
            <button
                type="button"
                @click="navigatorOpen = !navigatorOpen"
                :class="navigatorOpen ? 'bg-secondary text-secondary-foreground' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                class="inline-flex items-center justify-center rounded-md h-8 w-8 transition-colors cursor-pointer"
                data-tooltip="{{ __('pages.builder.navigator') }}" aria-label="{{ __('pages.builder.navigator') }}"
            >
                <x-hugeicons-layers-01 class="w-4 h-4" />
            </button>

            {{-- Preview Mode Toggle --}}
            <button
                type="button"
                @click="previewMode = !previewMode"
                :class="previewMode ? 'bg-secondary text-secondary-foreground' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                class="inline-flex items-center justify-center rounded-md h-8 w-8 transition-colors cursor-pointer"
                x-tooltip="previewMode ? '{{ __('pages.builder.exit_preview') }}' : '{{ __('pages.builder.preview_mode') }}'" :aria-label="previewMode ? '{{ __('pages.builder.exit_preview') }}' : '{{ __('pages.builder.preview_mode') }}'"
            >
                <template x-if="previewMode">
                    <x-hugeicons-view-off class="w-4 h-4" />
                </template>
                <template x-if="!previewMode">
                    <x-hugeicons-view class="w-4 h-4" />
                </template>
            </button>

            {{-- Revisions Modal Button --}}
            <button
                type="button"
                @click="revisionsModalOpen = true"
                class="inline-flex items-center justify-center rounded-md h-8 w-8 text-muted-foreground hover:text-foreground hover:bg-accent transition-colors cursor-pointer"
                data-tooltip="{{ __('pages.builder.revisions') }}" aria-label="{{ __('pages.builder.revisions') }}"
            >
                <x-hugeicons-clock-01 class="w-4 h-4" />
            </button>

            <div class="h-4 w-px bg-border mx-1"></div>

            {{-- Cancel Button --}}
            <a
                href="{{ route('pages.index') }}"
                class="inline-flex items-center justify-center rounded-md h-8 px-3 text-xs font-semibold text-muted-foreground hover:text-foreground hover:bg-accent/60 transition-colors cursor-pointer"
            >
                <x-hugeicons-cancel-01 class="w-3.5 h-3.5 mr-1" />
                {{ __('pages.builder.cancel') }}
            </a>
        </div>

        {{-- Save Button (Flush Right, Vermillion #D92D20) --}}
        <button
            type="button"
            @click="save()"
            :disabled="isSaving || isLockedByOther"
            class="h-full px-8 bg-[#D92D20] hover:bg-[#c2281c] active:bg-[#a82217] text-white font-bold text-sm flex items-center justify-center gap-2 transition-colors cursor-pointer rounded-none border-0 disabled:opacity-50 tracking-wide select-none relative"
        >
            <template x-if="isSaving">
                <div class="absolute inset-0 flex items-center justify-center bg-inherit">
                    <x-hugeicons-loading-03 class="w-4 h-4 animate-spin" />
                </div>
            </template>
            <span class="inline-flex items-center gap-2" :class="isSaving ? 'opacity-0' : ''">
                <x-hugeicons-tick-02 class="w-4 h-4 stroke-[2.5]" />
                {{ __('pages.builder.save') }}
            </span>
        </button>
    </div>
</header>

