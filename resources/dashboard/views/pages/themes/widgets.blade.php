@php
    $singleArea = count($sidebars) === 1;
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
                x-ignore
                data-alpine-lazy="themeWidgets"
                x-data="themeWidgets({
                    storeUrl: @js(route('themes.widgets.store')),
                    reorderUrl: @js(route('themes.widgets.reorder')),
                    i18n: @js([
                        'add_failed' => __('themes.widgets.add_failed'),
                        'reordered' => __('themes.widgets.flash_reordered'),
                        'reorder_failed' => __('themes.widgets.reorder_failed'),
                    ]),
                })"
                class="grid items-start gap-6 lg:grid-cols-[minmax(0,25rem)_minmax(0,1fr)] xl:grid-cols-[minmax(0,27rem)_minmax(0,1fr)]"
            >
                {{-- Available widgets: drag one into an area, or use its "+" button. --}}
                <x-ui.card class="lg:sticky lg:top-6">
                    <x-card-head icon="puzzle" :title="__('themes.widgets.available_title')" :description="__('themes.widgets.available_description')" />
                    <x-ui.card-content class="space-y-3 p-4">
                        <div class="relative">
                            <x-hugeicons-search-01 class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground pointer-events-none" />
                            <x-ui.input type="text" x-model="search" @keydown.escape="search = ''" :placeholder="__('themes.widgets.search')" class="pl-9 pr-9 h-9.5 text-sm" :aria-label="__('themes.widgets.search')" autocomplete="off" />
                            <button
                                type="button"
                                class="absolute right-2 top-1/2 flex size-6 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                                x-show="search"
                                x-cloak
                                @click="search = ''; $el.previousElementSibling.focus()"
                                aria-label="{{ __('common.clear_search') }}"
                            >
                                <x-hugeicons-cancel-01 class="h-3.5 w-3.5" />
                            </button>
                        </div>

                        <div class="flex max-h-[calc(100vh-16rem)] flex-col gap-2 overflow-y-auto pr-1" x-ref="catalog">
                            @foreach($availableWidgets as $available)
                                <div
                                    class="flex cursor-grab items-center gap-3 rounded-xl border border-border/80 bg-card/60 p-2.5 transition-colors hover:border-primary/40 hover:bg-accent/40 active:cursor-grabbing"
                                    data-widget-key="{{ $available['key'] }}"
                                    data-search="{{ $available['name'] }} {{ $available['description'] }}"
                                    x-show="matches($el)"
                                >
                                    <x-hugeicons-drag-drop-vertical class="h-4 w-4 shrink-0 text-muted-foreground" />
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                        <x-dynamic-component :component="'hugeicons-'.$available['icon']" class="h-4 w-4" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold leading-tight">{{ $available['name'] }}</span>
                                        @if($available['description'])
                                            <span class="mt-0.5 block truncate text-xs leading-tight text-muted-foreground">{{ $available['description'] }}</span>
                                        @endif
                                    </span>

                                    @if($singleArea)
                                        <x-ui.button
                                            type="button"
                                            variant="outline"
                                            size="icon-sm"
                                            data-key="{{ $available['key'] }}"
                                            data-sidebar="{{ $sidebars[0]['id'] }}"
                                            @click="add($el.dataset.key, $el.dataset.sidebar)"
                                            x-bind:disabled="busy"
                                            :aria-label="__('themes.widgets.add_to', ['area' => $sidebars[0]['name']])"
                                            :data-tooltip="__('themes.widgets.add_to', ['area' => $sidebars[0]['name']])"
                                        >
                                            <x-hugeicons-plus-sign class="h-4 w-4" />
                                        </x-ui.button>
                                    @else
                                        <div class="relative" @click.outside="if (openAddMenu === @js($available['key'])) openAddMenu = null">
                                            <x-ui.button
                                                type="button"
                                                variant="outline"
                                                size="icon-sm"
                                                data-key="{{ $available['key'] }}"
                                                @click="openAddMenu = openAddMenu === $el.dataset.key ? null : $el.dataset.key"
                                                :aria-label="__('themes.widgets.add')"
                                                :data-tooltip="__('themes.widgets.add')"
                                            >
                                                <x-hugeicons-plus-sign class="h-4 w-4" />
                                            </x-ui.button>
                                            <div
                                                x-show="openAddMenu === @js($available['key'])"
                                                x-cloak
                                                x-transition.origin.top.right
                                                class="absolute right-0 top-full z-20 mt-1 w-56 rounded-xl border bg-popover p-1 shadow-lg"
                                                role="menu"
                                            >
                                                <p class="px-2.5 py-1.5 text-xs font-medium text-muted-foreground">{{ __('themes.widgets.add_to_area') }}</p>
                                                @foreach($sidebars as $area)
                                                    <button
                                                        type="button"
                                                        role="menuitem"
                                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm hover:bg-accent"
                                                        data-key="{{ $available['key'] }}"
                                                        data-sidebar="{{ $area['id'] }}"
                                                        @click="add($el.dataset.key, $el.dataset.sidebar)"
                                                    >
                                                        <x-hugeicons-layout-right class="h-4 w-4 text-muted-foreground" />
                                                        <span class="truncate">{{ $area['name'] }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach

                            <p class="py-6 text-center text-sm text-muted-foreground" x-show="search && ! [...$refs.catalog.querySelectorAll('[data-widget-key]')].some((item) => matches(item))" x-cloak>
                                {{ __('themes.widgets.no_results') }}
                            </p>
                        </div>
                    </x-ui.card-content>
                </x-ui.card>

                {{-- Widget areas of the active theme. --}}
                <x-ui.card>
                    <x-card-head icon="layout-right" :title="__('themes.widgets.areas_title')" :description="__('themes.widgets.areas_description', ['theme' => $themeName])" />
                    <x-ui.card-content class="p-4">
                        <div @class(['grid gap-4', 'md:grid-cols-2' => ! $singleArea])>
                            @foreach($sidebars as $sidebar)
                                <section class="flex flex-col overflow-hidden rounded-xl border border-border/80 bg-card/60" data-sidebar="{{ $sidebar['id'] }}">
                                    <header class="flex items-start gap-3 border-b border-border/60 px-4 py-3">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                            <x-hugeicons-layout-right class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <h3 class="text-sm font-semibold leading-tight">{{ $sidebar['name'] }}</h3>
                                            @if($sidebar['description'])
                                                <p class="mt-1 text-xs leading-snug text-muted-foreground">{{ $sidebar['description'] }}</p>
                                            @endif
                                        </div>
                                        <x-ui.badge variant="secondary" class="shrink-0 tabular-nums">{{ count($sidebar['widgets']) }}</x-ui.badge>
                                    </header>

                                    {{-- Drop zone: the empty notice lives inside it and hides as soon as a widget is there. --}}
                                    <div class="group/list flex min-h-28 flex-col gap-2 p-3" data-widget-list="{{ $sidebar['id'] }}">
                                        @foreach($sidebar['widgets'] as $placed)
                                            @php($model = $placed['model'])
                                            @php($widgetTitle = ($placed['settings']['title'] ?? null) ?: $placed['name'])
                                            <div class="rounded-xl border border-border/80 bg-card/60" data-widget-uuid="{{ $model->uuid }}" x-data="{ expanded: false }">
                                                <div class="flex items-center gap-3 p-2.5">
                                                    <button type="button" class="cursor-grab text-muted-foreground hover:text-foreground active:cursor-grabbing" data-widget-handle aria-label="{{ __('themes.widgets.drag') }}">
                                                        <x-hugeicons-drag-drop-vertical class="h-4 w-4" />
                                                    </button>
                                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                        <x-dynamic-component :component="'hugeicons-'.$placed['icon']" class="h-4 w-4" />
                                                    </span>
                                                    <button type="button" class="flex min-w-0 flex-1 items-center gap-2 text-left" @click="expanded = ! expanded" x-bind:aria-expanded="expanded ? 'true' : 'false'">
                                                        <span class="min-w-0 flex-1">
                                                            <span class="block truncate text-sm font-semibold leading-tight">{{ $widgetTitle }}</span>
                                                            @if($widgetTitle !== $placed['name'])
                                                                <span class="mt-0.5 block truncate text-xs leading-tight text-muted-foreground">{{ $placed['name'] }}</span>
                                                            @endif
                                                        </span>
                                                        @unless($placed['available'])
                                                            <x-ui.badge variant="warning">{{ __('themes.widgets.unavailable') }}</x-ui.badge>
                                                        @endunless
                                                        <x-hugeicons-arrow-down-01 class="h-4 w-4 shrink-0 text-muted-foreground transition-transform" x-bind:class="expanded ? 'rotate-180' : ''" />
                                                    </button>
                                                </div>

                                                <div class="border-t border-border/60" x-show="expanded" x-cloak>
                                                    @if($placed['available'])
                                                        <form method="POST" action="{{ route('themes.widgets.update', $model) }}" class="px-4 pb-3 pt-4" id="widget-form-{{ $model->uuid }}">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="grid grid-cols-12 gap-3">
                                                                @foreach($placed['fields'] as $field)
                                                                    <x-smart-form.field :field="$field" :value="$placed['settings'][$field['name']] ?? null" :error="$errors->first($field['name'])" />
                                                                @endforeach
                                                            </div>
                                                        </form>
                                                    @endif

                                                    <div @class(['flex items-center gap-2 bg-muted/30 px-4 py-2.5', 'border-t border-border/60' => $placed['available']])>
                                                        @if($placed['available'])
                                                            <x-ui.button type="submit" size="sm" form="widget-form-{{ $model->uuid }}">
                                                                <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                                                                {{ __('common.save') }}
                                                            </x-ui.button>
                                                        @endif
                                                        <x-ui.button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            class="text-destructive hover:text-destructive"
                                                            data-action="{{ route('themes.widgets.destroy', $model) }}"
                                                            @click="$dispatch('open-confirm', { id: 'remove-theme-widget', action: $el.dataset.action, method: 'DELETE' })"
                                                        >
                                                            <x-hugeicons-delete-02 class="mr-2 h-4 w-4" />
                                                            {{ __('themes.widgets.remove') }}
                                                        </x-ui.button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach

                                        <div class="flex flex-1 flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-border px-4 py-6 text-center group-has-data-widget-uuid/list:hidden group-has-data-widget-key/list:hidden" data-widget-empty>
                                            <span class="flex size-10 items-center justify-center rounded-full border bg-background text-muted-foreground">
                                                <x-hugeicons-drag-drop class="h-5 w-5" />
                                            </span>
                                            <p class="text-sm font-medium">{{ __('themes.widgets.drop_here') }}</p>
                                            <p class="text-xs text-muted-foreground">{{ __('themes.widgets.drop_hint') }}</p>
                                        </div>
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    </x-ui.card-content>
                </x-ui.card>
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
