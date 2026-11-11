/**
 * Modern lightweight top progress bar for page navigation and AJAX transitions.
 * NProgress-style top loading bar for Blade / Alpine navigations.
 */
export class ProgressBar {
    /** @type {HTMLElement|null} */
    element = null;
    progress = 0;
    trickleTimer = null;
    resetTimer = null;
    isRunning = false;

    constructor() {
        if (typeof window === 'undefined') return;
        this.initDOM();
        this.bindEvents();
    }

    initDOM() {
        if (document.getElementById('frnkln-progress-bar')) {
            this.element = document.getElementById('frnkln-progress-bar');
            return;
        }

        const bar = document.createElement('div');
        bar.id = 'frnkln-progress-bar';
        bar.setAttribute('aria-hidden', 'true');

        const peg = document.createElement('div');
        peg.className = 'frnkln-progress-peg';
        bar.appendChild(peg);

        // Append as early as possible
        if (document.body) {
            document.body.appendChild(bar);
        } else {
            document.addEventListener('DOMContentLoaded', () => {
                document.body.appendChild(bar);
            });
        }

        this.element = bar;
    }

    start() {
        if (!this.element) {
            this.initDOM();
        }
        if (!this.element) return;

        if (this.resetTimer) {
            clearTimeout(this.resetTimer);
            this.resetTimer = null;
        }

        this.isRunning = true;
        this.progress = 0.2;

        this.element.style.transition = 'width 200ms cubic-bezier(0.4, 0, 0.2, 1), opacity 150ms ease';
        this.element.style.opacity = '1';
        this.element.style.width = '20%';

        this.startTrickle();
    }

    /**
     * @param {number} percent
     */
    set(percent) {
        if (!this.element) return;
        this.progress = Math.max(0, Math.min(1, percent));
        this.element.style.width = `${Math.round(this.progress * 100)}%`;
    }

    done() {
        if (!this.element || !this.isRunning) return;

        this.stopTrickle();
        this.progress = 1;

        this.element.style.transition = 'width 150ms ease-out, opacity 250ms ease 150ms';
        this.element.style.width = '100%';
        this.element.style.opacity = '0';

        this.resetTimer = setTimeout(() => {
            if (this.element) {
                this.element.style.transition = 'none';
                this.element.style.width = '0%';
            }
            this.isRunning = false;
        }, 450);
    }

    startTrickle() {
        this.stopTrickle();
        this.trickleTimer = setInterval(() => {
            if (!this.isRunning || this.progress >= 0.9) {
                return;
            }
            // Slower increments as progress gets closer to 90%
            const increment = Math.max(0.008, (0.9 - this.progress) * 0.12);
            this.progress += increment;
            if (this.element) {
                this.element.style.width = `${Math.round(this.progress * 100)}%`;
            }
        }, 250);
    }

    stopTrickle() {
        if (this.trickleTimer) {
            clearInterval(this.trickleTimer);
            this.trickleTimer = null;
        }
    }

    bindEvents() {
        // 1. Intercept link clicks
        document.addEventListener('click', (event) => {
            // Ignore if modifier keys or non-left click
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }

            const target = event.target?.closest('a');
            if (!target) return;

            const href = target.getAttribute('href');
            if (!href) return;

            // Ignore in-page anchors, javascript, mailto, tel
            if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
                return;
            }

            // Ignore external target or download links
            if (target.hasAttribute('download') || (target.target && target.target !== '_self')) {
                return;
            }

            // Ignore elements marked explicitly to skip progress
            if (target.hasAttribute('data-no-progress') || target.closest('[data-no-progress]')) {
                return;
            }

            try {
                const url = new URL(target.href, window.location.href);

                // Ignore external domains
                if (url.origin !== window.location.origin) {
                    return;
                }

                // Ignore if only the hash changes on the current URL
                if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash !== window.location.hash) {
                    return;
                }

                // Small microtask delay to confirm the event was not prevented by Alpine / custom JS
                setTimeout(() => {
                    if (!event.defaultPrevented) {
                        this.start();
                    }
                }, 0);
            } catch {
                // Ignore parse errors
            }
        }, true);

        // 2. Intercept form submits
        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!form) return;

            if (form.hasAttribute('data-no-progress') || form.target === '_blank') {
                return;
            }

            setTimeout(() => {
                if (!event.defaultPrevented) {
                    this.start();
                }
            }, 0);
        }, true);

        // 3. Fallback on browser beforeunload
        window.addEventListener('beforeunload', () => {
            this.start();
        });

        // 4. Reset progress bar if page is restored from back/forward cache
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                this.done();
            }
        });

        // 5. Livewire 3/4 integration (if wire:navigate or livewire actions are present)
        document.addEventListener('livewire:navigating', () => {
            this.start();
        });
        document.addEventListener('livewire:navigated', () => {
            this.done();
        });
    }
}

export const progressBar = new ProgressBar();
