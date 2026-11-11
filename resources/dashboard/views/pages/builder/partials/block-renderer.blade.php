{{-- View-backed theme/plugin blocks: the server renders the block inside the theme layout, shown in an isolated iframe (1:1 with the public site). --}}
<template x-if="isViewBlock(block.type)">
    <div class="builder-view-block relative w-full overflow-hidden">
        <iframe
            x-effect="refreshViewBlockPreview(block, $el)"
            @load="fitViewBlockPreview($el)"
            class="block w-full h-40 border-0 bg-white"
            :title="getBlockMetaName(block.type)"
            tabindex="-1"
        ></iframe>
        <template x-if="!previewMode">
            <div class="absolute inset-0 cursor-pointer" aria-hidden="true"></div>
        </template>
    </div>
</template>

{{-- Theme blocks whose theme is inactive (or that the active theme no longer ships): kept in the page, hidden on the site. --}}
<template x-if="isUnavailableBlock(block.type) && !previewMode">
    <div class="p-3">
        <x-ui.alert variant="warning">
            <x-hugeicons-alert-02 class="h-4 w-4" />
            <x-ui.alert-title>
                <span x-text="@js(__('pages.builder.unavailable.title')) + ': ' + getBlockMetaName(block.type)"></span>
            </x-ui.alert-title>
            <x-ui.alert-description class="space-y-2 text-xs">
                <p x-text="unavailableBlockMessage(block.type)"></p>
                <x-ui.button type="button" variant="outline" size="sm" @click.stop="deleteBlock(block.id)">
                    <x-hugeicons-delete-02 class="h-3.5 w-3.5 mr-2" />
                    {{ __('pages.builder.unavailable.remove') }}
                </x-ui.button>
            </x-ui.alert-description>
        </x-ui.alert>
    </div>
</template>

{{-- Visual Builder Canvas Block Renderer --}}

{{-- 1. HEADING (core/heading) --}}
<template x-if="block.type === 'core/heading'">
    <div
        :class="[
            block.props?.align === 'center' ? 'text-center' : (block.props?.align === 'right' ? 'text-right' : 'text-left'),
            getHeadingSizeClass(block.props?.tag || 'h2'),
            isSectionDark(sec) ? 'text-white' : 'text-slate-900',
            selectedId === block.id && selectedType === 'block' ? 'outline-none cursor-text focus:ring-2 focus:ring-primary/40 rounded px-1 -mx-1' : ''
        ]"
        :style="block.props?.color ? 'color: ' + block.props.color : ''"
        class="my-2 tracking-tight leading-tight transition-colors"
        :contenteditable="selectedId === block.id && selectedType === 'block' && !previewMode ? 'true' : 'false'"
        @blur="if (selectedId === block.id) updateBlockProps(block.id, { text: $el.innerText })"
        x-text="block.props?.text || '{{ __('pages.builder.blocks.heading.default_text') }}'"
    ></div>
</template>

{{-- 2. TEXT (core/text) --}}
<template x-if="block.type === 'core/text'">
    <div
        :class="[
            block.props?.align === 'center' ? 'text-center' : (block.props?.align === 'right' ? 'text-right' : (block.props?.align === 'justify' ? 'text-justify' : 'text-left')),
            isSectionDark(sec) ? 'prose-invert text-white/80' : 'text-slate-700',
            selectedId === block.id && selectedType === 'block' ? 'outline-none cursor-text focus:ring-2 focus:ring-primary/40 rounded p-1 -m-1' : ''
        ]"
        :style="block.props?.color ? 'color: ' + block.props.color : ''"
        class="my-2 prose max-w-none leading-relaxed text-sm sm:text-base"
        :contenteditable="selectedId === block.id && selectedType === 'block' && !previewMode ? 'true' : 'false'"
        @blur="if (selectedId === block.id) updateBlockProps(block.id, { content: $el.innerHTML })"
        x-html="sanitizeHtml(block.props?.content || @js(__('pages.builder.blocks.text.default_content')))"
    ></div>
</template>

{{-- 3. BUTTON (core/button) --}}
<template x-if="block.type === 'core/button'">
    <div
        :class="block.props?.align === 'center' ? 'text-center' : (block.props?.align === 'right' ? 'text-right' : 'text-left')"
        class="my-3"
    >
        <span
            :class="[
                getButtonVariantClasses(block.props?.variant || 'primary', isSectionDark(sec)),
                getButtonSizeClasses(block.props?.size || 'md'),
                block.props?.align === 'full' ? 'w-full' : '',
                selectedId === block.id && selectedType === 'block' ? 'outline-none cursor-text ring-2 ring-offset-2 ring-primary' : ''
            ]"
            class="inline-flex items-center justify-center rounded-xl transition cursor-pointer"
            :contenteditable="selectedId === block.id && selectedType === 'block' && !previewMode ? 'true' : 'false'"
            @blur="if (selectedId === block.id) updateBlockProps(block.id, { text: $el.innerText })"
            x-text="block.props?.text || '{{ __('pages.builder.blocks.button.default_text') }}'"
        ></span>
    </div>
</template>

