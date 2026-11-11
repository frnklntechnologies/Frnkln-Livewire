@props([
    'name' => null,
    'id' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'class' => '',
    'containerClass' => '',
    'label' => null,
    'description' => null,
])

@php
    $alpineId = $attributes->get(':id');
    $computedId = $id ?? ($name ? str_replace(['[', ']', '.'], '_', $name) . '_' . uniqid() : null);
    $hasDescription = ! empty($description);
@endphp

<label @if($alpineId) :for="{{ $alpineId }}" @elseif($computedId) for="{{ $computedId }}" @endif class="inline-flex {{ $hasDescription ? 'items-start' : 'items-center' }} gap-2.5 cursor-pointer select-none group/chk {{ $disabled ? 'cursor-not-allowed opacity-50' : '' }} {{ $containerClass }}">
    <div class="relative flex items-center justify-center shrink-0 {{ $hasDescription ? 'mt-0.5' : '' }}">
        <input
            type="checkbox"
            @if($name) name="{{ $name }}" @endif
            @if($computedId) id="{{ $computedId }}" @endif
            value="{{ $value }}"
            @if($checked) checked @endif
            @if($disabled) disabled @endif
            {{ $attributes->whereDoesntStartWith('class') }}
            class="peer sr-only"
        />
        <div
            data-slot="checkbox"
            class="size-4 shrink-0 rounded-[4px] border border-input shadow-xs transition-[color,background-color,border-color,box-shadow] outline-none flex items-center justify-center text-primary-foreground peer-focus-visible:ring-[3px] peer-focus-visible:ring-ring/50 peer-focus-visible:border-ring peer-checked:bg-primary peer-checked:border-primary peer-checked:text-primary-foreground peer-checked:[&>svg]:opacity-100 dark:bg-input/30 dark:peer-checked:bg-primary peer-disabled:cursor-not-allowed peer-disabled:opacity-50 {{ $class }}"
        >
            <x-hugeicons-tick-02 class="size-3.5 opacity-0 transition-opacity stroke-[2.5]" />
        </div>
    </div>
    @if($label || $slot->isNotEmpty())
        <div class="grid gap-0.5 leading-none peer-disabled:opacity-70">
            <span class="text-sm font-medium text-foreground">{{ $label ?? $slot }}</span>
            @if($hasDescription)
                <p class="text-xs font-normal text-muted-foreground leading-normal">{{ $description }}</p>
            @endif
        </div>
    @endif
</label>
