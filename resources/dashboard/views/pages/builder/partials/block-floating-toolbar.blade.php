{{-- Block Floating Toolbar --}}
<div
    x-data="{
        tagMenuOpen: false,
        linkPopoverOpen: false,
        moreMenuOpen: false
    }"
    @click.stop
    class="absolute -top-11 left-1/2 -translate-x-1/2 bg-card/95 text-card-foreground backdrop-blur-xl rounded-2xl shadow-2xl flex items-center gap-0.5 p-1 text-xs font-semibold z-40 whitespace-nowrap border border-border/80 animate-in fade-in zoom-in-95 duration-150"
>
    {{-- Block Type Identifier / Heading Tag Selector --}}
    <template x-if="block.type === 'core/heading'">
        <div class="relative">
            <button
                type="button"
                @click.stop="tagMenuOpen = !tagMenuOpen"
                class="h-7 px-2 rounded-xl bg-primary text-primary-foreground font-extrabold text-[11px] uppercase tracking-wider flex items-center gap-1 hover:bg-primary/90 transition cursor-pointer"
                data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.change_heading_level') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.change_heading_level') }}"
            >
                <span x-text="block.props?.tag || 'h2'"></span>
                <x-hugeicons-chevron-down class="w-3 h-3 opacity-80" />
            </button>
            <div
                x-show="tagMenuOpen"
                @click.outside="tagMenuOpen = false"
                x-cloak
                class="absolute left-0 top-9 w-24 rounded-xl bg-popover text-popover-foreground border border-border shadow-xl p-1 z-50 space-y-0.5"
            >
                <template x-for="t in ['h1', 'h2', 'h3', 'h4', 'h5', 'h6']" :key="t">
                    <button
                        type="button"
                        @click.stop="updateBlockProps(block.id, { tag: t }); tagMenuOpen = false;"
                        :class="(block.props?.tag || 'h2') === t ? 'bg-accent text-primary font-extrabold' : 'hover:bg-accent/60'"
                        class="w-full px-2.5 py-1.5 rounded-lg text-xs font-bold uppercase flex items-center justify-between cursor-pointer"
                    >
                        <span x-text="t.toUpperCase()"></span>
                        <template x-if="(block.props?.tag || 'h2') === t">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                        </template>
                    </button>
                </template>
            </div>
        </div>
    </template>

    <template x-if="block.type !== 'core/heading'">
        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-muted/70 text-foreground text-[11px] font-bold">
            <span class="w-3.5 h-3.5 text-primary flex items-center justify-center" x-html="getBlockIconSvg(block.type)"></span>
            <span class="max-w-[110px] truncate" x-text="getBlockMetaName(block.type)"></span>
        </div>
    </template>

    {{-- Drag Handle --}}
    <div
        class="p-1.5 text-muted-foreground hover:text-foreground cursor-grab active:cursor-grabbing rounded-lg hover:bg-accent transition"
        title="{{ __('pages.builder.reorder') }}"
    >
        <x-hugeicons-drag-drop-vertical class="w-3.5 h-3.5" />
    </div>

    {{-- Move Up / Down --}}
    <div class="flex items-center">
        <button
            type="button"
            @click.stop="moveBlock(block.id, 'up')"
            :disabled="bIdx === 0"
            class="h-7 w-7 inline-flex items-center justify-center hover:bg-accent text-muted-foreground hover:text-foreground rounded-lg transition disabled:opacity-25 cursor-pointer"
            data-tooltip="{{ __('pages.builder.actions.move_up') }}" aria-label="{{ __('pages.builder.actions.move_up') }}"
        >
            <x-hugeicons-arrow-up-01 class="w-3.5 h-3.5" />
        </button>
        <button
            type="button"
            @click.stop="moveBlock(block.id, 'down')"
            :disabled="bIdx === (col.blocks.length - 1)"
            class="h-7 w-7 inline-flex items-center justify-center hover:bg-accent text-muted-foreground hover:text-foreground rounded-lg transition disabled:opacity-25 cursor-pointer"
            data-tooltip="{{ __('pages.builder.actions.move_down') }}" aria-label="{{ __('pages.builder.actions.move_down') }}"
        >
            <x-hugeicons-arrow-down-01 class="w-3.5 h-3.5" />
        </button>
    </div>

    {{-- Alignment Controls for Heading, Text, Button, Blockquote --}}
    <template x-if="['core/heading', 'core/text', 'core/button', 'core/blockquote'].includes(block.type)">
        <div class="flex items-center gap-0.5">
            <div class="w-px h-4 bg-border mx-0.5"></div>
            <button
                type="button"
                @click.stop="updateBlockProps(block.id, { align: 'left' })"
                :class="(block.props?.align || 'left') === 'left' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                class="h-7 w-7 inline-flex items-center justify-center rounded-lg transition cursor-pointer"
                data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.align_left') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.align_left') }}"
            >
                <x-hugeicons-text-align-left class="w-3.5 h-3.5" />
            </button>
            <button
                type="button"
                @click.stop="updateBlockProps(block.id, { align: 'center' })"
                :class="block.props?.align === 'center' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                class="h-7 w-7 inline-flex items-center justify-center rounded-lg transition cursor-pointer"
                data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.center') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.center') }}"
            >
                <x-hugeicons-text-align-center class="w-3.5 h-3.5" />
            </button>
            <button
                type="button"
                @click.stop="updateBlockProps(block.id, { align: 'right' })"
                :class="block.props?.align === 'right' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                class="h-7 w-7 inline-flex items-center justify-center rounded-lg transition cursor-pointer"
                data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.align_right') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.align_right') }}"
            >
                <x-hugeicons-text-align-right class="w-3.5 h-3.5" />
            </button>
            <template x-if="block.type === 'core/text'">
                <button
                    type="button"
                    @click.stop="updateBlockProps(block.id, { align: 'justify' })"
                    :class="block.props?.align === 'justify' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                    class="h-7 w-7 inline-flex items-center justify-center rounded-lg transition cursor-pointer"
                    data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.justify') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.justify') }}"
                >
                    <x-hugeicons-text-align-justify-center class="w-3.5 h-3.5" />
                </button>
            </template>
            <template x-if="block.type === 'core/button'">
                <button
                    type="button"
                    @click.stop="updateBlockProps(block.id, { align: 'full' })"
                    :class="block.props?.align === 'full' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                    class="h-7 w-7 inline-flex items-center justify-center rounded-lg transition cursor-pointer"
                    data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.full_width_100') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.full_width_100') }}"
                >
                    <x-hugeicons-maximize-01 class="w-3.5 h-3.5" />
                </button>
            </template>
        </div>
    </template>

    {{-- Text Bold & Italic Inline Format --}}
    <template x-if="block.type === 'core/text'">
        <div class="flex items-center gap-0.5">
            <div class="w-px h-4 bg-border mx-0.5"></div>
            <button
                type="button"
                @mousedown.prevent="document.execCommand('bold', false)"
                class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-muted-foreground hover:text-foreground hover:bg-accent transition cursor-pointer"
                data-tooltip="{{ __('views.shared.bold_ctrl_b') }}" aria-label="{{ __('views.shared.bold_ctrl_b') }}"
            >
                <x-hugeicons-text-bold class="w-3.5 h-3.5" />
            </button>
            <button
                type="button"
                @mousedown.prevent="document.execCommand('italic', false)"
                class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-muted-foreground hover:text-foreground hover:bg-accent transition cursor-pointer"
                data-tooltip="{{ __('views.shared.italic_ctrl_i') }}" aria-label="{{ __('views.shared.italic_ctrl_i') }}"
            >
                <x-hugeicons-text-italic class="w-3.5 h-3.5" />
            </button>
        </div>
    </template>

    {{-- Button Quick Variant Selector --}}
    <template x-if="block.type === 'core/button'">
        <div class="flex items-center gap-0.5">
            <div class="w-px h-4 bg-border mx-0.5"></div>
            <template x-for="v in [{k:'primary',l:@js(__('client.style_solid'))},{k:'secondary',l:@js(__('client.style_dark'))},{k:'outline',l:@js(__('client.style_outline'))}]" :key="v.k">
                <button
                    type="button"
                    @click.stop="updateBlockProps(block.id, { variant: v.k })"
                    :class="(block.props?.variant || 'primary') === v.k ? 'bg-primary text-primary-foreground shadow-2xs' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                    class="h-6 px-2 rounded-lg text-[10px] font-bold transition cursor-pointer"
                    x-text="v.l"
                ></button>
            </template>
        </div>
    </template>

    {{-- Image Quick Replace & Aspect Ratio --}}
    <template x-if="block.type === 'core/image'">
        <div class="flex items-center gap-0.5">
            <div class="w-px h-4 bg-border mx-0.5"></div>
            <button
                type="button"
                @click.stop="openMediaPickerFor('block_src', block.id)"
                class="h-7 px-2.5 rounded-xl bg-primary/10 hover:bg-primary/20 text-primary font-bold text-[11px] flex items-center gap-1.5 transition cursor-pointer"
            >
                <x-hugeicons-image-01 class="w-3.5 h-3.5" />
                <span x-text="block.props?.src ? 'Trocar' : 'Escolher'"></span>
            </button>
            <div class="w-px h-4 bg-border mx-0.5"></div>
            <template x-for="ar in ['16/9', '4/3', '1/1', 'auto']" :key="ar">
                <button
                    type="button"
                    @click.stop="updateBlockProps(block.id, { aspectRatio: ar })"
                    :class="(block.props?.aspectRatio || 'auto') === ar ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                    class="h-6 px-1.5 rounded-lg text-[10px] font-mono font-bold transition cursor-pointer"
                    x-text="ar === 'auto' ? 'Auto' : ar"
                ></button>
            </template>
        </div>
    </template>

    {{-- Quick Link Popover for Button, Image, Feature, CTA --}}
    <template x-if="['core/button', 'core/image', 'core/feature', 'core/cta'].includes(block.type)">
        <div class="relative flex items-center">
            <div class="w-px h-4 bg-border mx-0.5"></div>
            <button
                type="button"
                @click.stop="linkPopoverOpen = !linkPopoverOpen"
                :class="(block.props?.url || block.props?.linkUrl || block.props?.buttonUrl) && (block.props?.url || block.props?.linkUrl || block.props?.buttonUrl) !== '#' ? 'bg-primary/15 text-primary' : 'text-muted-foreground hover:text-foreground hover:bg-accent'"
                class="h-7 w-7 inline-flex items-center justify-center rounded-lg transition cursor-pointer"
                data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.configure_link') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.configure_link') }}"
            >
                <x-hugeicons-link-01 class="w-3.5 h-3.5" />
            </button>

            <div
                x-show="linkPopoverOpen"
                @click.outside="linkPopoverOpen = false"
                x-cloak
                class="absolute left-1/2 -translate-x-1/2 top-9 w-72 p-3 rounded-2xl bg-popover text-popover-foreground shadow-2xl border border-border z-50 space-y-2.5 text-left"
            >
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-1.5">
                        <x-hugeicons-link-01 class="w-3.5 h-3.5 text-primary" />
                        {{ __('views.builder_partials_block_floating_toolbar.destination_url') }}
                    </span>
                    <template x-if="(block.props?.url || block.props?.linkUrl || block.props?.buttonUrl)">
                        <a
                            :href="block.props?.url || block.props?.linkUrl || block.props?.buttonUrl"
                            target="_blank"
                            rel="noreferrer"
                            class="text-[10px] text-primary hover:underline flex items-center gap-1"
                        >
                            {{ __('views.builder_partials_block_floating_toolbar.test') }} <x-hugeicons-link-square-02 class="w-3 h-3" />
                        </a>
                    </template>
                </div>
                <x-ui.input type="text" ::value="block.type === 'core/feature' ? (block.props?.linkUrl || '') : (block.type === 'core/cta' ? (block.props?.buttonUrl || '') : (block.props?.url || ''))" @input="updateBlockProps(block.id, block.type === 'core/feature' ? { linkUrl: $event.target.value } : (block.type === 'core/cta' ? { buttonUrl: $event.target.value } : { url: $event.target.value }))" placeholder="{{ __('views.builder_partials_block_floating_toolbar.https_example_com_or_contact') }}" class="w-full text-xs font-mono" />
                <div class="flex items-center justify-between pt-1">
                    <span class="text-xs text-muted-foreground">{{ __('views.builder_partials_block_floating_toolbar.open_in_new_tab') }}</span>
                    <x-ui.checkbox
                        ::checked="block.props?.target === '_blank'"
                        @change="updateBlockProps(block.id, { target: $event.target.checked ? '_blank' : '_self' })" />
                </div>
            </div>
        </div>
    </template>

    <div class="w-px h-4 bg-border mx-0.5"></div>

    {{-- More Menu (...) with Duplicate & Delete --}}
    <div class="relative">
        <button
            type="button"
            @click.stop="moreMenuOpen = !moreMenuOpen"
            class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-muted-foreground hover:text-foreground hover:bg-accent transition cursor-pointer"
            data-tooltip="{{ __('views.builder_partials_block_floating_toolbar.more_options') }}" aria-label="{{ __('views.builder_partials_block_floating_toolbar.more_options') }}"
        >
            <x-hugeicons-more-horizontal class="w-4 h-4" />
        </button>

        <div
            x-show="moreMenuOpen"
            @click.outside="moreMenuOpen = false"
            x-cloak
            class="absolute right-0 top-9 w-44 rounded-xl bg-popover text-popover-foreground border border-border shadow-xl p-1 z-50 space-y-0.5 text-left"
        >
            <button
                type="button"
                @click.stop="duplicateBlock(block.id); moreMenuOpen = false;"
                class="w-full px-2.5 py-1.5 rounded-lg text-xs flex items-center gap-2 hover:bg-accent cursor-pointer"
            >
                <x-hugeicons-copy-01 class="w-3.5 h-3.5 text-muted-foreground" />
                <span>{{ __('pages.builder.actions.duplicate') }}</span>
            </button>
            <div class="h-px bg-border my-1"></div>
            <button
                type="button"
                @click.stop="deleteBlock(block.id); moreMenuOpen = false;"
                class="w-full px-2.5 py-1.5 rounded-lg text-xs flex items-center gap-2 text-destructive hover:bg-destructive/10 cursor-pointer"
            >
                <x-hugeicons-delete-02 class="w-3.5 h-3.5" />
                <span>{{ __('pages.builder.actions.delete') }}</span>
            </button>
        </div>
    </div>
</div>

