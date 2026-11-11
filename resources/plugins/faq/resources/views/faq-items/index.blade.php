@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('faq.items.create') ?? true;
@endphp

<x-layouts.app
    :title="trans_fb('faq.items.title', 'Perguntas')"
    :breadcrumbs="[
        ['title' => trans_fb('faq.title', 'FAQ'), 'href' => '#'],
        ['title' => trans_fb('faq.items.title', 'Perguntas'), 'href' => route('faq.items.index')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="trans_fb('faq.items.heading', 'Perguntas Frequentes (FAQ)')"
                :description="trans_fb('faq.items.description', 'Gerencie as dúvidas mais comuns dos seus clientes e visitantes.')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('faq.items.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ trans_fb('faq.items.create', 'Nova Pergunta') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
