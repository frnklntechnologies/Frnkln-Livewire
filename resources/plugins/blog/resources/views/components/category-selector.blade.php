@props([
    'categories' => [],
    'selected' => [],
])

@php
    $categoriesList = collect($categories)->map(function ($c) {
        return [
            'id' => is_array($c) ? $c['id'] : $c->id,
            'name' => is_array($c) ? $c['name'] : $c->name,
            'parent_id' => is_array($c) ? ($c['parent_id'] ?? null) : ($c->parent_id ?? null),
            'slug' => is_array($c) ? ($c['slug'] ?? '') : ($c->slug ?? ''),
        ];
    })->values();

    $selectedIds = array_map('intval', (array) (old('categories', $selected) ?: []));
    $elementId = 'category-selector-data-' . uniqid();
    $categoriesJson = json_encode([
        'categories' => $categoriesList,
        'selected' => $selectedIds,
        'storeUrl' => route('blog.categories.store'),
    ]);
@endphp

<script type="application/json" id="{{ $elementId }}">{!! $categoriesJson !!}</script>

<div
    class="w-full"
    x-data="blogCategorySelector('{{ $elementId }}')"
>
    {{-- Popover Trigger & Dropdown --}}
    <div class="relative" @click.outside="popoverOpen = false">
        <button
            type="button"
            @click="popoverOpen = !popoverOpen"
            class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-transparent dark:bg-input/30 px-3 py-1 text-sm shadow-xs placeholder:text-muted-foreground focus:outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] text-left transition-[color,box-shadow] cursor-pointer"
            :aria-expanded="popoverOpen"
            role="combobox"
        >
            <span x-text="getTriggerText()" class="truncate text-foreground"></span>
            <x-hugeicons-unfold-more class="ml-2 h-4 w-4 shrink-0 opacity-50" />
        </button>

        {{-- Dropdown: Command --}}
        <div
            x-show="popoverOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-50 left-0 right-0 mt-1 w-full rounded-md border border-border bg-popover text-popover-foreground shadow-md outline-none p-0 overflow-hidden"
        >
            {{-- Command Input --}}
            <div class="flex items-center border-b border-border px-3">
                <x-hugeicons-search-01 class="mr-2 h-4 w-4 shrink-0 opacity-50" />
                <input
                    type="text"
                    x-model="searchQuery"
                    placeholder="{{ __('blog.posts.placeholders.search_category') }}"
                    class="flex h-10 w-full border-0 bg-transparent py-3 text-sm outline-none ring-0 shadow-none placeholder:text-muted-foreground focus:outline-none focus:ring-0 focus-visible:ring-0"
                />
            </div>

            {{-- Command List --}}
            <div class="w-full max-h-full overflow-hidden">
                <div class="px-2 py-1.5 text-xs font-medium text-muted-foreground">
                    {{ __('blog.categories.title') }}
                </div>

                {{-- Categories Group --}}
                <div class="max-h-[240px] overflow-y-auto p-1 space-y-0.5">
                    <template x-for="category in filteredCategories" :key="category.id">
                        <div
                            @click="toggleCategory(category.id)"
                            class="relative flex cursor-pointer select-none items-center rounded-sm px-2 py-1.5 text-sm outline-none hover:bg-accent hover:text-accent-foreground transition-colors"
                        >
                            <div
                                class="mr-2 flex h-4 w-4 items-center justify-center rounded-sm border transition-colors"
                                :class="selectedIds.includes(Number(category.id)) ? 'bg-primary text-primary-foreground border-primary' : 'opacity-50 border-muted-foreground/60 [&_svg]:hidden'"
                            >
                                <x-hugeicons-tick-02 class="h-3.5 w-3.5" />
                            </div>
                            <span x-text="category.name"></span>
                        </div>
                    </template>

                    <div x-show="filteredCategories.length === 0" class="py-6 text-center text-sm text-muted-foreground">
                        {{ __('blog.posts.placeholders.no_category_found') }}
                    </div>
                </div>

                {{-- Separator (or / ou) --}}
                <div class="relative flex py-0 items-center">
                    <div class="grow border-t border-muted-foreground/20"></div>
                    <span class="shrink-0 mx-2 text-[10px] uppercase text-muted-foreground">ou</span>
                    <div class="grow border-t border-muted-foreground/20"></div>
                </div>

                {{-- Command Action: Create Category Button --}}
                <div class="p-2">
                    <button
                        type="button"
                        @click="popoverOpen = false; showCreateDialog = true"
                        class="w-full cursor-pointer flex items-center justify-center text-primary font-medium border border-border/60 bg-secondary hover:bg-secondary/80 rounded-md py-2 px-3 text-sm transition-colors"
                    >
                        <x-hugeicons-plus-sign class="mr-2 h-4 w-4" />
                        {{ __('blog.posts.placeholders.create_new_category') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Selected Badges --}}
    <div x-show="selectedCategories.length > 0" x-cloak class="flex flex-wrap gap-1 pt-2">
        <template x-for="cat in selectedCategories" :key="cat.id">
            <span class="inline-flex items-center gap-0.5 rounded-md border border-border/80 bg-secondary py-0.5 pr-0.5 pl-2 text-xs font-medium text-secondary-foreground">
                <span x-text="cat.name"></span>
                <input type="hidden" name="categories[]" :value="cat.id" />
                <button
                    type="button"
                    @click="toggleCategory(cat.id)"
                    class="inline-flex h-4 w-4 cursor-pointer items-center justify-center rounded-sm text-muted-foreground transition-colors hover:bg-background/60 hover:text-foreground"
                    aria-label="{{ __('common.remove') }}"
                >
                    <x-hugeicons-cancel-01 class="h-3 w-3" />
                </button>
            </span>
        </template>
    </div>

    {{-- Create Category Modal (Dialog) --}}
    <x-ui.dialog x-model="showCreateDialog" class="contents">
        <div class="space-y-4">
            <div>
                <h3 class="text-base font-semibold leading-none tracking-tight">
                    {{ __('blog.posts.placeholders.create_new_category') }}
                </h3>
                <p class="text-xs text-muted-foreground mt-1">
                    {{ __('blog.posts.placeholders.add_new_category_desc') }}
                </p>
            </div>

            <div x-show="errorMessage" class="p-3 text-xs rounded-lg border border-destructive/20 bg-destructive/10 text-destructive" x-text="errorMessage"></div>

            <div class="grid gap-4 py-2">
                {{-- Nome da Categoria --}}
                <div class="grid gap-2">
                    <label class="text-xs font-medium">{{ __('blog.posts.placeholders.category_name') }} <span class="text-destructive">*</span></label>
                    <x-ui.input
                        x-model="newCategoryName"
                        placeholder="{{ __('blog.posts.placeholders.category_name_placeholder') }}"
                        @keydown.enter.prevent="handleCreateCategory()"
                    />
                </div>

                {{-- Categoria Pai (Styled Select) --}}
                <div class="grid gap-2 w-full">
                    <label class="text-xs font-medium">{{ __('blog.posts.placeholders.parent_category') }}</label>
                    
                    <div class="relative w-full" @click.outside="parentDropdownOpen = false">
                        <button
                            type="button"
                            @click="parentDropdownOpen = !parentDropdownOpen"
                            class="flex h-9 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm shadow-2xs ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-ring text-left cursor-pointer transition-colors"
                        >
                            <span class="truncate text-foreground" x-text="getParentCategoryLabel()"></span>
                            <x-hugeicons-unfold-more class="h-4 w-4 shrink-0 opacity-50 ml-2" />
                        </button>

                        <div
                            x-show="parentDropdownOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute z-50 left-0 right-0 mt-1 w-full max-h-56 overflow-y-auto rounded-md border border-border bg-popover text-popover-foreground shadow-md p-1 outline-none"
                        >
                            <div
                                @click="newCategoryParent = ''; parentDropdownOpen = false"
                                class="relative flex cursor-pointer select-none items-center rounded-sm px-2 py-1.5 text-sm outline-none hover:bg-accent hover:text-accent-foreground transition-colors"
                                :class="!newCategoryParent ? 'bg-accent/50 font-medium' : ''"
                            >
                                <div class="mr-2 flex h-4 w-4 items-center justify-center rounded-sm">
                                    <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="!newCategoryParent" />
                                </div>
                                <span>{{ __('blog::views.category_selector.none') }}</span>
                            </div>

                            <template x-for="cat in categories" :key="cat.id">
                                <div
                                    @click="newCategoryParent = String(cat.id); parentDropdownOpen = false"
                                    class="relative flex cursor-pointer select-none items-center rounded-sm px-2 py-1.5 text-sm outline-none hover:bg-accent hover:text-accent-foreground transition-colors"
                                    :class="String(newCategoryParent) === String(cat.id) ? 'bg-accent/50 font-medium' : ''"
                                >
                                    <div class="mr-2 flex h-4 w-4 items-center justify-center rounded-sm">
                                        <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-primary" x-show="String(newCategoryParent) === String(cat.id)" />
                                    </div>
                                    <span x-text="cat.name"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <x-ui.alert variant="info" class="mt-2">
                        <x-hugeicons-information-circle class="h-4 w-4" />
                        <x-ui.alert-description>
                            {{ __('blog.posts.placeholders.parent_optional') }}
                        </x-ui.alert-description>
                    </x-ui.alert>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                <x-ui.button
                    type="button"
                    variant="outline"
                    @click="showCreateDialog = false"
                    x-bind:disabled="isCreating"
                >
                    {{ __('blog.posts.actions.cancel') }}
                </x-ui.button>
                <x-ui.button
                    type="button"
                    @click="handleCreateCategory()"
                    x-bind:disabled="isCreating || !newCategoryName.trim()"
                >
                    <span x-show="!isCreating">{{ __('blog.posts.placeholders.create_category') }}</span>
                    <span x-show="isCreating" class="flex items-center gap-1.5">
                        <x-hugeicons-loading-02 class="h-3.5 w-3.5 animate-spin mr-1.5" />
                        {{ __('blog.posts.placeholders.creating') }}
                    </span>
                </x-ui.button>
            </div>
        </div>
    </x-ui.dialog>
