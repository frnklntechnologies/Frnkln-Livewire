{{-- Builder Left Sidebar --}}
<aside
    x-show="!previewMode"
    x-cloak
    class="w-80 bg-card border-r border-border flex flex-col text-card-foreground select-none shrink-0 h-full overflow-hidden"
>
    {{-- Main Tabs Header (3 Icon Tabs) --}}
    <div class="p-3 border-b border-border bg-muted/20">
        <div class="grid grid-cols-3 w-full p-1 bg-muted/60 border border-border/80 rounded-xl h-11">
            <button
                type="button"
                @click="activeSidebarTab = 'elements'"
                :class="activeSidebarTab === 'elements' ? 'bg-primary text-primary-foreground shadow-md font-semibold' : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'"
                class="flex items-center justify-center rounded-lg h-full transition-all duration-200 cursor-pointer"
                data-tooltip="{{ __('pages.builder.tabs.elements') }}" aria-label="{{ __('pages.builder.tabs.elements') }}"
            >
                <x-hugeicons-plus-sign class="w-4 h-4 stroke-[2.2]" />
            </button>
            <button
                type="button"
                @click="activeSidebarTab = 'inspector'"
                :class="activeSidebarTab === 'inspector' ? 'bg-primary text-primary-foreground shadow-md font-semibold' : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'"
                class="flex items-center justify-center rounded-lg h-full transition-all duration-200 cursor-pointer"
                data-tooltip="{{ __('pages.builder.tabs.inspector') }}" aria-label="{{ __('pages.builder.tabs.inspector') }}"
            >
                <x-hugeicons-contrast class="w-4 h-4 stroke-[2.2]" />
            </button>
            <button
                type="button"
                @click="activeSidebarTab = 'settings'"
                :class="activeSidebarTab === 'settings' ? 'bg-primary text-primary-foreground shadow-md font-semibold' : 'text-muted-foreground hover:text-foreground hover:bg-muted/50'"
                class="flex items-center justify-center rounded-lg h-full transition-all duration-200 cursor-pointer"
                data-tooltip="{{ __('pages.builder.tabs.settings') }}" aria-label="{{ __('pages.builder.tabs.settings') }}"
            >
                <x-hugeicons-settings-01 class="w-4 h-4 stroke-[2.2]" />
            </button>
        </div>
    </div>

    {{-- Sidebar Scrollable Body --}}
    <div class="flex-1 overflow-y-auto sidebar-scrollbar p-4">

        {{-- ====================================================================
             TAB 1: ELEMENTS CATALOG (Add Blocks)
             ==================================================================== --}}
        <div x-show="activeSidebarTab === 'elements'" class="space-y-6">
            {{-- Search Input --}}
            <div class="relative">
                <x-hugeicons-search-01 class="w-4 h-4 text-muted-foreground absolute left-3 top-2.5 pointer-events-none" />
                <x-ui.input type="text" x-model="searchQuery" placeholder="{{ __('pages.builder.sidebar.search_placeholder') }}" class="w-full pl-9 pr-3 text-xs" />
            </div>

            {{-- Grouped Block Categories --}}
            <template x-if="groupedBlocks.length === 0">
                <p class="text-center text-xs text-muted-foreground py-8">
                    {{ __('pages.builder.sidebar.no_elements_found') }}
                </p>
            </template>

            <template x-for="group in groupedBlocks" :key="group.key">
                <div class="space-y-2.5">
                    <div class="flex items-center gap-2 px-1">
                        <span class="text-[11px] font-bold text-muted-foreground uppercase tracking-wider" x-text="group.label"></span>
                        <div class="flex-1 h-px bg-border/60"></div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <template x-for="b in group.items" :key="b.type">
                            <div
                                draggable="true"
                                @dragstart="onDragStartCatalog($event, b)"
                                @dragend="onDragEnd()"
                                @click="addBlockFromSidebar(b)"
                                class="group p-3 rounded-xl border border-border bg-card hover:bg-accent/40 hover:border-primary/50 transition flex flex-col items-center justify-center text-center gap-2 cursor-grab active:cursor-grabbing shadow-xs select-none"
                                title="{{ __('pages.builder.sidebar.click_to_add') }}"
                            >
                                {{-- Theme blocks may ship a preview image (block.json "thumbnail"); others show their icon. --}}
                                <template x-if="b.thumbnail">
                                    <img :src="b.thumbnail" alt="" loading="lazy" draggable="false" class="aspect-video w-full rounded-lg border border-border object-cover bg-muted" data-block-thumbnail>
                                </template>
                                <template x-if="! b.thumbnail">
                                    <div class="w-10 h-10 rounded-xl bg-muted/70 flex items-center justify-center text-muted-foreground group-hover:text-primary group-hover:bg-primary/10 transition">
                                        <span class="w-5 h-5 flex items-center justify-center" x-html="getBlockIconSvg(b.type)"></span>
                                    </div>
                                </template>
                                <span class="text-xs font-medium text-foreground group-hover:text-primary transition line-clamp-1" x-text="b.name"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        {{-- ====================================================================
             TAB 2: PROPERTY INSPECTOR
             ==================================================================== --}}
        <div x-show="activeSidebarTab === 'inspector'" x-cloak class="space-y-5">
            {{-- Empty State when nothing selected --}}
            <template x-if="!selectedElement">
                <div class="text-center py-20 px-4 text-muted-foreground space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-muted/50 border border-border mx-auto flex items-center justify-center text-muted-foreground/60">
                        <x-hugeicons-contrast class="w-6 h-6 stroke-[1.5]" />
                    </div>
                    <p class="text-sm font-semibold text-foreground">
                        {{ __('pages.builder.sidebar.no_element_selected') }}
                    </p>
                    <p class="text-xs leading-relaxed">
                        {{ __('pages.builder.sidebar.no_element_selected_desc') }}
                    </p>
                </div>
            </template>

            {{-- ----------------------------------------------------------------
                 SECTION INSPECTOR (selectedType === 'section')
                 ---------------------------------------------------------------- --}}
            <template x-if="selectedElement && selectedType === 'section'">
                <div class="space-y-5">
                    {{-- Section Header Card --}}
                    <div class="p-3 rounded-2xl bg-muted/30 border border-border flex items-center justify-between gap-3 shadow-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary shrink-0">
                                <x-hugeicons-layers-01 class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <x-ui.badge variant="primary">
                                        {{ __('pages.builder.sidebar.section_badge') }}
                                    </x-ui.badge>
                                </div>
                                <h3 class="font-bold text-sm text-foreground truncate mt-0.5" x-text="selectedElement.name || '{{ __('pages.builder.sidebar.section_default_name') }}'"></h3>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="deleteSection(selectedElement.id)"
                            class="inline-flex items-center justify-center h-8 w-8 rounded-md text-muted-foreground hover:text-destructive hover:bg-destructive/10 shrink-0 transition cursor-pointer"
                            data-tooltip="{{ __('pages.builder.sidebar.delete_section') }}" aria-label="{{ __('pages.builder.sidebar.delete_section') }}"
                        >
                            <x-hugeicons-delete-02 class="w-4 h-4" />
                        </button>
                    </div>

                    {{-- Section Name --}}
                    <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-2">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-muted-foreground block">
                            {{ __('pages.builder.sidebar.section_name_label') }}
                        </label>
                        <x-ui.input type="text" ::value="selectedElement.name || ''" @input="updateSectionName(selectedElement.id, $event.target.value)" placeholder="{{ __('pages.builder.sidebar.section_name_placeholder') }}" class="w-full text-xs" />
                    </div>

                    {{-- Section Width (Container vs Fluid) --}}
                    <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-3">
                        <div class="flex items-center gap-2 pb-1.5 border-b border-border/60">
                            <x-hugeicons-maximize-01 class="w-3.5 h-3.5 text-primary" />
                            <span class="text-[11px] font-bold uppercase tracking-wider text-foreground">
                                {{ __('pages.builder.sidebar.section_width') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="updateSectionSettings(selectedElement.id, { fullWidth: false, containerType: 'container' })"
                                :class="!selectedElement.settings?.fullWidth && selectedElement.settings?.containerType !== 'fluid' ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                                class="p-2.5 rounded-xl border text-left transition flex flex-col gap-1 cursor-pointer"
                            >
                                <div class="flex items-center justify-between w-full">
                                    <x-hugeicons-dashboard-square-01 class="w-4 h-4" />
                                    <template x-if="!selectedElement.settings?.fullWidth && selectedElement.settings?.containerType !== 'fluid'">
                                        <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-primary" />
                                    </template>
                                </div>
                                <span class="text-xs font-bold block mt-0.5">{{ __('pages.builder.sidebar.width_container') }}</span>
                                <span class="text-[10px] opacity-75 leading-tight">{{ __('pages.builder.sidebar.width_container_sub') }}</span>
                            </button>

                            <button
                                type="button"
                                @click="updateSectionSettings(selectedElement.id, { fullWidth: true, containerType: 'fluid' })"
                                :class="selectedElement.settings?.fullWidth || selectedElement.settings?.containerType === 'fluid' ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                                class="p-2.5 rounded-xl border text-left transition flex flex-col gap-1 cursor-pointer"
                            >
                                <div class="flex items-center justify-between w-full">
                                    <x-hugeicons-maximize-01 class="w-4 h-4" />
                                    <template x-if="selectedElement.settings?.fullWidth || selectedElement.settings?.containerType === 'fluid'">
                                        <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-primary" />
                                    </template>
                                </div>
                                <span class="text-xs font-bold block mt-0.5">{{ __('pages.builder.sidebar.width_fluid') }}</span>
                                <span class="text-[10px] opacity-75 leading-tight">{{ __('pages.builder.sidebar.width_fluid_sub') }}</span>
                            </button>
                        </div>
                    </div>

                    {{-- Column Structure Presets --}}
                    <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <x-hugeicons-layout-2-column class="w-3.5 h-3.5 text-primary" />
                                <span class="text-[11px] font-bold uppercase tracking-wider text-foreground">
                                    {{ __('pages.builder.sidebar.column_structure') }}
                                </span>
                            </div>
                            <span class="text-[10px] text-muted-foreground font-mono" x-text="(selectedElement.rows?.[0]?.columns?.length || 1) + ' coluna(s)'"></span>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="preset in columnPresets" :key="preset.key">
                                <button
                                    type="button"
                                    @click="updateSectionColumns(selectedElement.id, preset.key)"
                                    :class="getSectionLayoutKey(selectedElement) === preset.key ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/30' : 'border-border bg-muted/30 hover:bg-muted/60 text-muted-foreground hover:text-foreground'"
                                    class="p-2 rounded-xl border transition flex flex-col items-center gap-1.5 cursor-pointer"
                                >
                                    <div class="w-full h-5 flex gap-0.5 items-stretch">
                                        <template x-for="(barW, idx) in preset.bars" :key="idx">
                                            <div
                                                :style="'width: ' + barW"
                                                :class="getSectionLayoutKey(selectedElement) === preset.key ? 'bg-primary' : 'bg-muted-foreground/30'"
                                                class="rounded-[3px]"
                                            ></div>
                                        </template>
                                    </div>
                                    <span class="text-[10px] font-semibold" x-text="preset.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Colors & Background --}}
                    <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-3">
                        <div class="flex items-center gap-2 pb-1.5 border-b border-border/60">
                            <x-hugeicons-paint-board class="w-3.5 h-3.5 text-primary" />
                            <span class="text-[11px] font-bold uppercase tracking-wider text-foreground">
                                {{ __('pages.builder.sidebar.colors_and_bg') }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs text-muted-foreground font-medium block">
                                {{ __('pages.builder.sidebar.section_bg_color') }}
                            </label>
                            <div class="flex gap-2">
                                <input
                                    type="color"
                                    :value="selectedElement.settings?.backgroundColor && selectedElement.settings.backgroundColor !== 'transparent' ? selectedElement.settings.backgroundColor : '#ffffff'"
                                    @input="updateSectionSettings(selectedElement.id, { backgroundColor: $event.target.value })"
                                    class="w-10 p-1 h-8.5 cursor-pointer rounded-lg border border-input bg-transparent"
                                />
                                <x-ui.input type="text" ::value="selectedElement.settings?.backgroundColor || 'transparent'" @input="updateSectionSettings(selectedElement.id, { backgroundColor: $event.target.value })" class="flex-1 font-mono text-xs" />
                                <template x-if="selectedElement.settings?.backgroundColor && selectedElement.settings.backgroundColor !== 'transparent'">
                                    <button
                                        type="button"
                                        @click="updateSectionSettings(selectedElement.id, { backgroundColor: 'transparent' })"
                                        class="h-8.5 px-2.5 text-xs rounded-md hover:bg-accent text-muted-foreground hover:text-foreground transition cursor-pointer"
                                    >
                                        {{ __('pages.builder.sidebar.clear') }}
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- Background Image --}}
                        <div class="space-y-2 pt-2 border-t border-border/50">
                            <label class="text-xs text-muted-foreground font-medium block">
                                {{ __('pages.builder.sidebar.bg_image') }}
                            </label>
                            <template x-if="selectedElement.settings?.backgroundImage">
                                <div class="relative rounded-xl overflow-hidden border border-border bg-muted/40 aspect-video group">
                                    <img
                                        :src="normalizeMediaUrl(selectedElement.settings.backgroundImage)"
                                        alt="{{ __('client.background') }}"
                                        class="w-full h-full object-cover"
                                    />
                                    <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition flex items-center justify-center gap-2">
                                        <button
                                            type="button"
                                            @click="openMediaPickerFor('section_bg', selectedElement.id)"
                                            class="inline-flex items-center gap-1 h-7 px-2.5 rounded-md bg-secondary text-secondary-foreground text-xs font-medium cursor-pointer"
                                        >
                                            <x-hugeicons-image-01 class="w-3.5 h-3.5" />
                                            {{ __('pages.builder.sidebar.change_image') }}
                                        </button>
                                        <button
                                            type="button"
                                            @click="updateSectionSettings(selectedElement.id, { backgroundImage: '' })"
                                            class="inline-flex items-center justify-center h-7 w-7 rounded-md bg-destructive text-white cursor-pointer"
                                        >
                                            <x-hugeicons-delete-02 class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!selectedElement.settings?.backgroundImage">
                                <button
                                    type="button"
                                    @click="openMediaPickerFor('section_bg', selectedElement.id)"
                                    class="w-full h-9 text-xs border border-dashed border-border rounded-md flex items-center justify-center gap-1.5 hover:bg-accent/50 transition cursor-pointer"
                                >
                                    <x-hugeicons-image-01 class="w-3.5 h-3.5" />
                                    {{ __('pages.builder.sidebar.choose_bg_image') }}
                                </button>
                            </template>

                            <template x-if="selectedElement.settings?.backgroundImage">
                                <div class="grid grid-cols-2 gap-2 pt-1">
                                    <div class="space-y-1">
                                        <label class="text-[10px] text-muted-foreground">{{ __('pages.builder.sidebar.bg_size') }}</label>
                                        <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.settings?.backgroundSize || 'cover'" @change="updateSectionSettings(selectedElement.id, { backgroundSize: $event.target.value })">
                                            <option value="cover">{{ __('pages.builder.sidebar.bg_size_cover') }}</option>
                                            <option value="contain">{{ __('pages.builder.sidebar.bg_size_contain') }}</option>
                                            <option value="auto">{{ __('pages.builder.sidebar.bg_size_auto') }}</option>
                                        </x-ui.native-select>
                                    </div>
                                    <div class="space-y-1">
                                        <label class="text-[10px] text-muted-foreground">{{ __('pages.builder.sidebar.bg_position') }}</label>
                                        <x-ui.native-select size="sm" :searchable="false" ::value="selectedElement.settings?.backgroundPosition || 'center'" @change="updateSectionSettings(selectedElement.id, { backgroundPosition: $event.target.value })">
                                            <option value="center">{{ __('pages.builder.sidebar.bg_pos_center') }}</option>
                                            <option value="top">{{ __('pages.builder.sidebar.bg_pos_top') }}</option>
                                            <option value="bottom">{{ __('pages.builder.sidebar.bg_pos_bottom') }}</option>
                                            <option value="left">{{ __('pages.builder.sidebar.bg_pos_left') }}</option>
                                            <option value="right">{{ __('pages.builder.sidebar.bg_pos_right') }}</option>
                                        </x-ui.native-select>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Layout & Visibility (min-height, vertical alignment, column gap, responsive visibility) --}}
                    <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-3.5">
                        <div class="flex items-center gap-2 pb-1.5 border-b border-border/60">
                            <x-hugeicons-layout-03 class="w-3.5 h-3.5 text-primary" />
                            <span class="text-[11px] font-bold uppercase tracking-wider text-foreground">
                                {{ __('pages.builder.sidebar.layout_title') }}
                            </span>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.min_height') }}</label>
                            <x-ui.input type="text" ::value="selectedElement.settings?.minHeight || ''" @input="updateSectionSettings(selectedElement.id, { minHeight: $event.target.value.trim() })" placeholder="{{ __('pages.builder.sidebar.min_height_hint') }}" class="w-full text-xs font-mono" />
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.vertical_align') }}</label>
                            <div class="grid grid-cols-4 gap-1">
                                <template x-for="opt in [
                                    { key: 'start', label: @js(__('pages.builder.sidebar.align_start')) },
                                    { key: 'center', label: @js(__('pages.builder.sidebar.align_center')) },
                                    { key: 'end', label: @js(__('pages.builder.sidebar.align_end')) },
                                    { key: 'stretch', label: @js(__('pages.builder.sidebar.align_stretch')) },
                                ]" :key="opt.key">
                                    <button
                                        type="button"
                                        @click="updateSectionSettings(selectedElement.id, { verticalAlign: opt.key })"
                                        :class="(selectedElement.settings?.verticalAlign || (selectedElement.settings?.minHeight ? 'center' : 'stretch')) === opt.key
                                            ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/30'
                                            : 'border-border bg-muted/30 text-muted-foreground hover:bg-muted/60 hover:text-foreground'"
                                        class="rounded-lg border py-1.5 text-[10px] font-semibold transition cursor-pointer"
                                        x-text="opt.label"
                                    ></button>
                                </template>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.column_gap') }}</label>
                            <div class="grid grid-cols-4 gap-1">
                                <template x-for="opt in [
                                    { key: 'none', label: @js(__('pages.builder.sidebar.gap_none')) },
                                    { key: 'sm', label: @js(__('pages.builder.sidebar.gap_sm')) },
                                    { key: 'md', label: @js(__('pages.builder.sidebar.gap_md')) },
                                    { key: 'lg', label: @js(__('pages.builder.sidebar.gap_lg')) },
                                ]" :key="opt.key">
                                    <button
                                        type="button"
                                        @click="updateSectionSettings(selectedElement.id, { columnGap: opt.key })"
                                        :class="(selectedElement.settings?.columnGap || 'md') === opt.key
                                            ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/30'
                                            : 'border-border bg-muted/30 text-muted-foreground hover:bg-muted/60 hover:text-foreground'"
                                        class="rounded-lg border py-1.5 text-[10px] font-semibold transition cursor-pointer"
                                        x-text="opt.label"
                                    ></button>
                                </template>
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-2 border-t border-border/50">
                            <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.visibility') }}</label>
                            <div class="grid grid-cols-3 gap-1">
                                <template x-for="opt in [
                                    { key: 'desktop', label: @js(__('pages.builder.sidebar.hide_desktop')) },
                                    { key: 'tablet', label: @js(__('pages.builder.sidebar.hide_tablet')) },
                                    { key: 'mobile', label: @js(__('pages.builder.sidebar.hide_mobile')) },
                                ]" :key="opt.key">
                                    <button
                                        type="button"
                                        @click="toggleSectionHide(selectedElement.id, opt.key)"
                                        :class="isSectionHiddenOn(selectedElement, opt.key)
                                            ? 'border-destructive/50 bg-destructive/10 text-destructive ring-1 ring-destructive/30'
                                            : 'border-border bg-muted/30 text-muted-foreground hover:bg-muted/60 hover:text-foreground'"
                                        class="rounded-lg border py-1.5 text-[10px] font-semibold transition cursor-pointer"
                                        x-text="opt.label"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Vertical & Horizontal Spacing --}}
                    <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-3">
                        <div class="flex items-center gap-2 pb-1.5 border-b border-border/60">
                            <x-hugeicons-arrow-up-down class="w-3.5 h-3.5 text-primary" />
                            <span class="text-[11px] font-bold uppercase tracking-wider text-foreground">
                                {{ __('pages.builder.sidebar.vertical_spacing') }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.padding_top') }}</label>
                                <div class="relative">
                                    <x-ui.input type="number" min="0" max="400" ::value="parseInt(String(selectedElement.settings?.padding?.top ?? '60'), 10) || 0" @input="updateSectionPadding(selectedElement.id, 'top', $event.target.value + 'px')" class="w-full text-xs font-mono pr-8" />
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-mono text-muted-foreground pointer-events-none">px</span>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.padding_bottom') }}</label>
                                <div class="relative">
                                    <x-ui.input type="number" min="0" max="400" ::value="parseInt(String(selectedElement.settings?.padding?.bottom ?? '60'), 10) || 0" @input="updateSectionPadding(selectedElement.id, 'bottom', $event.target.value + 'px')" class="w-full text-xs font-mono pr-8" />
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-mono text-muted-foreground pointer-events-none">px</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-border/50 space-y-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-muted-foreground block">
                                {{ __('pages.builder.sidebar.horizontal_spacing') }}
                            </span>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1.5">
                                    <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.padding_left') }}</label>
                                    <div class="relative">
                                        <x-ui.input type="number" min="0" max="400" ::value="parseInt(String(selectedElement.settings?.padding?.left ?? '0'), 10) || 0" @input="updateSectionPadding(selectedElement.id, 'left', $event.target.value + 'px')" class="w-full text-xs font-mono pr-8" />
                                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-mono text-muted-foreground pointer-events-none">px</span>
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <label class="text-xs text-muted-foreground font-medium block">{{ __('pages.builder.sidebar.padding_right') }}</label>
                                    <div class="relative">
                                        <x-ui.input type="number" min="0" max="400" ::value="parseInt(String(selectedElement.settings?.padding?.right ?? '0'), 10) || 0" @input="updateSectionPadding(selectedElement.id, 'right', $event.target.value + 'px')" class="w-full text-xs font-mono pr-8" />
                                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-mono text-muted-foreground pointer-events-none">px</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Quick Spacing Presets --}}
                        <div class="flex gap-1.5 pt-1">
                            <button
                                type="button"
                                @click="updateSectionSettings(selectedElement.id, { padding: { ...(selectedElement.settings?.padding || {}), top: '0px', bottom: '0px' } })"
                                class="flex-1 py-1 text-[10px] font-medium rounded-lg border border-border bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground transition cursor-pointer"
                            >{{ __('pages.builder.sidebar.zero') }}</button>
                            <button
                                type="button"
                                @click="updateSectionSettings(selectedElement.id, { padding: { ...(selectedElement.settings?.padding || {}), top: '32px', bottom: '32px' } })"
                                class="flex-1 py-1 text-[10px] font-medium rounded-lg border border-border bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground transition cursor-pointer"
                            >{{ __('pages.builder.sidebar.compact') }}</button>
                            <button
                                type="button"
                                @click="updateSectionSettings(selectedElement.id, { padding: { ...(selectedElement.settings?.padding || {}), top: '60px', bottom: '60px' } })"
                                class="flex-1 py-1 text-[10px] font-medium rounded-lg border border-border bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground transition cursor-pointer"
                            >{{ __('pages.builder.sidebar.default_spacing') }}</button>
                            <button
                                type="button"
                                @click="updateSectionSettings(selectedElement.id, { padding: { ...(selectedElement.settings?.padding || {}), top: '100px', bottom: '100px' } })"
                                class="flex-1 py-1 text-[10px] font-medium rounded-lg border border-border bg-muted/40 hover:bg-muted text-muted-foreground hover:text-foreground transition cursor-pointer"
                            >{{ __('pages.builder.sidebar.spacious') }}</button>
                        </div>
                    </div>
                </div>
            </template>

            {{-- ----------------------------------------------------------------
                 BLOCK INSPECTOR (selectedType === 'block')
                 ---------------------------------------------------------------- --}}
            <template x-if="selectedElement && selectedType === 'block'">
                <div class="space-y-4">
                    {{-- Block Identity Card --}}
                    <div class="p-3 rounded-2xl bg-muted/30 border border-border flex items-center justify-between gap-3 shadow-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary shrink-0">
                                <span class="w-5 h-5 flex items-center justify-center" x-html="getBlockIconSvg(selectedElement.type)"></span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <x-ui.badge variant="primary" x-text="getBlockCategoryLabel(selectedElement.type)"></x-ui.badge>
                                    <x-ui.badge variant="neutral" class="font-mono truncate max-w-[110px]" x-text="selectedElement.type"></x-ui.badge>
                                </div>
                                <h3 class="font-bold text-sm text-foreground truncate mt-1" x-text="getBlockMetaName(selectedElement.type)"></h3>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="deleteBlock(selectedElement.id)"
                            class="inline-flex items-center justify-center h-8 w-8 rounded-md text-muted-foreground hover:text-destructive hover:bg-destructive/10 shrink-0 transition cursor-pointer"
                            data-tooltip="{{ __('pages.builder.sidebar.delete_block') }}" aria-label="{{ __('pages.builder.sidebar.delete_block') }}"
                        >
                            <x-hugeicons-delete-02 class="w-4 h-4" />
                        </button>
                    </div>

                    {{-- Block Specific Controls Card --}}
                    <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-4">
                        @include('dashboard::pages.builder.partials.inspectors')
                    </div>
                </div>
            </template>
        </div>

        {{-- ====================================================================
             TAB 3: PAGE SETTINGS
             ==================================================================== --}}
        <div x-show="activeSidebarTab === 'settings'" x-cloak class="space-y-4">
            {{-- Header Card --}}
            <div class="p-3.5 rounded-2xl bg-gradient-to-br from-primary/10 via-primary/5 to-transparent border border-primary/20 shadow-2xs space-y-1">
                <div class="flex items-center gap-2 text-primary font-bold text-xs uppercase tracking-wider">
                    <x-hugeicons-settings-01 class="w-4 h-4" />
                    <span>{{ __('pages.builder.sidebar.page_settings_title') }}</span>
                </div>
                <p class="text-[11px] text-muted-foreground leading-relaxed">
                    {{ __('pages.builder.sidebar.page_settings_desc') }}
                </p>
            </div>

            {{-- Card 1: Page Identity & Public URL --}}
            <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-3.5">
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-foreground">{{ __('pages.builder.sidebar.page_title') }}</label>
                        <template x-if="pageMeta.is_homepage">
                            <x-ui.badge variant="primary">
                                {{ __('pages.builder.sidebar.homepage_badge') }}
                            </x-ui.badge>
                        </template>
                    </div>
                    <x-ui.input type="text" x-model="pageMeta.title" @input="isDirty = true" placeholder="{{ __('pages.placeholders.title') }}" class="w-full text-xs" />
                </div>

                {{-- Public URL Box --}}
                <div class="space-y-1.5 pt-2 border-t border-border/50">
                    <label class="text-[11px] text-muted-foreground font-medium block">
                        {{ __('pages.builder.sidebar.public_url') }}
                    </label>
                    <div class="flex items-center gap-1.5">
                        <div
                            class="flex-1 h-8 px-2.5 rounded-lg bg-muted/50 border border-border/70 flex items-center text-[11px] font-mono text-muted-foreground truncate select-all"
                            x-text="pageMeta.public_url"
                        ></div>
                        <button
                            type="button"
                            @click="copyPublicUrl()"
                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg border border-border bg-card hover:bg-accent shrink-0 transition cursor-pointer"
                            data-tooltip="{{ __('pages.builder.sidebar.copy_url') }}" aria-label="{{ __('pages.builder.sidebar.copy_url') }}"
                        >
                            <x-hugeicons-copy-01 class="w-3.5 h-3.5" />
                        </button>
                        <a
                            :href="pageMeta.public_url"
                            target="_blank"
                            rel="noreferrer"
                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg border border-border bg-card hover:bg-accent text-muted-foreground hover:text-foreground transition shrink-0"
                            data-tooltip="{{ __('pages.builder.sidebar.visit_page') }}" aria-label="{{ __('pages.builder.sidebar.visit_page') }}"
                        >
                            <x-hugeicons-link-square-02 class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </div>
            </div>

            {{-- Card 2: Publication Status --}}
            <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-2.5">
                <label class="text-xs font-semibold text-foreground block">
                    {{ __('pages.builder.sidebar.page_status') }}
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="pageMeta.status = 'published'; isDirty = true;"
                        :class="pageMeta.status === 'published' ? 'border-emerald-500/50 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                        class="p-2.5 rounded-xl border text-left transition flex flex-col gap-1 cursor-pointer"
                    >
                        <div class="flex items-center justify-between w-full">
                            <span :class="pageMeta.status === 'published' ? 'bg-emerald-500 animate-pulse' : 'bg-muted-foreground/40'" class="w-2 h-2 rounded-full"></span>
                            <template x-if="pageMeta.status === 'published'">
                                <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-emerald-500" />
                            </template>
                        </div>
                        <span class="text-xs font-bold mt-1">{{ __('pages.published') }}</span>
                        <span class="text-[10px] opacity-75 leading-tight">{{ __('pages.builder.sidebar.page_status_published') }}</span>
                    </button>

                    <button
                        type="button"
                        @click="pageMeta.status = 'draft'; isDirty = true;"
                        :class="pageMeta.status === 'draft' ? 'border-amber-500/50 bg-amber-500/10 text-amber-600 dark:text-amber-400 ring-1 ring-amber-500/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                        class="p-2.5 rounded-xl border text-left transition flex flex-col gap-1 cursor-pointer"
                    >
                        <div class="flex items-center justify-between w-full">
                            <span :class="pageMeta.status === 'draft' ? 'bg-amber-500' : 'bg-muted-foreground/40'" class="w-2 h-2 rounded-full"></span>
                            <template x-if="pageMeta.status === 'draft'">
                                <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-amber-500" />
                            </template>
                        </div>
                        <span class="text-xs font-bold mt-1">{{ __('pages.draft') }}</span>
                        <span class="text-[10px] opacity-75 leading-tight">{{ __('pages.builder.sidebar.page_status_draft') }}</span>
                    </button>
                </div>
            </div>

            {{-- Card 3: Theme Template Layout --}}
            <div class="p-3.5 rounded-2xl bg-card shadow-2xs space-y-2.5">
                <label class="text-xs font-semibold text-foreground block">
                    {{ __('pages.builder.sidebar.page_template') }}
                </label>
                <div class="space-y-2">
                    <button
                        type="button"
                        @click="pageMeta.template = 'default'; isDirty = true;"
                        :class="pageMeta.template === 'default' ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                        class="w-full p-2.5 rounded-xl border text-left transition flex items-start gap-3 cursor-pointer"
                    >
                        <div :class="pageMeta.template === 'default' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'" class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                            <x-hugeicons-layout-01 class="w-4 h-4" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold block truncate">{{ __('pages.builder.sidebar.page_template_default') }}</span>
                                <template x-if="pageMeta.template === 'default'">
                                    <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-primary shrink-0" />
                                </template>
                            </div>
                            <span class="text-[10px] opacity-80 leading-snug block mt-0.5">{{ __('pages.builder.sidebar.template_default_desc') }}</span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="pageMeta.template = 'full_width'; isDirty = true;"
                        :class="pageMeta.template === 'full_width' ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                        class="w-full p-2.5 rounded-xl border text-left transition flex items-start gap-3 cursor-pointer"
                    >
                        <div :class="pageMeta.template === 'full_width' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'" class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                            <x-hugeicons-maximize-01 class="w-4 h-4" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold block truncate">{{ __('pages.builder.sidebar.page_template_full_width') }}</span>
                                <template x-if="pageMeta.template === 'full_width'">
                                    <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-primary shrink-0" />
                                </template>
                            </div>
                            <span class="text-[10px] opacity-80 leading-snug block mt-0.5">{{ __('pages.builder.sidebar.template_full_width_desc') }}</span>
                        </div>
                    </button>

                    <button
                        type="button"
                        @click="pageMeta.template = 'without_layout'; isDirty = true;"
                        :class="pageMeta.template === 'without_layout' ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                        class="w-full p-2.5 rounded-xl border text-left transition flex items-start gap-3 cursor-pointer"
                    >
                        <div :class="pageMeta.template === 'without_layout' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'" class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                            <x-hugeicons-dashboard-square-01 class="w-4 h-4" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold block truncate">{{ __('pages.builder.sidebar.page_template_without_layout') }}</span>
                                <template x-if="pageMeta.template === 'without_layout'">
                                    <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-primary shrink-0" />
                                </template>
                            </div>
                            <span class="text-[10px] opacity-80 leading-snug block mt-0.5">{{ __('pages.builder.sidebar.template_without_layout_desc') }}</span>
                        </div>
                    </button>

                    {{-- Templates declared by the active theme ({Studly}Theme::pageTemplates()). --}}
                    @foreach(\Frnkln\Facades\Theme::extraPageTemplates() as $templateKey => $themeTemplate)
                        <button
                            type="button"
                            @click="pageMeta.template = @js($templateKey); isDirty = true;"
                            :class="pageMeta.template === @js($templateKey) ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/20' : 'border-border bg-muted/20 hover:bg-muted/50 text-muted-foreground hover:text-foreground'"
                            class="w-full p-2.5 rounded-xl border text-left transition flex items-start gap-3 cursor-pointer"
                        >
                            <div :class="pageMeta.template === @js($templateKey) ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'" class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                                <x-hugeicons-paint-board class="w-4 h-4" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold block truncate">{{ $themeTemplate['label'] }}</span>
                                    <template x-if="pageMeta.template === @js($templateKey)">
                                        <x-hugeicons-tick-02 class="w-3.5 h-3.5 text-primary shrink-0" />
                                    </template>
                                </div>
                                <span class="text-[10px] opacity-80 leading-snug block mt-0.5">{{ __('pages.builder.sidebar.template_theme_desc') }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</aside>

