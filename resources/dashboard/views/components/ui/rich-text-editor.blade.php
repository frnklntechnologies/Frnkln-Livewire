@props([
    'name' => '',
    'id' => null,
    'value' => '',
    'placeholder' => __('client.editor_placeholder'),
    'height' => 'min-h-[320px]',
    'label' => __('client.editor_fullscreen_title'),
])

@php
    $inputId = $id ?? ($name ? 'rte_' . $name : 'rte_' . uniqid());
    $toolbarButton = 'h-8 w-8 rounded-md flex items-center justify-center transition cursor-pointer';
    $menuItem = 'w-full text-left px-2 py-1.5 rounded hover:bg-muted flex items-center gap-2 cursor-pointer';
@endphp

<div
    class="plate-editor-wrapper w-full min-w-0 max-w-full"
    :class="fullscreen ? 'fixed inset-0 z-[60] flex flex-col bg-background' : 'relative rounded-md border border-input bg-transparent dark:bg-input/30 shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-ring/50 focus-within:ring-[3px]'"
    @keydown.escape.window="fullscreen && !setsOpen && !linkModalOpen && toggleFullscreen()"
    x-data="richTextEditor({
        content: @js(old($name, $value) ?? ''),
        placeholder: @js($placeholder)
    })"
    @scroll.capture.window.passive="updatePositions()"
    @resize.window.passive="updatePositions()"
