@props([
    'class' => '',
])

<div data-slot="alert-description" {{ $attributes->merge(['class' => "text-muted-foreground in-[[data-slot=alert]:has(>svg)]:col-start-2 text-sm leading-relaxed [&_p]:leading-relaxed {$class}"]) }}>
    {{ $slot }}
</div>
