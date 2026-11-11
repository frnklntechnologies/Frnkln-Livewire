{{-- Block Property Inspectors --}}

{{-- 1. HEADING INSPECTOR (core/heading) --}}
<template x-if="selectedElement.type === 'core/heading'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.heading_text') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.text || ''" @input="updateBlockProps(selectedElement.id, { text: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.heading_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.heading_tag') }}</label>
            <div class="grid grid-cols-6 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="t in ['h1', 'h2', 'h3', 'h4', 'h5', 'h6']" :key="t">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { tag: t })"
                        :class="(selectedElement.props?.tag || 'h2') === t ? 'bg-card text-primary shadow-xs border border-border/80 ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                        class="h-8 rounded-lg text-xs font-bold uppercase transition-all cursor-pointer"
                        x-text="t"
                    ></button>
                </template>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.heading_align') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'left' })"
                    :class="(selectedElement.props?.align || 'left') === 'left' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center gap-1.5 text-xs transition-all cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.left') }}" aria-label="{{ __('pages.builder.align.left') }}"
                >
                    <x-hugeicons-text-align-left class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'center' })"
                    :class="selectedElement.props?.align === 'center' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center gap-1.5 text-xs transition-all cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.center') }}" aria-label="{{ __('pages.builder.align.center') }}"
                >
                    <x-hugeicons-text-align-center class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'right' })"
                    :class="selectedElement.props?.align === 'right' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center gap-1.5 text-xs transition-all cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.right') }}" aria-label="{{ __('pages.builder.align.right') }}"
                >
                    <x-hugeicons-text-align-right class="w-4 h-4" />
                </button>
            </div>
        </div>
    </div>
</template>

{{-- 2. TEXT INSPECTOR (core/text) --}}
<template x-if="selectedElement.type === 'core/text'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.text_align') }}</label>
            <div class="grid grid-cols-4 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'left' })"
                    :class="(selectedElement.props?.align || 'left') === 'left' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.left') }}" aria-label="{{ __('pages.builder.align.left') }}"
                >
                    <x-hugeicons-text-align-left class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'center' })"
                    :class="selectedElement.props?.align === 'center' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.center') }}" aria-label="{{ __('pages.builder.align.center') }}"
                >
                    <x-hugeicons-text-align-center class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'right' })"
                    :class="selectedElement.props?.align === 'right' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.right') }}" aria-label="{{ __('pages.builder.align.right') }}"
                >
                    <x-hugeicons-text-align-right class="w-4 h-4" />
                </button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'justify' })"
                    :class="selectedElement.props?.align === 'justify' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.justify') }}" aria-label="{{ __('pages.builder.align.justify') }}"
                >
                    <x-hugeicons-text-align-justify-center class="w-4 h-4" />
                </button>
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label class="text-xs text-muted-foreground font-medium">{{ __('pages.builder.sidebar.text_content') }}</label>
                <span class="text-[10px] text-muted-foreground">{{ __('pages.builder.sidebar.supports_html') }}</span>
            </div>
            <x-ui.textarea rows="6" ::value="selectedElement.props?.content || ''" @input="updateBlockProps(selectedElement.id, { content: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.text_placeholder') }}" />
        </div>
    </div>
</template>

{{-- 3. BUTTON INSPECTOR (core/button) --}}
<template x-if="selectedElement.type === 'core/button'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.button_text') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.text || ''" @input="updateBlockProps(selectedElement.id, { text: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.button_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.button_link') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.url || ''" @input="updateBlockProps(selectedElement.id, { url: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.button_link_placeholder') }}" class="w-full text-xs font-mono" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.link_target') }}</label>
            <div class="grid grid-cols-2 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { target: '_self' })"
                    :class="(selectedElement.props?.target || '_self') === '_self' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center text-xs transition-all cursor-pointer"
                >{{ __('pages.builder.sidebar.target_self') }}</button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { target: '_blank' })"
                    :class="selectedElement.props?.target === '_blank' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center gap-1.5 text-xs transition-all cursor-pointer"
                >
                    <span>{{ __('pages.builder.sidebar.target_blank') }}</span>
                    <x-hugeicons-link-square-02 class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.button_align_width') }}</label>
            <div class="grid grid-cols-4 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'left' })"
                    :class="(selectedElement.props?.align || 'left') === 'left' ? 'bg-card text-primary shadow-xs border border-border/80 ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center cursor-pointer"
                ><x-hugeicons-text-align-left class="w-4 h-4" /></button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'center' })"
                    :class="selectedElement.props?.align === 'center' ? 'bg-card text-primary shadow-xs border border-border/80 ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center cursor-pointer"
                ><x-hugeicons-text-align-center class="w-4 h-4" /></button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'right' })"
                    :class="selectedElement.props?.align === 'right' ? 'bg-card text-primary shadow-xs border border-border/80 ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center cursor-pointer"
                ><x-hugeicons-text-align-right class="w-4 h-4" /></button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { align: 'full' })"
                    :class="selectedElement.props?.align === 'full' ? 'bg-card text-primary shadow-xs border border-border/80 ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground hover:bg-card/50'"
                    class="h-8 rounded-lg flex items-center justify-center cursor-pointer"
                    data-tooltip="{{ __('pages.builder.align.full') }}" aria-label="{{ __('pages.builder.align.full') }}"
                ><x-hugeicons-maximize-01 class="w-4 h-4" /></button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.button_style') }}</label>
                <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.variant || 'primary'" @change="updateBlockProps(selectedElement.id, { variant: $event.target.value })">
                    <option value="primary">{{ __('pages.builder.sidebar.button_style_primary') }}</option>
                    <option value="secondary">{{ __('pages.builder.sidebar.button_style_secondary') }}</option>
                    <option value="outline">{{ __('pages.builder.sidebar.button_style_outline') }}</option>
                    <option value="ghost">{{ __('pages.builder.sidebar.button_style_ghost') }}</option>
                </x-ui.native-select>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.button_size') }}</label>
                <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.size || 'md'" @change="updateBlockProps(selectedElement.id, { size: $event.target.value })">
                    <option value="sm">{{ __('pages.builder.sidebar.button_size_sm') }}</option>
                    <option value="md">{{ __('pages.builder.sidebar.button_size_default') }}</option>
                    <option value="lg">{{ __('pages.builder.sidebar.button_size_lg') }}</option>
                </x-ui.native-select>
            </div>
        </div>
    </div>
