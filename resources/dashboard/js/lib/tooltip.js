const GAP = 8;
const VIEWPORT_PADDING = 8;

let tooltipEl = null;
let activeTarget = null;

function ensureTooltipElement() {
    if (tooltipEl) {
        return tooltipEl;
    }

    tooltipEl = document.createElement('div');
    tooltipEl.setAttribute('role', 'tooltip');
    tooltipEl.className = [
        'pointer-events-none fixed z-[100] max-w-xs rounded-md border border-border bg-popover px-2.5 py-1.5',
        'text-xs font-medium text-popover-foreground shadow-md break-words',
        'opacity-0 transition-opacity duration-100',
    ].join(' ');
    tooltipEl.style.left = '0px';
    tooltipEl.style.top = '0px';
    document.body.appendChild(tooltipEl);

    return tooltipEl;
}

function position(target, placement) {
    const tip = ensureTooltipElement();
    const rect = target.getBoundingClientRect();
    const tipRect = tip.getBoundingClientRect();

    const spaceAbove = rect.top;
    const spaceBelow = window.innerHeight - rect.bottom;
    const spaceRight = window.innerWidth - rect.right;

    let side = placement;
    if (side === 'top' && spaceAbove < tipRect.height + GAP) side = 'bottom';
    else if (side === 'bottom' && spaceBelow < tipRect.height + GAP && spaceAbove > spaceBelow) side = 'top';
    else if (side === 'right' && spaceRight < tipRect.width + GAP) side = 'left';

    let top;
    let left;
    if (side === 'right' || side === 'left') {
        top = rect.top + rect.height / 2 - tipRect.height / 2;
        left = side === 'right' ? rect.right + GAP : rect.left - tipRect.width - GAP;
    } else {
        left = rect.left + rect.width / 2 - tipRect.width / 2;
        top = side === 'top' ? rect.top - tipRect.height - GAP : rect.bottom + GAP;
    }

    left = Math.min(Math.max(VIEWPORT_PADDING, left), window.innerWidth - tipRect.width - VIEWPORT_PADDING);
    top = Math.min(Math.max(VIEWPORT_PADDING, top), window.innerHeight - tipRect.height - VIEWPORT_PADDING);

    tip.style.left = `${left}px`;
    tip.style.top = `${top}px`;
}

function show(target, text, placement) {
    if (!text) {
        return;
    }

    const tip = ensureTooltipElement();
    activeTarget = target;
    tip.textContent = text;
    tip.style.opacity = '0';
    position(target, placement);
    requestAnimationFrame(() => {
        if (activeTarget === target) {
            tip.style.opacity = '1';
        }
    });
}

function hide(target) {
    if (!tooltipEl || (target && activeTarget !== target)) {
        return;
    }

    activeTarget = null;
    tooltipEl.style.opacity = '0';
}

/**
 * Static tooltips without Alpine: any element with data-tooltip="text" (optional data-tooltip-placement).
 * Uses document-level delegation, so it also works for markup injected later (lazy partials, wire:navigate).
 */
export function registerTooltipDelegation() {
    let timer = null;
    let current = null;

    const targetOf = (event) => event.target instanceof Element ? event.target.closest('[data-tooltip]') : null;

    const enter = (event) => {
        const target = targetOf(event);
        if (!target || target === current) {
            return;
        }
        current = target;
        clearTimeout(timer);
        timer = setTimeout(() => show(target, target.dataset.tooltip, target.dataset.tooltipPlacement || 'top'), 120);
    };

    const leave = (event) => {
        const target = targetOf(event);
        if (!target || (event.relatedTarget instanceof Node && target.contains(event.relatedTarget))) {
            return;
        }
        clearTimeout(timer);
        current = null;
        hide(target);
    };

    document.addEventListener('mouseover', enter);
    document.addEventListener('focusin', enter);
    document.addEventListener('mouseout', leave);
    document.addEventListener('focusout', leave);
    document.addEventListener('click', () => {
        clearTimeout(timer);
        if (current) {
            hide(current);
            current = null;
        }
    }, true);
}

/**
 * Alpine directive: x-tooltip="expression" with optional .top (default), .bottom, .right, .left
 * and .delay modifiers. The expression is reactive; empty values disable the tooltip.
 */
export function registerTooltipDirective(Alpine) {
    Alpine.directive('tooltip', (el, { expression, modifiers }, { evaluateLater, effect, cleanup }) => {
        const placement = ['top', 'bottom', 'right', 'left'].find((side) => modifiers.includes(side)) ?? 'top';
        const delay = modifiers.includes('delay') ? 400 : 120;
        // A malformed expression must not abort Alpine's initialisation of the rest of the page.
        let getText;
        try {
            getText = evaluateLater(expression);
        } catch (error) {
            console.warn('x-tooltip: invalid expression', expression, error);
            getText = (receive) => receive(expression);
        }

        let text = '';
        let timer = null;

        effect(() => {
            getText((value) => {
                text = value ? String(value) : '';
                if (activeTarget === el) {
                    text ? show(el, text, placement) : hide(el);
                }
            });
        });

        const onEnter = () => {
            clearTimeout(timer);
            timer = setTimeout(() => show(el, text, placement), delay);
        };
        const onLeave = () => {
            clearTimeout(timer);
            hide(el);
        };

        el.addEventListener('mouseenter', onEnter);
        el.addEventListener('focus', onEnter);
        el.addEventListener('mouseleave', onLeave);
        el.addEventListener('blur', onLeave);
        el.addEventListener('click', onLeave);

        cleanup(() => {
            clearTimeout(timer);
            hide(el);
            el.removeEventListener('mouseenter', onEnter);
            el.removeEventListener('focus', onEnter);
            el.removeEventListener('mouseleave', onLeave);
            el.removeEventListener('blur', onLeave);
            el.removeEventListener('click', onLeave);
        });
    });
}
