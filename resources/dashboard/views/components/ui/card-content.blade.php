@props([
    'variant' => 'default',
    'class' => '',
])

@php
$hasCustomPadding = (bool) preg_match('/\bp(-\w+)?\b/', $class);
$defaultPadding = $hasCustomPadding ? '' : 'p-5 sm:p-6';

$contentClasses = match($variant) {
    'compact' => "relative rounded-xl border border-border/80 bg-card text-card-foreground shadow-2xs " . ($hasCustomPadding ? '' : 'p-3.5'),
    'flat' => $hasCustomPadding ? '' : "px-6",
    'ghost' => "p-0",
    default => "relative rounded-xl border border-border/80 bg-card text-card-foreground shadow-2xs {$defaultPadding}",
};
@endphp

<div data-slot="card-content" {{ $attributes->merge(['class' => "{$contentClasses} {$class}"]) }}>
    {{ $slot }}
</div>