</template>

{{-- 4. IMAGE INSPECTOR (core/image) --}}
<template x-if="selectedElement.type === 'core/image'">
    <div class="space-y-4">
        <div class="space-y-2">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.image_file') }}</label>
            <template x-if="selectedElement.props?.src">
                <div class="relative rounded-xl overflow-hidden border border-border bg-muted/40 aspect-video group">
                    <img
                        :src="normalizeMediaUrl(selectedElement.props.src)"
                        :alt="selectedElement.props?.alt || ''"
                        class="w-full h-full object-cover"
                    />
                    <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2">
                        <button
                            type="button"
                            @click="openMediaPickerFor('block_src', selectedElement.id)"
                            class="inline-flex items-center gap-1 h-7 px-2.5 rounded-md bg-secondary text-secondary-foreground text-xs font-medium cursor-pointer"
                        >
                            <x-hugeicons-image-01 class="w-3.5 h-3.5" />
                            {{ __('pages.builder.sidebar.change_image') }}
                        </button>
                        <button
                            type="button"
                            @click="updateBlockProps(selectedElement.id, { src: '' })"
                            class="inline-flex items-center justify-center h-7 w-7 rounded-md bg-destructive text-white cursor-pointer"
                        >
                            <x-hugeicons-delete-02 class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!selectedElement.props?.src">
                <button
                    type="button"
                    @click="openMediaPickerFor('block_src', selectedElement.id)"
                    class="w-full h-24 rounded-xl border-2 border-dashed border-border hover:border-primary/50 hover:bg-primary/5 flex flex-col items-center justify-center gap-2 text-muted-foreground hover:text-primary transition cursor-pointer"
                >
                    <x-hugeicons-image-01 class="w-6 h-6" />
                    <span class="text-xs font-medium">{{ __('pages.builder.sidebar.select_image') }}</span>
                </button>
            </template>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.aspect_ratio') }}</label>
            <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.aspectRatio || 'auto'" @change="updateBlockProps(selectedElement.id, { aspectRatio: $event.target.value })">
                <option value="16/9">{{ __('pages.builder.sidebar.aspect_16_9') }}</option>
                <option value="4/3">{{ __('pages.builder.sidebar.aspect_4_3') }}</option>
                <option value="1/1">{{ __('pages.builder.sidebar.aspect_1_1') }}</option>
                <option value="auto">{{ __('pages.builder.sidebar.aspect_auto') }}</option>
            </x-ui.native-select>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.alt_text') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.alt || ''" @input="updateBlockProps(selectedElement.id, { alt: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.alt_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.caption') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.caption || ''" @input="updateBlockProps(selectedElement.id, { caption: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.caption_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5 pt-2 border-t border-border/50">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.image_link') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.url || ''" @input="updateBlockProps(selectedElement.id, { url: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.image_link_placeholder') }}" class="w-full text-xs font-mono" />
        </div>
    </div>
</template>

{{-- 5. COLUMNS INSPECTOR (core/columns) --}}
<template x-if="selectedElement.type === 'core/columns'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.blocks.columns.layout') }}</label>
            <div class="grid grid-cols-3 gap-2">
                <template x-for="colCount in [2, 3, 4]" :key="colCount">
                    <button
                        type="button"
                        @click="updateInnerColumnsCount(selectedElement.id, colCount)"
                        :class="(selectedElement.props?.columns?.length || 2) === colCount ? 'border-primary bg-primary/10 text-primary font-bold ring-1 ring-primary/20' : 'border-border bg-muted/30 hover:bg-muted text-muted-foreground'"
                        class="p-2.5 rounded-xl border text-xs transition cursor-pointer"
                        x-text="@js(__('client.columns_count')).replace(':count', colCount)"
                    ></button>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- 6. SPACER INSPECTOR (core/spacer) --}}
<template x-if="selectedElement.type === 'core/spacer'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label class="text-xs text-muted-foreground font-medium">{{ __('pages.builder.sidebar.spacer_height') }}</label>
                <span class="text-xs font-mono font-bold text-primary" x-text="(selectedElement.props?.height || 40) + 'px'"></span>
            </div>
            <input
                type="range"
                min="8"
                max="300"
                step="4"
                :value="selectedElement.props?.height || 40"
                @input="updateBlockProps(selectedElement.id, { height: Number($event.target.value) })"
                class="w-full accent-primary cursor-pointer"
            />
        </div>
        <div class="space-y-1.5">
            <label class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">{{ __('pages.builder.sidebar.spacer_shortcuts') }}</label>
            <div class="grid grid-cols-4 gap-1.5">
                <template x-for="h in [16, 32, 64, 120]" :key="h">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { height: h })"
                        :class="(selectedElement.props?.height || 40) === h ? 'border-primary bg-primary/10 text-primary font-bold' : 'border-border bg-muted/40 hover:bg-muted text-muted-foreground'"
                        class="py-1.5 rounded-lg border text-xs font-mono transition cursor-pointer"
                        x-text="h + 'px'"
                    ></button>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- 7. DIVIDER INSPECTOR (core/divider) --}}
