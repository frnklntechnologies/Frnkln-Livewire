@props([
    'slider',
    'hasMediaManager' => false,
    'lock' => null,
])

@php
    $id = is_array($slider) ? ($slider['id'] ?? 0) : ($slider->id ?? 0);
    $uuid = is_array($slider) ? ($slider['uuid'] ?? $id) : ($slider->uuid ?? $id);
    $name = is_array($slider) ? ($slider['name'] ?? '') : ($slider->name ?? '');
    $key = is_array($slider) ? ($slider['key'] ?? '') : ($slider->key ?? '');
    $desc = is_array($slider) ? ($slider['description'] ?? '') : ($slider->description ?? '');
    $status = is_array($slider) ? ($slider['status'] ?? 'published') : ($slider->status ?? 'published');
    $items = is_array($slider) ? ($slider['items'] ?? []) : ($slider->items ?? []);
    if ($items instanceof \Illuminate\Contracts\Support\Arrayable) {
        $items = $items->toArray();
    }
    if (!is_array($items)) {
        $items = [];
    }
    foreach ($items as &$it) {
        if (!isset($it['url']) && isset($it['link'])) {
            $it['url'] = $it['link'];
        }
        if (!isset($it['target'])) {
            $it['target'] = '_self';
        }
    }
    unset($it);

    $indexUrl = \Illuminate\Support\Facades\Route::has('slider.index') ? route('slider.index') : '#';
    $updateUrl = \Illuminate\Support\Facades\Route::has('slider.update') ? route('slider.update', $uuid) : '#';

    $statusOptions = [
        [
            'value' => 'published',
            'label' => __('slider.status.published'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-green-500"></span>',
        ],
        [
            'value' => 'draft',
            'label' => __('slider.status.draft'),
            'icon' => '<span class="h-2 w-2 rounded-full bg-amber-500"></span>',
        ],
    ];
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('slider.title'), 'href' => $indexUrl],
        ['title' => $name ?: __('slider.edit.title'), 'href' => '#'],
    ]"
