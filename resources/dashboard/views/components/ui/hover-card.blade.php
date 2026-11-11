@props([
    'align' => 'auto',
    'side' => 'auto',
    'width' => 'w-80',
    'contentClasses' => 'rounded-md border border-border bg-popover p-4 text-popover-foreground shadow-md outline-hidden',
    'class' => '',
    'delay' => 120,
    'closeDelay' => 200,
])

@php
$approxWidth = match($width) {
    'w-64' => 256,
    'w-72' => 288,
    'w-80' => 320,
    'w-96' => 384,
    default => 320,
};
@endphp

<div
    x-data="{
        open: false,
        top: 0,
        left: 0,
        openTimeout: null,
        closeTimeout: null,
        mouseenter() {
            clearTimeout(this.closeTimeout);
            this.openTimeout = setTimeout(() => {
                this.updatePos();
                this.open = true;
                this.$nextTick(() => this.updatePos());
            }, {{ (int) $delay }});
        },
        mouseleave() {
            clearTimeout(this.openTimeout);
            this.closeTimeout = setTimeout(() => {
                this.open = false;
            }, {{ (int) $closeDelay }});
        },
        updatePos() {
            if (!this.$refs.trigger) return;
            const triggerRect = this.$refs.trigger.getBoundingClientRect();
            const panel = this.$refs.panel;
            const w = panel ? panel.offsetWidth : {{ $approxWidth }};
            const h = panel ? panel.offsetHeight : 180;

            const spaceBelow = window.innerHeight - triggerRect.bottom;
            const spaceAbove = triggerRect.top;

            if (spaceBelow < (h + 12) && spaceAbove > (h + 12)) {
                this.top = Math.max(8, triggerRect.top - h - 6);
            } else {
                this.top = Math.min(window.innerHeight - h - 8, triggerRect.bottom + 6);
            }

            let mode = '{{ $align }}';
            let l = triggerRect.left;

            if (mode === 'center') {
                l = triggerRect.left + (triggerRect.width / 2) - (w / 2);
            } else if (mode === 'end' || mode === 'right') {
                l = triggerRect.right - w;
            } else if (mode === 'start' || mode === 'left') {
                l = triggerRect.left;
            } else {
                l = triggerRect.left;
                if (l + w > window.innerWidth - 12) {
                    l = triggerRect.right - w;
                }
            }

            if (l + w > window.innerWidth - 12) {
                l = window.innerWidth - w - 12;
            }
            if (l < 12) {
                l = 12;
            }

            this.left = Math.round(l);
        }
    }"
    @scroll.window="if(open) open = false"
    @resize.window="if(open) open = false"
    @keydown.escape.window="if(open) open = false"
    class="relative inline-block {{ $class }}"
>
    <div
        x-ref="trigger"
        @mouseenter="mouseenter()"
        @mouseleave="mouseleave()"
        class="inline-flex cursor-pointer"
    >
        {{ $trigger }}
    </div>

    <template x-teleport="body">
        <div
            x-ref="panel"
            x-show="open"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            @mouseenter="clearTimeout(closeTimeout)"
            @mouseleave="mouseleave()"
            class="fixed z-50 {{ $width }} {{ $contentClasses }} text-left"
            :style="`top: ${top}px; left: ${left}px; display: ${open ? 'block' : 'none'};`"
        >
            {{ $content ?? $slot }}
        </div>
    </template>
</div>