<template x-if="selectedElement.type === 'core/divider'">
    <div class="space-y-3">
        <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.divider_style') }}</label>
        <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.style || 'solid'" @change="updateBlockProps(selectedElement.id, { style: $event.target.value })">
            <option value="solid">{{ __('pages.builder.sidebar.divider_solid') }}</option>
            <option value="dashed">{{ __('pages.builder.sidebar.divider_dashed') }}</option>
            <option value="dotted">{{ __('pages.builder.sidebar.divider_dotted') }}</option>
        </x-ui.native-select>
    </div>
</template>

{{-- 8. BLOCKQUOTE INSPECTOR (core/blockquote) --}}
<template x-if="selectedElement.type === 'core/blockquote'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.quote_text') }}</label>
            <x-ui.textarea rows="3" ::value="selectedElement.props?.quote || ''" @input="updateBlockProps(selectedElement.id, { quote: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.quote_placeholder') }}" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.quote_author') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.author || ''" @input="updateBlockProps(selectedElement.id, { author: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.quote_author_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.quote_style') }}</label>
            <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.variant || 'default'" @change="updateBlockProps(selectedElement.id, { variant: $event.target.value })">
                <option value="default">{{ __('pages.builder.sidebar.quote_style_sidebar') }}</option>
                <option value="clean">{{ __('pages.builder.sidebar.quote_style_clean') }}</option>
                <option value="card">{{ __('pages.builder.sidebar.quote_style_card') }}</option>
            </x-ui.native-select>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.alignment') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="al in ['left', 'center', 'right']" :key="al">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { align: al })"
                        :class="(selectedElement.props?.align || 'left') === al ? 'bg-card text-primary shadow-xs border border-border/80 ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                        class="h-8 rounded-lg flex items-center justify-center text-xs capitalize cursor-pointer"
                        x-text="al === 'left' ? @js(__('client.align_left_word')) : (al === 'center' ? @js(__('client.align_center_word')) : @js(__('client.align_right_word')))"
                    ></button>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- 9. ACCORDION INSPECTOR (core/accordion) --}}
<template x-if="selectedElement.type === 'core/accordion'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.accordion_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.accordion_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="flex items-center justify-between p-2.5 rounded-xl bg-muted/30 border border-border/60">
            <div>
                <span class="text-xs font-medium text-foreground block">{{ __('pages.builder.sidebar.open_first') }}</span>
                <span class="text-[10px] text-muted-foreground">{{ __('pages.builder.sidebar.open_first_desc') }}</span>
            </div>
            <x-ui.checkbox
                ::checked="selectedElement.props?.defaultOpenFirst !== false"
                @change="updateBlockProps(selectedElement.id, { defaultOpenFirst: $event.target.checked })" />
        </div>

        {{-- Accordion Appearance & Colors --}}
        <div class="space-y-2.5 pt-2 border-t border-border/60">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.item_background_style') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="bgOpt in [{k:'card',l:@js(__('client.bg_card'))},{k:'transparent',l:@js(__('client.bg_transparent'))},{k:'solid',l:@js(__('client.bg_solid'))}]" :key="bgOpt.k">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { bgType: bgOpt.k })"
                        :class="(selectedElement.props?.bgType || 'card') === bgOpt.k ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                        class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                        x-text="bgOpt.l"
                    ></button>
                </template>
            </div>

            <template x-if="selectedElement.props?.bgType === 'solid'">
                <div class="space-y-1">
                    <label class="text-[11px] text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.background_color') }}</label>
                    <div class="flex gap-2">
                        <input
                            type="color"
                            :value="selectedElement.props?.backgroundColor || '#ffffff'"
                            @input="updateBlockProps(selectedElement.id, { backgroundColor: $event.target.value })"
                            class="w-10 p-1 h-8.5 cursor-pointer rounded-lg border border-input bg-transparent"
                        />
                        <x-ui.input type="text" ::value="selectedElement.props?.backgroundColor || '#ffffff'" @input="updateBlockProps(selectedElement.id, { backgroundColor: $event.target.value })" class="flex-1 font-mono text-xs" />
                    </div>
                </div>
            </template>

            <div class="space-y-1">
                <label class="text-[11px] text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.text_color_optional') }}</label>
                <div class="flex gap-2">
                    <input
                        type="color"
                        :value="selectedElement.props?.textColor || '#0f172a'"
                        @input="updateBlockProps(selectedElement.id, { textColor: $event.target.value })"
                        class="w-10 p-1 h-8.5 cursor-pointer rounded-lg border border-input bg-transparent"
                    />
                    <x-ui.input type="text" ::value="selectedElement.props?.textColor || ''" @input="updateBlockProps(selectedElement.id, { textColor: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.automatic_theme') }}" class="flex-1 font-mono text-xs" />
                    <template x-if="selectedElement.props?.textColor">
                        <button
                            type="button"
                            @click="updateBlockProps(selectedElement.id, { textColor: '' })"
                            class="h-8.5 px-2 text-xs rounded-md border border-border hover:bg-accent text-muted-foreground cursor-pointer"
                        >{{ __('views.builder_partials_inspectors.clear') }}</button>
                    </template>
                </div>
            </div>
        </div>

        <div class="space-y-2 pt-2 border-t border-border/60">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-foreground" x-text="@js(__('client.items_count')).replace(':count', (selectedElement.props?.items || []).length)"></span>
                <button
                    type="button"
                    @click="addAccordionItem(selectedElement.id)"
                    class="inline-flex items-center gap-1 h-7 px-2.5 rounded-lg bg-primary/10 text-primary hover:bg-primary/20 text-xs font-semibold transition cursor-pointer"
                >
                    <x-hugeicons-plus-sign class="w-3.5 h-3.5" />
                    <span>{{ __('pages.builder.sidebar.accordion_add_item') }}</span>
                </button>
            </div>

            <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                <template x-for="(item, idx) in (selectedElement.props?.items || [])" :key="idx">
                    <div class="p-3 rounded-xl border border-border bg-muted/20 space-y-2 relative">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground" x-text="@js(__('client.item_number')).replace(':number', idx + 1)"></span>
                            <button
                                type="button"
                                @click="removeAccordionItem(selectedElement.id, idx)"
                                class="text-muted-foreground hover:text-destructive p-0.5 rounded cursor-pointer"
                            >
                                <x-hugeicons-delete-02 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                        <x-ui.input type="text" ::value="item.question || ''" @input="updateAccordionItem(selectedElement.id, idx, 'question', $event.target.value)" placeholder="{{ __('pages.builder.sidebar.accordion_question') }}" class="w-full text-xs" />
                        <x-ui.textarea rows="2" ::value="item.answer || ''" @input="updateAccordionItem(selectedElement.id, idx, 'answer', $event.target.value)" placeholder="{{ __('pages.builder.sidebar.accordion_answer') }}" />
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- 10. VIDEO INSPECTOR (core/video) --}}
<template x-if="selectedElement.type === 'core/video'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.video_url') }}</label>
            <div class="flex gap-1.5">
                <x-ui.input type="text" ::value="selectedElement.props?.url || ''" @input="updateBlockProps(selectedElement.id, { url: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.video_url_placeholder') }}" class="flex-1 text-xs font-mono" />
                <template x-if="selectedElement.props?.url">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { url: '' })"
                        class="h-8.5 w-8.5 inline-flex items-center justify-center rounded-md border border-border hover:bg-accent text-muted-foreground cursor-pointer"
                        data-tooltip="{{ __('pages.builder.sidebar.video_clear') }}" aria-label="{{ __('pages.builder.sidebar.video_clear') }}"
                    >
                        <x-hugeicons-cancel-01 class="w-3.5 h-3.5" />
                    </button>
                </template>
            </div>
        </div>

        <button
            type="button"
            @click="openMediaPickerFor('block_video', selectedElement.id)"
            class="w-full h-9 rounded-lg border border-dashed border-border hover:border-primary/50 hover:bg-primary/5 text-xs font-medium flex items-center justify-center gap-1.5 transition cursor-pointer"
        >
            <x-hugeicons-video-01 class="w-4 h-4 text-primary" />
            <span>{{ __('pages.builder.sidebar.video_select_media') }}</span>
        </button>

        <p class="text-[11px] text-muted-foreground leading-relaxed">
            {{ __('pages.builder.sidebar.video_help') }}
        </p>
    </div>
