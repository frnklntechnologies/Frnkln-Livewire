@props([
    'variant' => 'default',
    'class' => '',
])

@php
$baseClasses = $variant === 'default'
    ? "flex flex-col gap-1.5 px-3 sm:px-3 pt-2.5 pb-0 has-data-[slot=card-action]:grid has-data-[slot=card-action]:grid-cols-[1fr_auto] has-data-[slot=card-action]:items-center"
    : "@container/card-header grid auto-rows-min grid-rows-[auto_auto] items-start gap-2 px-6 has-data-[slot=card-action]:grid-cols-[1fr_auto] [.border-b]:pb-6";
@endphp

<div data-slot="card-header" {{ $attributes->merge(['class' => "{$baseClasses} {$class}"]) }}>
    {{ $slot }}
</div>
