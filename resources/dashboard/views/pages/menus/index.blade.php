@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('menus.create') ?? false;
    $themesUrl = Route::has('themes.index') ? route('themes.index') : '#';
@endphp

<x-layouts.app
    :title="__('menus.title')"
    :breadcrumbs="[
        ['title' => __('common.sidebar.appearance'), 'href' => $themesUrl],
        ['title' => __('menus.title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('menus.title')"
                :description="__('menus.description')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('menus.create') }}">
                        <x-hugeicons-plus-sign class="mr-2 h-4 w-4" />
                        <span>{{ __('menus.create') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table :table="$table" wrap-in-card />
    </div>
</x-layouts.app>
