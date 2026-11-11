@props([
    'variant' => 'default',
    'class' => '',
])

@php
$variants = [
    'default' => "bg-muted dark:bg-muted/20 rounded-2xl border border-border/20 p-1 gap-3 shadow-2xs",
    'flat' => "bg-card dark:bg-neutral-900/30 rounded-xl border py-6 gap-6 shadow-sm",
    'ghost' => "border-none bg-transparent shadow-none p-0 gap-4",
];
$variantClass = $variants[$variant] ?? $variants['default'];
@endphp

<div data-slot="card" data-variant="{{ $variant }}" {{ $attributes->merge(['class' => "text-card-foreground flex flex-col transition-colors {$variantClass} {$class}"]) }}>
    {{ $slot }}
</div>