</template>

{{-- 11. FEATURE CARD INSPECTOR (core/feature) --}}
<template x-if="selectedElement.type === 'core/feature'">
    <div class="space-y-3.5">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.feature_icon') }}</label>
            <div class="grid grid-cols-7 gap-1.5 p-2 rounded-xl border border-border bg-muted/30">
                <template x-for="ic in ['Sparkles', 'Zap', 'Shield', 'Rocket', 'Star', 'Heart', 'Globe', 'Cpu', 'Layers', 'Compass', 'Award', 'Bolt', 'CheckCircle', 'Lock']" :key="ic">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { icon: ic })"
                        :class="(selectedElement.props?.icon || 'Sparkles') === ic ? 'bg-primary text-primary-foreground shadow-xs' : 'bg-card hover:bg-accent text-muted-foreground hover:text-foreground'"
                        class="h-8 w-8 rounded-lg flex items-center justify-center transition cursor-pointer"
                        x-tooltip="ic" :aria-label="ic"
                    >
                        <span class="w-4 h-4 flex items-center justify-center" x-html="getFeatureIconSvg(ic)"></span>
                    </button>
                </template>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.feature_badge') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.badge || ''" @input="updateBlockProps(selectedElement.id, { badge: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.feature_badge_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.feature_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.feature_title_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.feature_description') }}</label>
            <x-ui.textarea rows="3" ::value="selectedElement.props?.description || ''" @input="updateBlockProps(selectedElement.id, { description: $event.target.value })" />
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div class="space-y-1">
                <label class="text-[11px] text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.feature_link_text') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.linkText || ''" @input="updateBlockProps(selectedElement.id, { linkText: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.feature_link_text_placeholder') }}" class="w-full text-xs" />
            </div>
            <div class="space-y-1">
                <label class="text-[11px] text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.feature_link_url') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.linkUrl || ''" @input="updateBlockProps(selectedElement.id, { linkUrl: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.feature_link_url_placeholder') }}" class="w-full text-xs font-mono" />
            </div>
        </div>
    </div>
</template>

