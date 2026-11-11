@props([
    'value' => '',
    'class' => '',
])

<div
    data-slot="tabs-content"
    x-show="activeTab === '{{ $value }}'"
    {{ $attributes->merge(['class' => 'flex-1 outline-none ' . $class]) }}
>
    {{ $slot }}
</div>

