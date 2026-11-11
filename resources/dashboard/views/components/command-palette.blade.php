@props([
    'adminDir' => null,
    'pluginMenus' => [],
])

@php
    $adminDir = $adminDir ?? \Frnkln\Support\Helpers::adminPrefix();
@endphp

<div
    x-data="{
        searchOpen: false,
        query: '',
        selectedCategory: 'all',
        results: [],
        loading: false,
        selectedIndex: 0,
        adminDir: @js($adminDir),
        staticItems: [],
        itemsLoaded: false,

        async loadItems() {
            if (this.itemsLoaded) return;
            this.itemsLoaded = true;
            try {
                this.staticItems = await window.http.get(@js(route('dashboard.navigation', [], false)));
            } catch (e) {
                this.itemsLoaded = false;
            }
        },

        get categories() {
            if (this.results.length === 0) return [];
            const counts = { all: this.results.length };
            this.results.forEach(r => {
                const cat = r.category || 'core';
                counts[cat] = (counts[cat] || 0) + 1;
            });
            const list = [{ id: 'all', label: 'Todos', count: counts.all, icon: 'search-01' }];
            Object.keys(counts).forEach(k => {
                if (k !== 'all') {
                    let label = k.charAt(0).toUpperCase() + k.slice(1);
                    if (k === 'core') label = @js(__('client.palette_system'));
                    if (k === 'pages') label = @js(__('client.palette_pages'));
                    if (k === 'plugins') label = 'Plugins';
                    list.push({ id: k, label, count: counts[k], icon: 'folder-01' });
                }
            });
            return list;
        },

        get filteredResults() {
            if (this.selectedCategory === 'all') {
                return this.results;
            }
            return this.results.filter(r => (r.category || 'core') === this.selectedCategory);
        },

        async doSearch() {
            const q = this.query.trim();
            if (q.length < 2) {
                this.results = [];
                this.loading = false;
                this.selectedIndex = 0;
                return;
            }

            this.loading = true;
            try {
                const res = await window.http.raw('/' + this.adminDir + '/search?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    this.results = await res.json();
                    this.selectedIndex = 0;
                }
            } catch (e) {
                this.results = [];
            }
            this.loading = false;
        },

        navigate(direction) {
            const total = this.query.trim().length >= 2 ? this.filteredResults.length : this.staticItems.length;
            if (total === 0) return;
            if (direction === 'down') {
                this.selectedIndex = (this.selectedIndex + 1) % total;
            } else if (direction === 'up') {
                this.selectedIndex = (this.selectedIndex - 1 + total) % total;
            }
        },

        selectCurrent() {
            if (this.query.trim().length >= 2) {
                const item = this.filteredResults[this.selectedIndex];
                if (item && item.url) {
                    window.location.href = item.url;
                }
            } else {
                const item = this.staticItems[this.selectedIndex];
                if (item && item.href && item.href !== '#') {
                    window.location.href = item.href;
                }
            }
        }
    }"
    x-init="$watch('searchOpen', (open) => { if (open) loadItems(); })"
    @open-search.window="searchOpen = true; query = ''; results = []; selectedIndex = 0; $nextTick(() => $refs.cmdSearchInput?.focus())"
    @keydown.window.cmd.k.prevent="searchOpen = true; query = ''; results = []; selectedIndex = 0; $nextTick(() => $refs.cmdSearchInput?.focus())"
    @keydown.window.ctrl.k.prevent="searchOpen = true; query = ''; results = []; selectedIndex = 0; $nextTick(() => $refs.cmdSearchInput?.focus())"
