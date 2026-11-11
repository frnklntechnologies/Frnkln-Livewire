/**
 * Stacked toast group (Flux Pro "toast.group" parity).
 *
 * Listens to the `toast-show` document event ({ slots: { text, heading }, dataset: { variant, position }, duration })
 * and renders toasts collapsed into a stack that expands on hover. Timers pause while the group is hovered.
 */
const GAP = 12;
const PEEK = 14;
const MAX_VISIBLE = 3;
const MAX_TOASTS = 10;
const DEFAULT_DURATION = 5000;
const EXIT_MS = 200;

export function toastGroup(config = {}) {
    return {
        toasts: [],
        hovered: false,
        alwaysExpanded: Boolean(config.expanded),
        vertical: 'bottom',
        horizontal: 'end',
        nextId: 1,

        init() {
            const parts = String(config.position || 'bottom end').toLowerCase().split(/\s+/);
            this.vertical = parts.includes('top') ? 'top' : 'bottom';
            if (parts.includes('left') || parts.includes('start')) {
                this.horizontal = 'start';
            } else if (parts.includes('center')) {
                this.horizontal = 'center';
            } else {
                this.horizontal = 'end';
            }
        },

        get expanded() {
            return this.alwaysExpanded || this.hovered;
        },

        get containerClasses() {
            const vertical = this.vertical === 'top' ? 'top-4' : 'bottom-4';
            const horizontal = {
                start: 'left-4',
                center: 'left-1/2 -translate-x-1/2',
                end: 'right-4',
            }[this.horizontal];

            return `${vertical} ${horizontal} ${this.toasts.length ? 'pointer-events-auto' : 'pointer-events-none'}`;
        },

        get containerHeight() {
            if (!this.toasts.length) {
                return 0;
            }
            if (this.expanded) {
                return this.offsetFor(this.toasts.length) - GAP;
            }

            return this.heightOf(this.toasts[0]) + Math.min(this.toasts.length - 1, MAX_VISIBLE - 1) * PEEK;
        },

        add(detail = {}) {
            const slots = detail.slots || {};
            const dataset = detail.dataset || {};

            this.toasts.unshift({
                id: this.nextId++,
                heading: slots.heading || '',
                text: slots.text || '',
                variant: dataset.variant || '',
                duration: detail.duration ?? DEFAULT_DURATION,
                height: 0,
                mounted: false,
                removing: false,
                remaining: null,
                startedAt: 0,
                timer: null,
            });

            const toast = this.toasts[0];

            this.toasts.slice(MAX_TOASTS).forEach((old) => this.dismiss(old.id));

            requestAnimationFrame(() => requestAnimationFrame(() => (toast.mounted = true)));

            if (!this.hovered) {
                this.startTimer(toast);
            }
        },

        startTimer(toast) {
            if (!toast.duration || toast.duration <= 0 || toast.removing) {
                return;
            }
            clearTimeout(toast.timer);
            toast.startedAt = Date.now();
            toast.timer = setTimeout(() => this.dismiss(toast.id), toast.remaining ?? toast.duration);
        },

        pause() {
            this.toasts.forEach((toast) => {
                if (toast.timer) {
                    clearTimeout(toast.timer);
                    toast.timer = null;
                    toast.remaining = Math.max((toast.remaining ?? toast.duration) - (Date.now() - toast.startedAt), 600);
                }
            });
        },

        resume() {
            this.toasts.forEach((toast) => {
                if (!toast.timer) {
                    this.startTimer(toast);
                }
            });
        },

        dismiss(id) {
            const toast = this.toasts.find((item) => item.id === id);
            if (!toast || toast.removing) {
                return;
            }
            clearTimeout(toast.timer);
            toast.removing = true;

            setTimeout(() => {
                this.toasts = this.toasts.filter((item) => item.id !== id);
                if (!this.toasts.length) {
                    this.hovered = false;
                }
            }, EXIT_MS);
        },

        heightOf(toast) {
            return toast.height || 56;
        },

        offsetFor(index) {
            let offset = 0;
            for (let i = 0; i < index; i++) {
                offset += this.heightOf(this.toasts[i]) + GAP;
            }

            return offset;
        },

        styleFor(toast, index) {
            const direction = this.vertical === 'bottom' ? -1 : 1;
            const anchor = this.vertical === 'bottom' ? 'bottom: 0;' : 'top: 0;';
            const origin = this.vertical === 'bottom' ? 'bottom center' : 'top center';
            const zIndex = this.toasts.length - index;

            let translate = 0;
            let scale = 1;
            let opacity = 1;
            let height = '';

            if (this.expanded) {
                translate = direction * this.offsetFor(index);
            } else {
                translate = direction * index * PEEK;
                scale = 1 - index * 0.05;
                opacity = index < MAX_VISIBLE ? 1 : 0;
                // Collapsed back toasts take the front toast's height so they peek out evenly.
                if (index > 0) {
                    height = `height: ${this.heightOf(this.toasts[0])}px; overflow: hidden; border-radius: 0.875rem;`;
                }
            }

            if (!toast.mounted) {
                return `${anchor} transform-origin: ${origin}; z-index: ${zIndex}; opacity: 0; transform: translateY(${-direction * 100}%);`;
            }

            if (toast.removing) {
                opacity = 0;
                translate += -direction * 24;
            }

            return `${anchor} ${height} transform-origin: ${origin}; z-index: ${zIndex}; opacity: ${opacity}; transform: translateY(${translate}px) scale(${scale});`;
        },
    };
}
