@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('slider.create') ?? true;
    $indexUrl = \Illuminate\Support\Facades\Route::has('slider.index') ? route('slider.index') : '#';
    $createUrl = \Illuminate\Support\Facades\Route::has('slider.create') ? route('slider.create') : '#';
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('slider.title'), 'href' => $indexUrl],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('slider.title')"
                :description="__('slider.description')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ $createUrl }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ __('slider.index.create_button') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