>
    <template x-teleport="body">
        <div
            x-show="searchOpen"
            x-cloak
            x-trap.noscroll="searchOpen"
            @keydown.escape.window="searchOpen = false"
            @keydown.down.prevent="navigate('down')"
            @keydown.up.prevent="navigate('up')"
            @keydown.enter.prevent="selectCurrent()"
            class="fixed inset-0 z-50 flex items-start justify-center pt-16 sm:pt-24 p-4"
        >
        {{-- Backdrop --}}
        <div
            x-show="searchOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="searchOpen = false"
            class="fixed inset-0 bg-black/10 backdrop-blur-sm transition-opacity"
        ></div>

        {{-- Command Box (Double Frame Parity) --}}
        <div
            x-show="searchOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            @click.stop
            class="relative z-50 flex flex-col w-full max-w-xl rounded-2xl shadow-2xl bg-muted/40 dark:bg-muted/20 p-1.5 sm:p-2 text-card-foreground overflow-hidden"
        >
            <div class="relative rounded-xl border border-border/80 bg-card shadow-2xs overflow-hidden flex flex-col">
        {{-- Input Bar --}}
        <div class="flex items-center border-b border-border px-4 py-3 gap-3">
            <template x-if="!loading">
                <x-hugeicons-search-01 class="size-5 text-muted-foreground shrink-0" />
            </template>
            <template x-if="loading">
                <x-hugeicons-refresh-03 class="size-5 text-primary animate-spin shrink-0" />
            </template>
            <input
                x-ref="cmdSearchInput"
                x-model="query"
                @input.debounce.250ms="doSearch()"
                type="text"
                placeholder="{{ __('views.command_palette.search_the_system_pages_users_menus') }}"
                class="w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground focus:ring-0 text-foreground"
                x-init="$watch('searchOpen', val => { if (val) { query = ''; results = []; selectedCategory = 'all'; selectedIndex = 0; $nextTick(() => $el.focus()); } })"
            />
            <button
                type="button"
                @click="searchOpen = false"
                class="rounded-md p-1 text-muted-foreground hover:text-foreground cursor-pointer"
            >
                <x-hugeicons-cancel-01 class="size-4" />
            </button>
        </div>

        {{-- Category Filter Chips (when results exist) --}}
        <template x-if="categories.length > 2">
            <div class="border-b border-border/60 bg-muted/25 flex items-center gap-1.5 overflow-x-auto px-3.5 py-2 select-none no-scrollbar">
                <span class="text-muted-foreground/70 text-[11px] font-semibold uppercase tracking-wider mr-1 shrink-0">{{ __('views.command_palette.filter') }}</span>
                <template x-for="cat in categories" :key="cat.id">
                    <button
                        type="button"
                        @click="selectedCategory = cat.id; selectedIndex = 0;"
                        :class="selectedCategory === cat.id ? 'bg-background text-foreground border-border/80 shadow-xs ring-1 ring-border/40 font-semibold' : 'text-muted-foreground hover:text-foreground border-transparent'"
                        class="flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs cursor-pointer transition-all shrink-0"
                    >
                        <span x-text="cat.label"></span>
                        <span
                            :class="selectedCategory === cat.id ? 'bg-primary/10 text-primary font-bold' : 'bg-muted text-muted-foreground'"
                            class="rounded-full px-1.5 font-mono text-[10px]"
                            x-text="cat.count"
                        ></span>
                    </button>
                </template>
            </div>
        </template>

        {{-- Dynamic Search Results --}}
        <div class="max-h-80 overflow-y-auto p-2 space-y-1">
            <template x-if="query.trim().length >= 2 && !loading && filteredResults.length === 0">
                <div class="py-12 text-center text-sm text-muted-foreground">
                    <p>{{ __('views.command_palette.no_results_found_for') }}<span class="font-semibold text-foreground" x-text="query"></span>".</p>
                </div>
            </template>

            <template x-if="query.trim().length >= 2">
                <div>
                    <template x-for="(item, idx) in filteredResults" :key="item.url + idx">
                        <a
                            :href="item.url"
                            wire:navigate
                            @click="searchOpen = false"
                            @mouseenter="selectedIndex = idx"
                            :class="selectedIndex === idx ? 'bg-accent text-accent-foreground font-medium' : 'text-foreground hover:bg-accent/60'"
                            class="group flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm transition-colors cursor-pointer"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="shrink-0 p-1.5 rounded-md bg-muted text-muted-foreground flex items-center justify-center">
                                    <template x-if="item.svg">
                                        <span class="size-4 flex items-center justify-center" x-html="item.svg"></span>
                                    </template>
                                    <template x-if="!item.svg">
                                        <x-hugeicons-link-square-01 class="size-4" />
                                    </template>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-xs sm:text-sm" x-text="item.title"></p>
                                    <template x-if="item.subtitle">
                                        <p class="truncate text-xs text-muted-foreground" x-text="item.subtitle"></p>
                                    </template>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <template x-if="item.badge">
                                    <x-ui.badge variant="neutral" class="shrink-0" x-text="item.badge"></x-ui.badge>
                                </template>
                                <kbd class="border-border/80 bg-muted/40 text-muted-foreground shadow-2xs hidden h-5 w-5 items-center justify-center rounded border font-mono text-[10px] opacity-0 transition-all group-hover:opacity-100 sm:inline-flex">
                                    <x-hugeicons-corner-down-left class="h-3 w-3" />
                                </kbd>
                            </div>
                        </a>
                    </template>
                </div>
            </template>

            {{-- Static Fast Navigation when query is short/empty --}}
            <template x-if="query.trim().length < 2">
                <div class="space-y-1">
                    <div class="px-2 py-1 text-xs font-semibold text-muted-foreground uppercase tracking-wider">
                        {{ __('views.command_palette.quick_access') }}
                    </div>
                    <template x-for="(item, idx) in staticItems" :key="item.href + idx">
                        <a
                            :href="item.href"
                            wire:navigate
                            @click="searchOpen = false"
                            @mouseenter="selectedIndex = idx"
                            :class="selectedIndex === idx ? 'bg-accent text-accent-foreground font-medium' : 'text-foreground hover:bg-accent/60'"
                            class="group flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm transition-colors cursor-pointer"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="shrink-0 p-1.5 rounded-md bg-muted text-muted-foreground flex items-center justify-center">
                                    <template x-if="item.svg">
                                        <span class="size-4 flex items-center justify-center" x-html="item.svg"></span>
                                    </template>
                                    <template x-if="!item.svg">
                                        <x-hugeicons-folder-01 class="size-4" />
                                    </template>
                                </div>
                                <span class="truncate font-medium text-foreground text-sm" x-text="item.title"></span>
                            </div>
                            <kbd class="border-border/80 bg-muted/40 text-muted-foreground shadow-2xs hidden h-5 w-5 items-center justify-center rounded border font-mono text-[10px] opacity-0 transition-all group-hover:opacity-100 sm:inline-flex">
                                <x-hugeicons-corner-down-left class="h-3 w-3" />
                            </kbd>
                        </a>
                    </template>
                </div>
            </template>
        </div>

        {{-- Bottom Keyboard Guide --}}
        <div class="border-t border-border/70 bg-muted/25 text-muted-foreground flex items-center justify-between px-4 py-2.5 text-xs">
            <div class="flex items-center gap-3">
                <span class="flex items-center gap-1">
                    <kbd class="bg-background shadow-xs rounded border px-1.5 py-0.5 font-mono text-[11px]">↑</kbd>
                    <kbd class="bg-background shadow-xs rounded border px-1.5 py-0.5 font-mono text-[11px]">↓</kbd>
                    <span>{{ __('views.command_palette.browse') }}</span>
                </span>
                <span class="flex items-center gap-1">
                    <kbd class="bg-background shadow-xs rounded border px-1.5 py-0.5 font-mono text-[11px]">↵</kbd>
                    <span>{{ __('views.shared.open') }}</span>
                </span>
                <span class="flex items-center gap-1">
                    <kbd class="bg-background shadow-xs rounded border px-1.5 py-0.5 font-mono text-[11px]">ESC</kbd>
                    <span>{{ __('views.shared.close') }}</span>
                </span>
            </div>
        </div>
            </div>
        </div>
        </div>
    </template>
</div>
