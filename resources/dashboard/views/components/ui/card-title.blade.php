@props([
    'class' => '',
])

<h3 data-slot="card-title" {{ $attributes->merge(['class' => "text-base font-semibold leading-tight tracking-tight text-foreground {$class}"]) }}>
    {{ $slot }}
</h3>
