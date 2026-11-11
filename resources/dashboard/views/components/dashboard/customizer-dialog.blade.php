@props([
    'cards' => [],
])

@php
    // Providers declare titles as translation keys (or plain text); translate once for display.
    $customizerCards = collect($cards)->map(fn (array $card): array => [
        ...$card,
        'title' => __($card['title'] ?? $card['id']),
        'description' => isset($card['description']) ? __($card['description']) : null,
        'visible' => ($card['visible'] ?? true) !== false,
        'size' => (string) ($card['size'] ?? '12'),
        'internal_cards' => collect($card['internal_cards'] ?? [])->map(fn (array $internal): array => [
            ...$internal,
            'title' => __($internal['title'] ?? $internal['id']),
            'visible' => ($internal['visible'] ?? true) !== false,
            'size' => (string) ($internal['size'] ?? '12'),
            // Wireframe used by the previews; providers may set 'preview' explicitly.
            'preview' => $internal['preview'] ?? (str_contains($internal['id'], 'chart') ? 'chart' : 'stat'),
        ])->values()->all(),
    ])->values()->all();

    $sizeOptions = collect(['12' => '100%', '8' => '66%', '6' => '50%', '4' => '33%'])
        ->map(fn (string $label, string $size): array => [
            'value' => $size,
            'label' => $label,
            'description' => __("dashboard.customizer.sizes.{$size}"),
        ])->values()->all();
@endphp

