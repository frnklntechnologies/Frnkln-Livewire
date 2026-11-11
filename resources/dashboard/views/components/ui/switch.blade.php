@props([
    'name' => null,
    'id' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'size' => 'default',
    'class' => '',
])

@php
$computedId = $id ?? ($name ? $name . '_' . uniqid() : null);
$isChecked = (bool) $checked;
$rootSizeClasses = $size === 'sm' ? "h-3.5 w-6" : "h-[1.15rem] w-8";
$thumbSizeClasses = $size === 'sm' ? "size-3" : "size-4";
$thumbTranslateChecked = $size === 'sm' ? "translate-x-2.5" : "translate-x-[calc(100%-2px)]";
@endphp

<div
    x-modelable="state"
    x-data="{
        state: {{ $isChecked ? 'true' : 'false' }},
        disabled: {{ $disabled ? 'true' : 'false' }},
        toggle() {
            if (this.disabled) return;
            this.state = !this.state;
            if (this.$refs.hiddenInput) {
                this.$refs.hiddenInput.checked = Boolean(this.state);
                this.$refs.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            this.$dispatch('input', this.state);
            this.$dispatch('change', this.state);
        }
    }"
    {{ $attributes->whereStartsWith(['wire:', 'x-', '@']) }}
    class="inline-flex items-center"
>
    @if($name)
        <input type="hidden" name="{{ $name }}" value="0" />
    @endif
    <input
        type="checkbox"
        x-ref="hiddenInput"
        @if($name) name="{{ $name }}" @endif
        id="{{ $computedId }}"
        value="{{ $value }}"
        class="sr-only"
        :checked="Boolean(state)"
        @change="state = $el.checked; $dispatch('input', state); $dispatch('change', state);"
        @if($isChecked) checked @endif
        @if($disabled) disabled @endif />

    <button
        type="button"
        role="switch"
        :aria-checked="Boolean(state).toString()"
        @click="toggle()"
        :disabled="disabled"
        data-slot="switch"
        data-size="{{ $size }}"
        :class="state ? 'bg-primary' : 'bg-input dark:bg-input/80'"
        class="peer group/switch inline-flex shrink-0 items-center rounded-full border border-transparent shadow-xs transition-all outline-none focus-visible:ring-[3px] focus-visible:border-ring focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer p-0.5 {{ $rootSizeClasses }} {{ $class }}"
        {{ $attributes->whereDoesntStartWith(['class', 'name', 'id', 'value', 'checked', 'disabled', 'size', 'wire:', 'x-', '@']) }}
    >
        <span
            data-slot="switch-thumb"
            :class="state ? '{{ $thumbTranslateChecked }} bg-primary-foreground' : 'translate-x-0 bg-background dark:bg-foreground'"
            class="pointer-events-none block rounded-full ring-0 transition-transform shadow-xs {{ $thumbSizeClasses }}"
        ></span>
    </button>
</div>
