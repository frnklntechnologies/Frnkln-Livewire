@props([
    'for' => null,
    'class' => '',
])

<label
    @if($for) for="{{ $for }}" @endif
    {{ $attributes->merge(['class' => "text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70 text-foreground select-none inline-block {$class}"]) }}
>
    {{ $slot }}
</label>
