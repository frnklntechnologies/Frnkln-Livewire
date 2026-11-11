@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('roles.create') ?? false;
@endphp

<x-layouts.app
    :title="__('platform.roles.title')"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => route('platform.index')],
        ['title' => __('platform.roles.title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('platform.roles.title')"
                :description="__('platform.roles.description')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('roles.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('platform.roles.create') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table :payload="$table" :wrap-in-card="true" />
    </div>
</x-layouts.app>