<div
    x-data="{
        initialCards: @js($customizerCards),
        sizeOptions: @js($sizeOptions),
        cards: [],
        expanded: {},
        isSaving: false,
        isResetting: false,
        resetConfirmOpen: false,

        init() {
            this.cards = JSON.parse(JSON.stringify(this.initialCards));
            this.$watch('customizeOpen', (open) => {
                if (open) {
                    this.cards = JSON.parse(JSON.stringify(this.initialCards));
                    this.expanded = {};
                    this.$nextTick(() => this.initSortable());
                }
            });
        },

        initSortable() {
            this.makeSortable(this.$refs.sortableList, '.drag-handle-main', '[data-card]', () => this.cards);
            this.$refs.sortableList?.querySelectorAll('[data-internal-list]').forEach((listEl) => {
                this.makeSortable(listEl, '.drag-handle-sub', '[data-internal]', () => {
                    return this.cards.find((card) => card.id === listEl.dataset.cardId)?.internal_cards || [];
                });
            });
        },

        makeSortable(listEl, handle, draggable, items) {
            if (!listEl || !window.Sortable) return;
            if (listEl._sortable) listEl._sortable.destroy();
            listEl._sortable = new window.Sortable(listEl, {
                handle,
                draggable,
                animation: 200,
                ghostClass: 'opacity-40',
                onEnd: (evt) => {
                    const from = evt.oldDraggableIndex;
                    const to = evt.newDraggableIndex;
                    if (from === to) return;
                    // Put the node back so Alpine's x-for re-renders the list from the reordered array.
                    evt.item.remove();
                    const siblings = listEl.querySelectorAll(':scope > ' + draggable);
                    listEl.insertBefore(evt.item, siblings[from] || null);
                    this.reorder(items(), from, to);
                },
            });
        },

        reorder(list, from, to) {
            if (to < 0 || to >= list.length) return;
            list.splice(to, 0, list.splice(from, 1)[0]);
        },

        move(index, direction) {
            this.reorder(this.cards, index, direction === 'up' ? index - 1 : index + 1);
        },

        isExpanded(cardId) {
            return this.expanded[cardId] === true;
        },

        toggleExpanded(cardId) {
            this.expanded[cardId] = !this.isExpanded(cardId);
        },

        expandTooltip(cardId) {
            return this.isExpanded(cardId)
                ? @js(__('dashboard.customizer.collapse_sections'))
                : @js(__('dashboard.customizer.expand_sections'));
        },

        sectionsLabel(card) {
            const visible = card.internal_cards.filter((internal) => internal.visible).length;
            return visible + '/' + card.internal_cards.length + ' ' + @js(__('dashboard.customizer.sections_short'));
        },

        moveInternal(card, index, direction) {
            this.reorder(card.internal_cards, index, direction === 'up' ? index - 1 : index + 1);
        },

        setAllVisible(visible) {
            this.cards.forEach((card) => {
                card.visible = visible;
                (card.internal_cards || []).forEach((internal) => internal.visible = visible);
            });
        },

        get visibleCount() {
            return this.cards.filter((card) => card.visible).length;
        },

        get visibleCountLabel() {
            return @js(__('dashboard.customizer.visible_count'))
                .replace(':visible', this.visibleCount)
                .replace(':total', this.cards.length);
        },

        /** Same grouping as resources/dashboard/views/pages/dashboard.blade.php (full, 8 + stacked 4s, grid). */
        get previewBlocks() {
            const visible = this.cards.filter((card) => card.visible);
            const blocks = [];
            let i = 0;
            while (i < visible.length) {
                const size = String(visible[i].size || '12');
                if (size === '12') {
                    blocks.push({ type: 'full', cards: [visible[i]] });
                    i++;
                    continue;
                }
                if (size === '8') {
                    const block = { type: 'split', left: visible[i], right: [] };
                    i++;
                    while (i < visible.length && String(visible[i].size) === '4') {
                        block.right.push(visible[i]);
                        i++;
                    }
                    blocks.push(block);
                    continue;
                }
                const block = { type: 'grid', cards: [] };
                while (i < visible.length && !['12', '8'].includes(String(visible[i].size || '12'))) {
                    block.cards.push(visible[i]);
                    i++;
                }
                blocks.push(block);
            }
            return blocks;
        },

        spanClass(size) {
            return { '12': 'col-span-12', '8': 'col-span-8', '6': 'col-span-6', '4': 'col-span-4' }[String(size)] || 'col-span-12';
        },

        async save() {
            this.isSaving = true;
            const payload = this.cards.map((card, index) => ({
                id: card.id,
                visible: card.visible,
                size: String(card.size || '12'),
                order: index,
                internal_cards: (card.internal_cards || []).map((internal, internalIndex) => ({
                    id: internal.id,
                    visible: internal.visible,
                    size: String(internal.size || '12'),
                    order: internalIndex,
                })),
            }));

            try {
                const res = await window.http.raw('{{ route('dashboard.layout.update') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ layout: payload }),
                });

                if (res.ok) {
                    window.showToast(@js(__('dashboard.customizer.saved_success')), 'success');
                    this.customizeOpen = false;
                    window.Livewire?.navigate ? window.Livewire.navigate(window.location.href) : window.location.reload();
                } else {
                    const err = await res.json().catch(() => ({}));
                    window.showToast(err.message || @js(__('dashboard.customizer.save_error')), 'destructive');
                }
            } catch (e) {
                window.showToast(@js(__('client.server_connection_error')), 'destructive');
            } finally {
                this.isSaving = false;
            }
        },

        async resetLayout() {
            this.isResetting = true;
            try {
                const res = await window.http.raw('{{ route('dashboard.layout.reset') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                });

                if (res.ok) {
                    window.showToast(@js(__('dashboard.customizer.reset_success')), 'success');
                    this.resetConfirmOpen = false;
                    this.customizeOpen = false;
                    window.Livewire?.navigate ? window.Livewire.navigate(window.location.href) : window.location.reload();
                } else {
                    window.showToast(@js(__('client.layout_reset_error')), 'destructive');
                }
            } catch (e) {
                window.showToast(@js(__('client.server_connection_error')), 'destructive');
            } finally {
                this.isResetting = false;
            }
        },
    }"