>
    <div
        class="container py-6 px-4 mx-auto"
        x-data="{
            items: @js(old('items', $items)),
            modalOpen: false,
            modalIndex: null,
            currentItem: {
                id: null,
                title: '',
                url: '',
                target: '_self',
                image: '',
                description: '',
            },

            openItemModal(index = null) {
                this.modalIndex = index;
                if (index !== null && this.items[index]) {
                    this.currentItem = JSON.parse(JSON.stringify(this.items[index]));
                } else {
                    this.currentItem = {
                        id: 'temp-' + Date.now(),
                        title: '',
                        url: '',
                        target: '_self',
                        image: '',
                        description: '',
                    };
                }
                this.modalOpen = true;
            },

            saveItem() {
                if (!this.currentItem.image || !this.currentItem.image.trim()) {
                    if (window.$toast) window.$toast.error('A imagem do slide é obrigatória.');
                    return;
                }

                if (this.modalIndex !== null) {
                    this.items[this.modalIndex] = JSON.parse(JSON.stringify(this.currentItem));
                } else {
                    this.items.push(JSON.parse(JSON.stringify(this.currentItem)));
                }
                this.modalOpen = false;
            },

            removeItem(idx) {
                this.items.splice(idx, 1);
            },

            openMediaPickerForModal() {
                window.dispatchEvent(new CustomEvent('open-media-picker', {
                    detail: {
                        type: 'image',
                        multiple: false,
                        onSelect: (selectedUrls) => {
                            const first = Array.isArray(selectedUrls) ? selectedUrls[0] : selectedUrls;
                            const imgUrl = typeof first === 'string' ? first : (first?.url || '');
                            if (imgUrl) {
                                this.currentItem.image = imgUrl;
                            }
                        }
                    }
                }));
            }
        }"
    >
        <x-edit-lock-banner :type="'slider.sliders'" :id="$uuid" :lock="$lock" />

        <form method="POST" action="{{ $updateUrl }}" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <div class="flex items-center justify-between">
                <x-heading
                    variant="small"
                    :title="$name"
                    :description="__('slider.edit.description')"
                    no-margin />
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                {{-- Main Content (3 cols) --}}
                <div class="lg:col-span-3 space-y-6">
                    {{-- Slider Details --}}
                    <x-ui.card class="gap-2">
                        <x-card-head
                            icon="sliders-horizontal"
                            :title="__('slider.create.details')" />

                        <x-ui.card-content class="space-y-4">
                            <div class="space-y-2">
                                <x-ui.label for="name">{{ __('slider.fields.name') }} <span class="text-destructive">*</span></x-ui.label>
                                <x-ui.input
                                    id="name"
                                    name="name"
                                    :value="old('name', $name)"
                                    placeholder="Main Slider"
                                    required />
                                @error('name')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <x-ui.label for="key">{{ __('slider.fields.key') }} <span class="text-destructive">*</span></x-ui.label>
                                <x-ui.slug-input
                                    id="key"
                                    name="key"
                                    source="name"
                                    :value="old('key', $key)"
                                    placeholder="main-slider" />
                                <p class="text-xs text-muted-foreground">{{ __('slider.fields.key_hint') }}</p>
                                @error('key')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2">
                                <x-ui.label for="description">{{ __('slider.fields.description') }}</x-ui.label>
                                <x-ui.textarea
                                    id="description"
                                    name="description"
                                    rows="3"
                                    placeholder="This is your website's main slider"
                                >{{ old('description', $desc) }}</x-ui.textarea>
                                @error('description')
                                    <p class="text-xs text-destructive mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Slide Items Table --}}
                    <x-ui.card>
                        <x-card-head
                            icon="image-01"
                            :title="__('slider.edit.items')"
                            :description="__('slider.edit.items_desc')"
                        >
                            <x-slot:action>
                                <x-ui.button type="button" @click="openItemModal(null)">
                                    <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                                    <span>{{ __('slider.edit.add_new') }}</span>
                                </x-ui.button>
                            </x-slot:action>
                        </x-card-head>

                        <x-ui.card-content class="p-0">
                            <template x-if="items.length === 0">
                                <div class="text-center py-12 text-muted-foreground border-2 border-dashed m-6 rounded-xl text-sm">
                                    {{ __('slider.items.no_items') }}. Clique no botão "Adicionar Novo" acima.
                                </div>
                            </template>

                            <div x-show="items.length > 0" class="overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-muted/40 border-b border-border/60 text-muted-foreground font-medium">
                                        <tr>
                                            <th class="w-8 px-3 py-3"></th>
                                            <th class="w-20 px-3 py-3">{{ __('slider.items.image') }}</th>
                                            <th class="px-4 py-3">{{ __('slider.items.title') }}</th>
                                            <th class="px-4 py-3">{{ __('slider.items.created_at') }}</th>
                                            <th class="w-20 px-4 py-3 text-right">{{ __('slider.items.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="divide-y divide-border/60"
                                        x-init="
                                            if (window.Sortable) {
                                                new window.Sortable($el, {
                                                    handle: '.drag-handle',
                                                    animation: 150,
                                                    onEnd: (evt) => {
                                                        const moved = items.splice(evt.oldIndex, 1)[0];
                                                        items.splice(evt.newIndex, 0, moved);
                                                    }
                                                });
                                            }
                                        "
                                    >
                                        <template x-for="(item, idx) in items" :key="item.id || ('item-' + idx)">
                                            <tr class="hover:bg-muted/30 transition-colors">
                                                {{-- Hidden Inputs for Form Submission --}}
                                                <input type="hidden" :name="'items[' + idx + '][title]'" :value="item.title">
                                                <input type="hidden" :name="'items[' + idx + '][url]'" :value="item.url">
                                                <input type="hidden" :name="'items[' + idx + '][target]'" :value="item.target || '_self'">
                                                <input type="hidden" :name="'items[' + idx + '][image]'" :value="item.image">
                                                <input type="hidden" :name="'items[' + idx + '][description]'" :value="item.description">
                                                <input type="hidden" :name="'items[' + idx + '][order]'" :value="idx">

                                                <td class="w-8 px-3 py-3 text-center">
                                                    <div class="drag-handle cursor-grab active:cursor-grabbing text-muted-foreground hover:text-primary">
                                                        <x-hugeicons-drag-drop-vertical class="h-5 w-5" />
                                                    </div>
                                                </td>
                                                <td class="w-20 px-3 py-3">
                                                    <div class="h-12 w-16 bg-muted rounded overflow-hidden border border-border/60 shrink-0">
                                                        <template x-if="item.image">
                                                            <img :src="item.image" :alt="item.title" class="w-full h-full object-cover">
                                                        </template>
                                                        <template x-if="!item.image">
                                                            <div class="w-full h-full flex items-center justify-center text-xs text-muted-foreground">
                                                                {{ __('slider.items.no_img') }}
                                                            </div>
                                                        </template>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <p
                                                        class="font-medium truncate cursor-pointer hover:underline hover:text-primary transition-colors text-sm text-foreground"
                                                        @click="openItemModal(idx)"
                                                        x-text="item.title || '{{ __('slider.items.no_title') }}'"
                                                    ></p>
                                                    <p class="text-xs text-muted-foreground truncate mt-0.5" x-text="item.description || ''"></p>
                                                </td>
                                                <td class="px-4 py-3 text-xs text-muted-foreground whitespace-nowrap" x-text="item.created_at ? new Date(item.created_at).toLocaleDateString() : '—'"></td>
                                                <td class="w-20 px-4 py-3 text-right">
                                                    <div class="flex items-center justify-end gap-1">
                                                        <x-ui.button
                                                            type="button"
                                                            variant="outline"
                                                            size="icon-sm"
                                                            @click="openItemModal(idx)"
                                                            data-tooltip="{{ __('slider.items.edit_item') }}" aria-label="{{ __('slider.items.edit_item') }}"
                                                        >
                                                            <x-hugeicons-pencil-edit-01 class="h-4 w-4" />
                                                        </x-ui.button>
                                                        <x-ui.button variant="outline" size="icon-sm" class="text-destructive"
                                                            type="button"
                                                            @click="removeItem(idx)"
                                                           
                                                            data-tooltip="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}">
                                                            <x-hugeicons-delete-02 class="h-4 w-4" />
                                                        </x-ui.button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints Custom Fields Slot (Main Form Bottom) --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.main.bottom', ['entityType' => 'slider', 'model' => $slider]) !!}
                </div>

                {{-- Sidebar (1 col - No icons on card headers per user rule) --}}
                <div class="lg:col-span-1 space-y-6">
                    {{-- Card 1: Publicação --}}
                    <x-publish-card
                        :title="__('slider.create.publishing')"
                        :submit-label="__('slider.edit.button')"
                        :cancel-href="$indexUrl"
                        :cancel-label="__('slider.create.cancel')" />

                    {{-- Card 2: Status --}}
                    <x-ui.card class="gap-2">
                        <x-ui.card-header>
                            <x-ui.card-title>{{ __('slider.fields.status') }}</x-ui.card-title>
                        </x-ui.card-header>
                        <x-ui.card-content class="p-3.5">
                            <x-ui.combobox
                                name="status"
                                :options="$statusOptions"
                                :value="old('status', $status)"
                                :searchable="false"
                                class="w-full" />
                        </x-ui.card-content>
                    </x-ui.card>

                    {{-- Blueprints Custom Fields Slot (Sidebar Bottom) --}}
                    {!! \Frnkln\Facades\PluginSlot::render('entity.form.sidebar.bottom', ['entityType' => 'slider', 'model' => $slider]) !!}
                </div>
            </div>
        </form>

        {{-- Slide Item Modal Dialog (Standard UI Dialog) --}}
        <x-ui.dialog x-model="modalOpen" max-width="sm:max-w-xl" :show-close-button="true" :trap="false">
            <x-slot:title>
                <span x-text="modalIndex !== null ? '{{ __('slider.items.edit_item') }}' : '{{ __('slider.items.add_item') }}'"></span>
            </x-slot:title>
            <x-slot:description>
                <span>{{ __('slider.items.configure_slide_hint') }}</span>
            </x-slot:description>

            <div class="space-y-4">
                {{-- Image Picker --}}
                <div class="space-y-2">
                    <x-ui.label>{{ __('slider.items.image') }} <span class="text-destructive">*</span></x-ui.label>
                    <div class="mt-2">
                        <template x-if="currentItem.image">
                            <div class="relative w-full aspect-video border border-border/80 rounded-xl overflow-hidden group bg-muted">
                                <img
                                    :src="currentItem.image"
                                    alt="Slide Image"
                                    class="w-full h-full object-cover"
                                />
                                <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                                    <x-ui.button variant="ghost" size="icon-sm"
                                        type="button"
                                       
                                        @click="openMediaPickerForModal()"
                                        data-tooltip="{{ __('slider.items.change_image') }}" aria-label="{{ __('slider.items.change_image') }}">
                                        <x-hugeicons-pencil-edit-01 class="h-4 w-4" />
                                    </x-ui.button>
                                    <x-ui.button variant="destructive" size="icon-sm" class="text-destructive-foreground"
                                        type="button"
                                       
                                        @click="currentItem.image = ''"
                                        data-tooltip="{{ __('slider.items.remove_image') }}" aria-label="{{ __('slider.items.remove_image') }}">
                                        <x-hugeicons-delete-02 class="h-4 w-4" />
                                    </x-ui.button>
                                </div>
                            </div>
                        </template>
                        <template x-if="!currentItem.image">
                            <div
                                class="flex items-center justify-center w-full aspect-video border-2 border-dashed border-border/80 rounded-xl cursor-pointer hover:border-primary/50 hover:bg-muted/30 transition-all"
                                @click="openMediaPickerForModal()"
                            >
                                <div class="flex flex-col items-center justify-center p-4">
                                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary mb-2">
                                        <x-hugeicons-image-add-01 class="h-5 w-5" />
                                    </div>
                                    <p class="text-sm font-medium text-foreground">
                                        {{ __('slider.items.select_image') }}
                                    </p>
                                    <p class="text-xs text-muted-foreground mt-0.5">
                                        {{ __('slider.items.select_image_hint') }}
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Title --}}
                <div class="space-y-2">
                    <x-ui.label for="item-title">{{ __('slider.items.title') }}</x-ui.label>
                    <x-ui.input
                        id="item-title"
                        x-model="currentItem.title"
                        placeholder="{{ __('slider.items.slide_title') }}"
                        class="w-full" />
                </div>

                {{-- Description --}}
                <div class="space-y-2">
                    <x-ui.label for="item-desc">{{ __('slider.items.description_optional') }}</x-ui.label>
                    <x-ui.textarea
                        id="item-desc"
                        x-model="currentItem.description"
                        rows="2"
                        placeholder="{{ __('slider.items.slide_description') }}"
                        class="w-full" />
                </div>

                {{-- Link & Target --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2 space-y-2">
                        <x-ui.label for="item-link">{{ __('slider.items.link_optional') }}</x-ui.label>
                        <x-ui.input
                            id="item-link"
                            x-model="currentItem.url"
                            placeholder="https://example.com"
                            class="w-full" />
                    </div>
                    <div class="sm:col-span-1 space-y-2">
                        <x-ui.label for="item-target">{{ __('slider::views.edit.open_in') }}</x-ui.label>
                        <x-ui.native-select id="item-target" x-model="currentItem.target" class="w-full">
                            <option value="_self">{{ __('slider::views.edit.same_tab') }}</option>
                            <option value="_blank">{{ __('slider::views.edit.new_tab') }}</option>
                        </x-ui.native-select>
                    </div>
                </div>
            </div>

            <x-slot:footer>
                <x-ui.button type="button" variant="outline" @click="modalOpen = false">
                    {{ __('slider.items.cancel') }}
                </x-ui.button>
                <x-ui.button type="button" @click="saveItem()" ::disabled="!currentItem.image">
                    <span x-text="modalIndex !== null ? '{{ __('slider.items.save_changes') }}' : '{{ __('slider.items.add_item') }}'"></span>
                </x-ui.button>
            </x-slot:footer>
        </x-ui.dialog>
    </div>
</x-layouts.app>
