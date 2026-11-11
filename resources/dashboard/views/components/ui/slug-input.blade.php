@props([
    'name',
    'value' => '',
    'source' => null,
    'prefix' => null,
    'autoSync' => true,
    'placeholder' => 'slug',
    'disabled' => false,
    'readonly' => false,
    'class' => '',
])

@php
$hasError = $name && isset($errors) && $errors->has($name);
$computedId = $attributes->get('id', $name);
@endphp

<div
    x-data="{
        slug: @js($value ?? ''),
        isAutoSync: @js($autoSync && empty($value)),
        sourceField: @js($source),

        init() {
            if (this.sourceField) {
                const el = document.querySelector(`[name='${this.sourceField}']`);
                if (el) {
                    el.addEventListener('input', (e) => {
                        if (this.isAutoSync && window.generateSlug) {
                            this.slug = window.generateSlug(e.target.value);
                        }
                    });
                }
            }
        },

        regenerate() {
            if (this.sourceField) {
                const el = document.querySelector(`[name='${this.sourceField}']`);
                if (el && window.generateSlug) {
                    this.slug = window.generateSlug(el.value);
                    this.isAutoSync = true;
                }
            }
        }
    }"
    @click="$refs.slugInput && $refs.slugInput.focus()"
    class="relative flex items-center w-full h-9 rounded-md border border-input bg-transparent dark:bg-input/30 shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-ring/50 focus-within:ring-[3px] outline-none cursor-text @if($hasError) aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive @endif {{ $class }}"
    @if($hasError) aria-invalid="true" @endif
>
    @if($prefix)
        <span class="inline-flex items-center px-3 border-r border-input font-mono text-xs text-muted-foreground select-none bg-muted/40 h-full rounded-l-md cursor-default shrink-0">
            {{ $prefix }}
        </span>
    @endif

    <input
        type="text"
        name="{{ $name }}"
        id="{{ $computedId }}"
        x-ref="slugInput"
        x-model="slug"
        @input="isAutoSync = false"
        placeholder="{{ $placeholder }}"
        @disabled($disabled)
        @readonly($readonly)
        class="flex-1 min-w-0 bg-transparent px-3 py-1 text-sm font-mono placeholder:text-muted-foreground outline-none focus:outline-hidden disabled:cursor-not-allowed disabled:opacity-50 h-full"
        {{ $attributes->whereDoesntStartWith(['class', 'name', 'id', 'value', 'placeholder', 'disabled', 'readonly']) }}
    />

    @if($source)
        <button
            type="button"
            @click.stop="regenerate()"
            data-tooltip="{{ __('views.ui_slug_input.generate_from_title') }}" aria-label="{{ __('views.ui_slug_input.generate_from_title') }}"
            class="h-7 w-7 mr-1.5 inline-flex items-center justify-center rounded-md text-muted-foreground hover:text-foreground hover:bg-muted/80 transition-colors cursor-pointer shrink-0"
        >
            <x-hugeicons-magic-wand-01 class="h-3.5 w-3.5" />
        </button>
    @endif
</div>