{{-- 12. CTA INSPECTOR (core/cta) --}}
<template x-if="selectedElement.type === 'core/cta'">
    <div class="space-y-3.5">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.cta_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.cta_subtitle') }}</label>
            <x-ui.textarea rows="3" ::value="selectedElement.props?.subtitle || ''" @input="updateBlockProps(selectedElement.id, { subtitle: $event.target.value })" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.alignment') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="al in ['left', 'center', 'right']" :key="al">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { align: al })"
                        :class="(selectedElement.props?.align || 'center') === al ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                        class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                        x-text="al === 'left' ? @js(__('client.align_left_word')) : (al === 'center' ? @js(__('client.align_center_word')) : @js(__('client.align_right_word')))"
                    ></button>
                </template>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div class="space-y-1">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.cta_button_text') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.buttonText || ''" @input="updateBlockProps(selectedElement.id, { buttonText: $event.target.value })" class="w-full text-xs" />
            </div>
            <div class="space-y-1">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.cta_button_url') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.buttonUrl || ''" @input="updateBlockProps(selectedElement.id, { buttonUrl: $event.target.value })" class="w-full text-xs font-mono" />
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.link_target') }}</label>
            <div class="grid grid-cols-2 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { target: '_self' })"
                    :class="(selectedElement.props?.target || '_self') === '_self' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                    class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                >{{ __('pages.builder.sidebar.target_self') }}</button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { target: '_blank' })"
                    :class="selectedElement.props?.target === '_blank' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                    class="h-8 rounded-lg flex items-center justify-center gap-1.5 text-xs cursor-pointer"
                >
                    <span>{{ __('pages.builder.sidebar.target_blank') }}</span>
                    <x-hugeicons-link-square-02 class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.cta_bg_color') }}</label>
            <div class="flex gap-2">
                <input
                    type="color"
                    :value="selectedElement.props?.bgColor || '#0f172a'"
                    @input="updateBlockProps(selectedElement.id, { bgColor: $event.target.value })"
                    class="w-10 p-1 h-8.5 cursor-pointer rounded-lg border border-input bg-transparent"
                />
                <x-ui.input type="text" ::value="selectedElement.props?.bgColor || '#0f172a'" @input="updateBlockProps(selectedElement.id, { bgColor: $event.target.value })" class="flex-1 font-mono text-xs" />
            </div>
        </div>
    </div>
</template>

{{-- 13. STATS INSPECTOR (core/stats) --}}
<template x-if="selectedElement.type === 'core/stats'">
    <div class="space-y-3.5">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.stats_value') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.value || ''" @input="updateBlockProps(selectedElement.id, { value: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.stats_value_placeholder') }}" class="w-full text-xs" />
        </div>
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.stats_label') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.label || ''" @input="updateBlockProps(selectedElement.id, { label: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.stats_label_placeholder') }}" class="w-full text-xs" />
        </div>
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.stats_description') }}</label>
            <x-ui.textarea rows="2" ::value="selectedElement.props?.description || ''" @input="updateBlockProps(selectedElement.id, { description: $event.target.value })" />
        </div>
    </div>
</template>

{{-- 14. TESTIMONIAL INSPECTOR (core/testimonial) --}}
<template x-if="selectedElement.type === 'core/testimonial'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.testimonial_cols') }}</label>
            <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.columns || 1" @change="updateBlockProps(selectedElement.id, { columns: Number($event.target.value) })">
                <option value="1">{{ __('pages.builder.sidebar.testimonial_col_1') }}</option>
                <option value="2">{{ __('pages.builder.sidebar.testimonial_col_2') }}</option>
                <option value="3">{{ __('pages.builder.sidebar.testimonial_col_3') }}</option>
            </x-ui.native-select>
        </div>

        <div class="space-y-2 pt-2 border-t border-border/60">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-foreground" x-text="@js(__('client.testimonials_count')).replace(':count', getTestimonialItems(selectedElement).length)"></span>
                <button
                    type="button"
                    @click="addTestimonialItem(selectedElement.id)"
                    class="inline-flex items-center gap-1 h-7 px-2.5 rounded-lg bg-primary/10 text-primary hover:bg-primary/20 text-xs font-semibold transition cursor-pointer"
                >
                    <x-hugeicons-plus-sign class="w-3.5 h-3.5" />
                    <span>{{ __('pages.builder.sidebar.add') }}</span>
                </button>
            </div>

            <div class="space-y-3 max-h-96 overflow-y-auto pr-1">
                <template x-for="(tItem, idx) in getTestimonialItems(selectedElement)" :key="idx">
                    <div class="p-3 rounded-xl border border-border bg-muted/20 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground" x-text="@js(__('client.testimonial_number')).replace(':number', idx + 1)"></span>
                            <template x-if="getTestimonialItems(selectedElement).length > 1">
                                <button
                                    type="button"
                                    @click="removeTestimonialItem(selectedElement.id, idx)"
                                    class="text-muted-foreground hover:text-destructive p-0.5 rounded cursor-pointer"
                                >
                                    <x-hugeicons-delete-02 class="w-3.5 h-3.5" />
                                </button>
                            </template>
                        </div>

                        <x-ui.textarea rows="2" ::value="tItem.quote || ''" @input="updateTestimonialItem(selectedElement.id, idx, 'quote', $event.target.value)" placeholder="{{ __('pages.builder.sidebar.testimonial_quote_placeholder') }}" />

                        <div class="grid grid-cols-2 gap-2">
                            <x-ui.input type="text" ::value="tItem.author || ''" @input="updateTestimonialItem(selectedElement.id, idx, 'author', $event.target.value)" placeholder="{{ __('pages.builder.sidebar.testimonial_author_placeholder') }}" class="w-full text-xs" />
                            <x-ui.input type="text" ::value="tItem.role || ''" @input="updateTestimonialItem(selectedElement.id, idx, 'role', $event.target.value)" placeholder="{{ __('pages.builder.sidebar.testimonial_role_placeholder') }}" class="w-full text-xs" />
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <div class="flex items-center gap-1">
                                <template x-for="st in [1,2,3,4,5]" :key="st">
                                    <button
                                        type="button"
                                        @click="updateTestimonialItem(selectedElement.id, idx, 'rating', st)"
                                        :class="st <= (tItem.rating || 5) ? 'text-amber-400' : 'text-muted-foreground/30'"
                                        class="text-sm cursor-pointer"
                                    >★</button>
                                </template>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <template x-if="tItem.avatar">
                                    <img :src="normalizeMediaUrl(tItem.avatar)" alt="" class="w-6 h-6 rounded-full object-cover border border-border" />
                                </template>
                                <button
                                    type="button"
                                    @click="openMediaPickerFor('testimonial_avatar', selectedElement.id, idx)"
                                    class="h-7 px-2 rounded-md border border-border bg-card hover:bg-accent text-[11px] font-medium cursor-pointer"
                                >
                                    <span x-text="tItem.avatar ? '{{ __('pages.builder.sidebar.testimonial_change_photo') }}' : '{{ __('pages.builder.sidebar.testimonial_photo_btn') }}'"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- 15. PRICING INSPECTOR (core/pricing) --}}
