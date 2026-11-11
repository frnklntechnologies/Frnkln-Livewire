@props([
    'name' => '',
    'id' => null,
    'value' => [],
    'suggestions' => [],
    'placeholder' => __('client.tags_placeholder'),
    'disabled' => false,
    'class' => '',
])

@php
    $initialTags = is_array($value) ? $value : (is_string($value) ? json_decode($value, true) ?: array_filter(array_map('trim', explode(',', $value))) : []);
    $resolvedTags = old($name, $initialTags) ?: [];
    $hasError = $name && isset($errors) && $errors->has($name);
    $computedId = $id ?? ($name ? 'tags_' . str_replace(['[', ']', '.'], '_', $name) : null);
    $suggestionsList = collect($suggestions)->map(function($s) {
        return is_string($s) ? $s : (is_array($s) ? ($s['name'] ?? $s['label'] ?? '') : ($s->name ?? $s->label ?? ''));
    })->filter()->values()->all();
@endphp

<div
    class="relative flex flex-wrap items-center gap-1.5 w-full min-h-9 rounded-md border border-input bg-transparent dark:bg-input/30 px-2.5 py-1 text-sm shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-ring/50 focus-within:ring-[3px] outline-none cursor-text @if($hasError) aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40 aria-invalid:border-destructive @endif {{ $class }}"
    @if($hasError) aria-invalid="true" @endif
    @click="$refs.tagInput && $refs.tagInput.focus()"
    x-data="{
        tags: {{ Js::from(array_values($resolvedTags)) }},
        availableSuggestions: {{ Js::from($suggestionsList) }},
        input: '',
        openSuggestions: false,
        selectedIndex: -1,
        disabled: @js($disabled),

        get filteredSuggestions() {
            if (!this.input.trim()) return [];
            const q = this.input.toLowerCase().trim();
            return this.availableSuggestions.filter(s => 
                s.toLowerCase().includes(q) && !this.tags.includes(s)
            );
        },

        addTag(val) {
            if (this.disabled) return;
            const tagVal = (val || this.input).trim().replace(/,/g, '');
            if (tagVal && !this.tags.includes(tagVal)) {
                this.tags.push(tagVal);
                this.input = '';
                this.openSuggestions = false;
                this.selectedIndex = -1;
            }
        },

        removeTag(index) {
            if (this.disabled) return;
            this.tags.splice(index, 1);
        },

        handleKeyDown(e) {
            if (this.disabled) return;

            if (this.openSuggestions && this.filteredSuggestions.length > 0) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    this.selectedIndex = (this.selectedIndex + 1) % this.filteredSuggestions.length;
                    return;
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    this.selectedIndex = (this.selectedIndex - 1 + this.filteredSuggestions.length) % this.filteredSuggestions.length;
                    return;
                } else if (e.key === 'Enter' && this.selectedIndex >= 0) {
                    e.preventDefault();
                    this.addTag(this.filteredSuggestions[this.selectedIndex]);
                    return;
                }
            }

            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                this.addTag();
            } else if (e.key === 'Backspace' && !this.input && this.tags.length > 0) {
                this.removeTag(this.tags.length - 1);
            } else if (e.key === 'Escape') {
                this.openSuggestions = false;
            }
        }
    }"
    @click.outside="openSuggestions = false"
>
    <template x-for="(tag, index) in tags" :key="index">
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-border/80 bg-secondary text-secondary-foreground text-xs font-medium shadow-2xs">
            <span x-text="tag"></span>
            <button
                type="button"
                @click.stop="removeTag(index)"
                :disabled="disabled"
                class="rounded-full outline-none hover:bg-muted p-0.5 text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
            >
                <x-hugeicons-cancel-01 class="h-3 w-3" />
            </button>
        </span>
    </template>

    <div class="relative flex-1 min-w-[120px]">
        <input
            type="text"
            x-ref="tagInput"
            @if($computedId) id="{{ $computedId }}" @endif
            x-model="input"
            :disabled="disabled"
            @input="openSuggestions = true; selectedIndex = -1"
            @keydown="handleKeyDown($event)"
            @blur="setTimeout(() => { if (!openSuggestions) addTag(); }, 150)"
            :placeholder="tags.length === 0 ? '{{ $placeholder }}' : ''"
            class="w-full bg-transparent border-0 outline-none text-sm text-foreground placeholder:text-muted-foreground px-1 py-0.5 h-6 disabled:cursor-not-allowed disabled:opacity-50" />

        {{-- Auto-complete dropdown --}}
        <template x-if="openSuggestions && filteredSuggestions.length > 0">
            <ul class="absolute z-50 left-0 top-full mt-1.5 w-60 max-h-48 overflow-y-auto rounded-md border border-border bg-popover text-popover-foreground shadow-md p-1 outline-none text-xs">
                <template x-for="(sug, sIdx) in filteredSuggestions" :key="sug">
                    <li
                        @mousedown.prevent="addTag(sug)"
                        :class="selectedIndex === sIdx ? 'bg-accent text-accent-foreground' : 'hover:bg-accent/60'"
                        class="px-2.5 py-1.5 rounded-sm cursor-pointer flex items-center justify-between"
                    >
                        <span x-text="sug"></span>
                        <x-hugeicons-plus-sign class="h-3 w-3 opacity-50" />
                    </li>
                </template>
            </ul>
        </template>
    </div>

    {{-- Hidden inputs for form submit --}}
    @if($name)
        <template x-for="tag in tags" :key="tag">
            <input type="hidden" name="{{ $name }}[]" :value="tag">
        </template>
    @endif
</div>
