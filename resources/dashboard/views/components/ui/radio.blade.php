@props([
    'name' => null,
    'id' => null,
    'value' => '',
    'checked' => false,
    'disabled' => false,
    'class' => '',
    'label' => null,
    'description' => null,
])

@php
    $computedId = $id ?? ($name ? str_replace(['[', ']', '.'], '_', $name) . '_' . uniqid() : 'rad_' . uniqid());
@endphp

<label @if($computedId) for="{{ $computedId }}" @endif class="inline-flex items-center gap-2 cursor-pointer select-none group/rad {{ $disabled ? 'cursor-not-allowed opacity-50' : '' }}">
    <div class="relative flex items-center justify-center shrink-0">
        <input
            type="radio"
            @if($name) name="{{ $name }}" @endif
            @if($computedId) id="{{ $computedId }}" @endif
            value="{{ $value }}"
            @if($checked) checked @endif
            @if($disabled) disabled @endif
            {{ $attributes->whereDoesntStartWith('class') }}
            class="peer sr-only"
        />
        <div
            data-slot="radio"
            class="size-4 shrink-0 rounded-full border border-input shadow-xs transition-[color,background-color,border-color,box-shadow] outline-none flex items-center justify-center peer-focus-visible:ring-[3px] peer-focus-visible:ring-ring/50 peer-focus-visible:border-ring peer-checked:border-primary peer-checked:[&>div]:scale-100 dark:bg-input/30 peer-disabled:cursor-not-allowed peer-disabled:opacity-50 {{ $class }}"
        >
            <div class="size-2 rounded-full bg-primary scale-0 transition-transform duration-100"></div>
        </div>
    </div>
    @if($label || $slot->isNotEmpty())
        <div class="text-xs font-medium leading-none text-foreground peer-disabled:opacity-70">
            {{ $label ?? $slot }}
            @if($description)
                <p class="text-[11px] font-normal text-muted-foreground mt-0.5">{{ $description }}</p>
            @endif
        </div>
    @endif
</label>

