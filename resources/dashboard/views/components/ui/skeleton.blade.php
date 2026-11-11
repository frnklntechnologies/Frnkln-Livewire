@props([
    'class' => '',
])

<div
    data-slot="skeleton"
    {{ $attributes->merge(['class' => "bg-accent animate-pulse rounded-md {$class}"]) }}
></div>
