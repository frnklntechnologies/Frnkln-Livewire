@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('pages.create') ?? false;
@endphp

<x-layouts.app
    :title="__('pages.title')"
    :breadcrumbs="[
        ['title' => __('pages.title'), 'href' => '#'],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('pages.title')"
                :description="__('pages.description')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('pages.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('pages.create') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table :payload="$table" :wrap-in-card="true" />
    </div>
</x-layouts.app>
