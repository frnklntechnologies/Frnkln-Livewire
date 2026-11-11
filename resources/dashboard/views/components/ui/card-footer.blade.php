@props([
    'variant' => 'default',
    'class' => '',
])

@php
$footerClasses = $variant === 'default'
    ? "flex items-center justify-end gap-2.5 px-1 pt-0.5"
    : "flex items-center px-6 [.border-t]:pt-6";
@endphp

<div data-slot="card-footer" {{ $attributes->merge(['class' => "{$footerClasses} {$class}"]) }}>
    {{ $slot }}
</div>
