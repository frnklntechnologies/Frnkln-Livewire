@props([
    'class' => '',
])

<p data-slot="card-description" {{ $attributes->merge(['class' => "text-muted-foreground text-xs sm:text-sm {$class}"]) }}>
    {{ $slot }}
</p>
