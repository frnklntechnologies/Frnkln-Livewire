@props([
    'table',
])

@php
    $canCreate = auth()->user()?->can('members.create') ?? true;
    $createRoute = Route::has('members.create') ? route('members.create') : url('/admin/members/create');
    $indexRoute = Route::has('members.index') ? route('members.index') : url('/admin/members');
@endphp

<x-layouts.app
    :breadcrumbs="[
        ['title' => trans_fb('members.title', 'Membros'), 'href' => $indexRoute],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="trans_fb('members.title', 'Membros')"
                :description="trans_fb('members.subtitle', 'Gerencie os usuários e membros registrados no portal.')"
                no-margin />

            @if($canCreate)
                <x-ui.button as-child>
                    <a href="{{ $createRoute }}">
                        <x-hugeicons-add-01 class="mr-2 h-4 w-4" />
                        <span>{{ trans_fb('members.create_member', 'Novo Membro') }}</span>
                    </a>
                </x-ui.button>
            @endif
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
