{{--
    Generic inspector for view-backed blocks (themes/plugins): renders the `fields` schema declared in
    UiBlocksRegistry::registerBlock(). Supported types: text, textarea, url, number, select, toggle, image,
    slider, category and repeater (whose items use the same simple types).
--}}
<template x-if="getBlockFields(selectedElement.type).length > 0">
    <div class="space-y-4">
        <template x-for="field in getBlockFields(selectedElement.type)" :key="field.key">
            <div class="space-y-1.5">
                <template x-if="field.type !== 'toggle'">
                    <label class="text-xs text-muted-foreground font-medium block" x-text="field.label"></label>
                </template>

                {{-- Text / URL / number --}}
                <template x-if="['text', 'url', 'number'].includes(field.type)">
                    <x-ui.input
                        ::type="field.type === 'number' ? 'number' : 'text'"
                        ::value="selectedElement.props?.[field.key] ?? ''"
                        ::placeholder="field.placeholder || ''"
                        @input="updateBlockProps(selectedElement.id, { [field.key]: field.type === 'number' ? Number($event.target.value) : $event.target.value })"
                        ::class="field.type === 'url' ? 'font-mono' : ''"
                        class="w-full text-xs"
                    />
                </template>

                {{-- Textarea --}}
                <template x-if="field.type === 'textarea'">
                    <x-ui.textarea
                        rows="3"
                        ::value="selectedElement.props?.[field.key] ?? ''"
                        @input="updateBlockProps(selectedElement.id, { [field.key]: $event.target.value })"
                        class="text-xs"
                    />
                </template>

                {{-- Visual select: options with a preview image (theme block "variants"). --}}
                <template x-if="field.type === 'select' && (field.options || []).some(option => option.image)">
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" :aria-label="field.label" data-variant-picker>
                        <template x-for="option in field.options" :key="option.value">
                            <button
                                type="button"
                                role="radio"
                                :aria-checked="String(selectedElement.props?.[field.key] ?? '') === String(option.value) ? 'true' : 'false'"
                                @click="updateBlockProps(selectedElement.id, { [field.key]: option.value })"
                                :class="String(selectedElement.props?.[field.key] ?? '') === String(option.value) ? 'border-primary ring-1 ring-primary/30 bg-primary/5' : 'border-border hover:bg-muted/50'"
                                class="flex flex-col gap-1.5 rounded-lg border p-1.5 text-left transition cursor-pointer"
                            >
                                <template x-if="option.image">
                                    <img :src="option.image" alt="" loading="lazy" class="aspect-video w-full rounded-md border border-border object-cover bg-muted">
                                </template>
                                <template x-if="! option.image">
                                    <span class="aspect-video w-full rounded-md border border-dashed border-border bg-muted/60 flex items-center justify-center text-muted-foreground">
                                        <x-hugeicons-paint-board class="h-4 w-4" />
                                    </span>
                                </template>
                                <span class="truncate text-[11px] font-medium" x-text="option.label"></span>
                            </button>
                        </template>
                    </div>
                </template>

                {{-- Select --}}
                <template x-if="field.type === 'select' && ! (field.options || []).some(option => option.image)">
                    <x-ui.combobox
                        size="sm"
                        :searchable="false"
                        options-from="field.options || []"
                        ::value="String(selectedElement.props?.[field.key] ?? '')"
                        @change="updateBlockProps(selectedElement.id, { [field.key]: $event.target.value })" />
                </template>

                {{-- Slider (Slider plugin) --}}
                <template x-if="field.type === 'slider'">
                    <x-ui.combobox
                        size="sm"
                        :options="[['value' => '', 'label' => __('pages.builder.fields.no_slider')]]"
                        options-from="(sliders || []).map(s => ({ value: s.key, label: s.name + ' (' + (s.items || []).length + ')' }))"
                        ::value="selectedElement.props?.[field.key] || ''"
                        @change="updateBlockProps(selectedElement.id, { [field.key]: $event.target.value })" />
                </template>

                {{-- Blog category --}}
                <template x-if="field.type === 'category'">
                    <x-ui.combobox
                        size="sm"
                        :options="[['value' => '', 'label' => __('pages.builder.categories.all')]]"
                        options-from="categories || []"
                        ::value="String(selectedElement.props?.[field.key] ?? '')"
                        @change="updateBlockProps(selectedElement.id, { [field.key]: $event.target.value })" />
                </template>

                {{-- Toggle --}}
                <template x-if="field.type === 'toggle'">
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-muted/30 border border-border/60">
                        <span class="text-xs font-medium text-foreground" x-text="field.label"></span>
                        <x-ui.checkbox
                            ::checked="selectedElement.props?.[field.key] !== false"
                            @change="updateBlockProps(selectedElement.id, { [field.key]: $event.target.checked })"
                            container-class="shrink-0" />
                    </div>
                </template>

                {{-- Image --}}
                <template x-if="field.type === 'image'">
                    <div class="space-y-2">
                        <template x-if="selectedElement.props?.[field.key]">
                            <div class="relative rounded-xl overflow-hidden border border-border bg-muted/40 aspect-video">
                                <img :src="normalizeMediaUrl(selectedElement.props[field.key])" alt="" class="w-full h-full object-contain" />
                            </div>
                        </template>
                        <div class="flex gap-2">
                            <x-ui.button type="button" variant="outline" size="sm" class="flex-1 text-xs" @click="openMediaPickerFor('block_field', selectedElement.id, { key: field.key })">
                                <x-hugeicons-image-01 class="mr-2 h-3.5 w-3.5" />
                                <span x-text="selectedElement.props?.[field.key] ? @js(__('pages.builder.fields.change_image')) : @js(__('pages.builder.fields.select_image'))"></span>
                            </x-ui.button>
                            <template x-if="selectedElement.props?.[field.key]">
                                <x-ui.button type="button" variant="outline" size="icon-sm" @click="updateBlockProps(selectedElement.id, { [field.key]: '' })" aria-label="{{ __('pages.builder.fields.remove_item') }}">
                                    <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                </x-ui.button>
                            </template>
                        </div>
                        <x-ui.input type="text" ::value="selectedElement.props?.[field.key] || ''" @input="updateBlockProps(selectedElement.id, { [field.key]: $event.target.value })" class="w-full text-xs font-mono" placeholder="https://" />
                    </div>
                </template>

                {{-- Repeater --}}
                <template x-if="field.type === 'repeater'">
                    <div class="space-y-2">
                        <template x-for="(item, itemIdx) in repeaterItems(selectedElement, field.key)" :key="itemIdx">
                            <div x-data="{ open: false }" class="rounded-xl border border-border/80 bg-card/60">
                                <div class="flex items-center gap-1 px-2.5 py-2">
                                    <button type="button" @click="open = !open" class="flex-1 min-w-0 flex items-center gap-2 text-left cursor-pointer">
                                        <x-hugeicons-arrow-right-01 class="h-3.5 w-3.5 shrink-0 transition-transform" ::class="open ? 'rotate-90' : ''" />
                                        <span class="text-xs font-semibold truncate" x-text="repeaterItemLabel(item, field) || (@js(__('pages.builder.fields.item')) + ' ' + (itemIdx + 1))"></span>
                                    </button>
                                    <button type="button" @click="moveRepeaterItem(selectedElement.id, field.key, itemIdx, 'up')" class="p-1 rounded text-muted-foreground hover:text-foreground cursor-pointer" aria-label="{{ __('pages.builder.fields.move_up') }}">
                                        <x-hugeicons-arrow-up-01 class="h-3.5 w-3.5" />
                                    </button>
                                    <button type="button" @click="moveRepeaterItem(selectedElement.id, field.key, itemIdx, 'down')" class="p-1 rounded text-muted-foreground hover:text-foreground cursor-pointer" aria-label="{{ __('pages.builder.fields.move_down') }}">
                                        <x-hugeicons-arrow-down-01 class="h-3.5 w-3.5" />
                                    </button>
                                    <button type="button" @click="removeRepeaterItem(selectedElement.id, field.key, itemIdx)" class="p-1 rounded text-muted-foreground hover:text-destructive cursor-pointer" aria-label="{{ __('pages.builder.fields.remove_item') }}">
                                        <x-hugeicons-delete-02 class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <div x-show="open" x-cloak class="space-y-3 px-2.5 pb-3 pt-1 border-t border-border/60">
                                    <template x-for="sub in (field.fields || [])" :key="sub.key">
                                        <div class="space-y-1">
                                            <label class="text-[11px] text-muted-foreground font-medium block" x-text="sub.label"></label>
                                            <template x-if="sub.type === 'textarea'">
                                                <x-ui.textarea rows="3" ::value="item[sub.key] ?? ''" @input="updateRepeaterItem(selectedElement.id, field.key, itemIdx, sub.key, $event.target.value)" class="text-xs" />
                                            </template>
                                            <template x-if="sub.type === 'image'">
                                                <div class="flex items-center gap-2">
                                                    <template x-if="item[sub.key]">
                                                        <img :src="normalizeMediaUrl(item[sub.key])" alt="" class="h-9 w-9 rounded-md object-cover border border-border shrink-0" />
                                                    </template>
                                                    <x-ui.input type="text" ::value="item[sub.key] ?? ''" @input="updateRepeaterItem(selectedElement.id, field.key, itemIdx, sub.key, $event.target.value)" class="w-full text-xs font-mono" />
                                                    <x-ui.button type="button" variant="outline" size="icon-sm" @click="openMediaPickerFor('block_field', selectedElement.id, { key: field.key, index: itemIdx, subKey: sub.key })" aria-label="{{ __('pages.builder.fields.select_image') }}">
                                                        <x-hugeicons-image-01 class="h-3.5 w-3.5" />
                                                    </x-ui.button>
                                                </div>
                                            </template>
                                            <template x-if="sub.type === 'select'">
                                                <x-ui.combobox
                                                    size="sm"
                                                    :searchable="false"
                                                    options-from="sub.options || []"
                                                    ::value="String(item[sub.key] ?? '')"
                                                    @change="updateRepeaterItem(selectedElement.id, field.key, itemIdx, sub.key, $event.target.value)" />
                                            </template>
                                            <template x-if="!['textarea', 'image', 'select'].includes(sub.type)">
                                                <x-ui.input type="text" ::value="item[sub.key] ?? ''" @input="updateRepeaterItem(selectedElement.id, field.key, itemIdx, sub.key, $event.target.value)" ::class="sub.type === 'url' ? 'font-mono' : ''" class="w-full text-xs" />
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <x-ui.button type="button" variant="outline" size="sm" class="w-full text-xs" @click="addRepeaterItem(selectedElement.id, field)">
                            <x-hugeicons-plus-sign class="mr-2 h-3.5 w-3.5" />
                            {{ __('pages.builder.fields.add_item') }}
                        </x-ui.button>
                    </div>
                </template>

                <template x-if="field.help">
                    <p class="text-[10px] text-muted-foreground leading-tight" x-text="field.help"></p>
                </template>
            </div>
        </template>
    </div>
</template>