</div>

<script>
if (!window.blogCategorySelector) {
    window.blogCategorySelector = function(elementId) {
        let initialData = { categories: [], selected: [], storeUrl: '' };
        try {
            const el = document.getElementById(elementId);
            if (el) {
                initialData = JSON.parse(el.textContent);
            }
        } catch (e) {
            console.error('Failed to parse blog categories data', e);
        }

        return {
            categories: initialData.categories || [],
            selectedIds: (initialData.selected || []).map(Number),
            popoverOpen: false,
            searchQuery: '',
            showCreateDialog: false,
            newCategoryName: '',
            newCategoryParent: '',
            parentDropdownOpen: false,
            isCreating: false,
            errorMessage: '',
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            storeUrl: initialData.storeUrl || '{{ route('blog.categories.store') }}',

            get filteredCategories() {
                if (!this.searchQuery.trim()) {
                    return this.categories;
                }
                const q = this.searchQuery.toLowerCase();
                return this.categories.filter(c => (c.name || '').toLowerCase().includes(q));
            },

            get selectedCategories() {
                return this.categories.filter(c => this.selectedIds.includes(Number(c.id)));
            },

            toggleCategory(id) {
                id = Number(id);
                const idx = this.selectedIds.indexOf(id);
                if (idx === -1) {
                    this.selectedIds.push(id);
                } else {
                    this.selectedIds.splice(idx, 1);
                }
            },

            getTriggerText() {
                if (this.selectedIds.length === 0) {
                    return '{{ __('blog.posts.placeholders.select_categories') }}';
                }
                if (this.selectedIds.length === 1) {
                    return '1 categoria selecionada';
                }
                return this.selectedIds.length + ' categorias selecionadas';
            },

            getParentCategoryLabel() {
                if (!this.newCategoryParent || this.newCategoryParent === 'none') {
                    return 'Nenhuma';
                }
                const cat = this.categories.find(c => String(c.id) === String(this.newCategoryParent));
                return cat ? cat.name : 'Nenhuma';
            },

            async handleCreateCategory() {
                if (!this.newCategoryName.trim() || this.isCreating) return;
                this.isCreating = true;
                this.errorMessage = '';

                try {
                    const response = await window.http.raw(this.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken
                        },
                        body: JSON.stringify({
                            name: this.newCategoryName.trim(),
                            parent_id: this.newCategoryParent ? Number(this.newCategoryParent) : null
                        })
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        this.errorMessage = data.message || Object.values(data.errors || {})[0]?.[0] || '{{ __('blog.posts.placeholders.category_create_failed') }}';
                        return;
                    }

                    const newCat = data.category || data;
                    const catObj = {
                        id: Number(newCat.id),
                        name: newCat.name,
                        parent_id: newCat.parent_id || null,
                        slug: newCat.slug || ''
                    };

                    this.categories.push(catObj);

                    if (!this.selectedIds.includes(catObj.id)) {
                        this.selectedIds.push(catObj.id);
                    }

                    this.showCreateDialog = false;
                    this.newCategoryName = '';
                    this.newCategoryParent = '';
                    this.parentDropdownOpen = false;
                    this.errorMessage = '';

                    if (window.showToast) {
                        window.showToast('{{ __('blog.posts.placeholders.category_created') }}', 'success');
                    }
                } catch (err) {
                    console.error(err);
                    this.errorMessage = @js(__('client.category_comm_error'));
                } finally {
                    this.isCreating = false;
                }
            }
        };
    };
}
</script>
