@props([
    'name' => null,
    'id' => null,
    'rows' => 3,
    'class' => '',
])

@php
$hasError = $name && isset($errors) && $errors->has($name);
$computedId = $id ?? $name;
$baseClasses = "border-input placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive dark:bg-input/30 flex field-sizing-content min-h-16 w-full rounded-md border bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50 md:text-sm";
@endphp

<textarea
    @if($name) name="{{ $name }}" @endif
    @if($computedId) id="{{ $computedId }}" @endif
    rows="{{ $rows }}"
    data-slot="textarea"
    @if($hasError) aria-invalid="true" @endif
    {{ $attributes->merge(['class' => "{$baseClasses} {$class}"]) }}
>{{ $slot }}</textarea>