{{-- 4. IMAGE (core/image) --}}
<template x-if="block.type === 'core/image'">
    <figure class="my-3">
        <template x-if="block.props?.src">
            <img
                :src="normalizeMediaUrl(block.props.src)"
                :alt="block.props?.alt || '{{ __('pages.builder.blocks.image.default_alt') }}'"
                :class="[
                    block.props?.aspectRatio === '16/9' ? 'aspect-video object-cover' : (
                        block.props?.aspectRatio === '4/3' ? 'aspect-4/3 object-cover' : (
                            block.props?.aspectRatio === '1/1' ? 'aspect-square object-cover' : 'h-auto'
                        )
                    ),
                    isSectionDark(sec) ? 'border-white/10' : 'border-slate-200'
                ]"
                class="w-full rounded-2xl shadow-md border"
            />
        </template>
        <template x-if="!block.props?.src">
            <div
                :class="isSectionDark(sec) ? 'border-white/15 bg-white/[0.03] text-white/40' : 'border-slate-300 bg-slate-100 text-slate-400'"
                class="w-full aspect-video rounded-2xl border-2 border-dashed flex flex-col items-center justify-center p-6 text-center"
            >
                <x-hugeicons-image-01 class="w-10 h-10 mb-2 opacity-60" />
                <span class="text-xs font-medium">{{ __('pages.builder.blocks.image.no_image') }}</span>
            </div>
        </template>
        <template x-if="block.props?.caption">
            <figcaption
                :class="isSectionDark(sec) ? 'text-white/50' : 'text-slate-500'"
                class="text-xs text-center mt-2 italic"
                x-text="block.props.caption"
            ></figcaption>
        </template>
    </figure>
</template>

{{-- 5. SPACER (core/spacer) --}}
<template x-if="block.type === 'core/spacer'">
    <div
        :style="'height: ' + (block.props?.height || 40) + 'px'"
        :class="isSectionDark(sec) ? 'border-white/10 hover:border-white/25 bg-white/[0.02]' : 'border-slate-200 hover:border-slate-300 bg-slate-50/50'"
        class="w-full border border-dashed rounded-lg flex items-center justify-center my-1 transition group"
    >
        <span
            :class="isSectionDark(sec) ? 'text-white/40' : 'text-slate-400'"
            class="text-[10px] font-mono opacity-0 group-hover:opacity-100 transition"
            x-text="@js(__('client.builder_spacer')).replace(':height', block.props?.height || 40)"
        ></span>
    </div>
</template>

{{-- 6. DIVIDER (core/divider) --}}
<template x-if="block.type === 'core/divider'">
    <hr
        :style="'border-top-style: ' + (block.props?.style || 'solid') + '; border-color: ' + (isSectionDark(sec) ? 'rgba(255,255,255,0.12)' : (block.props?.color || '#e2e8f0'))"
        class="my-6 border-t-2"
    />
</template>

{{-- 7. ACCORDION (core/accordion) --}}
<template x-if="block.type === 'core/accordion'">
    <div
        x-data="{ openIdx: block.props?.defaultOpenFirst === false ? null : 0 }"
        class="my-5 space-y-3"
    >
        <template x-if="block.props?.title">
            <h4
                :class="!block.props?.textColor ? (isSectionDark(sec) ? 'text-white' : 'text-slate-900') : ''"
                :style="block.props?.textColor ? 'color: ' + block.props.textColor : ''"
                class="font-bold text-lg mb-3"
                x-text="block.props.title"
            ></h4>
        </template>
        <template x-for="(item, idx) in (block.props?.items || [])" :key="idx">
            <div
                :class="getAccordionItemClasses(block, isSectionDark(sec))"
                :style="getAccordionItemStyle(block)"
                class="rounded-2xl border overflow-hidden transition-all"
            >
                <button
                    type="button"
                    @click.stop="openIdx = openIdx === idx ? null : idx"
                    class="w-full p-4 flex items-center justify-between text-left cursor-pointer select-none transition"
                >
                    <span
                        :class="!block.props?.textColor ? (isSectionDark(sec) ? 'text-white' : 'text-slate-900') : ''"
                        class="font-semibold text-sm pr-4"
                        x-text="item.question"
                    ></span>
                    <div
                        :class="[
                            openIdx === idx ? 'rotate-180' : '',
                            isSectionDark(sec) ? 'bg-white/10 text-white' : 'bg-slate-100 text-slate-600'
                        ]"
                        class="w-6 h-6 rounded-full flex items-center justify-center shrink-0 transition-transform duration-200"
                    >
                        <x-hugeicons-chevron-down class="w-3.5 h-3.5" />
                    </div>
                </button>
                <div
                    x-show="openIdx === idx"
                    :class="!block.props?.textColor ? (isSectionDark(sec) ? 'border-white/5 text-white/70' : 'border-slate-100 text-slate-600') : 'border-black/10 opacity-85'"
                    class="px-4 pb-4 pt-0 text-xs sm:text-sm leading-relaxed border-t mt-1 pt-3"
                    x-text="item.answer"
                ></div>
            </div>
        </template>
    </div>
</template>

