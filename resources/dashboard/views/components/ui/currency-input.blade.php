@props([
    'name',
    'value' => null,
    'currencyPrefix' => 'R$',
    'disabled' => false,
    'placeholder' => '0,00',
])

<div class="relative flex items-center w-full rounded-md border border-input bg-transparent shadow-xs transition-colors focus-within:ring-1 focus-within:ring-ring">
    <span class="inline-flex items-center px-3 border-r border-input font-medium text-xs text-muted-foreground select-none bg-muted/40 h-9 rounded-l-md">
        {{ $currencyPrefix }}
    </span>
    <input
        type="number"
        step="0.01"
        name="{{ $name }}"
        id="{{ $attributes->get('id', $name) }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        @disabled($disabled)
        class="flex-1 bg-transparent px-3 py-1 text-sm placeholder:text-muted-foreground focus:outline-hidden disabled:cursor-not-allowed disabled:opacity-50 h-9"
        {{ $attributes->whereDoesntStartWith(['class', 'name', 'id', 'value', 'placeholder', 'disabled', 'step', 'type']) }}
    />
</div>
