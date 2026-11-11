@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('blueprints.create') ?? true;
    $createRoute = Route::has('blueprints.create') ? route('blueprints.create') : url('/admin/blueprints/create');
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => trans_fb('blueprints.title', 'Blueprints'), 'href' => url('/admin/blueprints')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="trans_fb('blueprints.index.title', 'Blueprints')"
                :description="trans_fb('blueprints.index.description', 'Gerencie blueprints e metadados dinâmicos em entidades do sistema')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ $createRoute }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ trans_fb('blueprints.index.create_button', 'Novo Blueprint') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