{{-- 8. BLOCKQUOTE (core/blockquote) --}}
<template x-if="block.type === 'core/blockquote'">
    <blockquote
        :class="[
            block.props?.align === 'center' ? 'text-center' : (block.props?.align === 'right' ? 'text-right' : 'text-left'),
            block.props?.variant === 'card'
                ? (isSectionDark(sec) ? 'p-6 sm:p-8 rounded-3xl bg-white/[0.03] border border-white/[0.08] shadow-sm' : 'p-6 sm:p-8 rounded-3xl bg-slate-50 border border-slate-200 shadow-sm')
                : (block.props?.variant === 'clean'
                    ? 'py-3 px-4 border-l-2 border-[var(--color-brand-primary,#e11d48)]'
                    : (isSectionDark(sec) ? 'border-l-4 border-[var(--color-brand-primary,#e11d48)] pl-5 py-3 bg-[var(--color-brand-primary,#e11d48)]/10 rounded-r-xl' : 'border-l-4 border-[var(--color-brand-primary,#e11d48)] pl-5 py-3 bg-[var(--color-brand-primary,#e11d48)]/5 rounded-r-xl'))
        ]"
        class="my-5 italic transition-all"
    >
        <p
            :class="[
                isSectionDark(sec) ? 'text-white/90' : 'text-slate-800',
                selectedId === block.id && selectedType === 'block' ? 'outline-none cursor-text focus:ring-2 focus:ring-primary/40 rounded px-1' : ''
            ]"
            class="text-base sm:text-lg font-medium leading-relaxed"
            :contenteditable="selectedId === block.id && selectedType === 'block' && !previewMode ? 'true' : 'false'"
            @blur="if (selectedId === block.id) updateBlockProps(block.id, { quote: $el.innerText.replace(/^[“\x22]|[”\x22]$/g, '') })"
            x-text="'“' + (block.props?.quote || '{{ __('pages.builder.blocks.blockquote.default_quote') }}') + '”'"
        ></p>
        <template x-if="block.props?.author">
            <footer class="mt-2 font-bold not-italic text-xs sm:text-sm text-[var(--color-brand-primary,#e11d48)]" x-text="'— ' + block.props.author"></footer>
        </template>
    </blockquote>
</template>

{{-- 9. VIDEO (core/video) --}}
<template x-if="block.type === 'core/video'">
    <div class="my-4 rounded-2xl overflow-hidden shadow-lg border border-slate-200/20 bg-slate-950 aspect-video relative flex items-center justify-center">
        <template x-if="getVideoEmbedInfo(block.props?.url).type === 'embed'">
            <iframe
                :src="getVideoEmbedInfo(block.props?.url).src"
                class="w-full h-full border-0 pointer-events-none"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
                title="{{ __('client.embedded_video') }}"
            ></iframe>
        </template>
        <template x-if="getVideoEmbedInfo(block.props?.url).type === 'direct'">
            <video
                :src="getVideoEmbedInfo(block.props?.url).src"
                :poster="block.props?.poster ? normalizeMediaUrl(block.props.poster) : ''"
                controls
                class="w-full h-full object-cover"
            ></video>
        </template>
        <template x-if="getVideoEmbedInfo(block.props?.url).type === 'empty'">
            <div class="text-center p-6 text-white">
                <div class="w-16 h-16 rounded-full bg-rose-600/90 text-white flex items-center justify-center mx-auto mb-3 shadow-xl">
                    <x-hugeicons-video-01 class="w-8 h-8" />
                </div>
                <p class="text-xs font-mono text-slate-300 truncate max-w-xs mx-auto">
                    {{ __('pages.builder.blocks.video.placeholder') }}
                </p>
            </div>
        </template>
    </div>
</template>

{{-- 10. FEATURE CARD (core/feature) --}}
<template x-if="block.type === 'core/feature'">
    <div
        :class="isSectionDark(sec) ? 'border-white/[0.08] bg-white/[0.03] hover:border-white/20' : 'border-slate-200/80 bg-white shadow-sm hover:shadow-md'"
        class="my-3 p-6 rounded-2xl border transition group relative overflow-hidden"
    >
        <template x-if="block.props?.badge">
            <span
                class="inline-block text-[10px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[var(--color-brand-primary,#e11d48)]/15 text-[var(--color-brand-primary,#e11d48)] mb-3"
                x-text="block.props.badge"
            ></span>
        </template>
        <div class="w-12 h-12 rounded-xl bg-[var(--color-brand-primary,#e11d48)]/10 border border-[var(--color-brand-primary,#e11d48)]/20 flex items-center justify-center text-[var(--color-brand-primary,#e11d48)] mb-4">
            <span class="w-6 h-6 flex items-center justify-center" x-html="getFeatureIconSvg(block.props?.icon || 'Sparkles')"></span>
        </div>
        <h4
            :class="isSectionDark(sec) ? 'text-white' : 'text-slate-900'"
            class="text-lg font-bold mb-2"
            x-text="block.props?.title || '{{ __('pages.builder.blocks.feature.default_title') }}'"
        ></h4>
        <p
            :class="isSectionDark(sec) ? 'text-white/60' : 'text-slate-600'"
            class="text-sm leading-relaxed mb-4"
            x-text="block.props?.description || '{{ __('pages.builder.blocks.feature.default_description') }}'"
        ></p>
        <template x-if="block.props?.linkText">
            <span
                class="text-xs font-bold text-[var(--color-brand-primary,#e11d48)] group-hover:underline inline-flex items-center gap-1"
                x-text="block.props.linkText"
            ></span>
        </template>
    </div>
</template>