>
    {{-- Toolbar (Statamic Bard parity) --}}
    <div class="flex w-full items-center gap-2 border-b border-border/70 bg-muted/30 px-3 py-2 select-none" :class="fullscreen ? '' : 'rounded-t-md'">
        <span x-show="fullscreen" x-cloak class="min-w-0 flex-1 truncate text-sm font-semibold text-foreground">{{ $label }}</span>
        <div class="flex flex-wrap items-center gap-0.5">
        <button type="button" @click="editor?.chain().focus().toggleHeading({ level: 2 }).run()"
            :class="activeStates.h2 ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.ui_rich_text_editor.heading_2') }}" aria-label="{{ __('views.ui_rich_text_editor.heading_2') }}">
            <x-hugeicons-heading-02 class="h-4 w-4" />
        </button>
        <button type="button" @click="editor?.chain().focus().toggleHeading({ level: 3 }).run()"
            :class="activeStates.h3 ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.ui_rich_text_editor.heading_3') }}" aria-label="{{ __('views.ui_rich_text_editor.heading_3') }}">
            <x-hugeicons-heading-03 class="h-4 w-4" />
        </button>
        <button type="button" @click="editor?.chain().focus().toggleBold().run()"
            :class="activeStates.bold ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.shared.bold_ctrl_b') }}" aria-label="{{ __('views.shared.bold_ctrl_b') }}">
            <x-hugeicons-text-bold class="h-4 w-4" />
        </button>
        <button type="button" @click="editor?.chain().focus().toggleItalic().run()"
            :class="activeStates.italic ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.shared.italic_ctrl_i') }}" aria-label="{{ __('views.shared.italic_ctrl_i') }}">
            <x-hugeicons-text-italic class="h-4 w-4" />
        </button>
        <button type="button" @click="editor?.chain().focus().toggleBulletList().run()"
            :class="activeStates.bulletList ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.ui_rich_text_editor.bulleted_list') }}" aria-label="{{ __('views.ui_rich_text_editor.bulleted_list') }}">
            <x-hugeicons-left-to-right-list-bullet class="h-4 w-4" />
        </button>
        <button type="button" @click="editor?.chain().focus().toggleOrderedList().run()"
            :class="activeStates.orderedList ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.ui_rich_text_editor.numbered_list') }}" aria-label="{{ __('views.ui_rich_text_editor.numbered_list') }}">
            <x-hugeicons-left-to-right-list-number class="h-4 w-4" />
        </button>
        <button type="button" @click="editor?.chain().focus().unsetAllMarks().clearNodes().run()"
            class="{{ $toolbarButton }} text-muted-foreground hover:bg-background/80 hover:text-foreground" data-tooltip="{{ __('views.ui_rich_text_editor.clear_formatting') }}" aria-label="{{ __('views.ui_rich_text_editor.clear_formatting') }}">
            <x-hugeicons-eraser class="h-4 w-4" />
        </button>
        <button type="button" @click="editor?.chain().focus().toggleBlockquote().run()"
            :class="activeStates.blockquote ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.ui_rich_text_editor.quote') }}" aria-label="{{ __('views.ui_rich_text_editor.quote') }}">
            <x-hugeicons-quote-up class="h-4 w-4" />
        </button>
        <button type="button" @click="linkUrl = editor?.getAttributes('link').href || 'https://'; linkModalOpen = true"
            :class="editor?.isActive('link') ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.ui_rich_text_editor.insert_link_2') }}" aria-label="{{ __('views.ui_rich_text_editor.insert_link_2') }}">
            <x-hugeicons-link-01 class="h-4 w-4" />
        </button>
        <button type="button" @click="openMediaPicker()"
            class="{{ $toolbarButton }} text-muted-foreground hover:bg-background/80 hover:text-foreground" data-tooltip="{{ __('views.ui_rich_text_editor.insert_media') }}" aria-label="{{ __('views.ui_rich_text_editor.insert_media') }}">
            <x-hugeicons-image-01 class="h-4 w-4" />
        </button>

        {{-- Table (edit it afterwards with the floating table bar) --}}
        <button type="button" @click="!activeStates.inTable && editor?.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run()"
            :class="activeStates.inTable ? 'bg-background text-foreground shadow-2xs' : 'text-muted-foreground hover:bg-background/80 hover:text-foreground'"
            class="{{ $toolbarButton }}" data-tooltip="{{ __('views.ui_rich_text_editor.table') }}" aria-label="{{ __('views.ui_rich_text_editor.table') }}">
            <x-hugeicons-table class="h-4 w-4" />
        </button>
        </div>

        <div class="flex flex-1 justify-end">
            <button type="button" @click="toggleFullscreen()" class="{{ $toolbarButton }} text-muted-foreground hover:bg-background/80 hover:text-foreground"
                x-tooltip="fullscreen ? @js(__('client.editor_exit_fullscreen')) : @js(__('client.editor_fullscreen'))">
                <x-hugeicons-full-screen class="h-4 w-4" x-show="!fullscreen" />
                <x-hugeicons-minimize-screen class="h-4 w-4" x-show="fullscreen" x-cloak />
            </button>
        </div>
    </div>

    {{-- Editor Content --}}
    <div x-show="!rawHtmlMode" class="relative w-full" :class="fullscreen ? 'flex min-h-0 flex-1 flex-col' : ''">
        {{-- "+" trigger on empty line, sits half outside the editor border --}}
        <button
            type="button"
            x-show="emptyLine && plusVisible"
            x-cloak
            :style="{ top: plusTop + 'px', left: plusLeft + 'px' }"
            @mousedown.prevent
            @click.stop="setsOpen ? setsOpen = false : openSets()"
            class="fixed z-40 h-8 w-8 rounded-md border border-border bg-card text-muted-foreground hover:text-foreground flex items-center justify-center shadow-xs cursor-pointer"
            data-tooltip="{{ __('views.ui_rich_text_editor.insert_set') }}" aria-label="{{ __('views.ui_rich_text_editor.insert_set') }}"
        >
            <x-hugeicons-add-01 class="h-4 w-4" />
        </button>

        {{-- Image actions --}}
        <div
            x-show="imageBar.open"
            x-cloak
            @mousedown="$event.target.tagName !== 'INPUT' && $event.preventDefault()"
            :style="{ top: imageBar.top + 'px', left: imageBar.left + 'px' }"
            class="fixed z-40 flex -translate-x-1/2 items-center gap-2 rounded-lg border border-border bg-popover p-1.5 shadow-md text-popover-foreground text-xs font-medium"
        >
            <template x-if="!imageBar.altOpen">
                <div class="flex items-center gap-2">
                    <button type="button" @click="imageBar.altOpen = true" class="flex items-center gap-1.5 rounded-md border border-border px-2.5 py-1.5 hover:bg-muted cursor-pointer">
                        <x-hugeicons-text class="h-3.5 w-3.5" />
                        <span>{{ __('views.ui_rich_text_editor.edit_alt_text') }}</span>
                    </button>
                    <button type="button" @click="replaceImage()" class="flex items-center gap-1.5 rounded-md border border-border px-2.5 py-1.5 hover:bg-muted cursor-pointer">
                        <x-hugeicons-image-02 class="h-3.5 w-3.5" />
                        <span>{{ __('views.ui_rich_text_editor.replace') }}</span>
                    </button>
                    <button type="button" @click="removeImage()" class="flex items-center gap-1.5 rounded-md border border-border px-2.5 py-1.5 text-destructive hover:bg-destructive/10 cursor-pointer">
                        <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                        <span>{{ __('views.shared.remove') }}</span>
                    </button>
                </div>
            </template>
            <template x-if="imageBar.altOpen">
                <div class="flex items-center gap-2">
                    <input
                        type="text"
                        x-model="imageBar.alt"
                        x-init="$nextTick(() => $el.focus())"
                        placeholder="{{ __('views.ui_rich_text_editor.alt_text') }}"
                        @keydown.enter.prevent="applyImageAlt()"
                        @keydown.escape.stop="imageBar.altOpen = false"
                        class="h-8 w-56 rounded-md border border-input bg-transparent px-2 text-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                    />
                    <button type="button" @click="applyImageAlt()" class="rounded-md bg-primary px-2.5 py-1.5 text-primary-foreground hover:bg-primary/90 cursor-pointer">{{ __('views.ui_rich_text_editor.apply') }}</button>
                    <button type="button" @click="imageBar.altOpen = false" class="rounded-md border border-border px-2.5 py-1.5 hover:bg-muted cursor-pointer">{{ __('views.shared.cancel') }}</button>
                </div>
            </template>
        </div>

        {{-- Table actions (floats under the active table) --}}
        @php
            $tableActions = [
                ['addColumnBefore', 'column-insert', 'table_add_column_before', '-scale-x-100'],
                ['addColumnAfter', 'column-insert', 'table_add_column_after', ''],
                ['deleteColumn', 'column-delete', 'table_delete_column', ''],
                ['addRowBefore', 'row-insert', 'table_add_row_before', '-scale-y-100'],
                ['addRowAfter', 'row-insert', 'table_add_row_after', ''],
                ['deleteRow', 'row-delete', 'table_delete_row', ''],
                ['toggleHeaderRow', 'layout-top', 'table_toggle_header_row', ''],
                ['toggleHeaderColumn', 'layout-left', 'table_toggle_header_column', ''],
                ['toggleHeaderCell', 'grid-2-x-2-check', 'table_toggle_header_cell', ''],
                ['mergeOrSplit', 'combine', 'table_merge_split', ''],
                ['deleteTable', 'delete-02', 'table_delete', 'text-destructive'],
            ];
        @endphp
        <div
            x-show="tableBar.open"
            x-cloak
            @mousedown.prevent
            :style="{ top: tableBar.top + 'px', left: tableBar.left + 'px' }"
            class="fixed z-40 flex items-center gap-0.5 rounded-xl border border-border bg-popover p-1.5 shadow-md text-popover-foreground"
        >
            @foreach ($tableActions as [$command, $icon, $labelKey, $iconClass])
                <button
                    type="button"
                    @click="editor?.chain().focus().{{ $command }}().run(); $nextTick(() => updateTableBar())"
                    x-tooltip="@js(__('client.'.$labelKey))"
                    class="h-8 w-8 rounded-md flex items-center justify-center text-muted-foreground hover:bg-muted hover:text-foreground cursor-pointer {{ $iconClass === 'text-destructive' ? 'hover:text-destructive' : '' }}"
                >
                    <x-dynamic-component :component="'hugeicons-'.$icon" class="h-4 w-4 {{ $iconClass }}" />
                </button>
            @endforeach
        </div>
        {{-- Sets picker --}}
        <div
            x-show="setsOpen"
            x-cloak
            @click.outside="setsOpen = false"
            @keydown.escape.window="setsOpen = false"
            :style="{ top: menuTop + 'px', left: menuLeft + 'px' }"
            class="fixed z-50 w-80 max-w-[calc(100%-1.5rem)] rounded-xl border border-border bg-popover p-2 shadow-lg text-popover-foreground"
        >
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <x-hugeicons-search-01 class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <input
                        x-ref="setsSearch"
                        x-model="setsQuery"
                        type="text"
                        placeholder="{{ __('views.ui_rich_text_editor.search_sets') }}"
                        @keydown.enter.prevent="filteredSets[0] && insertSet(filteredSets[0].id)"
                        class="h-9 w-full rounded-lg border border-input bg-background pl-8 pr-2 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                    />
                </div>
                <div class="flex items-center rounded-lg border border-border p-0.5">
                    <button type="button" @click="setsView = 'list'" :class="setsView === 'list' ? 'bg-muted text-foreground' : 'text-muted-foreground'" class="h-7 w-7 rounded-md flex items-center justify-center cursor-pointer" data-tooltip="{{ __('views.ui_rich_text_editor.list') }}" aria-label="{{ __('views.ui_rich_text_editor.list') }}">
                        <x-hugeicons-list-view class="h-4 w-4" />
                    </button>
                    <button type="button" @click="setsView = 'grid'" :class="setsView === 'grid' ? 'bg-muted text-foreground' : 'text-muted-foreground'" class="h-7 w-7 rounded-md flex items-center justify-center cursor-pointer" data-tooltip="{{ __('views.ui_rich_text_editor.grid') }}" aria-label="{{ __('views.ui_rich_text_editor.grid') }}">
                        <x-hugeicons-grid-view class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <div class="mt-2 gap-1" :class="setsView === 'grid' ? 'grid grid-cols-2' : 'flex flex-col'">
                <template x-for="set in filteredSets" :key="set.id">
                    <button
                        type="button"
                        @click="insertSet(set.id)"
                        class="flex items-center gap-2 rounded-lg bg-muted/40 px-3 py-2.5 text-left text-sm font-medium hover:bg-muted cursor-pointer"
                    >
                        <x-hugeicons-add-01 class="h-4 w-4 text-muted-foreground" />
                        <span x-text="set.label"></span>
                    </button>
                </template>
                <p x-show="filteredSets.length === 0" class="col-span-2 px-3 py-2 text-sm text-muted-foreground">{{ __('views.ui_rich_text_editor.no_sets_found') }}</p>
            </div>
        </div>

        <div x-ref="editorScroll" class="w-full overflow-y-auto" :class="fullscreen ? 'min-h-0 flex-1 bg-muted/30 px-4 py-8' : '{{ $height }} min-h-[320px] max-h-[650px]'">
            <div x-ref="editorCard" :class="fullscreen ? 'mx-auto max-w-4xl rounded-lg bg-card px-14 py-12 shadow-sm min-h-[70vh]' : ''">
                <div x-ref="editorEl" class="min-h-[320px] outline-none"></div>
            </div>
        </div>
    </div>

    {{-- Raw HTML Container --}}
    <div x-show="rawHtmlMode" x-cloak class="w-full {{ $height }}" :class="fullscreen ? 'min-h-0 flex-1' : ''">
        <textarea
            x-model="content"
            class="w-full h-full min-h-[320px] p-4 font-mono text-xs text-foreground bg-background outline-none resize-y border-none focus:ring-0"
            placeholder="{{ __('views.ui_rich_text_editor.type_html_code_here') }}"
        ></textarea>
    </div>

    {{-- Footer --}}
    <div class="flex items-center justify-between border-t border-border/70 px-3 py-2 text-xs text-muted-foreground" :class="fullscreen ? '' : 'rounded-b-md'">
        <span><span x-text="readingTime"></span> {{ __('views.ui_rich_text_editor.reading_time') }}</span>
        <button
            type="button"
            @click="toggleRawHtml()"
            :class="rawHtmlMode ? 'bg-primary text-primary-foreground' : 'hover:text-foreground'"
            class="flex items-center gap-1.5 rounded px-2 py-0.5 cursor-pointer transition"
            data-tooltip="{{ __('views.ui_rich_text_editor.switch_between_visual_and_html_code') }}" aria-label="{{ __('views.ui_rich_text_editor.switch_between_visual_and_html_code') }}"
        >
            <x-hugeicons-code class="h-3.5 w-3.5" />
            <span x-text="rawHtmlMode ? 'Visual' : 'HTML'"></span>
        </button>
    </div>

    {{-- Hidden Input for form submission --}}
    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" :value="content" />

    {{-- Video Embed Dialog --}}
    <x-ui.dialog x-model="videoModalOpen" class="contents">
        <div class="space-y-4">
            <div>
                <h3 class="text-base font-semibold leading-none tracking-tight">{{ __('views.ui_rich_text_editor.embed_video') }}</h3>
                <p class="text-xs text-muted-foreground mt-1">{{ __('views.ui_rich_text_editor.video_providers_hint') }}</p>
            </div>

            <div class="grid gap-2">
                <label class="text-xs font-medium">URL</label>
                {{-- type="text": this dialog sits inside the host form; see the link dialog below. --}}
                <x-ui.input
                    type="text"
                    inputmode="url"
                    x-model="videoUrl"
                    x-effect="if (videoModalOpen) $nextTick(() => $el.focus())"
                    @input="videoError = false"
                    @keydown.enter.prevent="insertVideo()"
                    placeholder="https://www.youtube.com/watch?v=..."
                    ::aria-invalid="videoError"
                />
                <p x-show="videoError" x-cloak class="text-xs text-destructive">{{ __('views.ui_rich_text_editor.video_url_invalid') }}</p>
            </div>

            <div class="flex items-center justify-end gap-2">
                <x-ui.button type="button" variant="outline" @click="videoModalOpen = false">
                    {{ __('views.shared.cancel') }}
                </x-ui.button>
                <x-ui.button type="button" @click="insertVideo()">
                    {{ __('views.ui_rich_text_editor.insert_video') }}
                </x-ui.button>
            </div>
        </div>
    </x-ui.dialog>

    {{-- Link Dialog --}}
    <x-ui.dialog x-model="linkModalOpen" class="contents">
        <div class="space-y-4">
            <h3 class="text-base font-semibold leading-none tracking-tight">{{ __('views.ui_rich_text_editor.insert_link') }}</h3>

            <div class="grid gap-2">
                <label class="text-xs font-medium">URL</label>
                {{-- type="text": this dialog sits inside the host form, and an invalid type="url" (e.g. the "https://"
                     prefill) would silently block that form's native validation and submit. --}}
                <x-ui.input
                    type="text"
                    inputmode="url"
                    autocomplete="url"
                    x-model="linkUrl"
                    @keydown.enter.prevent="setLink()"
                    placeholder="https://exemplo.com"
                />
            </div>

            <div class="flex items-center justify-end gap-2">
                <x-ui.button type="button" variant="outline" @click="linkModalOpen = false">
                    {{ __('views.shared.cancel') }}
                </x-ui.button>
                <x-ui.button type="button" @click="setLink()">
                    {{ __('views.ui_rich_text_editor.apply') }}
                </x-ui.button>
            </div>
        </div>
    </x-ui.dialog>

</div>
