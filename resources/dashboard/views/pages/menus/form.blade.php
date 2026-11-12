@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $isEdit = !empty($menu);
    $menuId = $menu['id'] ?? null;
    $menuKey = $menu['uuid'] ?? $menuId;
    $menuName = old('name', $menu['name'] ?? '');
    $menuLocation = old('location', $menu['location'] ?? '');
    $isActive = (bool) old('is_active', $menu['is_active'] ?? true);
    $initialRawItems = $menu['items'] ?? [];
    $pages = $availableItems['pages'] ?? [];
    $categories = $availableItems['categories'] ?? [];
    $indexUrl = route('menus.index');
@endphp

<x-layouts.app
    :title="$isEdit ? trim(($menuName ?: '') . ' - ' . (__('menus.title'))) : (__('menus.create_menu'))"
    :breadcrumbs="[
        ['title' => __('common.sidebar.appearance'), 'href' => route('themes.index')],
        ['title' => __('menus.title'), 'href' => $indexUrl],
        ['title' => $isEdit ? $menuName : __('menus.create_menu'), 'href' => '#'],
    ]"
>
    <div
        x-data="{
            name: @js($menuName),
            location: @js($menuLocation),
            isActive: @js($isActive ? '1' : '0'),
            items: [],
            openItems: {},
            selectedPages: [],
            selectedCategories: [],
            customLink: {
                title: '',
                url: '/',
                target: '_self'
            },
            isSubmitting: false,
            sortableInstance: null,

            organizeItems(rawItems) {
                if (!rawItems || !rawItems.length) return [];

                // Map items by their id, raw_id and uuid so we can look up parents by any format
                const idToKey = new Map();
                rawItems.forEach((item, idx) => {
                    const key = String(item.id ?? item.uuid ?? idx);
                    if (item.id !== undefined && item.id !== null) idToKey.set(String(item.id), key);
                    if (item.uuid) idToKey.set(String(item.uuid), key);
                    if (item.raw_id !== undefined && item.raw_id !== null) idToKey.set(String(item.raw_id), key);
                });

                const itemMap = new Map();
                rawItems.forEach(item => {
                    let parentKey = 'root';
                    if (item.parent_id !== undefined && item.parent_id !== null && item.parent_id !== '') {
                        parentKey = idToKey.get(String(item.parent_id)) || String(item.parent_id);
                    }
                    if (!itemMap.has(parentKey)) itemMap.set(parentKey, []);
                    itemMap.get(parentKey).push(item);
                });

                const result = [];
                const visited = new Set();

                const traverse = (parentKey, depth) => {
                    const children = itemMap.get(parentKey) || [];
                    children.sort((a, b) => (a.order || 0) - (b.order || 0));
                    children.forEach(item => {
                        const itemKey = String(item.id ?? item.uuid ?? 'item-' + Math.random().toString(36).substr(2, 6));
                        if (visited.has(itemKey)) return;
                        visited.add(itemKey);

                        result.push({
                            ...item,
                            id: itemKey,
                            depth: depth,
                            children: []
                        });
                        traverse(itemKey, depth + 1);
                    });
                };

                traverse('root', 0);

                // Fallback: If any item had an unmapped parent_id, keep it at root so it is never lost
                rawItems.forEach(item => {
                    const itemKey = String(item.id ?? item.uuid ?? '');
                    if (itemKey && !visited.has(itemKey)) {
                        visited.add(itemKey);
                        result.push({
                            ...item,
                            id: itemKey,
                            depth: 0,
                            children: []
                        });
                    }
                });

                return result;
            },

            buildTree(flatItems) {
                const rootItems = [];
                const stack = [];
                flatItems.forEach(item => {
                    const newItem = { ...item, children: [] };
                    if (item.depth === 0) {
                        rootItems.push(newItem);
                        stack.length = 0;
                        stack.push(newItem);
                    } else {
                        while (stack.length > 0 && stack[stack.length - 1].depth >= item.depth) {
                            stack.pop();
                        }
                        if (stack.length > 0) {
                            const parent = stack[stack.length - 1];
                            parent.children = parent.children || [];
                            parent.children.push(newItem);
                            stack.push(newItem);
                        } else {
                            newItem.depth = 0;
                            rootItems.push(newItem);
                            stack.length = 0;
                            stack.push(newItem);
                        }
                    }
                });
                return rootItems;
            },

            init() {
                this.items = this.organizeItems(@js($initialRawItems));
                this.$nextTick(() => {
                    this.initSortable();
                });
            },

            initSortable() {
                if (!window.Sortable || !this.$refs.menuItemsList) return;

                if (this.sortableInstance) {
                    try {
                        this.sortableInstance.destroy();
                    } catch (e) {}
                    this.sortableInstance = null;
                }

                let startX = 0;
                let lastX = 0;
                let initialDepth = 0;
                let currentDepth = 0;
                let moveListener = null;

                this.sortableInstance = new window.Sortable(this.$refs.menuItemsList, {
                    handle: '.drag-handle',
                    animation: 150,
                    ghostClass: 'menu-drag-ghost',
                    chosenClass: 'menu-drag-chosen',
                    dragClass: 'menu-drag-active',

                    onStart: (evt) => {
                        const draggedItem = this.items[evt.oldIndex];
                        initialDepth = draggedItem ? (draggedItem.depth || 0) : 0;
                        currentDepth = initialDepth;

                        const clientX = evt.originalEvent?.clientX 
                            ?? evt.originalEvent?.touches?.[0]?.clientX 
                            ?? 0;
                        startX = clientX;
                        lastX = clientX;

                        moveListener = (e) => {
                            const moveX = e.clientX ?? e.touches?.[0]?.clientX ?? lastX;
                            if (moveX) {
                                lastX = moveX;
                                const deltaX = moveX - startX;
                                const step = 28; // 28px per depth level
                                const deltaDepth = Math.round(deltaX / step);
                                currentDepth = Math.max(0, Math.min(4, initialDepth + deltaDepth));

                                // Real-time visual feedback for the ghost placeholder
                                const ghost = document.querySelector('.menu-drag-ghost');
                                if (ghost) {
                                    ghost.style.marginLeft = `${currentDepth * 28}px`;
                                }
                            }
                        };

                        document.addEventListener('dragover', moveListener);
                        document.addEventListener('touchmove', moveListener, { passive: true });
                    },

                    onEnd: (evt) => {
                        if (moveListener) {
                            document.removeEventListener('dragover', moveListener);
                            document.removeEventListener('touchmove', moveListener);
                            moveListener = null;
                        }

                        const oldIdx = evt.oldIndex;
                        const newIdx = evt.newIndex;

                        if (oldIdx === undefined || oldIdx === null) return;

                        // 1. Identify all descendants of the dragged item
                        const currentItem = this.items[oldIdx];
                        if (!currentItem) return;
                        const origDepth = currentItem.depth || 0;

                        let descendantCount = 0;
                        for (let i = oldIdx + 1; i < this.items.length; i++) {
                            if ((this.items[i].depth || 0) > origDepth) {
                                descendantCount++;
                            } else {
                                break;
                            }
                        }

                        // 2. Extract entire subtree (item + all its descendants)
                        const subtree = this.items.splice(oldIdx, 1 + descendantCount);

                        // 3. Determine target insertion index in the remaining items array
                        let insertIndex = newIdx > oldIdx ? (newIdx - descendantCount) : newIdx;
                        insertIndex = Math.max(0, Math.min(this.items.length, insertIndex));

                        // 4. Calculate target depth from horizontal displacement
                        const finalX = (evt.originalEvent?.clientX > 0 ? evt.originalEvent.clientX : lastX) || startX;
                        const deltaX = finalX - startX;
                        const step = 28;
                        const deltaDepth = Math.round(deltaX / step);
                        let targetDepth = Math.max(0, Math.min(4, origDepth + deltaDepth));

                        // Prevent deepest descendant from exceeding max menu depth (5)
                        let maxDescendantRelative = 0;
                        for (let i = 1; i < subtree.length; i++) {
                            const rel = (subtree[i].depth || 0) - origDepth;
                            if (rel > maxDescendantRelative) maxDescendantRelative = rel;
                        }
                        if (targetDepth + maxDescendantRelative > 5) {
                            targetDepth = Math.max(0, 5 - maxDescendantRelative);
                        }

                        // 5. Hierarchy constraint: root item must have depth 0; children cannot skip levels
                        if (insertIndex === 0) {
                            targetDepth = 0;
                        } else {
                            const prevItem = this.items[insertIndex - 1];
                            const maxAllowed = prevItem ? (prevItem.depth || 0) + 1 : 0;
                            targetDepth = Math.min(targetDepth, maxAllowed);
                        }

                        // 6. Update depth for dragged item and shift all descendants proportionally
                        const depthDelta = targetDepth - origDepth;
                        subtree[0].depth = targetDepth;

                        for (let i = 1; i < subtree.length; i++) {
                            subtree[i].depth = Math.max(0, Math.min(5, (subtree[i].depth || 0) + depthDelta));
                        }

                        // 7. Insert entire subtree at target position
                        this.items.splice(insertIndex, 0, ...subtree);

                        // 8. Ensure dropped DOM element immediately reflects target margin
                        if (evt.item) {
                            evt.item.style.marginLeft = `${targetDepth * 28}px`;
                        }

                        // 9. Force Alpine reactivity and refresh Sortable
                        this.items = [...this.items];
                        this.$nextTick(() => {
                            this.initSortable();
                        });
                    }
                });
            },

            addCustomLink() {
                if (!this.customLink.title) return;
                this.items.push({
                    id: 'temp-' + Date.now() + '-' + Math.random().toString(36).substr(2, 6),
                    title: this.customLink.title,
                    url: this.customLink.url || '/',
                    target: this.customLink.target || '_self',
                    reference_type: 'Custom Link',
                    reference_id: null,
                    depth: 0,
                    children: []
                });
                this.customLink.title = '';
                this.customLink.url = '/';
                this.customLink.target = '_self';
                this.$nextTick(() => this.initSortable());
            },

            addSelectedPages() {
                this.selectedPages.forEach(pageJson => {
                    const page = typeof pageJson === 'string' ? JSON.parse(pageJson) : pageJson;
                    this.items.push({
                        id: 'temp-' + Date.now() + '-' + page.id,
                        title: page.title || page.name,
                        url: page.url || null,
                        target: '_self',
                        reference_type: 'Page',
                        reference_id: page.id,
                        depth: 0,
                        children: []
                    });
                });
                this.selectedPages = [];
                this.$nextTick(() => this.initSortable());
            },

            addSelectedCategories() {
                this.selectedCategories.forEach(catJson => {
                    const category = typeof catJson === 'string' ? JSON.parse(catJson) : catJson;
                    this.items.push({
                        id: 'temp-' + Date.now() + '-' + category.id,
                        title: category.title || category.name,
                        url: category.url || null,
                        target: '_self',
                        reference_type: 'Category',
                        reference_id: category.id,
                        depth: 0,
                        children: []
                    });
                });
                this.selectedCategories = [];
                this.$nextTick(() => this.initSortable());
            },

            removeItem(index) {
                this.items.splice(index, 1);
            },

            toggleItemDetails(id) {
                this.openItems[id] = !this.openItems[id];
            }
        }"
        class="container py-6 px-4 mx-auto"
    >
        <div class="flex flex-col gap-6">
            <x-heading
                variant="small"
                :title="$isEdit ? $menuName : __('menus.create_menu')"
                :description="$isEdit ? __('menus.edit_menu_desc') : __('menus.create_menu_desc')"
                no-margin />

            <form
                method="POST"
                action="{{ $isEdit ? route('menus.update', $menuKey) : route('menus.store') }}"
                @submit="isSubmitting = true"
                noValidate
                class="space-y-6"
            >
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <input type="hidden" name="items" :value="JSON.stringify(buildTree(items))">

                {{-- Top: Menu Name Card --}}
                <x-ui.card>
                    <x-ui.card-header>
                        <x-ui.card-title>{{ __('menus.menu_name') }}</x-ui.card-title>
                    </x-ui.card-header>
                    <x-ui.card-content>
                        <div class="space-y-2">
                            <x-ui.input
                                id="name"
                                name="name"
                                x-model="name"
                                required
                                placeholder="{{ __('menus.menu_name_placeholder') }}" />
                            @error('name')
                                <p class="text-sm font-medium text-destructive">{{ $message }}</p>
                            @enderror
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {{-- Left Column: Sources --}}
                    <div class="lg:col-span-3 space-y-4">
                        <x-ui.card class="h-full">
                            <x-ui.card-header>
                                <x-ui.card-title>{{ __('menus.menu_items') }}</x-ui.card-title>
                                <x-ui.card-description>{{ __('menus.menu_items_desc') }}</x-ui.card-description>
                            </x-ui.card-header>
                            <x-ui.card-content x-data="{ activeSource: 'pages' }" class="pt-0">
                                {{-- Accordion sem caixas duras isoladas, estilo limpo divide-y --}}
                                <div class="divide-y divide-border/60">
                                    {{-- Pages Accordion --}}
                                    @if(!empty($pages))
                                        <div class="py-2.5 first:pt-0">
                                            <button
                                                type="button"
                                                @click="activeSource = activeSource === 'pages' ? null : 'pages'"
                                                class="w-full flex items-center justify-between py-2 text-sm font-semibold text-foreground hover:text-primary transition-colors cursor-pointer select-none"
                                            >
                                                <span>{{ __('menus.pages') }}</span>
                                                <x-hugeicons-chevron-down class="h-4 w-4 text-muted-foreground transition-transform duration-200" ::class="activeSource === 'pages' ? 'rotate-180 text-foreground' : ''" />
                                            </button>
                                            <div x-show="activeSource === 'pages'" x-collapse class="pt-2 pb-1 space-y-3">
                                                <div class="flex flex-col gap-2.5 max-h-56 overflow-y-auto p-1 pr-2">
                                                    @foreach($pages as $page)
                                                        <x-ui.checkbox
                                                            :id="'page_' . $page['id']"
                                                            :value="json_encode($page)"
                                                            x-model="selectedPages"
                                                            :label="$page['title'] ?? $page['name']"
                                                        />
                                                    @endforeach
                                                </div>
                                                <div class="pt-2 flex justify-end">
                                                    <x-ui.button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        @click="addSelectedPages()"
                                                        ::disabled="selectedPages.length === 0"
                                                    >
                                                        <x-hugeicons-plus-sign class="mr-2 h-4 w-4" />
                                                        <span>{{ __('menus.add_to_menu') }}</span>
                                                    </x-ui.button>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Categories Accordion --}}
                                    @if(!empty($categories))
                                        <div class="py-2.5">
                                            <button
                                                type="button"
                                                @click="activeSource = activeSource === 'categories' ? null : 'categories'"
                                                class="w-full flex items-center justify-between py-2 text-sm font-semibold text-foreground hover:text-primary transition-colors cursor-pointer select-none"
                                            >
                                                <span>{{ __('menus.categories') }}</span>
                                                <x-hugeicons-chevron-down class="h-4 w-4 text-muted-foreground transition-transform duration-200" ::class="activeSource === 'categories' ? 'rotate-180 text-foreground' : ''" />
                                            </button>
                                            <div x-show="activeSource === 'categories'" x-collapse class="pt-2 pb-1 space-y-3">
                                                <div class="flex flex-col gap-2.5 max-h-56 overflow-y-auto p-1 pr-2">
                                                    @foreach($categories as $category)
                                                        <x-ui.checkbox
                                                            :id="'cat_' . $category['id']"
                                                            :value="json_encode($category)"
                                                            x-model="selectedCategories"
                                                            :label="$category['title'] ?? $category['name']"
                                                        />
                                                    @endforeach
                                                </div>
                                                <div class="pt-2 flex justify-end">
                                                    <x-ui.button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        @click="addSelectedCategories()"
                                                        ::disabled="selectedCategories.length === 0"
                                                    >
                                                        <x-hugeicons-plus-sign class="mr-2 h-4 w-4" />
                                                        <span>{{ __('menus.add_to_menu') }}</span>
                                                    </x-ui.button>
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Custom Link Accordion --}}
                                    <div class="py-2.5 last:pb-0">
                                        <button
                                            type="button"
                                            @click="activeSource = activeSource === 'custom-link' ? null : 'custom-link'"
                                            class="w-full flex items-center justify-between py-2 text-sm font-semibold text-foreground hover:text-primary transition-colors cursor-pointer select-none"
                                        >
                                            <span>{{ __('menus.custom_link') }}</span>
                                            <x-hugeicons-chevron-down class="h-4 w-4 text-muted-foreground transition-transform duration-200" ::class="activeSource === 'custom-link' ? 'rotate-180 text-foreground' : ''" />
                                        </button>
                                        <div
                                            x-show="activeSource === 'custom-link'"
                                            x-transition:enter="transition ease-out duration-150"
                                            x-transition:enter-start="opacity-0 -translate-y-1"
                                            x-transition:enter-end="opacity-100 translate-y-0"
                                            class="pt-2 pb-2 space-y-3"
                                        >
                                            <div class="space-y-1.5">
                                                <label class="text-xs font-medium text-foreground">{{ __('menus.fields.title') }}</label>
                                                <x-ui.input
                                                    x-model="customLink.title"
                                                    placeholder="{{ __('menus.fields.title') }}" />
                                            </div>
                                            <div class="space-y-1.5">
                                                <label class="text-xs font-medium text-foreground">{{ __('menus.fields.url') }}</label>
                                                <x-ui.input
                                                    x-model="customLink.url"
                                                    placeholder="https://example.com" />
                                            </div>
                                            <div class="space-y-1.5 w-full">
                                                <label class="text-xs font-medium text-foreground">{{ __('menus.fields.target') }}</label>
                                                <x-ui.select
                                                    x-model="customLink.target"
                                                    class="w-full text-xs"
                                                    :searchable="false"
                                                    :options="[
                                                        ['value' => '_self', 'label' => __('menus.fields.open_directly')],
                                                        ['value' => '_blank', 'label' => __('menus.fields.open_new_tab')],
                                                    ]"
                                                />
                                            </div>
                                            <div class="pt-2 flex justify-end">
                                                <x-ui.button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    @click="addCustomLink()"
                                                    ::disabled="!customLink.title"
                                                >
                                                    <x-hugeicons-plus-sign class="mr-2 h-4 w-4" />
                                                    <span>{{ __('menus.add_to_menu') }}</span>
                                                </x-ui.button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </x-ui.card-content>
                        </x-ui.card>
                    </div>

                    {{-- Middle Column: Structure (Arraste 2D Vertical & Horizontal com Identação) --}}
                    <div class="lg:col-span-6 space-y-4">
                        <x-ui.card class="h-full">
                            <x-ui.card-header>
                                <x-ui.card-title>{{ __('menus.menu_structure') }}</x-ui.card-title>
                                <x-ui.alert variant="info" class="mt-4">
                                    <x-hugeicons-arrow-up-down class="h-4 w-4" />
                                    <x-ui.alert-description>
                                        {{ __('menus.menu_structure_desc') }} Arraste para cima/baixo para reordenar, ou para a direita/esquerda para aninhar ou recuar submenus.
                                    </x-ui.alert-description>
                                </x-ui.alert>
                            </x-ui.card-header>
                            <x-ui.card-content>
                                <template x-if="items.length === 0">
                                    <div class="min-h-[50dvh] rounded-xl border border-dashed border-border/80 p-4 text-center text-sm text-muted-foreground flex items-center justify-center">
                                        {{ __('menus.no_items_added') }}
                                    </div>
                                </template>

                                <div x-ref="menuItemsList" class="space-y-2">
                                    <template x-for="(item, index) in items" :key="item.id || index">
                                        <div
                                            class="rounded-xl border border-border/80 bg-card/60 transition-all shadow-2xs select-none"
                                            :style="'margin-left: ' + ((item.depth || 0) * 28) + 'px'"
                                        >
                                            <div class="flex items-center justify-between p-3 gap-2">
                                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                    {{-- Drag handle: permite movimentação 2D (vertical e horizontal) --}}
                                                    <x-ui.button variant="ghost" size="icon-sm" class="hover:text-primary text-muted-foreground shrink-0"
                                                        type="button"
                                                       
                                                        data-tooltip="{{ __('views.menus_form.drag_hint') }}" aria-label="{{ __('views.menus_form.drag_hint') }}">
                                                        <x-hugeicons-drag-drop-vertical class="h-5 w-5" />
                                                    </x-ui.button>

                                                    <template x-if="(item.depth || 0) > 0">
                                                        <x-ui.badge variant="primary" class="gap-1 shrink-0 select-none">
                                                            <span>↳</span>
                                                            <span x-text="'Submenu' + ((item.depth || 0) > 1 ? ' (' + item.depth + ')' : '')"></span>
                                                        </x-ui.badge>
                                                    </template>

                                                    <div class="min-w-0 flex-1 flex items-center gap-2">
                                                        <span class="font-medium text-foreground block truncate" x-text="item.title"></span>
                                                        <x-ui.badge variant="outline" class="shrink-0" x-text="item.reference_type || 'Link'"></x-ui.badge>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-1 shrink-0">
                                                    {{-- Details Toggle --}}
                                                    <x-ui.button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        class="w-auto"
                                                        @click="toggleItemDetails(item.id || index)"
                                                    >
                                                        <span x-text="openItems[item.id || index] ? '{{ __('common.close') }}' : (item.reference_type || 'Link')"></span>
                                                        <x-hugeicons-chevron-down class="h-4 w-4 transition-transform duration-200" ::class="openItems[item.id || index] ? 'rotate-180' : ''" />
                                                    </x-ui.button>

                                                    {{-- Remove --}}
                                                    <x-ui.button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        class="w-8 text-destructive hover:text-destructive hover:bg-destructive/10"
                                                        @click="removeItem(index)"
                                                    >
                                                        <x-hugeicons-cancel-01 class="h-4 w-4" />
                                                    </x-ui.button>
                                                </div>
                                            </div>

                                            {{-- Expanded Details Drawer --}}
                                            <div x-show="openItems[item.id || index]" x-cloak class="p-3 border-t border-border/60 bg-muted/20 rounded-b-xl space-y-3">
                                                <div class="space-y-1">
                                                    <label class="text-xs font-medium text-foreground">{{ __('client.navigation_label') }}</label>
                                                    <x-ui.input
                                                        x-model="item.title"
                                                        class="h-9 text-xs" />
                                                </div>

                                                <template x-if="item.reference_type === 'Custom Link'">
                                                    <div class="space-y-1">
                                                        <label class="text-xs font-medium text-foreground">{{ __('menus.fields.url') }}</label>
                                                        <x-ui.input
                                                            x-model="item.url"
                                                            placeholder="https://example.com"
                                                            class="h-9 text-xs" />
                                                    </div>
                                                </template>

                                                <template x-if="!['Page', 'Category', 'Custom Link'].includes(item.reference_type)">
                                                    <div class="space-y-1">
                                                        <label class="text-xs font-medium text-foreground">{{ __('client.source') }}</label>
                                                        <div class="flex items-center gap-2 p-2 px-3 border border-border/80 rounded-md bg-background/50 text-xs">
                                                            <x-ui.badge variant="secondary" class="capitalize" x-text="item.reference_type"></x-ui.badge>
                                                            <span class="text-muted-foreground truncate flex-1" x-text="item.url || '#'"></span>
                                                        </div>
                                                    </div>
                                                </template>

                                                <template x-if="item.reference_type === 'Custom Link'">
                                                    <div class="space-y-1 w-full">
                                                        <label class="text-xs font-medium text-foreground">{{ __('menus.fields.target') }}</label>
                                                        <x-ui.select
                                                            x-model="item.target"
                                                            class="w-full text-xs h-9"
                                                            :searchable="false"
                                                            :options="[
                                                                ['value' => '_self', 'label' => __('menus.fields.open_directly')],
                                                                ['value' => '_blank', 'label' => __('menus.fields.open_new_tab')],
                                                            ]"
                                                        />
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </x-ui.card-content>
                        </x-ui.card>
                    </div>

                    {{-- Right Column: Settings (Sidebar) --}}
                    <div class="lg:col-span-3 space-y-6">
                        {{-- Publishing (SEM ÍCONE NO HEADER DA SIDEBAR) --}}
                        <x-ui.card class="gap-2">
                            <x-ui.card-header>
                                <x-ui.card-title>{{ __('menus.publishing') }}</x-ui.card-title>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-3.5">
                                <div class="flex items-center justify-start gap-2">
                                    <x-save-button :label="__('menus.save_menu')" :saving-label="__('menus.saving')" />
                                    <x-ui.button variant="outline" as-child>
                                        <a href="{{ $indexUrl }}">{{ __('menus.cancel') }}</a>
                                    </x-ui.button>
                                </div>
                            </x-ui.card-content>
                        </x-ui.card>

                        {{-- Status (SEM ÍCONE NO HEADER DA SIDEBAR) --}}
                        <x-ui.card class="gap-2">
                            <x-ui.card-header>
                                <x-ui.card-title>{{ __('menus.status') }}</x-ui.card-title>
                            </x-ui.card-header>
                            <x-ui.card-content class="p-3.5">
                                <x-ui.select
                                    id="is_active"
                                    name="is_active"
                                    x-model="isActive"
                                    class="w-full"
                                    :searchable="false"
                                    :options="[
                                        ['value' => '1', 'label' => __('menus.published')],
                                        ['value' => '0', 'label' => __('menus.draft')],
                                    ]"
                                />
                            </x-ui.card-content>
                        </x-ui.card>

                        {{-- Menu Settings (SEM ÍCONE NO HEADER DA SIDEBAR) --}}
                        <x-ui.card>
                            <x-ui.card-header>
                                <x-ui.card-title>{{ __('menus.menu_settings') }}</x-ui.card-title>
                            </x-ui.card-header>
                            <x-ui.card-content class="space-y-2 p-3.5">
                                {{-- Locations rendered by the active theme ({Studly}Theme::menuLocations() plus the core ones). --}}
                                <x-ui.label for="location">{{ __('menus.location') }}</x-ui.label>
                                <x-ui.combobox
                                    id="location"
                                    name="location"
                                    :options="[
                                        ['value' => '', 'label' => __('menus.no_location')],
                                        ...collect(\Frnkln\Facades\Theme::menuLocations())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all(),
                                    ]"
                                    :value="$menuLocation"
                                    :searchable="false"
                                    class="w-full"
                                />
                                <p class="text-xs text-muted-foreground">{{ __('menus.location_help') }}</p>
                            </x-ui.card-content>
                        </x-ui.card>
                    </div>
                </div>
            </form>
        </div>
    </div>

</x-layouts.app>