{{-- 11. CALL TO ACTION (core/cta) --}}
<template x-if="block.type === 'core/cta'">
    <div
        :class="[
            viewport === 'mobile' ? 'p-6 rounded-2xl my-4' : 'p-8 sm:p-12 rounded-3xl my-6',
            block.props?.align === 'left' ? 'items-start text-left' : (block.props?.align === 'right' ? 'items-end text-right' : 'items-center text-center')
        ]"
        :style="'background-color: ' + (block.props?.bgColor || '#0f172a') + '; color: ' + (block.props?.textColor || '#ffffff')"
        class="shadow-xl relative overflow-hidden flex flex-col justify-between gap-6"
    >
        <div class="max-w-2xl space-y-3">
            <h3
                :class="viewport === 'mobile' ? 'text-xl sm:text-2xl' : 'text-2xl sm:text-4xl'"
                class="font-black tracking-tight"
                x-text="block.props?.title || '{{ __('pages.builder.blocks.cta.default_title') }}'"
            ></h3>
            <p
                class="text-sm sm:text-base opacity-80 leading-relaxed"
                x-text="block.props?.subtitle || '{{ __('pages.builder.blocks.cta.default_subtitle') }}'"
            ></p>
        </div>
        <div>
            <span
                class="inline-flex items-center justify-center px-7 py-3.5 rounded-xl font-bold text-sm bg-[var(--color-brand-primary,#e11d48)] text-white shadow-lg transition hover:scale-105 cursor-pointer"
                x-text="block.props?.buttonText || '{{ __('pages.builder.blocks.cta.default_button') }}'"
            ></span>
        </div>
    </div>
</template>

{{-- 12. STATS (core/stats) --}}
<template x-if="block.type === 'core/stats'">
    <div
        :class="isSectionDark(sec) ? 'border-white/[0.08] bg-white/[0.02]' : 'border-slate-200/80 bg-white shadow-xs'"
        class="my-3 p-6 rounded-2xl border text-center"
    >
        <div class="text-3xl sm:text-5xl font-black text-[var(--color-brand-primary,#e11d48)] tracking-tight mb-2">
            <span x-text="(block.props?.prefix || '') + (block.props?.value || '{{ __('pages.builder.blocks.stats.default_value') }}') + (block.props?.suffix || '')"></span>
        </div>
        <div
            :class="isSectionDark(sec) ? 'text-white' : 'text-slate-900'"
            class="text-sm font-bold uppercase tracking-wider mb-1"
            x-text="block.props?.label || '{{ __('pages.builder.blocks.stats.default_label') }}'"
        ></div>
        <template x-if="block.props?.description">
            <p
                :class="isSectionDark(sec) ? 'text-white/50' : 'text-slate-500'"
                class="text-xs"
                x-text="block.props.description"
            ></p>
        </template>
    </div>
</template>

{{-- 13. TESTIMONIAL (core/testimonial) --}}
<template x-if="block.type === 'core/testimonial'">
    <div
        :class="getTestimonialItems(block).length === 1 || (block.props?.columns || 1) === 1 || viewport === 'mobile'
            ? 'grid-cols-1'
            : ((block.props?.columns || 1) === 3 ? 'grid-cols-1 md:grid-cols-3' : 'grid-cols-1 md:grid-cols-2')"
        class="my-4 grid gap-4"
    >
        <template x-for="(tItem, idx) in getTestimonialItems(block)" :key="idx">
            <div
                :class="isSectionDark(sec) ? 'border-white/[0.08] bg-white/[0.03]' : 'border-slate-200/80 bg-white shadow-sm'"
                class="p-6 rounded-2xl border flex flex-col justify-between space-y-4"
            >
                <div class="space-y-3">
                    <div class="flex items-center gap-1 text-amber-400">
                        <template x-for="st in [1,2,3,4,5]" :key="st">
                            <span :class="st <= (tItem.rating || 5) ? 'opacity-100' : 'opacity-25'" class="text-sm">★</span>
                        </template>
                    </div>
                    <p
                        :class="isSectionDark(sec) ? 'text-white/85' : 'text-slate-700'"
                        class="text-sm sm:text-base italic leading-relaxed"
                        x-text="'“' + (tItem.quote || '{{ __('pages.builder.blocks.testimonial.default_quote') }}') + '”'"
                    ></p>
                </div>
                <div class="flex items-center gap-3 pt-2">
                    <template x-if="tItem.avatar">
                        <img
                            :src="normalizeMediaUrl(tItem.avatar)"
                            :alt="tItem.author || ''"
                            class="w-10 h-10 rounded-full object-cover border border-white/10 shrink-0"
                        />
                    </template>
                    <template x-if="!tItem.avatar">
                        <div class="w-10 h-10 rounded-full bg-[var(--color-brand-primary,#e11d48)]/20 text-[var(--color-brand-primary,#e11d48)] font-bold flex items-center justify-center text-sm shrink-0">
                            <span x-text="(tItem.author || 'C').charAt(0)"></span>
                        </div>
                    </template>
                    <div class="min-w-0">
                        <div
                            :class="isSectionDark(sec) ? 'text-white' : 'text-slate-900'"
                            class="font-bold text-sm truncate"
                            x-text="tItem.author || '{{ __('pages.builder.blocks.testimonial.default_author') }}'"
                        ></div>
                        <div
                            :class="isSectionDark(sec) ? 'text-white/50' : 'text-slate-500'"
                            class="text-xs truncate"
                            x-text="tItem.role || '{{ __('pages.builder.blocks.testimonial.default_role') }}'"
                        ></div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

