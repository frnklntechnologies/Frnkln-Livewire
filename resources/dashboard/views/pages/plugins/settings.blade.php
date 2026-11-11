@props([
    'plugin' => [],
    'pluginId' => '',
    'title' => '',
    'description' => null,
    'form' => [],
])

@php
    $adminDir = \Frnkln\Support\Helpers::adminPrefix();
    $pluginName = $plugin['manifest']['name'] ?? ($title ?: ucfirst($pluginId));
    $pageTitle = $title ?: $pluginName;
    $breadcrumbs = [
        ['title' => __('common.sidebar.settings'), 'href' => url("/{$adminDir}/settings")],
        ['title' => $pageTitle, 'href' => '#'],
    ];
@endphp

<x-layouts.system-settings
    :breadcrumbs="$breadcrumbs"
    :title="$pageTitle"
    :description="$description"
>


    <x-smart-form
        :payload="$form"
        :action="url()->current()"
        method="PUT"
        :submit-text="__('settings.save_changes')" />
</x-layouts.system-settings>
