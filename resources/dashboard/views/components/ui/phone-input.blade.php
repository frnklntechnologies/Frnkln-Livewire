@props([
    'name',
    'value' => '',
    'disabled' => false,
    'placeholder' => '(00) 00000-0000',
])

<x-ui.input
    type="tel"
    :name="$name"
    :value="$value"
    :disabled="$disabled"
    :placeholder="$placeholder"
    {{ $attributes }}
/>
