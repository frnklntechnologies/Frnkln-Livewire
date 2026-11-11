@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('faq.categories.create') ?? true;
@endphp

<x-layouts.app
    :title="trans_fb('faq.categories.title', 'Categorias')"
    :breadcrumbs="[
        ['title' => trans_fb('faq.title', 'FAQ'), 'href' => '#'],
        ['title' => trans_fb('faq.categories.title', 'Categorias'), 'href' => route('faq.categories.index')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="trans_fb('faq.categories.title', 'Categorias de FAQ')"
                :description="trans_fb('faq.categories.description', 'Agrupe suas perguntas frequentes por departamentos ou temas.')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('faq.categories.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ trans_fb('faq.categories.create', 'Nova Categoria') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
