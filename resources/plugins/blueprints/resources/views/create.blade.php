@props([
    'locationSchema' => [],
    'fieldTypes' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $breadcrumbs = [
        ['title' => __('blueprints::blueprints.title'), 'href' => url("/{$adminDir}/blueprints")],
        ['title' => __('blueprints::blueprints.create.title'), 'href' => '#'],
    ];
@endphp

<x-layouts.app :breadcrumbs="$breadcrumbs">
    <div class="container py-6 px-4 mx-auto">
        <div class="mb-6">
            <x-heading
                variant="small"
                :title="__('blueprints::blueprints.create.title')"
                :description="__('blueprints::blueprints.create.description')"
                no-margin />
        </div>



        @include('blueprints::partials.form', [
            'action' => url("/{$adminDir}/blueprints"),
            'method' => 'POST',
            'isEdit' => false,
            'locationSchema' => $locationSchema,
            'fieldTypes' => $fieldTypes,
        ])
    </div>
</x-layouts.app>
