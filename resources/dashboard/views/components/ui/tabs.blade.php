@props([
    'default' => '',
    'class' => '',
])

<div
    data-slot="tabs"
    x-data="{ activeTab: '{{ $default }}' }"
    {{ $attributes->merge(['class' => 'flex flex-col gap-2 ' . $class]) }}
>
    {{ $slot }}
</div>

