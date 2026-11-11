@props([
    'align' => 'auto',
    'width' => 'w-48',
    'contentClasses' => 'py-1 bg-popover text-popover-foreground rounded-md border border-border shadow-md',
    'class' => '',
    'teleport' => false,
    'margin' => 'mt-2',
])

@php
$approxWidth = match($width) {
    'w-36' => 144,
    'w-40' => 160,
    'w-44' => 176,
    'w-48' => 192,
    'w-56' => 224,
    'w-64' => 256,
    default => 192,
};
@endphp

@if($teleport)
<div
    x-data="{
        open: false,
        top: 0,
        left: 0,
        panel: null,
        toggle() {
            if (this.open) {
                this.open = false;
                return;
            }
            this.updatePos();
            this.open = true;
            // Re-position with the menu's real height once it is rendered (it varies per menu).
            this.$nextTick(() => this.updatePos());
        },
        updatePos() {
            const rect = this.$refs.trigger.getBoundingClientRect();
            const w = {{ $approxWidth }};
            const gap = 6;
            const height = (this.panel && this.panel.offsetHeight) || 180;
            const spaceBelow = window.innerHeight - rect.bottom;
            // Open upwards only when it does not fit below and there is more room above.
            if (spaceBelow < height + gap + 10 && rect.top > spaceBelow) {
                this.top = Math.max(10, rect.top - height - gap);
            } else {
                this.top = rect.bottom + gap;
            }

            let mode = '{{ $align }}';
            if (mode === 'auto') {
                if (rect.left + w > window.innerWidth - 12) {
                    mode = 'right';
                } else if (rect.right - w < 12) {
                    mode = 'left';
                } else {
                    mode = (rect.left < window.innerWidth / 2) ? 'left' : 'right';
                }
            }

            if (mode === 'end' || mode === 'right') {
                if (rect.right - w < 10 && rect.left + w <= window.innerWidth - 10) {
                    this.left = Math.max(10, rect.left);
                } else {
                    this.left = Math.max(10, rect.right - w);
                }
            } else if (mode === 'center') {
                this.left = Math.max(10, rect.left + (rect.width / 2) - (w / 2));
            } else {
                if (rect.left + w > window.innerWidth - 10 && rect.right - w >= 10) {
                    this.left = Math.max(10, rect.right - w);
                } else {
                    this.left = Math.min(window.innerWidth - w - 10, Math.max(10, rect.left));
                }
            }
        }
    }"
    @scroll.window="if(open) open = false"
    @resize.window="if(open) open = false"
    class="relative inline-block text-left {{ $class }}"
>
    <div x-ref="trigger" @click="toggle()" class="cursor-pointer">
        {{ $trigger }}
    </div>

    <template x-teleport="body">
        <div
            x-show="open"
            x-init="panel = $el"
            @click.outside="open = false"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="fixed z-50 {{ $width }} rounded-md shadow-lg"
            :style="`top: ${top}px; left: ${left}px; display: ${open ? 'block' : 'none'};`"
            @click="open = false"
        >
            <div class="rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md min-w-32">
                {{ $content ?? $slot }}
            </div>
        </div>
    </template>
</div>
@else
<div
    x-data="{
        open: false,
        placement: '{{ $align }}',
        updatePlacement() {
            const rect = this.$el.getBoundingClientRect();
            const approxW = {{ $approxWidth }};
            const pref = '{{ $align }}';

            if (pref === 'auto') {
                if (rect.left + approxW > window.innerWidth - 12) {
                    this.placement = 'right';
                } else if (rect.right - approxW < 12) {
                    this.placement = 'left';
                } else {
                    this.placement = (rect.left < window.innerWidth / 2) ? 'left' : 'right';
                }
            } else if (pref === 'left' || pref === 'start') {
                if (rect.left + approxW > window.innerWidth - 12 && rect.right - approxW >= 12) {
                    this.placement = 'right';
                } else {
                    this.placement = 'left';
                }
            } else if (pref === 'right' || pref === 'end') {
                if (rect.right - approxW < 12 && rect.left + approxW <= window.innerWidth - 12) {
                    this.placement = 'left';
                } else {
                    this.placement = 'right';
                }
            } else {
                this.placement = pref;
            }
        },
        toggle() {
            if (!this.open) {
                this.updatePlacement();
            }
            this.open = !this.open;
        }
    }"
    @click.outside="open = false"
    @close.stop="open = false"
    @resize.window="if(open) updatePlacement()"
    class="relative inline-block text-left {{ $class }}"
>
    <div @click="toggle()" class="cursor-pointer">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-50 {{ $margin }} {{ $width }} rounded-md shadow-lg"
        :class="{
            'ltr:origin-top-left rtl:origin-top-right start-0': placement === 'left' || placement === 'start',
            'ltr:origin-top-right rtl:origin-top-left end-0': placement === 'right' || placement === 'end',
            'origin-top start-1/2 -translate-x-1/2': placement === 'center',
            'origin-top': placement === 'top'
        }" x-cloak
        @click="open = false"
    >
        <div class="rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md min-w-32">
            {{ $content ?? $slot }}
        </div>
    </div>
</div>
@endif
