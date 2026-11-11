{{-- Builder Navigator Floating Panel --}}
<aside
    x-show="!previewMode && navigatorOpen"
    x-cloak
    class="absolute right-6 top-6 bottom-6 w-72 sm:w-80 bg-card/95 backdrop-blur-md border border-border flex flex-col text-card-foreground select-none overflow-hidden shadow-2xl rounded-xl z-40"
>
    {{-- Header --}}
    <div class="p-3.5 border-b border-border flex items-center justify-between bg-muted/40">
        <div class="flex items-center gap-2">
            <x-hugeicons-layers-01 class="w-4 h-4 text-primary" />
            <span class="font-bold text-xs uppercase tracking-wider text-foreground">
                {{ __('pages.builder.navigator') }}
            </span>
        </div>
        <button
            type="button"
            @click="navigatorOpen = false"
            class="inline-flex items-center justify-center h-6 w-6 rounded-md text-muted-foreground hover:text-foreground hover:bg-accent transition cursor-pointer"
        >
            <x-hugeicons-cancel-01 class="w-3.5 h-3.5" />
        </button>
    </div>

    {{-- Tree Body --}}
    <div class="flex-1 overflow-y-auto sidebar-scrollbar p-2 space-y-1 text-xs">
        <template x-if="!content.sections || content.sections.length === 0">
            <div class="text-center py-12 px-4 text-muted-foreground">
                <p>{{ __('pages.builder.empty_canvas.title') }}</p>
            </div>
        </template>

        <template x-for="(sec, sIdx) in content.sections" :key="sec.id">
            <div class="space-y-0.5">
                {{-- Section Drop Zone Before --}}
                <div
                    @dragover.prevent="onDragOverSectionSlot(sIdx)"
                    @dragleave="onDragLeaveTarget()"
                    @drop.prevent.stop="onDropOnSectionSlot(sIdx)"
                    :class="dragSource && dragSource.kind === 'section' && dragOverTarget === 'sec-slot-' + sIdx ? 'h-4 bg-primary/20 border-2 border-dashed border-primary my-0.5' : 'h-0.5'"
                    class="transition-all rounded"
                ></div>

                {{-- Section Item --}}
                <div
                    draggable="true"
                    @dragstart="onDragStartSection(sIdx)"
                    @dragend="onDragEnd()"
                    @click.stop="selectElement(sec.id, 'section')"
                    :class="selectedId === sec.id && selectedType === 'section' ? 'bg-primary/15 text-primary border border-primary/30 font-semibold' : 'hover:bg-accent text-foreground'"
                    class="group flex items-center justify-between px-2 py-1.5 rounded-lg cursor-pointer transition"
                >
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span
                            class="cursor-grab active:cursor-grabbing text-muted-foreground hover:text-foreground"
                            title="{{ __('pages.builder.reorder_section') }}"
                        >
                            <x-hugeicons-drag-drop-vertical class="w-3.5 h-3.5" />
                        </span>
                        <button
                            type="button"
                            @click.stop="toggleNavNode(sec.id)"
                            class="p-0.5 hover:bg-muted rounded text-muted-foreground hover:text-foreground"
                        >
                            <template x-if="!collapsedNavNodes[sec.id]">
                                <x-hugeicons-chevron-down class="w-3.5 h-3.5" />
                            </template>
                            <template x-if="collapsedNavNodes[sec.id]">
                                <x-hugeicons-chevron-right class="w-3.5 h-3.5" />
                            </template>
                        </button>
                        <x-hugeicons-dashboard-square-01 class="w-3.5 h-3.5 shrink-0 text-primary" />
                        <span class="truncate" x-text="sec.name || ('{{ __('pages.builder.sections.default_name', ['index' => '__IDX__']) }}').replace('__IDX__', sIdx + 1)"></span>
                    </div>

                    <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition">
                        <button
                            type="button"
                            @click.stop="deleteSection(sec.id)"
                            class="p-1 text-muted-foreground hover:text-destructive rounded cursor-pointer"
                            data-tooltip="{{ __('pages.builder.sections.delete') }}" aria-label="{{ __('pages.builder.sections.delete') }}"
                        >
                            <x-hugeicons-delete-02 class="w-3 h-3" />
                        </button>
                    </div>
                </div>

                {{-- Rows & Columns inside Section --}}
                <div x-show="!collapsedNavNodes[sec.id]" class="pl-4 border-l border-border/60 ml-2.5 space-y-1 mt-0.5">
                    <template x-for="row in (sec.rows || [])" :key="row.id">
                        <div class="space-y-1">
                            <template x-for="(col, cIdx) in (row.columns || [])" :key="col.id">
                                <div class="space-y-0.5">
                                    {{-- Column Item --}}
                                    <div
                                        @click.stop="toggleNavNode(col.id)"
                                        @dragover.prevent="onDragOverColumn(col.id)"
                                        @dragleave="onDragLeaveTarget()"
                                        @drop.prevent.stop="onDropOnColumn(col.id)"
                                        :class="dragOverTarget === 'col-' + col.id ? 'bg-primary/15 border border-dashed border-primary text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent/50'"
                                        class="flex items-center justify-between px-2 py-1 rounded-md cursor-pointer transition"
                                    >
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <template x-if="!collapsedNavNodes[col.id]">
                                                <x-hugeicons-chevron-down class="w-3 h-3" />
                                            </template>
                                            <template x-if="collapsedNavNodes[col.id]">
                                                <x-hugeicons-chevron-right class="w-3 h-3" />
                                            </template>
                                            <x-hugeicons-layout-01 class="w-3 h-3 shrink-0" />
                                            <span class="truncate text-[11px]" x-text="('{{ __('pages.builder.columns.title', ['index' => '__IDX__']) }}').replace('__IDX__', cIdx + 1) + ' (' + col.width + '/12)'"></span>
                                        </div>
                                        <x-ui.badge variant="neutral" x-text="(col.blocks || []).length" x-bind:title="(col.blocks || []).length === 1 ? '1 item' : ((col.blocks || []).length + ' itens')"></x-ui.badge>
                                    </div>

                                    {{-- Blocks inside Column --}}
                                    <div x-show="!collapsedNavNodes[col.id]" class="pl-4 border-l border-border/50 ml-2 space-y-0.5">
                                        <template x-for="(block, bIdx) in (col.blocks || [])" :key="block.id">
                                            <div>
                                                {{-- Drop Slot before block --}}
                                                <div
                                                    @dragover.prevent="onDragOverBlockSlot(col.id, bIdx)"
                                                    @dragleave="onDragLeaveTarget()"
                                                    @drop.prevent.stop="onDropOnBlockSlot(col.id, bIdx)"
                                                    :class="dragOverTarget === 'slot-' + col.id + '-' + bIdx ? 'h-3 bg-primary/25 border border-dashed border-primary my-0.5' : 'h-0.5'"
                                                    class="transition-all rounded"
                                                ></div>

                                                <div
                                                    draggable="true"
                                                    @dragstart="onDragStartBlock(block.id, col.id, bIdx)"
                                                    @dragend="onDragEnd()"
                                                    @click.stop="selectElement(block.id, 'block')"
                                                    :class="selectedId === block.id && selectedType === 'block' ? 'bg-primary text-primary-foreground font-semibold shadow-2xs' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                                                    class="group flex items-center justify-between px-2 py-1.5 rounded-md cursor-pointer transition"
                                                >
                                                    <div class="flex items-center gap-1.5 min-w-0">
                                                        <span
                                                            :class="selectedId === block.id && selectedType === 'block' ? 'text-primary-foreground/80' : 'text-muted-foreground'"
                                                            class="cursor-grab active:cursor-grabbing"
                                                            title="{{ __('pages.builder.move_block') }}"
                                                        >
                                                            <x-hugeicons-drag-drop-vertical class="w-3 h-3" />
                                                        </span>
                                                        <span class="w-3.5 h-3.5 shrink-0 flex items-center justify-center" x-html="getBlockIconSvg(block.type)"></span>
                                                        <span class="truncate text-[11px]" x-text="getBlockDisplayLabel(block)"></span>
                                                    </div>

                                                    <div class="flex items-center gap-0.5 opacity-0 group-hover:opacity-100 transition">
                                                        <button
                                                            type="button"
                                                            @click.stop="duplicateBlock(block.id)"
                                                            :class="selectedId === block.id && selectedType === 'block' ? 'hover:bg-primary-foreground/20 text-primary-foreground' : 'hover:bg-muted text-muted-foreground hover:text-foreground'"
                                                            class="p-0.5 rounded cursor-pointer"
                                                            data-tooltip="{{ __('pages.builder.actions.duplicate') }}" aria-label="{{ __('pages.builder.actions.duplicate') }}"
                                                        >
                                                            <x-hugeicons-copy-01 class="w-2.5 h-2.5" />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click.stop="deleteBlock(block.id)"
                                                            :class="selectedId === block.id && selectedType === 'block' ? 'hover:bg-primary-foreground/20 text-primary-foreground' : 'hover:text-destructive text-muted-foreground'"
                                                            class="p-0.5 rounded cursor-pointer"
                                                            data-tooltip="{{ __('pages.builder.actions.delete') }}" aria-label="{{ __('pages.builder.actions.delete') }}"
                                                        >
                                                            <x-hugeicons-delete-02 class="w-2.5 h-2.5" />
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        {{-- End of Column Drop Slot --}}
                                        <div
                                            @dragover.prevent="onDragOverBlockSlot(col.id, (col.blocks || []).length)"
                                            @dragleave="onDragLeaveTarget()"
                                            @drop.prevent.stop="onDropOnBlockSlot(col.id, (col.blocks || []).length)"
                                            :class="dragOverTarget === 'slot-' + col.id + '-' + (col.blocks || []).length ? 'h-3 bg-primary/25 border border-dashed border-primary my-0.5' : 'h-1'"
                                            class="transition-all rounded"
                                        ></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        {{-- Final Section Drop Slot --}}
        <template x-if="content.sections && content.sections.length > 0">
            <div
                @dragover.prevent="onDragOverSectionSlot(content.sections.length)"
                @dragleave="onDragLeaveTarget()"
                @drop.prevent.stop="onDropOnSectionSlot(content.sections.length)"
                :class="dragSource && dragSource.kind === 'section' && dragOverTarget === 'sec-slot-' + content.sections.length ? 'h-4 bg-primary/20 border-2 border-dashed border-primary my-0.5' : 'h-1'"
                class="transition-all rounded"
            ></div>
        </template>
    </div>
</aside>

