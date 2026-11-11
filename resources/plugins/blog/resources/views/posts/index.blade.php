@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('blog.posts.create') ?? true;
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => trans_fb('blog::blog.title', 'Blog'), 'href' => '#'],
        ['title' => trans_fb('blog::posts.title', 'Posts'), 'href' => route('blog.posts.index')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="trans_fb('blog::posts.title', 'Artigos e Posts')"
                :description="trans_fb('blog::posts.description', 'Gerencie todos os artigos e publicações do blog.')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ route('blog.posts.create') }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ trans_fb('blog::posts.create', 'Novo Post') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