{{-- 14. PRICING (core/pricing) --}}
<template x-if="block.type === 'core/pricing'">
    <div
        :class="block.props?.isFeatured !== false
            ? 'border-[var(--color-brand-primary,#e11d48)] ring-2 ring-[var(--color-brand-primary,#e11d48)]/20 shadow-xl ' + (isSectionDark(sec) ? 'bg-white/[0.04]' : 'bg-white')
            : (isSectionDark(sec) ? 'border-white/10 bg-white/[0.02]' : 'border-slate-200 bg-white shadow-sm')"
        class="my-4 p-6 sm:p-8 rounded-3xl border relative transition flex flex-col justify-between"
    >
        <template x-if="block.props?.badge">
            <span
                class="self-start text-[10px] font-extrabold uppercase tracking-widest px-3 py-1 rounded-full bg-[var(--color-brand-primary,#e11d48)] text-white mb-4 shadow-sm"
                x-text="block.props.badge"
            ></span>
        </template>
        <div>
            <h4
                :class="isSectionDark(sec) ? 'text-white' : 'text-slate-900'"
                class="text-xl font-bold"
                x-text="block.props?.name || block.props?.title || '{{ __('pages.builder.blocks.pricing.default_name') }}'"
            ></h4>
            <p
                :class="isSectionDark(sec) ? 'text-white/60' : 'text-slate-500'"
                class="text-xs mt-1 mb-5"
                x-text="block.props?.description || '{{ __('pages.builder.blocks.pricing.default_desc') }}'"
            ></p>
            <div class="flex items-baseline gap-1 mb-6">
                <span
                    :class="isSectionDark(sec) ? 'text-white' : 'text-slate-900'"
                    class="text-3xl sm:text-4xl font-black tracking-tight"
                    x-text="block.props?.price || '{{ __('pages.builder.blocks.pricing.default_price') }}'"
                ></span>
                <span
                    :class="isSectionDark(sec) ? 'text-white/50' : 'text-slate-500'"
                    class="text-xs font-medium"
                    x-text="block.props?.period || '{{ __('pages.builder.blocks.pricing.default_period') }}'"
                ></span>
            </div>
            <ul class="space-y-2.5 mb-8 text-xs sm:text-sm">
                <template x-for="(feat, fIdx) in getPricingFeatures(block)" :key="fIdx">
                    <li
                        :class="isSectionDark(sec) ? 'text-white/80' : 'text-slate-700'"
                        class="flex items-center gap-2.5"
                    >
                        <x-hugeicons-checkmark-badge-01 class="w-4 h-4 text-[var(--color-brand-primary,#e11d48)] shrink-0" />
                        <span x-text="feat"></span>
                    </li>
                </template>
            </ul>
        </div>
        <span
            :class="block.props?.isFeatured !== false
                ? 'bg-[var(--color-brand-primary,#e11d48)] text-white shadow-lg'
                : (isSectionDark(sec) ? 'bg-white/10 text-white hover:bg-white/15' : 'bg-slate-900 text-white hover:bg-slate-800')"
            class="w-full py-3 px-4 rounded-xl font-bold text-xs sm:text-sm text-center block transition cursor-pointer"
            x-text="block.props?.buttonText || '{{ __('pages.builder.blocks.pricing.default_button') }}'"
        ></span>
    </div>
</template>

{{-- 15. GALLERY (core/gallery) --}}
<template x-if="block.type === 'core/gallery'">
    <div
        :class="viewport === 'mobile' ? 'grid-cols-2' : ((block.props?.columns || 3) === 4 ? 'grid-cols-2 sm:grid-cols-4' : ((block.props?.columns || 3) === 2 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-2 sm:grid-cols-3'))"
        class="my-4 grid gap-4"
    >
        <template x-if="Array.isArray(block.props?.images) && block.props.images.length > 0">
            <template x-for="(img, i) in block.props.images" :key="i">
                <div
                    :class="isSectionDark(sec) ? 'border-white/10 bg-white/[0.03]' : 'border-slate-200 bg-slate-100'"
                    class="aspect-4/3 rounded-xl overflow-hidden border shadow-xs group relative"
                >
                    <img
                        :src="normalizeMediaUrl(typeof img === 'string' ? img : img.src)"
                        :alt="typeof img === 'string' ? ('Foto ' + (i + 1)) : (img.alt || '')"
                        class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                    />
                </div>
            </template>
        </template>
        <template x-if="!Array.isArray(block.props?.images) || block.props.images.length === 0">
            <template x-for="n in (block.props?.columns || 3)" :key="n">
                <div
                    :class="isSectionDark(sec) ? 'border-white/10 bg-white/[0.03] text-white/30' : 'border-slate-200 bg-slate-100 text-slate-400'"
                    class="aspect-4/3 rounded-xl overflow-hidden border flex flex-col items-center justify-center gap-1"
                >
                    <x-hugeicons-image-01 class="w-6 h-6 opacity-50" />
                    <span class="text-xs font-medium" x-text="'Galeria #' + n"></span>
                </div>
            </template>
        </template>
    </div>
</template>

{{-- 16. HTML / EMBED (core/html) --}}
<template x-if="block.type === 'core/html'">
    <div class="my-4">
        <template x-if="block.props?.code || block.props?.html">
            <div class="w-full overflow-hidden" x-html="sanitizeHtml(block.props?.code || block.props?.html || '')"></div>
        </template>
        <template x-if="!block.props?.code && !block.props?.html">
            <div
                :class="isSectionDark(sec) ? 'border-white/10 bg-white/[0.02] text-white/40' : 'border-slate-300 bg-slate-50 text-slate-400'"
                class="p-4 rounded-xl border border-dashed text-center font-mono text-xs"
            >
                {{ __('pages.builder.blocks.html.empty') }}
            </div>
        </template>
    </div>
</template>

