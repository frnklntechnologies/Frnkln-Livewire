{{-- Builder Central Canvas --}}
<main
    @click="selectElement(null, null)"
    class="flex-1 overflow-y-auto sidebar-scrollbar bg-muted/40 p-0 sm:p-0 flex flex-col items-center pt-0 pb-20 justify-start min-h-0 relative select-none"
>
    {{-- Per-theme canvas colors (dynamic, from the active theme). Static canvas rules: css/components/builder-canvas.css --}}
    <style>
        .builder-theme-scope {
            --background: {{ $themeMode === 'dark' ? '#0a0b0d' : '#ffffff' }};
            --foreground: {{ $themeMode === 'dark' ? '#f8fafc' : '#0f172a' }};
            --color-brand-primary: {{ $themeManifest['canvas']['primaryColor'] ?? ($themeMode === 'dark' ? '#f06418' : '#e11d48') }};
            --card: {{ $themeMode === 'dark' ? '#121317' : '#ffffff' }};
            --card-foreground: {{ $themeMode === 'dark' ? '#ffffff' : '#0f172a' }};
            --border: {{ $themeMode === 'dark' ? '#1d1e24' : '#e2e8f0' }};
        }
    </style>

    {{-- Viewport Frame Container --}}
    <div
        :data-viewport="viewport"
        :class="[
            viewport === 'desktop'
                ? 'w-full min-h-full rounded-none border-0 shadow-none'
                : (viewport === 'tablet'
                    ? 'w-[768px] max-w-full overflow-x-hidden rounded-xl border border-border shadow-xl min-h-[85vh] my-4'
                    : 'w-[375px] max-w-full overflow-x-hidden rounded-xl border border-border shadow-xl min-h-[85vh] my-4'),
            isThemeDark ? 'dark' : ''
        ]"
        :style="'background-color: ' + (isThemeDark ? '#0a0b0d' : '#ffffff') + '; color: ' + (isThemeDark ? '#f8fafc' : '#0f172a')"
        class="builder-theme-scope transition-all duration-300 relative flex flex-col"
    >
        {{-- Theme Header Preview (when template !== 'without_layout') --}}
        <div x-show="pageMeta.template !== 'without_layout'" class="pointer-events-none select-none w-full overflow-hidden shrink-0">
            @includeIf('website::components.navbar', ['menuItems' => $menuItems ?? []])
        </div>

        {{-- Builder Interactive Canvas Area --}}
        <div class="flex-grow flex flex-col relative z-10">

            {{-- ================================================================
                 EMPTY CANVAS STATE (content.sections.length === 0)
                 ================================================================ --}}
            <template x-if="!content.sections || content.sections.length === 0">
                <div
                    @dragover.prevent="onDragOverEmptyCanvas()"
                    @dragleave="onDragLeaveTarget()"
                    @drop.prevent.stop="onDropOnEmptyCanvas()"
                    :class="dragOverTarget === 'empty-canvas' ? 'border-2 border-primary bg-primary/5 ring-8 ring-primary/10 scale-[1.005]' : 'border border-border/80 bg-card/80 hover:border-primary/40 shadow-xl'"
                    class="w-full max-w-4xl mx-auto my-8 p-8 sm:p-12 text-center rounded-3xl transition-all duration-300 relative overflow-hidden backdrop-blur-xl text-card-foreground"
                >
                    {{-- Ambient Decorative Glow --}}
                    <div class="absolute -top-24 left-1/2 -translate-x-1/2 w-96 h-48 bg-primary/10 rounded-full blur-3xl pointer-events-none"></div>

                    <div class="relative z-10 flex flex-col items-center">
                        {{-- Top Badge --}}
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider mb-5 border bg-primary/10 text-primary border-primary/20">
                            <x-hugeicons-sparkles class="w-3.5 h-3.5" />
                            <span>{{ __('pages.builder.empty_canvas.title') }}</span>
                        </div>

                        {{-- Main Icon --}}
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-primary to-primary/70 text-primary-foreground flex items-center justify-center mb-5 shadow-lg shadow-primary/25 ring-4 ring-primary/10">
                            <x-hugeicons-dashboard-square-01 class="w-8 h-8" />
                        </div>

                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight mb-2 text-foreground">
                            {{ __('pages.builder.empty_canvas.heading') }}
                        </h2>
                        <p class="max-w-md mx-auto mb-8 text-xs sm:text-sm leading-relaxed text-muted-foreground">
                            {{ __('pages.builder.empty_canvas.description') }}
                        </p>

                        {{-- Visual Layout Presets Grid --}}
                        <div class="w-full max-w-2xl">
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
                                <template x-for="preset in emptyCanvasPresets" :key="preset.key">
                                    <button
                                        type="button"
                                        @click.stop="addSection(preset.key)"
                                        class="group p-3.5 rounded-2xl border border-border bg-muted/30 hover:bg-primary/5 hover:border-primary/50 hover:shadow-md transition-all duration-200 flex flex-col items-center gap-2.5 cursor-pointer hover:-translate-y-0.5"
                                    >
                                        <div class="w-full h-9 flex gap-1 items-stretch p-1 rounded-lg bg-muted/60">
                                            <template x-for="(barW, idx) in preset.bars" :key="idx">
                                                <div
                                                    :style="'width: ' + barW"
                                                    class="rounded-[4px] transition-colors bg-muted-foreground/30 group-hover:bg-primary"
                                                ></div>
                                            </template>
                                        </div>
                                        <div class="text-center">
                                            <span class="block text-xs font-bold transition-colors text-foreground group-hover:text-primary" x-text="preset.label"></span>
                                            <span class="block text-[10px] text-muted-foreground" x-text="preset.sub"></span>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Bottom Drag Hint --}}
                        <div class="mt-8 pt-6 border-t border-border/60 flex items-center justify-center gap-2 text-xs text-muted-foreground w-full max-w-lg">
                            <x-hugeicons-plus-sign class="w-4 h-4 text-primary" />
                            <span>{{ __('pages.builder.empty_canvas.drag_hint') }}</span>
                        </div>
                    </div>
                </div>
            </template>

            {{-- ================================================================
                 SECTIONS LIST
                 ================================================================ --}}
            <template x-if="content.sections && content.sections.length > 0">
                <div class="w-full">
                    <template x-for="(sec, sIdx) in content.sections" :key="sec.id">
                        <div>
                            {{-- Section Drop Slot Before --}}
                            <div
                                x-show="!previewMode && dragSource && (dragSource.kind === 'section' || dragSource.kind === 'catalog')"
                                @dragover.prevent="onDragOverSectionSlot(sIdx)"
                                @dragleave="onDragLeaveTarget()"
                                @drop.prevent.stop="onDropOnSectionSlot(sIdx)"
                                :class="dragOverTarget === 'sec-slot-' + sIdx ? 'h-12 bg-primary/15 border-2 border-dashed border-primary my-2 rounded-xl flex items-center justify-center' : 'h-2 my-0.5 hover:h-6 hover:bg-primary/10 rounded'"
                                class="w-full transition-all"
                            >
                                <span x-show="dragOverTarget === 'sec-slot-' + sIdx" class="text-xs font-bold text-primary flex items-center gap-1.5 pointer-events-none">
                                    <x-hugeicons-plus-sign class="w-4 h-4" />
                                    {{ __('pages.builder.sections.drop_here') }}
                                </span>
                            </div>

                            {{-- Section Element --}}
                            <section
                                :draggable="!previewMode ? 'true' : 'false'"
                                @dragstart="onDragStartSection(sIdx)"
                                @dragend="onDragEnd()"
                                @click.stop="if (!previewMode) selectElement(sec.id, 'section')"
                                @contextmenu.prevent.stop="openContextMenu($event, sec.id, 'section')"
                                :style="getSectionInlineStyle(sec)"
                                :class="[
                                    isSectionDark(sec) ? 'text-white' : 'text-slate-900',
                                    !previewMode ? 'hover:outline-1 hover:outline-dashed hover:outline-primary/40' : '',
                                    isSectionHiddenOn(sec) ? (previewMode ? 'hidden' : 'opacity-35 saturate-0') : ''
                                ]"
                                class="group/section relative transition-all"
                            >
                                <div
                                    x-show="!previewMode && isSectionHiddenOn(sec)"
                                    class="pointer-events-none absolute left-2 top-2 z-20 rounded-md bg-neutral-900/80 px-2 py-0.5 text-[10px] font-bold text-white shadow"
                                >{{ __('pages.builder.sidebar.hidden_badge') }}</div>

                                {{-- Selected Section Highlight Overlay --}}
                                <div
                                    x-show="!previewMode && selectedId === sec.id && selectedType === 'section'"
                                    class="absolute inset-0 border-2 border-primary bg-primary/8 pointer-events-none z-10"
                                ></div>

                                {{-- Centered Top Tab Section Action Bar --}}
                                <template x-if="!previewMode && selectedId === sec.id && selectedType === 'section'">
                                    <div
                                        @click.stop
                                        class="absolute top-0 left-1/2 -translate-x-1/2 bg-primary text-primary-foreground rounded-t-none rounded-b-xl shadow-lg flex items-center gap-1 px-3 py-1 text-xs font-bold z-30 animate-in fade-in duration-150"
                                    >
                                        <span class="cursor-grab active:cursor-grabbing p-0.5 opacity-80 hover:opacity-100" data-tooltip="{{ __('pages.builder.sections.reorder') }}">
                                            <x-hugeicons-drag-drop-vertical class="w-3.5 h-3.5" />
                                        </span>
                                        <span class="mr-1.5" x-text="sec.name || ('{{ __('pages.builder.sections.default_name', ['index' => '__IDX__']) }}').replace('__IDX__', sIdx + 1)"></span>

                                        <button
                                            type="button"
                                            @click.stop="moveSection(sec.id, 'up')"
                                            :disabled="sIdx === 0"
                                            class="p-1 hover:bg-primary-foreground/20 rounded disabled:opacity-30 transition cursor-pointer"
                                            data-tooltip="{{ __('pages.builder.sections.move_up') }}" aria-label="{{ __('pages.builder.sections.move_up') }}"
                                        >
                                            <x-hugeicons-arrow-up-01 class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            @click.stop="moveSection(sec.id, 'down')"
                                            :disabled="sIdx === content.sections.length - 1"
                                            class="p-1 hover:bg-primary-foreground/20 rounded disabled:opacity-30 transition cursor-pointer"
                                            data-tooltip="{{ __('pages.builder.sections.move_down') }}" aria-label="{{ __('pages.builder.sections.move_down') }}"
                                        >
                                            <x-hugeicons-arrow-down-01 class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            @click.stop="duplicateSection(sec.id)"
                                            class="p-1 hover:bg-primary-foreground/20 rounded transition cursor-pointer"
                                            data-tooltip="{{ __('views.builder_partials_canvas.duplicate_section_ctrl_d') }}" aria-label="{{ __('views.builder_partials_canvas.duplicate_section_ctrl_d') }}"
                                        >
                                            <x-hugeicons-copy-01 class="w-3.5 h-3.5" />
                                        </button>
                                        <div class="w-px h-3 bg-primary-foreground/30 mx-0.5"></div>
                                        <button
                                            type="button"
                                            @click.stop="deleteSection(sec.id)"
                                            class="p-1 hover:bg-destructive hover:text-white rounded transition cursor-pointer"
                                            data-tooltip="{{ __('pages.builder.sections.delete') }}" aria-label="{{ __('pages.builder.sections.delete') }}"
                                        >
                                            <x-hugeicons-delete-02 class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </template>

                                {{-- Section Container & Rows --}}
                                <div :class="getSectionContainerClass(sec)">
                                    <template x-for="row in (sec.rows || [])" :key="row.id">
                                        <div data-row-grid :class="getRowLayoutClass(sec)" class="grid grid-cols-12">
                                            <template x-for="(col, cIdx) in (row.columns || [])" :key="col.id">
                                                <div
                                                    @dragover.prevent="onDragOverColumn(col.id)"
                                                    @dragleave="onDragLeaveTarget()"
                                                    @drop.prevent.stop="onDropOnColumn(col.id)"
                                                    :class="[
                                                        getColumnSpanClass(col.width),
                                                        !previewMode ? 'min-h-[90px] rounded-xl p-2' : '',
                                                        dragOverTarget === 'col-' + col.id
                                                            ? 'border-2 border-dashed border-primary bg-primary/10 ring-2 ring-primary/20'
                                                            : (!previewMode
                                                                ? (isSectionDark(sec)
                                                                    ? 'border-2 border-dashed border-neutral-500/70 hover:border-neutral-300 hover:bg-white/[0.03]'
                                                                    : 'border-2 border-dashed border-neutral-300 hover:border-neutral-600 hover:bg-black/[0.03]')
                                                                : '')
                                                    ]"
                                                    class="transition-all relative flex flex-col justify-start"
                                                >
                                                    {{-- Column resize handle (drag to change the split with the next column) --}}
                                                    <template x-if="!previewMode && viewport !== 'mobile' && cIdx < (row.columns || []).length - 1">
                                                        <div
                                                            draggable="false"
                                                            @dragstart.prevent.stop
                                                            @mousedown.prevent.stop
                                                            @pointerdown.prevent.stop="startColumnResize($event, row.id, cIdx)"
                                                            @click.stop
                                                            title="{{ __('views.builder_partials_canvas.drag_to_resize_columns') }}"
                                                            class="group/resize absolute top-0 -right-[18px] z-30 flex h-full w-3 cursor-col-resize items-center justify-center touch-none"
                                                        >
                                                            <div
                                                                :class="resizing && resizing.rowId === row.id && resizing.colIdx === cIdx ? 'bg-primary opacity-100' : 'bg-primary/0 group-hover/resize:bg-primary/70'"
                                                                class="h-1/2 min-h-8 w-1 rounded-full transition-colors"
                                                            ></div>
                                                            <span
                                                                x-show="resizing && resizing.rowId === row.id && resizing.colIdx === cIdx && resizing.label"
                                                                x-text="resizing && resizing.label"
                                                                class="pointer-events-none absolute -top-6 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-primary px-2 py-0.5 text-[10px] font-bold text-primary-foreground shadow-md"
                                                            ></span>
                                                        </div>
                                                    </template>

                                                    {{-- Empty Column Prompt --}}
                                                    <template x-if="(!col.blocks || col.blocks.length === 0) && !previewMode">
                                                        <div
                                                            :class="isSectionDark(sec) ? 'border-neutral-600/60 bg-white/[0.02] hover:bg-white/[0.04] hover:border-neutral-400 text-neutral-300' : 'border-neutral-200 bg-neutral-50/60 hover:bg-neutral-100/70 hover:border-neutral-400 text-neutral-600'"
                                                            class="flex-1 min-h-[120px] flex flex-col items-center justify-center text-center p-4 rounded-xl border border-dashed transition-all group/emptycol select-none"
                                                        >
                                                            <div
                                                                :class="isSectionDark(sec) ? 'bg-white/10 text-white group-hover/emptycol:bg-primary group-hover/emptycol:text-primary-foreground' : 'bg-neutral-200/80 text-neutral-700 group-hover/emptycol:bg-primary group-hover/emptycol:text-primary-foreground'"
                                                                class="w-9 h-9 rounded-xl flex items-center justify-center mb-2 transition-transform group-hover/emptycol:scale-110"
                                                            >
                                                                <x-hugeicons-plus-sign class="w-4 h-4" />
                                                            </div>
                                                            <p class="text-xs font-semibold mb-0.5">
                                                                {{ __('pages.builder.columns.empty') }}
                                                            </p>
                                                            <p class="text-[11px] opacity-60 mb-3 max-w-[180px]" x-text="dragSource ? '{{ __('pages.builder.columns.drop_here') }}' : '{{ __('pages.builder.columns.drag_or_click') }}'"></p>
                                                            <button
                                                                type="button"
                                                                @click.stop="openQuickInserter($event, col.id, 0)"
                                                                :class="isSectionDark(sec) ? 'bg-white/10 hover:bg-white/20 text-white border-white/20' : 'bg-white hover:bg-neutral-50 text-neutral-900 border-neutral-300'"
                                                                class="h-7 px-3 text-[11px] font-semibold rounded-lg shadow-2xs border inline-flex items-center gap-1.5 transition cursor-pointer"
                                                            >
                                                                <x-hugeicons-plus-sign class="w-3.5 h-3.5" />
                                                                {{ __('pages.builder.columns.add_block') }}
                                                            </button>
                                                        </div>
                                                    </template>

                                                    {{-- Blocks inside Column --}}
                                                    <template x-for="(block, bIdx) in (col.blocks || [])" :key="block.id">
                                                        <div>
                                                            {{-- Block Insert Slot Before --}}
                                                            <div
                                                                x-show="!previewMode"
                                                                @dragover.prevent="onDragOverBlockSlot(col.id, bIdx)"
                                                                @dragleave="onDragLeaveTarget()"
                                                                @drop.prevent.stop="onDropOnBlockSlot(col.id, bIdx)"
                                                                :class="dragOverTarget === 'slot-' + col.id + '-' + bIdx ? 'h-8 my-1.5 bg-primary/15 border-2 border-dashed border-primary rounded-lg flex items-center justify-center' : 'h-2 -my-1 flex items-center justify-center'"
                                                                class="group/slot relative w-full transition-all z-20"
                                                            >
                                                                <template x-if="dragOverTarget === 'slot-' + col.id + '-' + bIdx">
                                                                    <span class="text-[10px] font-bold text-primary flex items-center gap-1 pointer-events-none">
                                                                        <x-hugeicons-plus-sign class="w-3 h-3" />
                                                                        {{ __('pages.builder.actions.drop_block_here') }}
                                                                    </span>
                                                                </template>
                                                                <template x-if="dragOverTarget !== 'slot-' + col.id + '-' + bIdx && !dragSource">
                                                                    <div class="w-full flex items-center justify-center opacity-0 group-hover/slot:opacity-100 transition-opacity duration-150">
                                                                        <div class="w-full h-[2px] bg-primary/40 rounded-full relative flex items-center justify-center">
                                                                            <button
                                                                                type="button"
                                                                                @click.stop="openQuickInserter($event, col.id, bIdx)"
                                                                                class="w-5 h-5 rounded-full bg-primary text-primary-foreground shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer"
                                                                            >
                                                                                <x-hugeicons-plus-sign class="w-3 h-3 stroke-[2.5]" />
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </template>
                                                            </div>

                                                            {{-- Block Wrapper --}}
                                                            <div
                                                                :draggable="!previewMode ? 'true' : 'false'"
                                                                @dragstart.stop="onDragStartBlock(block.id, col.id, bIdx)"
                                                                @dragend.stop="onDragEnd()"
                                                                @click.stop="if (!previewMode) selectElement(block.id, 'block')"
                                                                @contextmenu.prevent.stop="openContextMenu($event, block.id, 'block')"
                                                                :class="[
                                                                    selectedId === block.id && selectedType === 'block' && !previewMode
                                                                        ? 'z-20 ' + (block.type === 'plugin/slider' ? '' : 'ring-2 ring-primary shadow-sm')
                                                                        : (!previewMode ? 'hover:ring-1 hover:ring-primary/40' : ''),
                                                                    (block.type === 'plugin/slider' || isViewBlock(block.type)) ? 'rounded-none' : 'rounded-xl'
                                                                ]"
                                                                class="group/block relative transition-all"
                                                            >
                                                                {{-- Floating Block Toolbar --}}
                                                                <template x-if="!previewMode && selectedId === block.id && selectedType === 'block'">
                                                                    @include('dashboard::pages.builder.partials.block-floating-toolbar')
                                                                </template>

                                                                {{-- Block Visual Output --}}
                                                                @include('dashboard::pages.builder.partials.block-renderer')
                                                            </div>
                                                        </div>
                                                    </template>

                                                    {{-- End of Column Insert Slot --}}
                                                    <template x-if="col.blocks && col.blocks.length > 0 && !previewMode">
                                                        <div
                                                            @dragover.prevent="onDragOverBlockSlot(col.id, col.blocks.length)"
                                                            @dragleave="onDragLeaveTarget()"
                                                            @drop.prevent.stop="onDropOnBlockSlot(col.id, col.blocks.length)"
                                                            :class="dragOverTarget === 'slot-' + col.id + '-' + col.blocks.length ? 'h-8 my-1.5 bg-primary/15 border-2 border-dashed border-primary rounded-lg flex items-center justify-center' : 'h-3 mt-0.5 flex items-center justify-center'"
                                                            class="group/slot relative w-full transition-all z-20"
                                                        >
                                                            <template x-if="dragOverTarget === 'slot-' + col.id + '-' + col.blocks.length">
                                                                <span class="text-[10px] font-bold text-primary flex items-center gap-1 pointer-events-none">
                                                                    <x-hugeicons-plus-sign class="w-3 h-3" />
                                                                    {{ __('pages.builder.actions.drop_block_here') }}
                                                                </span>
                                                            </template>
                                                            <template x-if="dragOverTarget !== 'slot-' + col.id + '-' + col.blocks.length && !dragSource">
                                                                <div class="w-full flex items-center justify-center opacity-0 group-hover/slot:opacity-100 transition-opacity duration-150">
                                                                    <div class="w-full h-[2px] bg-primary/40 rounded-full relative flex items-center justify-center">
                                                                        <button
                                                                            type="button"
                                                                            @click.stop="openQuickInserter($event, col.id, col.blocks.length)"
                                                                            class="w-5 h-5 rounded-full bg-primary text-primary-foreground shadow-md flex items-center justify-center hover:scale-110 transition-transform cursor-pointer"
                                                                        >
                                                                            <x-hugeicons-plus-sign class="w-3 h-3 stroke-[2.5]" />
                                                                        </button>
                                                                    </div>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </section>
                        </div>
                    </template>

                    {{-- Final Section Drop Slot --}}
                    <div
                        x-show="!previewMode && dragSource && (dragSource.kind === 'section' || dragSource.kind === 'catalog')"
                        @dragover.prevent="onDragOverSectionSlot(content.sections.length)"
                        @dragleave="onDragLeaveTarget()"
                        @drop.prevent.stop="onDropOnSectionSlot(content.sections.length)"
                        :class="dragOverTarget === 'sec-slot-' + content.sections.length ? 'h-12 bg-primary/15 border-2 border-dashed border-primary my-2 rounded-xl flex items-center justify-center' : 'h-2 my-0.5 hover:h-6 hover:bg-primary/10 rounded'"
                        class="w-full transition-all"
                    >
                        <span x-show="dragOverTarget === 'sec-slot-' + content.sections.length" class="text-xs font-bold text-primary flex items-center gap-1.5 pointer-events-none">
                            <x-hugeicons-plus-sign class="w-4 h-4" />
                            {{ __('pages.builder.sections.drop_here') }}
                        </span>
                    </div>
                </div>
            </template>

            {{-- ================================================================
                 BOTTOM ADD SECTION TRIGGER (when content.sections.length > 0)
                 ================================================================ --}}
            <template x-if="!previewMode && content.sections && content.sections.length > 0">
                <div class="py-16 px-6 bg-gray-200 dark:bg-black/95 flex flex-col items-center justify-center gap-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-muted-foreground">
                        {{ __('pages.builder.sections.add') }}
                    </span>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5 max-w-2xl w-full">
                        <template x-for="preset in columnPresets" :key="preset.key">
                            <button
                                type="button"
                                @click.stop="addSection(preset.key)"
                                class="group p-3 rounded-xl border border-border bg-card hover:bg-primary/5 hover:border-primary/50 transition flex flex-col items-center gap-2 shadow-xs cursor-pointer"
                            >
                                <div class="w-full h-6 flex gap-0.5 items-stretch">
                                    <template x-for="(barW, idx) in preset.bars" :key="idx">
                                        <div
                                            :style="'width: ' + barW"
                                            class="rounded-[3px] bg-muted-foreground/30 group-hover:bg-primary transition-colors"
                                        ></div>
                                    </template>
                                </div>
                                <span class="text-[11px] font-semibold text-muted-foreground group-hover:text-primary transition" x-text="preset.label"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- Theme Footer Preview (when template !== 'without_layout') --}}
        <div x-show="pageMeta.template !== 'without_layout'" class="pointer-events-none select-none w-full overflow-hidden shrink-0">
            @includeIf('website::components.footer', ['footerMenuItems' => $footerMenuItems ?? [], 'theme' => $theme ?? []])
        </div>
    </div>

    {{-- ====================================================================
         QUICK BLOCK INSERTER POPOVER MODAL
         ==================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="quickInserter.open"
            @keydown.escape.window="quickInserter.open = false"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div @click="quickInserter.open = false" class="fixed inset-0 bg-black/20 backdrop-blur-[1px]"></div>
            <div
                @click.stop
                class="relative z-50 w-80 rounded-2xl border border-border bg-popover text-popover-foreground shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150"
            >
                <div class="p-2.5 border-b border-border bg-muted/30">
                    <div class="relative">
                        <x-hugeicons-search-01 class="w-3.5 h-3.5 text-muted-foreground absolute left-2.5 top-2.5 pointer-events-none" />
                        <input
                            type="text"
                            x-model="quickInserter.search"
                            x-ref="quickInserterSearch"
                            placeholder="{{ __('pages.builder.search_placeholder') }}"
                            class="w-full pl-8 pr-7 h-8 text-xs rounded-md border border-input bg-card focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        <template x-if="quickInserter.search">
                            <button
                                type="button"
                                @click="quickInserter.search = ''"
                                class="absolute right-2 top-2 text-muted-foreground hover:text-foreground cursor-pointer"
                            >
                                <x-hugeicons-cancel-01 class="w-3.5 h-3.5" />
                            </button>
                        </template>
                    </div>
                </div>

                <div class="max-h-72 overflow-y-auto p-2 sidebar-scrollbar">
                    <template x-if="quickInserterBlocks.length === 0">
                        <p class="text-center text-xs text-muted-foreground py-6">
                            {{ __('pages.builder.sidebar.no_elements_found') }}
                        </p>
                    </template>
                    <div class="grid grid-cols-3 gap-1.5">
                        <template x-for="b in quickInserterBlocks" :key="b.type">
                            <button
                                type="button"
                                @click="confirmQuickInsert(b)"
                                class="group p-2 rounded-xl border border-transparent hover:border-primary/40 hover:bg-primary/5 flex flex-col items-center justify-center text-center gap-1.5 transition cursor-pointer"
                            >
                                <div class="w-9 h-9 rounded-xl bg-muted/70 group-hover:bg-primary/15 text-muted-foreground group-hover:text-primary flex items-center justify-center transition">
                                    <span class="w-4 h-4 flex items-center justify-center" x-html="getBlockIconSvg(b.type)"></span>
                                </div>
                                <span class="text-[11px] font-medium text-foreground group-hover:text-primary line-clamp-1 leading-tight" x-text="b.name"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="px-3 py-2 border-t border-border bg-muted/20 flex items-center justify-between">
                    <span class="text-[10px] text-muted-foreground font-medium" x-text="@js(__('client.blocks_available')).replace(':count', registeredBlocks.length)"></span>
                    <button
                        type="button"
                        @click="quickInserter.open = false; activeSidebarTab = 'elements';"
                        class="text-[11px] font-semibold text-primary hover:underline cursor-pointer"
                    >
                        {{ __('pages.builder.browse_all') }}
                    </button>
                </div>
            </div>
        </div>
    </template>
    {{-- Right-click context menu (Elementor style) --}}
    <div
        x-show="contextMenu.open"
        x-cloak
        @click.outside="closeContextMenu()"
        @contextmenu.prevent
        :style="{ top: contextMenu.y + 'px', left: contextMenu.x + 'px' }"
        class="fixed z-[70] w-52 rounded-xl border border-border bg-popover p-1 text-popover-foreground shadow-xl text-xs"
    >
        <button type="button" @click.stop="runContextAction('copy')" class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 hover:bg-muted cursor-pointer">
            <span class="flex items-center gap-2"><x-hugeicons-copy-01 class="h-3.5 w-3.5" /> {{ __('views.builder_partials_canvas.copy') }}</span><kbd class="text-[10px] text-muted-foreground">Ctrl+C</kbd>
        </button>
        <button type="button" @click.stop="runContextAction('cut')" class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 hover:bg-muted cursor-pointer">
            <span class="flex items-center gap-2"><x-hugeicons-scissor class="h-3.5 w-3.5" /> {{ __('views.builder_partials_canvas.cut') }}</span><kbd class="text-[10px] text-muted-foreground">Ctrl+X</kbd>
        </button>
        <button
            type="button"
            @click.stop="runContextAction('paste')"
            :disabled="!hasClipboard"
            class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 hover:bg-muted disabled:opacity-40 disabled:hover:bg-transparent cursor-pointer disabled:cursor-not-allowed"
        >
            <span class="flex items-center gap-2"><x-hugeicons-task-add-01 class="h-3.5 w-3.5" /> {{ __('views.builder_partials_canvas.paste') }}</span><kbd class="text-[10px] text-muted-foreground">Ctrl+V</kbd>
        </button>
        <div class="my-1 h-px bg-border"></div>
        <button type="button" @click.stop="runContextAction('duplicate')" class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 hover:bg-muted cursor-pointer">
            <span class="flex items-center gap-2"><x-hugeicons-copy-02 class="h-3.5 w-3.5" /> {{ __('views.builder_partials_canvas.duplicate') }}</span><kbd class="text-[10px] text-muted-foreground">Ctrl+D</kbd>
        </button>
        <button type="button" @click.stop="runContextAction('up')" class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 hover:bg-muted cursor-pointer">
            <span class="flex items-center gap-2"><x-hugeicons-arrow-up-01 class="h-3.5 w-3.5" /> {{ __('views.builder_partials_canvas.move_up') }}</span><kbd class="text-[10px] text-muted-foreground">Alt+↑</kbd>
        </button>
        <button type="button" @click.stop="runContextAction('down')" class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 hover:bg-muted cursor-pointer">
            <span class="flex items-center gap-2"><x-hugeicons-arrow-down-01 class="h-3.5 w-3.5" /> {{ __('views.builder_partials_canvas.move_down') }}</span><kbd class="text-[10px] text-muted-foreground">Alt+↓</kbd>
        </button>
        <div class="my-1 h-px bg-border"></div>
        <button type="button" @click.stop="runContextAction('delete')" class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 text-destructive hover:bg-destructive/10 cursor-pointer">
            <span class="flex items-center gap-2"><x-hugeicons-delete-02 class="h-3.5 w-3.5" /> {{ __('views.shared.delete') }}</span><kbd class="text-[10px] opacity-70">Del</kbd>
        </button>
    </div>

</main>
