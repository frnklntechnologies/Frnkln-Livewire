@props([
    'table',
    'stats' => null,
])

<x-layouts.app
    :breadcrumbs="[
        ['title' => __('contacts::contacts.title'), 'href' => route('contacts.index')],
    ]"
>
    <div class="container py-6 px-4 mx-auto">
        <div class="flex items-center justify-between mb-6">
            <x-heading
                variant="small"
                :title="__('contacts::contacts.title')"
                :description="__('contacts::contacts.description')"
                no-margin />
        </div>

        <x-smart-table
            :table="$table"
            wrap-in-card />
    </div>
</x-layouts.app>