{{-- 17. SLIDER CAROUSEL (plugin/slider) --}}
<template x-if="block.type === 'plugin/slider'">
    <div
        x-data="{ slideIdx: 0 }"
        :class="getSliderHeightClass(block)"
        :style="getSliderHeightStyle(block)"
        class="w-full rounded-none overflow-hidden shadow-2xl relative flex flex-col justify-between bg-slate-950 text-white group select-none"
    >
        <template x-if="getSliderSlides(block.props?.alias).length === 0">
            <div :class="viewport === 'mobile' ? 'p-6' : 'p-8 sm:p-14'" class="flex-1 flex flex-col justify-center">
                <h3
                    :class="viewport === 'mobile' ? 'text-xl sm:text-2xl' : 'text-2xl sm:text-4xl'"
                    class="font-extrabold tracking-tight mb-2"
                    x-text="block.props?.alias ? ('Slider: ' + block.props.alias) : '{{ __('pages.builder.blocks.slider.default_title') }}'"
                ></h3>
                <p class="text-slate-300 text-sm max-w-xl">
                    {{ __('pages.builder.blocks.slider.default_desc') }}
                </p>
            </div>
        </template>

        <template x-if="getSliderSlides(block.props?.alias).length > 0">
            <div class="flex-1 flex flex-col justify-between relative min-h-[inherit]">
                {{-- Background Image --}}
                <div
                    class="absolute inset-0 bg-cover bg-center transition-all duration-700 ease-out"
                    :style="getSliderActiveSlide(block.props?.alias, slideIdx)?.image ? 'background-image: url(\x22' + normalizeMediaUrl(getSliderActiveSlide(block.props?.alias, slideIdx).image) + '\x22)' : ''"
                >
                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/50 to-black/30"></div>
                </div>

                {{-- Top Indicator --}}
                <div class="relative z-10 p-6 flex items-center justify-end pointer-events-none">
                    <span
                        class="text-xs font-medium text-white/80 bg-black/30 backdrop-blur-md px-3 py-1 rounded-full border border-white/10"
                        x-text="(slideIdx + 1) + ' de ' + getSliderSlides(block.props?.alias).length + ' slides'"
                    ></span>
                </div>

                {{-- Slide Content --}}
                <div
                    :class="block.props?.containedText !== false ? 'max-w-[1440px] mx-auto px-4 lg:px-8 py-8 sm:py-16' : 'p-6 sm:p-12 lg:p-16'"
                    class="relative z-10 w-full my-auto"
                >
                    <div
                        :class="block.props?.align === 'center' ? 'items-center text-center mx-auto' : (block.props?.align === 'right' ? 'items-end text-right ml-auto' : 'items-start text-left mr-auto')"
                        class="max-w-3xl flex flex-col"
                    >
                        <h2
                            :class="viewport === 'mobile' ? 'text-2xl sm:text-3xl' : 'text-3xl sm:text-5xl lg:text-6xl'"
                            class="font-black text-white tracking-tight mb-4 drop-shadow-md"
                            x-text="getSliderActiveSlide(block.props?.alias, slideIdx)?.title || ''"
                        ></h2>
                        <template x-if="getSliderActiveSlide(block.props?.alias, slideIdx)?.description">
                            <p
                                class="text-slate-200 text-sm sm:text-base lg:text-xl leading-relaxed mb-6 max-w-2xl"
                                x-text="getSliderActiveSlide(block.props?.alias, slideIdx).description"
                            ></p>
                        </template>
                        <template x-if="getSliderActiveSlide(block.props?.alias, slideIdx)?.url">
                            <span class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl font-bold text-xs sm:text-sm bg-rose-600 hover:bg-rose-700 text-white shadow-xl transition cursor-pointer">
                                <span>{{ __('pages.builder.blocks.slider.learn_more') }}</span>
                                <x-hugeicons-chevron-right class="w-4 h-4" />
                            </span>
                        </template>
                    </div>
                </div>

                {{-- Arrows --}}
                <template x-if="getSliderSlides(block.props?.alias).length > 1">
                    <div>
                        <button
                            type="button"
                            @click.stop="slideIdx = slideIdx > 0 ? slideIdx - 1 : getSliderSlides(block.props?.alias).length - 1"
                            class="absolute left-4 top-1/2 -translate-y-1/2 z-20 flex h-10 w-10 sm:h-12 sm:w-12 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-md border border-white/20 transition-all hover:scale-110 hover:bg-black/70 cursor-pointer shadow-lg"
                        >
                            <x-hugeicons-chevron-left class="h-5 w-5 sm:h-6 sm:w-6" />
                        </button>
                        <button
                            type="button"
                            @click.stop="slideIdx = slideIdx < getSliderSlides(block.props?.alias).length - 1 ? slideIdx + 1 : 0"
                            class="absolute right-4 top-1/2 -translate-y-1/2 z-20 flex h-10 w-10 sm:h-12 sm:w-12 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-md border border-white/20 transition-all hover:scale-110 hover:bg-black/70 cursor-pointer shadow-lg"
                        >
                            <x-hugeicons-chevron-right class="h-5 w-5 sm:h-6 sm:w-6" />
                        </button>
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>

