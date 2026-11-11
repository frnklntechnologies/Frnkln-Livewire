@props([
    'blueprint' => [],
    'locationSchema' => [],
    'fieldTypes' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $id = $blueprint['uuid'] ?? ($blueprint['id'] ?? '');
    $breadcrumbs = [
        ['title' => __('blueprints::blueprints.title'), 'href' => url("/{$adminDir}/blueprints")],
        ['title' => $blueprint['title'] ?? 'Editar Blueprint', 'href' => '#'],
    ];
@endphp

<x-layouts.app :breadcrumbs="$breadcrumbs">
    <div class="container py-6 px-4 mx-auto">
        <div class="mb-6">
            <x-heading
                variant="small"
                :title="$blueprint['title'] ?? 'Editar Blueprint'"
                :description="__('blueprints::blueprints.edit.description')"
                no-margin />
        </div>



        @include('blueprints::partials.form', [
            'action' => url("/{$adminDir}/blueprints/{$id}"),
            'method' => 'PUT',
            'isEdit' => true,
            'blueprint' => $blueprint,
            'locationSchema' => $locationSchema,
            'fieldTypes' => $fieldTypes,
        ])
    </div>
</x-layouts.app>
