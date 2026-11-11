@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('users.create') ?? false;
@endphp

<x-layouts.app
    :title="__('platform.users.title')"
    :breadcrumbs="[
        ['title' => __('platform.title'), 'href' => route('platform.index')],
        ['title' => __('platform.users.title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('platform.users.title')"
                :description="__('platform.users.description')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('users.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('platform.users.create') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table :payload="$table" :wrap-in-card="true" />
    </div>
</x-layouts.app>