{{-- 18. BLOG POSTS (plugin/blog & plugin/blog-posts) --}}
<template x-if="block.type === 'plugin/blog' || block.type === 'plugin/blog-posts'">
    <div class="w-full my-6 font-sans">
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-2.5 mb-6">
            <div class="flex items-center gap-3">
                <span class="group flex items-center gap-2 text-xl md:text-2xl font-extrabold text-slate-900 tracking-tight">
                    <span x-text="block.props?.title || @js(__('client.builder_latest_news'))"></span>
                    <x-hugeicons-chevron-right class="w-5 h-5 text-slate-400" />
                </span>
                <template x-if="block.props?.subtitle">
                    <span class="hidden sm:inline-block text-xs font-medium text-slate-500 border-l border-slate-300 pl-3" x-text="block.props.subtitle"></span>
                </template>
            </div>
            <template x-if="block.props?.showViewAll !== false">
                <span class="text-xs font-bold text-slate-600 flex items-center gap-1 uppercase tracking-wider shrink-0">
                    <span x-text="block.props?.viewAllText || 'Ver Tudo'"></span>
                    <x-hugeicons-chevron-right class="w-3.5 h-3.5" />
                </span>
            </template>
        </div>

        <template x-if="getFilteredBlogPosts(block).length === 0">
            <div class="p-8 rounded-2xl border border-dashed border-slate-200 bg-slate-50 text-center space-y-2">
                <x-hugeicons-news class="w-8 h-8 text-slate-400 mx-auto" />
                <p class="text-sm font-semibold text-slate-800">{{ __('views.builder_partials_block_renderer.no_articles_published_on_the_blog') }}</p>
                <p class="text-xs text-slate-500">{{ __('views.builder_partials_block_renderer.publish_articles_in_the_blog_module') }}</p>
            </div>
        </template>

        <template x-if="getFilteredBlogPosts(block).length > 0">
            <div
                :class="viewport === 'mobile' ? 'grid-cols-1' : ((block.props?.columns || 3) === 4 ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-4' : ((block.props?.columns || 3) === 2 ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1 md:grid-cols-2 lg:grid-cols-3'))"
                class="grid gap-6"
            >
                <template x-for="(post, pIdx) in getFilteredBlogPosts(block)" :key="post.id || pIdx">
                    <div class="group flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white hover:border-rose-500/40 hover:shadow-lg transition duration-300 overflow-hidden">
                        <template x-if="block.props?.showImage !== false">
                            <div class="aspect-[16/10] w-full overflow-hidden bg-slate-100 relative">
                                <img
                                    :src="normalizeMediaUrl(post.image || 'https://images.unsplash.com/photo-1585829365295-ab7cd400c167?auto=format&fit=crop&w=1200&q=80')"
                                    :alt="post.title"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                />
                                <template x-if="block.props?.showCategory !== false">
                                    <div class="absolute top-3 left-3">
                                        <span class="bg-rose-600 text-white font-bold text-[10px] px-2.5 py-0.5 rounded-full uppercase tracking-wider shadow-sm" x-text="post.category || @js(__('client.builder_news'))"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                            <div class="space-y-2">
                                <h4 class="font-bold text-base text-slate-900 group-hover:text-rose-600 transition line-clamp-2 leading-snug" x-text="post.title"></h4>
                                <template x-if="block.props?.showExcerpt !== false && post.description">
                                    <p class="text-slate-600 text-xs line-clamp-2 leading-relaxed font-normal" x-text="post.description"></p>
                                </template>
                            </div>
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
                                <span class="font-semibold text-slate-800" x-text="post.author || @js(__('client.builder_newsroom'))"></span>
                                <span x-text="post.date || 'Hoje'"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>

{{-- 19. BLOG FEATURED (plugin/blog-featured) --}}
<template x-if="block.type === 'plugin/blog-featured'">
    <div class="w-full my-6 font-sans">
        <div
            :class="viewport === 'mobile' ? 'grid-cols-1' : 'grid-cols-1 lg:grid-cols-12'"
            class="grid gap-8 items-center rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-lg"
        >
            <div :class="viewport === 'mobile' ? 'w-full' : 'lg:col-span-6'" class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-rose-50 text-rose-600 border border-rose-200">
                        <x-hugeicons-sparkles class="w-3.5 h-3.5" />
                        <span x-text="block.props?.badgeText || 'Destaque Editorial'"></span>
                    </span>
                </div>
                <h2
                    :class="viewport === 'mobile' ? 'text-2xl' : 'text-3xl sm:text-4xl'"
                    class="font-black text-slate-900 tracking-tight leading-tight"
                    x-text="block.props?.title || (blogPosts[0]?.title || 'Artigo em Destaque')"
                ></h2>
                <p
                    class="text-slate-600 text-sm sm:text-base leading-relaxed font-normal"
                    x-text="block.props?.excerpt || (blogPosts[0]?.description || 'Destaque visual para o principal artigo do blog.')"
                ></p>
                <div class="pt-2">
                    <span class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-xs sm:text-sm bg-rose-600 text-white shadow-md">
                        <span x-text="block.props?.buttonText || 'Ler Artigo Completo'"></span>
                        <x-hugeicons-arrow-right-01 class="w-4 h-4" />
                    </span>
                </div>
            </div>
            <div :class="viewport === 'mobile' ? 'w-full' : 'lg:col-span-6'">
                <div class="aspect-[16/10] rounded-2xl overflow-hidden bg-slate-100 shadow-md">
                    <img
                        :src="normalizeMediaUrl(block.props?.image || blogPosts[0]?.image || 'https://images.unsplash.com/photo-1585829365295-ab7cd400c167?auto=format&fit=crop&w=1200&q=80')"
                        alt=""
                        class="w-full h-full object-cover"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

