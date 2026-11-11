@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('blog.categories.create') ?? true;
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('blog.title'), 'href' => '#'],
        ['title' => __('blog.categories.title'), 'href' => route('blog.categories.index')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('blog.categories.title')"
                :description="__('blog.categories.description')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('blog.categories.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('blog.categories.create') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