<template x-if="selectedElement.type === 'core/pricing'">
    <div class="space-y-3.5">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.pricing_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.name || selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { name: $event.target.value, title: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.pricing_title_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.pricing_price') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.price || ''" @input="updateBlockProps(selectedElement.id, { price: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.pricing_price_placeholder') }}" class="w-full text-xs" />
            </div>
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.pricing_period') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.period || ''" @input="updateBlockProps(selectedElement.id, { period: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.pricing_period_placeholder') }}" class="w-full text-xs" />
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between">
                <label class="text-xs text-muted-foreground font-medium">{{ __('pages.builder.sidebar.pricing_features') }}</label>
                <span class="text-[10px] text-muted-foreground">{{ __('pages.builder.sidebar.pricing_one_per_line') }}</span>
            </div>
            <x-ui.textarea rows="4" ::value="Array.isArray(selectedElement.props?.features) ? selectedElement.props.features.join('\n') : (selectedElement.props?.features || '')" @input="updateBlockProps(selectedElement.id, { features: $event.target.value.split('\n').filter(Boolean) })" placeholder="{{ __('pages.builder.sidebar.pricing_features_placeholder') }}" />
        </div>

        <div class="grid grid-cols-2 gap-2">
            <div class="space-y-1">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.pricing_button_text') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.buttonText || ''" @input="updateBlockProps(selectedElement.id, { buttonText: $event.target.value })" class="w-full text-xs" />
            </div>
            <div class="space-y-1">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.pricing_button_url') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.buttonUrl || ''" @input="updateBlockProps(selectedElement.id, { buttonUrl: $event.target.value })" class="w-full text-xs font-mono" />
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.link_target') }}</label>
            <div class="grid grid-cols-2 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { target: '_self' })"
                    :class="(selectedElement.props?.target || '_self') === '_self' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                    class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                >{{ __('pages.builder.sidebar.target_self') }}</button>
                <button
                    type="button"
                    @click="updateBlockProps(selectedElement.id, { target: '_blank' })"
                    :class="selectedElement.props?.target === '_blank' ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                    class="h-8 rounded-lg flex items-center justify-center gap-1.5 text-xs cursor-pointer"
                >
                    <span>{{ __('pages.builder.sidebar.target_blank') }}</span>
                    <x-hugeicons-link-square-02 class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>
    </div>
</template>

{{-- 16. GALLERY INSPECTOR (core/gallery) --}}
<template x-if="selectedElement.type === 'core/gallery'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.gallery_cols') }}</label>
            <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.columns || 3" @change="updateBlockProps(selectedElement.id, { columns: Number($event.target.value) })">
                <option value="2">{{ __('pages.builder.sidebar.gallery_cols_2') }}</option>
                <option value="3">{{ __('pages.builder.sidebar.gallery_cols_3') }}</option>
                <option value="4">{{ __('pages.builder.sidebar.gallery_cols_4') }}</option>
            </x-ui.native-select>
        </div>

        <div class="space-y-2 pt-2 border-t border-border/60">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-foreground" x-text="'Imagens (' + ((selectedElement.props?.images || []).length) + ')'"></span>
                <button
                    type="button"
                    @click="openMediaPickerFor('gallery_add', selectedElement.id)"
                    class="inline-flex items-center gap-1 h-7 px-2.5 rounded-lg bg-primary/10 text-primary hover:bg-primary/20 text-xs font-semibold transition cursor-pointer"
                >
                    <x-hugeicons-plus-sign class="w-3.5 h-3.5" />
                    <span>{{ __('pages.builder.sidebar.gallery_add_photo') }}</span>
                </button>
            </div>

            <div class="grid grid-cols-3 gap-2">
                <template x-for="(img, idx) in (selectedElement.props?.images || [])" :key="idx">
                    <div class="relative aspect-square rounded-lg overflow-hidden border border-border bg-muted group">
                        <img
                            :src="normalizeMediaUrl(typeof img === 'string' ? img : img.src)"
                            alt=""
                            class="w-full h-full object-cover"
                        />
                        <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition flex items-center justify-between p-1">
                            <div class="flex items-center gap-0.5">
                                <button
                                    type="button"
                                    @click="moveGalleryImage(selectedElement.id, idx, -1)"
                                    :disabled="idx === 0"
                                    class="h-5 w-5 rounded bg-white/90 text-slate-900 disabled:opacity-30 flex items-center justify-center text-[10px] font-bold cursor-pointer"
                                    data-tooltip="{{ __('views.builder_partials_inspectors.send_backward') }}" aria-label="{{ __('views.builder_partials_inspectors.send_backward') }}"
                                >←</button>
                                <button
                                    type="button"
                                    @click="moveGalleryImage(selectedElement.id, idx, 1)"
                                    :disabled="idx === (selectedElement.props?.images || []).length - 1"
                                    class="h-5 w-5 rounded bg-white/90 text-slate-900 disabled:opacity-30 flex items-center justify-center text-[10px] font-bold cursor-pointer"
                                    data-tooltip="{{ __('views.builder_partials_inspectors.bring_forward') }}" aria-label="{{ __('views.builder_partials_inspectors.bring_forward') }}"
                                >→</button>
                            </div>
                            <button
                                type="button"
                                @click="removeGalleryImage(selectedElement.id, idx)"
                                class="h-5 w-5 rounded-full bg-destructive text-white flex items-center justify-center cursor-pointer"
                                data-tooltip="{{ __('pages.builder.sidebar.gallery_remove_photo') }}" aria-label="{{ __('pages.builder.sidebar.gallery_remove_photo') }}"
                            >
                                <x-hugeicons-cancel-01 class="w-3 h-3" />
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- 17. HTML INSPECTOR (core/html) --}}
<template x-if="selectedElement.type === 'core/html'">
    <div class="space-y-3">
        <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.html_code') }}</label>
        <x-ui.textarea rows="8" ::value="selectedElement.props?.code || selectedElement.props?.html || ''" @input="updateBlockProps(selectedElement.id, { code: $event.target.value, html: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.html_code_placeholder') }}" class="font-mono text-xs" />
        <p class="text-[11px] text-muted-foreground leading-relaxed">
            {{ __('pages.builder.sidebar.html_help') }}
        </p>
    </div>