{{-- 20. BLOG CATEGORIES (plugin/blog-categories) --}}
<template x-if="block.type === 'plugin/blog-categories'">
    <div class="w-full my-6 font-sans">
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-2.5 mb-6">
            <h2 class="text-xl md:text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <span x-text="block.props?.title || 'Explore por Categorias'"></span>
                <x-hugeicons-chevron-right class="w-5 h-5 text-slate-400" />
            </h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <template x-for="(cat, cIdx) in (categories || []).slice(0, block.props?.limit || 6)" :key="cat.id || cIdx">
                <div class="p-5 rounded-2xl border border-slate-200/80 bg-white hover:border-rose-500/50 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                            <x-hugeicons-tags class="w-5 h-5" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200" x-text="(cat.posts_count || 0) + ' artigos'"></span>
                    </div>
                    <h4 class="font-bold text-base text-slate-900" x-text="cat.name"></h4>
                </div>
            </template>
        </div>
    </div>
</template>

{{-- 21. CONTACTS FORM (plugin/contacts) --}}
<template x-if="block.type === 'plugin/contacts'">
    <div class="py-8 px-4 max-w-4xl mx-auto font-sans">
        <div class="text-center mb-8">
            <h2 class="text-3xl font-extrabold tracking-tight text-slate-900 mb-2" x-text="block.props?.title || 'Fale Conosco'"></h2>
            <p class="text-base text-slate-600" x-text="block.props?.subtitle || @js(__('client.builder_contact_subtitle'))"></p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-6 sm:p-8 shadow-xs pointer-events-none opacity-90 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1">
                    <label class="text-xs font-semibold text-slate-900">{{ __('views.shared.name') }}</label>
                    <input type="text" readonly placeholder="{{ __('views.shared.your_full_name') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-slate-50" />
                </div>
                <div class="space-y-1">
                    <label class="text-xs font-semibold text-slate-900">{{ __('views.shared.email') }}</label>
                    <input type="email" readonly placeholder="seu.email@exemplo.com" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-slate-50" />
                </div>
            </div>
            <div class="space-y-1">
                <label class="text-xs font-semibold text-slate-900">{{ __('views.shared.message') }}</label>
                <textarea readonly rows="3" placeholder="{{ __('views.shared.write_your_message') }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs bg-slate-50"></textarea>
            </div>
            <div class="flex justify-end">
                <span class="px-5 py-2.5 bg-slate-900 text-white font-semibold text-xs rounded-lg" x-text="block.props?.submitText || 'Enviar Mensagem'"></span>
            </div>
        </div>
    </div>
</template>

{{-- 22. FAQ PLUGIN (plugin/faq) --}}
<template x-if="block.type === 'plugin/faq'">
    <div class="my-6 p-6 rounded-2xl border border-slate-200 bg-white space-y-3">
        <div class="flex items-center gap-2 text-primary font-bold text-sm">
            <x-hugeicons-help-circle class="w-5 h-5" />
            <span x-text="block.props?.title || 'Perguntas Frequentes (FAQ)'"></span>
        </div>
        <p class="text-xs text-slate-500">{{ __('views.builder_partials_block_renderer.automatically_displays_the_frequently_as') }}</p>
    </div>
</template>

{{-- 23. INNER COLUMNS (core/columns) --}}
<template x-if="block.type === 'core/columns'">
    <div
        :class="viewport === 'mobile' ? 'grid-cols-1' : ('grid-cols-' + ((block.props?.columns || []).length || 2))"
        class="grid gap-4 my-3"
    >
        <template x-for="(subCol, scIdx) in (block.props?.columns || [])" :key="subCol.id || scIdx">
            <div
                :class="(!subCol.blocks || subCol.blocks.length === 0) && !previewMode
                    ? 'min-h-[80px] items-center justify-center border-2 border-dashed rounded-xl p-3 ' + (isSectionDark(sec) ? 'border-white/20 text-white/40' : 'border-slate-300 text-slate-400')
                    : 'gap-1'"
                class="flex flex-col"
            >
                <template x-if="(!subCol.blocks || subCol.blocks.length === 0) && !previewMode">
                    <div class="flex flex-col items-center gap-1 select-none">
                        <x-hugeicons-plus-sign class="w-4 h-4 opacity-50" />
                        <span class="text-[10px] font-medium">{{ __('pages.builder.columns.empty') }}</span>
                        <button
                            type="button"
                            @click.stop="addBlock(subCol.id, registeredBlocks.find(b => b.type === 'core/text') || registeredBlocks[0], 0)"
                            :class="isSectionDark(sec) ? 'bg-white/10 hover:bg-white/20 text-white border-white/20' : 'bg-white hover:bg-slate-50 text-slate-800 border-slate-300'"
                            class="mt-1 h-6 px-2.5 text-[10px] font-semibold rounded-lg border flex items-center gap-1 transition cursor-pointer"
                        >
                            <x-hugeicons-plus-sign class="w-3 h-3" />
                            {{ __('pages.builder.columns.add_block') }}
                        </button>
                    </div>
                </template>
                <template x-for="(subBlock, sbIdx) in (subCol.blocks || [])" :key="subBlock.id">
                    <div
                        @click.stop="selectElement(subBlock.id, 'block')"
                        :class="selectedId === subBlock.id && selectedType === 'block' ? 'ring-2 ring-primary z-10 shadow-sm' : (!previewMode ? 'hover:ring-1 hover:ring-primary/40' : '')"
                        class="group/subblock relative rounded-xl transition-all p-2"
                    >
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-semibold" x-text="getBlockDisplayLabel(subBlock)"></span>
                            <template x-if="!previewMode">
                                <button
                                    type="button"
                                    @click.stop="deleteBlock(subBlock.id)"
                                    class="text-muted-foreground hover:text-destructive p-1 rounded cursor-pointer"
                                >
                                    <x-hugeicons-delete-02 class="w-3.5 h-3.5" />
                                </button>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>
</template>