>
    <x-ui.drawer
        open="customizeOpen"
        close-action="if (!resetConfirmOpen) customizeOpen = false"
        max-width="sm:max-w-[85vw] lg:max-w-[60vw]"
        :show-close-button="false"
    >
            {{-- Header --}}
            <div class="flex items-start justify-between gap-4 p-5 border-b border-border shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="p-2.5 rounded-xl bg-primary/10 text-primary border border-primary/20 shrink-0">
                        <x-hugeicons-dashboard-square-01 class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold tracking-tight truncate">{{ __('dashboard.customizer.title') }}</h2>
                        <p class="text-xs text-muted-foreground mt-0.5">{{ __('dashboard.customizer.description') }}</p>
                    </div>
                </div>

                <x-ui.button variant="ghost" size="icon-sm" class="text-muted-foreground hover:text-foreground shrink-0"
                    type="button" @click="customizeOpen = false" aria-label="{{ __('common.close') }}">
                    <x-hugeicons-cancel-01 class="h-4 w-4" />
                </x-ui.button>
            </div>

            {{-- Body --}}
            <div class="flex-1 overflow-y-auto p-5 space-y-5">
                {{-- Layout Preview --}}
                <section class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold">{{ __('dashboard.customizer.layout_preview') }}</h3>
                        <span class="text-xs text-muted-foreground" x-text="visibleCountLabel"></span>
                    </div>

                    <div class="rounded-xl border bg-muted/30 p-2.5 space-y-2">
                        <template x-for="(block, blockIndex) in previewBlocks" :key="'block-' + blockIndex + '-' + block.type">
                            <div class="grid grid-cols-12 gap-2 items-start">
                                <template x-for="card in (block.cards || [])" :key="'preview-' + card.id">
                                    <x-dashboard.customizer-preview-card ::class="spanClass(card.size)" />
                                </template>
                                <template x-if="block.type === 'split'">
                                    <div class="col-span-12 grid grid-cols-12 gap-2 items-start">
                                        <div class="col-span-8" x-data="{ get card() { return block.left; } }">
                                            <x-dashboard.customizer-preview-card />
                                        </div>
                                        <div class="col-span-4 space-y-2">
                                            <template x-for="card in block.right" :key="'preview-' + card.id">
                                                <x-dashboard.customizer-preview-card />
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <p x-show="visibleCount === 0" class="py-2 text-center text-xs text-muted-foreground">{{ __('dashboard.customizer.layout_preview_empty') }}</p>
                    </div>
                </section>

                {{-- Cards --}}
                <section class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold">{{ __('dashboard.customizer.cards_organization') }}</h3>
                            <p class="text-xs text-muted-foreground">{{ __('dashboard.customizer.drag_hint') }}</p>
                        </div>
                        <div class="flex items-center gap-1">
                            <x-ui.button type="button" variant="ghost" size="sm" @click="setAllVisible(true)">
                                <x-hugeicons-view class="mr-1.5 h-4 w-4" />
                                {{ __('dashboard.customizer.show_all') }}
                            </x-ui.button>
                            <x-ui.button type="button" variant="ghost" size="sm" @click="setAllVisible(false)">
                                <x-hugeicons-view-off class="mr-1.5 h-4 w-4" />
                                {{ __('dashboard.customizer.hide_all') }}
                            </x-ui.button>
                        </div>
                    </div>

                    <div x-ref="sortableList" class="space-y-2">
                        <template x-for="(card, index) in cards" :key="card.id">
                            <div
                                data-card
                                class="rounded-xl border transition-colors duration-200"
                                :class="card.visible ? 'bg-card' : 'bg-muted/30 border-dashed'"
                            >
                                {{-- Card row --}}
                                <div class="flex items-center gap-3 p-3">
                                    <button type="button"
                                        class="drag-handle-main shrink-0 cursor-grab rounded-md p-1 text-muted-foreground/60 hover:bg-muted hover:text-foreground active:cursor-grabbing"
                                        data-tooltip="{{ __('dashboard.customizer.drag_to_reorder') }}"
                                        aria-label="{{ __('dashboard.customizer.drag_to_reorder') }}">
                                        <x-hugeicons-drag-drop-vertical class="h-4 w-4" />
                                    </button>

                                    <div class="min-w-0 flex-1" :class="card.visible ? '' : 'opacity-60'">
                                        <div class="flex items-center gap-2">
                                            <span class="truncate text-sm font-semibold" x-text="card.title"></span>
                                            <template x-if="!card.visible">
                                                <x-ui.badge variant="outline">{{ __('dashboard.customizer.hidden') }}</x-ui.badge>
                                            </template>
                                        </div>
                                        <p x-show="card.description" class="truncate text-xs text-muted-foreground" x-text="card.description"></p>
                                    </div>

                                    {{-- Width --}}
                                    <div class="hidden sm:flex items-center rounded-lg border bg-muted/40 p-0.5 shrink-0"
                                        role="radiogroup" aria-label="{{ __('dashboard.customizer.width') }}"
                                        :class="card.visible ? '' : 'pointer-events-none opacity-50'">
                                        <template x-for="option in sizeOptions" :key="option.value">
                                            <button type="button" role="radio"
                                                @click="card.size = option.value"
                                                :aria-checked="String(card.size) === option.value"
                                                :data-tooltip="option.description"
                                                class="rounded-md px-2 py-1 text-[11px] font-semibold tabular-nums transition-colors cursor-pointer"
                                                :class="String(card.size) === option.value ? 'bg-background text-foreground shadow-2xs border border-border/60' : 'border border-transparent text-muted-foreground hover:text-foreground'"
                                                x-text="option.label"></button>
                                        </template>
                                    </div>

                                    {{-- Expand / collapse sections --}}
                                    <template x-if="card.internal_cards.length > 0">
                                        <x-ui.button variant="outline" size="sm" type="button" class="shrink-0"
                                            @click="toggleExpanded(card.id)"
                                            ::aria-expanded="isExpanded(card.id)"
                                            ::data-tooltip="expandTooltip(card.id)">
                                            <span class="text-xs tabular-nums" x-text="sectionsLabel(card)"></span>
                                            <x-hugeicons-arrow-down-01 class="h-3.5 w-3.5 transition-transform duration-200" ::class="isExpanded(card.id) ? 'rotate-180' : ''" />
                                        </x-ui.button>
                                    </template>

                                    {{-- Order --}}
                                    <div class="flex items-center shrink-0">
                                        <x-ui.button variant="ghost" size="icon-xs" type="button" class="text-muted-foreground"
                                            @click="move(index, 'up')" ::disabled="index === 0"
                                            data-tooltip="{{ __('dashboard.customizer.move_up') }}" aria-label="{{ __('dashboard.customizer.move_up') }}">
                                            <x-hugeicons-arrow-up-01 class="h-3.5 w-3.5" />
                                        </x-ui.button>
                                        <x-ui.button variant="ghost" size="icon-xs" type="button" class="text-muted-foreground"
                                            @click="move(index, 'down')" ::disabled="index === cards.length - 1"
                                            data-tooltip="{{ __('dashboard.customizer.move_down') }}" aria-label="{{ __('dashboard.customizer.move_down') }}">
                                            <x-hugeicons-arrow-down-01 class="h-3.5 w-3.5" />
                                        </x-ui.button>
                                    </div>

                                    <div class="border-l pl-3 shrink-0"
                                        :data-tooltip="card.visible ? @js(__('dashboard.customizer.hide_card')) : @js(__('dashboard.customizer.show_card'))">
                                        <x-ui.switch x-model="card.visible" />
                                    </div>
                                </div>

                                {{-- Sections (internal cards): order, width and visibility --}}
                                <template x-if="card.internal_cards.length > 0">
                                    <div x-show="isExpanded(card.id)" x-collapse>
                                    <div class="border-t px-3 py-3 sm:pl-12 space-y-2" :class="card.visible ? '' : 'pointer-events-none opacity-50'">
                                        <p class="text-[11px] font-medium text-muted-foreground">{{ __('dashboard.customizer.sections') }}</p>

                                        {{-- Skeleton preview of the card's grid --}}
                                        <div class="grid grid-cols-12 gap-1.5 rounded-lg border bg-muted/30 p-1.5">
                                            <template x-for="internal in card.internal_cards.filter((item) => item.visible)" :key="'mini-' + internal.id">
                                                <x-dashboard.customizer-section-skeleton />
                                            </template>
                                        </div>

                                        <div class="space-y-1" data-internal-list :data-card-id="card.id">
                                            <template x-for="(internal, internalIndex) in card.internal_cards" :key="internal.id">
                                                <div data-internal class="flex items-center gap-2 rounded-lg border bg-background px-2 py-1.5" :class="internal.visible ? '' : 'border-dashed bg-transparent'">
                                                    <button type="button"
                                                        class="drag-handle-sub shrink-0 cursor-grab rounded p-0.5 text-muted-foreground/60 hover:bg-muted hover:text-foreground active:cursor-grabbing"
                                                        aria-label="{{ __('dashboard.customizer.drag_to_reorder') }}">
                                                        <x-hugeicons-drag-drop-vertical class="h-3.5 w-3.5" />
                                                    </button>

                                                    <span class="min-w-0 flex-1 truncate text-xs font-medium" :class="internal.visible ? '' : 'text-muted-foreground line-through'" x-text="internal.title"></span>

                                                    <div class="hidden sm:flex items-center rounded-md border bg-muted/40 p-0.5 shrink-0"
                                                        role="radiogroup" aria-label="{{ __('dashboard.customizer.width') }}"
                                                        :class="internal.visible ? '' : 'pointer-events-none opacity-50'">
                                                        <template x-for="option in sizeOptions" :key="option.value">
                                                            <button type="button" role="radio"
                                                                @click="internal.size = option.value"
                                                                :aria-checked="String(internal.size) === option.value"
                                                                :data-tooltip="option.description"
                                                                class="rounded px-1.5 py-0.5 text-[10px] font-semibold tabular-nums transition-colors cursor-pointer"
                                                                :class="String(internal.size) === option.value ? 'bg-background text-foreground shadow-2xs border border-border/60' : 'border border-transparent text-muted-foreground hover:text-foreground'"
                                                                x-text="option.label"></button>
                                                        </template>
                                                    </div>

                                                    <div class="flex items-center shrink-0">
                                                        <x-ui.button variant="ghost" size="icon-xs" type="button" class="text-muted-foreground"
                                                            @click="moveInternal(card, internalIndex, 'up')" ::disabled="internalIndex === 0"
                                                            aria-label="{{ __('dashboard.customizer.move_up') }}">
                                                            <x-hugeicons-arrow-up-01 class="h-3 w-3" />
                                                        </x-ui.button>
                                                        <x-ui.button variant="ghost" size="icon-xs" type="button" class="text-muted-foreground"
                                                            @click="moveInternal(card, internalIndex, 'down')" ::disabled="internalIndex === card.internal_cards.length - 1"
                                                            aria-label="{{ __('dashboard.customizer.move_down') }}">
                                                            <x-hugeicons-arrow-down-01 class="h-3 w-3" />
                                                        </x-ui.button>
                                                    </div>

                                                    <x-ui.switch size="sm" x-model="internal.visible" />
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </section>
            </div>

            {{-- Footer --}}
            <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-3 px-5 py-4 border-t border-border bg-muted/20 shrink-0">
                <x-ui.button type="button" variant="ghost" @click="resetConfirmOpen = true" class="text-muted-foreground hover:text-foreground">
                    <x-hugeicons-refresh class="h-4 w-4 mr-2" />
                    {{ __('dashboard.customizer.reset_default') }}
                </x-ui.button>

                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <x-ui.button type="button" variant="outline" @click="customizeOpen = false">
                        {{ __('common.cancel') }}
                    </x-ui.button>
                    <x-ui.button type="button" @click="save()" x-bind:loading="isSaving" loadingText="{{ __('common.saving') }}">
                        <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                        {{ __('profile.save_changes') }}
                    </x-ui.button>
                </div>
            </div>
    </x-ui.drawer>

    {{-- Reset Layout Confirmation Modal --}}
    <x-ui.alert-dialog x-model="resetConfirmOpen">
        <div class="space-y-3">
            <h3 class="text-lg font-semibold leading-none tracking-tight">
                {{ __('dashboard.customizer.reset_confirm_title') }}
            </h3>
            <p class="text-sm text-muted-foreground">
                {{ __('dashboard.customizer.reset_confirm_desc') }}
            </p>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2 gap-2 mt-5">
            <x-ui.button type="button" variant="outline" @click="resetConfirmOpen = false">
                {{ __('common.cancel') }}
            </x-ui.button>
            <x-ui.button variant="destructive" type="button" @click="resetLayout()" x-bind:loading="isResetting" loadingText="{{ __('common.saving') }}">
                {{ __('dashboard.customizer.reset_default') }}
            </x-ui.button>
        </div>
    </x-ui.alert-dialog>
</div>