</template>

{{-- 18. SLIDER INSPECTOR (plugin/slider) --}}
<template x-if="selectedElement.type === 'plugin/slider'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.slider_linked') }}</label>
            <x-ui.combobox
                size="sm"
                :options="[['value' => '', 'label' => __('pages.builder.sidebar.slider_choose')]]"
                options-from="(sliders || []).map(s => ({ value: s.key, label: s.name + ' (' + {{ \Illuminate\Support\Js::from(__('client.slides_count')) }}.replace(':count', (s.items || []).length) + ')' }))"
                ::value="selectedElement.props?.alias || ''"
                @change="updateBlockProps(selectedElement.id, { alias: $event.target.value })" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.banner_height') }}</label>
            <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.height || 'auto'" @change="updateBlockProps(selectedElement.id, { height: $event.target.value })">
                <option value="auto">{{ __('views.builder_partials_inspectors.default_520px') }}</option>
                <option value="screen">{{ __('views.builder_partials_inspectors.full_screen_100vh') }}</option>
                <option value="75vh">{{ __('views.builder_partials_inspectors.large_75vh') }}</option>
                <option value="50vh">{{ __('views.builder_partials_inspectors.medium_50vh') }}</option>
                <option value="380px">{{ __('views.builder_partials_inspectors.compact_380px') }}</option>
                <option value="custom">{{ __('views.builder_partials_inspectors.custom_height') }}</option>
            </x-ui.native-select>
        </div>

        <template x-if="selectedElement.props?.height === 'custom'">
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.custom_height_e_g_600px_or') }}</label>
                <x-ui.input type="text" ::value="selectedElement.props?.customHeight || '500px'" @input="updateBlockProps(selectedElement.id, { customHeight: $event.target.value })" placeholder="500px" class="w-full text-xs font-mono" />
            </div>
        </template>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.alignment') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="al in ['left', 'center', 'right']" :key="al">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { align: al })"
                        :class="(selectedElement.props?.align || 'left') === al ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                        class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                        x-text="al === 'left' ? @js(__('client.align_left_word')) : (al === 'center' ? @js(__('client.align_center_word')) : @js(__('client.align_right_word')))"
                    ></button>
                </template>
            </div>
        </div>

        <div class="flex items-center justify-between p-2.5 rounded-xl bg-muted/30 border border-border/60">
            <div class="pr-2">
                <span class="text-xs font-medium text-foreground block">{{ __('pages.builder.sidebar.slider_contained_title') }}</span>
                <span class="text-[10px] text-muted-foreground leading-tight block mt-0.5">{{ __('pages.builder.sidebar.slider_contained_desc') }}</span>
            </div>
            <x-ui.checkbox
                ::checked="selectedElement.props?.containedText !== false"
                @change="updateBlockProps(selectedElement.id, { containedText: $event.target.checked })"
                container-class="shrink-0" />
        </div>
    </div>
</template>

{{-- 19. BLOG POSTS INSPECTOR (plugin/blog & plugin/blog-posts) --}}
<template x-if="selectedElement.type === 'plugin/blog' || selectedElement.type === 'plugin/blog-posts'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.blog_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" placeholder="{{ __('pages.builder.sidebar.blog_title_placeholder') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.subtitle_description') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.subtitle || ''" @input="updateBlockProps(selectedElement.id, { subtitle: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.stay_up_to_date_with_news') }}" class="w-full text-xs" />
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.article_type') }}</label>
                <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.props?.type || 'latest'" @change="updateBlockProps(selectedElement.id, { type: $event.target.value })">
                    <option value="latest">{{ __('views.builder_partials_inspectors.latest') }}</option>
                    <option value="featured">{{ __('views.builder_partials_inspectors.featured') }}</option>
                </x-ui.native-select>
            </div>
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.quantity') }}</label>
                <x-ui.combobox
                    size="sm"
                    :searchable="false"
                    :options="collect([1, 2, 3, 4, 6, 8, 9, 12])->map(fn (int $count): array => ['value' => (string) $count, 'label' => $count.' '.($count === 1 ? __('client.article_one') : __('client.article_many'))])->all()"
                    ::value="String(selectedElement.props?.limit || 3)"
                    @change="updateBlockProps(selectedElement.id, { limit: Number($event.target.value) })" />
            </div>
        </div>

        <template x-if="categories && categories.length > 0">
            <div class="space-y-1.5">
                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.blog_category') }}</label>
                <x-ui.combobox
                    size="sm"
                    :options="[['value' => '', 'label' => __('pages.builder.sidebar.blog_all_categories')]]"
                    options-from="categories || []"
                    ::value="String(selectedElement.props?.category || '')"
                    @change="updateBlockProps(selectedElement.id, { category: $event.target.value })" />
            </div>
        </template>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.view_style') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="ly in [{k:'grid',l:'Cards'},{k:'list',l:'Lista'},{k:'minimal',l:'Minimal'}]" :key="ly.k">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { layout: ly.k })"
                        :class="(selectedElement.props?.layout || 'grid') === ly.k ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                        class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                        x-text="ly.l"
                    ></button>
                </template>
            </div>
        </div>

        <div class="space-y-1.5 pt-2 border-t border-border/60">
            <label class="text-[11px] font-bold uppercase tracking-wider text-muted-foreground block">{{ __('views.builder_partials_inspectors.visible_elements') }}</label>
            <template x-for="tog in [
                {key: 'showImage', label: 'Imagem de Capa'},
                {key: 'showCategory', label: 'Badge de Categoria'},
                {key: 'showExcerpt', label: 'Resumo (Excerto)'},
                {key: 'showDate', label: @js(__('client.show_date'))},
                {key: 'showAuthor', label: @js(__('client.show_author'))},
                {key: 'showReadTime', label: @js(__('client.show_read_time'))},
                {key: 'showViewAll', label: @js(__('client.show_view_all'))}
            ]" :key="tog.key">
                <div class="flex items-center justify-between p-2 rounded-xl bg-muted/30 border border-border/60">
                    <span class="text-xs font-medium text-foreground" x-text="tog.label"></span>
                    <x-ui.checkbox
                        ::checked="selectedElement.props?.[tog.key] !== false"
                        @change="updateBlockProps(selectedElement.id, { [tog.key]: $event.target.checked })" />
                </div>
            </template>
        </div>
    </div>
