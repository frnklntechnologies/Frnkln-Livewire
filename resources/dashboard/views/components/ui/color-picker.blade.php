@props([
    'name' => '',
    'value' => '#64748B',
    'id' => null,
    'showQuickPresets' => true,
    'class' => '',
])

@php
    $inputId = $id ?? ($name ? 'cp_' . $name : 'cp_' . uniqid());
    $currentVal = old($name, $value) ?: '#64748B';
    $presets = [
        ['label' => __('client.color_slate'), 'value' => '#64748B'],
        ['label' => __('client.color_zinc'), 'value' => '#71717A'],
        ['label' => __('client.color_red'), 'value' => '#EF4444'],
        ['label' => __('client.color_rose'), 'value' => '#F43F5E'],
        ['label' => __('client.color_pink'), 'value' => '#EC4899'],
        ['label' => __('client.color_fuchsia'), 'value' => '#D946EF'],
        ['label' => __('client.color_purple'), 'value' => '#A855F7'],
        ['label' => __('client.color_violet'), 'value' => '#8B5CF6'],
        ['label' => __('client.color_indigo'), 'value' => '#6366F1'],
        ['label' => __('client.color_blue'), 'value' => '#3B82F6'],
        ['label' => __('client.color_sky'), 'value' => '#0EA5E9'],
        ['label' => __('client.color_cyan'), 'value' => '#06B6D4'],
        ['label' => __('client.color_teal'), 'value' => '#14B8A6'],
        ['label' => __('client.color_emerald'), 'value' => '#10B981'],
        ['label' => __('client.color_green'), 'value' => '#22C55E'],
        ['label' => __('client.color_lime'), 'value' => '#84CC16'],
        ['label' => __('client.color_amber'), 'value' => '#F59E0B'],
        ['label' => __('client.color_orange'), 'value' => '#F97316'],
    ];
@endphp

<div
    x-data="{
        color: @js($currentVal),
        open: false,
        copied: false,
        presets: @js($presets),

        get contrastColor() {
            let hex = (this.color || '#FFFFFF').replace('#', '');
            if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
            if (hex.length !== 6) return '#FFFFFF';
            const r = parseInt(hex.substring(0, 2), 16);
            const g = parseInt(hex.substring(2, 4), 16);
            const b = parseInt(hex.substring(4, 6), 16);
            const yiq = (r * 299 + g * 587 + b * 114) / 1000;
            return yiq >= 150 ? '#09090B' : '#FFFFFF';
        },

        copyHex() {
            navigator.clipboard.writeText(this.color);
            this.copied = true;
            setTimeout(() => this.copied = false, 1500);
        },

        async openEyeDropper() {
            if (window.EyeDropper) {
                try {
                    const eyeDropper = new window.EyeDropper();
                    const result = await eyeDropper.open();
                    if (result && result.sRGBHex) {
                        this.color = result.sRGBHex.toUpperCase();
                        this.$dispatch('color-changed', { color: this.color });
                    }
                } catch (e) {}
            }
        },

        setColor(hex) {
            this.color = hex.toUpperCase();
            this.$dispatch('color-changed', { color: this.color });
        }
    }"
    class="relative inline-block {{ $class }}"
>
    {{-- Trigger Swatch Button --}}
    <button
        type="button"
        @click="open = !open"
        class="flex items-center gap-2 border bg-card text-foreground px-2.5 py-1.5 rounded-xl text-xs font-mono font-medium hover:bg-accent/60 shadow-2xs cursor-pointer transition-colors"
    >
        <span class="size-5 rounded-lg border border-black/10 shadow-inner shrink-0" :style="'background-color: ' + color"></span>
        <span x-text="color" class="truncate"></span>
    </button>

    {{-- Dropdown Popover --}}
    <div
        x-show="open"
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95" x-cloak
        class="absolute left-0 mt-2 w-64 rounded-2xl border bg-card p-3 shadow-2xl z-50 text-card-foreground space-y-3"
    >
        {{-- Contrast Banner Preview --}}
        <div
            class="h-10 rounded-xl flex items-center justify-between px-3 text-xs font-semibold shadow-inner border border-black/10"
            :style="'background-color: ' + color + '; color: ' + contrastColor"
        >
            <span x-text="color"></span>
            <span class="text-[10px] opacity-80">{{ __('views.ui_color_picker.preview') }}</span>
        </div>

        {{-- Native Picker & Hex Input --}}
        <div class="flex items-center gap-2">
            <input
                type="color"
                x-model="color"
                @input="$dispatch('color-changed', { color })"
                class="size-8 rounded-lg border border-input cursor-pointer bg-transparent p-0.5"
            />
            <input
                type="text"
                x-model="color"
                @input="$dispatch('color-changed', { color })"
                class="flex-1 font-mono uppercase bg-muted/40 border rounded-lg px-2.5 py-1 text-xs outline-none focus:border-primary text-foreground"
            />
            <button
                type="button"
                @click="copyHex()"
                class="p-1.5 rounded-lg border hover:bg-accent text-muted-foreground hover:text-foreground cursor-pointer transition-colors"
                data-tooltip="{{ __('views.ui_color_picker.copy_hex') }}" aria-label="{{ __('views.ui_color_picker.copy_hex') }}"
            >
                <template x-if="!copied">
                    <x-hugeicons-copy-01 class="h-3.5 w-3.5" />
                </template>
                <template x-if="copied">
                    <x-hugeicons-tick-02 class="h-3.5 w-3.5 text-emerald-500" />
                </template>
            </button>
            <template x-if="window.EyeDropper">
                <button
                    type="button"
                    @click="openEyeDropper()"
                    class="p-1.5 rounded-lg border hover:bg-accent text-muted-foreground hover:text-foreground cursor-pointer transition-colors"
                    data-tooltip="{{ __('views.ui_color_picker.eyedropper') }}" aria-label="{{ __('views.ui_color_picker.eyedropper') }}"
                >
                    <x-hugeicons-color-picker class="h-3.5 w-3.5" />
                </button>
            </template>
        </div>

        {{-- 18 Presets Swatches --}}
        <div>
            <span class="text-[10px] font-semibold text-muted-foreground uppercase tracking-wider block mb-1.5">{{ __('views.ui_color_picker.color_palette') }}</span>
            <div class="grid grid-cols-6 gap-1.5">
                <template x-for="p in presets" :key="p.value">
                    <button
                        type="button"
                        @click="setColor(p.value)"
                        x-tooltip="p.label + ' (' + p.value + ')'" :aria-label="p.label + ' (' + p.value + ')'"
                        :class="color.toUpperCase() === p.value.toUpperCase() ? 'ring-2 ring-primary ring-offset-2' : ''"
                        class="size-7 rounded-lg border border-black/10 cursor-pointer hover:scale-110 transition-transform shadow-2xs"
                        :style="'background-color: ' + p.value"
                    ></button>
                </template>
            </div>
        </div>
    </div>

    {{-- Hidden Input for form submission --}}
    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" :value="color" />
</div>

