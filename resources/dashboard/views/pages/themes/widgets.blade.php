@php
    $widgetOptions = array_map(fn (array $widget): array => ['value' => $widget['key'], 'label' => $widget['name']], $availableWidgets);
@endphp

<x-layouts.app
    :title="__('themes.widgets.title')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.appearance'), 'href' => route('themes.index')],
        ['title' => __('themes.widgets.title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="mb-6">
            <x-heading
                variant="small"
                :title="__('themes.widgets.title')"
                :description="__('themes.widgets.description', ['theme' => $themeName])"
                no-margin />
        </div>

        @if($sidebars === [])
            <x-ui.alert variant="info">
                <x-hugeicons-information-circle class="h-4 w-4" />
                <x-ui.alert-title>{{ __('themes.widgets.no_sidebars_title') }}</x-ui.alert-title>
                <x-ui.alert-description>{{ __('themes.widgets.no_sidebars', ['theme' => $themeName]) }}</x-ui.alert-description>
            </x-ui.alert>
        @else
            <div
                class="grid gap-6 lg:grid-cols-2"
                x-data="{
                    reorderUrl: @js(route('themes.widgets.reorder')),
                    init() {
                        if (! window.Sortable) return;
                        this.$el.querySelectorAll('[data-widget-list]').forEach((list) => {
                            new window.Sortable(list, {
                                group: 'theme-widgets',
                                handle: '[data-widget-handle]',
                                animation: 180,
                                ghostClass: 'opacity-40',
                                onEnd: () => this.persist(),
                            });
                        });
                    },
                    async persist() {
                        const sidebars = {};
                        this.$el.querySelectorAll('[data-widget-list]').forEach((list) => {
                            sidebars[list.dataset.widgetList] = [...list.querySelectorAll('[data-widget-uuid]')].map((item) => item.dataset.widgetUuid);
                        });
                        try {
                            const result = await window.http.post(this.reorderUrl, { sidebars });
                            window.$toast?.success(result?.message ?? @js(__('themes.widgets.flash_reordered')));
                        } catch (error) {
                            window.$toast?.error(@js(__('themes.widgets.reorder_failed')));
                        }
                    },
                }"
            >
                @foreach($sidebars as $sidebar)
                    <x-ui.card data-sidebar="{{ $sidebar['id'] }}">
                        <x-card-head icon="layout-right" :title="$sidebar['name']" :description="$sidebar['description']" />
                        <x-ui.card-content class="space-y-4">
                            <div class="space-y-3 min-h-12" data-widget-list="{{ $sidebar['id'] }}">
                                @foreach($sidebar['widgets'] as $placed)
                                    @php($model = $placed['model'])
                                    <div class="rounded-xl border border-border/80 p-4 space-y-4 bg-card/60" data-widget-uuid="{{ $model->uuid }}" x-data="{ expanded: false }">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <button type="button" class="cursor-grab text-muted-foreground hover:text-foreground" data-widget-handle aria-label="{{ __('themes.widgets.drag') }}">
                                                    <x-hugeicons-drag-drop-vertical class="h-4 w-4" />
                                                </button>
                                                <div class="min-w-0">
                                                    <p class="text-sm font-semibold truncate">{{ $placed['settings']['title'] ?? null ?: $placed['name'] }}</p>
                                                    <p class="text-xs text-muted-foreground truncate">{{ $placed['name'] }}</p>
                                                </div>
                                                @unless($placed['available'])
                                                    <x-ui.badge variant="warning">{{ __('themes.widgets.unavailable') }}</x-ui.badge>
                                                @endunless
                                            </div>
                                            <div class="flex items-center gap-1 shrink-0">
                                                <x-ui.button type="button" variant="ghost" size="icon" @click="expanded = ! expanded" :aria-label="__('themes.widgets.configure')">
                                                    <x-hugeicons-settings-02 class="h-4 w-4" />
                                                </x-ui.button>
                                                <x-ui.button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    :aria-label="__('themes.widgets.remove')"
                                                    data-action="{{ route('themes.widgets.destroy', $model) }}"
                                                    @click="$dispatch('open-confirm', { id: 'remove-theme-widget', action: $el.dataset.action, method: 'DELETE' })"
                                                >
                                                    <x-hugeicons-delete-02 class="h-4 w-4 text-destructive" />
                                                </x-ui.button>
                                            </div>
                                        </div>

                                        @if($placed['available'])
                                            <form method="POST" action="{{ route('themes.widgets.update', $model) }}" class="space-y-4" x-show="expanded" x-cloak>
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-12 gap-4">
                                                    @foreach($placed['fields'] as $field)
                                                        <x-smart-form.field :field="$field" :value="$placed['settings'][$field['name']] ?? null" :error="$errors->first($field['name'])" />
                                                    @endforeach
                                                </div>
                                                <div class="flex justify-end">
                                                    <x-ui.button type="submit" size="sm">
                                                        <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                                                        {{ __('common.save') }}
                                                    </x-ui.button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if($sidebar['widgets'] === [])
                                <p class="text-sm text-muted-foreground">{{ __('themes.widgets.empty_sidebar') }}</p>
                            @endif

                            <form method="POST" action="{{ route('themes.widgets.store') }}" class="flex items-center justify-between gap-4 p-3.5 rounded-xl border bg-card/60 transition-colors">
                                @csrf
                                <input type="hidden" name="sidebar" value="{{ $sidebar['id'] }}">
                                <div class="flex-1 min-w-0">
                                    <x-ui.combobox
                                        name="widget"
                                        :options="$widgetOptions"
                                        :placeholder="__('themes.widgets.choose')"
                                        :searchable="count($widgetOptions) > 7"
                                        class="w-full"
                                        required
                                    />
                                </div>
                                <x-ui.button type="submit" variant="outline">
                                    <x-hugeicons-plus-sign class="mr-2 h-4 w-4" />
                                    {{ __('themes.widgets.add') }}
                                </x-ui.button>
                            </form>
                        </x-ui.card-content>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>

    <x-ui.alert-dialog
        id="remove-theme-widget"
        :title="__('themes.widgets.remove_title')"
        :description="__('themes.widgets.remove_description')"
        :confirm-text="__('themes.widgets.remove')"
        :cancel-text="__('common.cancel')"
        :action="route('themes.widgets.index')"
        method="DELETE"
    />
</x-layouts.app>