</template>

{{-- 20. BLOG FEATURED INSPECTOR (plugin/blog-featured) --}}
<template x-if="selectedElement.type === 'plugin/blog-featured'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.selected_article') }}</label>
            <x-ui.combobox
                size="sm"
                :options="[['value' => '', 'label' => __('views.builder_partials_inspectors.latest_automatic')]]"
                options-from="(blogPosts || []).map(p => ({ value: p.id, label: p.title }))"
                ::value="String(selectedElement.props?.postId || '')"
                @change="selectFeaturedBlogPost(selectedElement.id, $event.target.value)" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.layout_style') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="ly in [{k:'split',l:'Split 50/50'},{k:'banner',l:'Hero Banner'},{k:'card',l:'Card Amplo'}]" :key="ly.k">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { layout: ly.k })"
                        :class="(selectedElement.props?.layout || 'split') === ly.k ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                        class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                        x-text="ly.l"
                    ></button>
                </template>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.badge_text') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.badgeText ?? 'Destaque Editorial'" @input="updateBlockProps(selectedElement.id, { badgeText: $event.target.value })" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.custom_title_optional') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.leave_empty_to_use_the_article') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.button_text') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.buttonText || 'Ler Artigo Completo'" @input="updateBlockProps(selectedElement.id, { buttonText: $event.target.value })" class="w-full text-xs" />
        </div>
    </div>
</template>

{{-- 21. BLOG CATEGORIES INSPECTOR (plugin/blog-categories) --}}
<template x-if="selectedElement.type === 'plugin/blog-categories'">
    <div class="space-y-4">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.section_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.browse_by_category') }}" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.subtitle_description') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.subtitle || ''" @input="updateBlockProps(selectedElement.id, { subtitle: $event.target.value })" class="w-full text-xs" />
        </div>

        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.display_style') }}</label>
            <div class="grid grid-cols-3 gap-1 p-1 bg-muted/60 border border-border/80 rounded-xl">
                <template x-for="ly in [{k:'cards',l:'Cards'},{k:'pills',l:'Chips'},{k:'minimal',l:'Minimal'}]" :key="ly.k">
                    <button
                        type="button"
                        @click="updateBlockProps(selectedElement.id, { layout: ly.k })"
                        :class="(selectedElement.props?.layout || 'cards') === ly.k ? 'bg-card text-primary shadow-xs border border-border/80 font-semibold ring-1 ring-primary/20' : 'text-muted-foreground hover:text-foreground'"
                        class="h-8 rounded-lg flex items-center justify-center text-xs cursor-pointer"
                        x-text="ly.l"
                    ></button>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- 22. CONTACTS FORM INSPECTOR (plugin/contacts) --}}
<template x-if="selectedElement.type === 'plugin/contacts'">
    <div class="space-y-3.5">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.section_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.contact_us') }}" class="w-full text-xs" />
        </div>
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.subtitle_description') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.subtitle || ''" @input="updateBlockProps(selectedElement.id, { subtitle: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.send_your_message_and_we_will') }}" class="w-full text-xs" />
        </div>
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.submit_button_text') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.submitText || ''" @input="updateBlockProps(selectedElement.id, { submitText: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.send_message') }}" class="w-full text-xs" />
        </div>
    </div>
</template>

{{-- 23. FAQ PLUGIN INSPECTOR (plugin/faq) --}}
<template x-if="selectedElement.type === 'plugin/faq'">
    <div class="space-y-3.5">
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.section_title') }}</label>
            <x-ui.input type="text" ::value="selectedElement.props?.title || ''" @input="updateBlockProps(selectedElement.id, { title: $event.target.value })" placeholder="{{ __('views.builder_partials_inspectors.frequently_asked_questions') }}" class="w-full text-xs" />
        </div>
        <div class="space-y-1.5">
            <label class="text-xs text-muted-foreground font-medium block">{{ __('views.builder_partials_inspectors.question_limit') }}</label>
            <x-ui.input type="number" min="1" max="50" ::value="selectedElement.props?.limit || 10" @input="updateBlockProps(selectedElement.id, { limit: Number($event.target.value) })" class="w-full text-xs font-mono" />
        </div>
    </div>
</template>

@include('dashboard::pages.builder.partials.inspector-fields')
