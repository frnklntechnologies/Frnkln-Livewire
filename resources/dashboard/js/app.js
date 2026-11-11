import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import Sortable from 'sortablejs';
import { progressBar } from './lib/progress-bar.js';
import { richTextEditor } from './lib/tiptap.js';
import { webauthn } from './lib/webauthn.js';
import { http } from './lib/http.js';
import { registerTooltipDirective, registerTooltipDelegation } from './lib/tooltip.js';
import { toastGroup } from './lib/toast.js';
import { registerLazyComponents } from './lib/lazy-components.js';
import { initFormSubmitLoading, setButtonLoading, resetButtonLoading, resetAllLoadingButtons } from './lib/form-loading.js';
import { initAjaxForms } from './lib/ajax-form.js';

// Livewire's script (rendered by @frnklnAssets before this module) exposes Livewire and its bundled Alpine
// and starts them on DOMContentLoaded, which fires only after this module has run.
const { Livewire, Alpine } = window;

Alpine.plugin(collapse);
Alpine.plugin(focus);
registerTooltipDirective(Alpine);
registerTooltipDelegation();
Alpine.data('toastGroup', toastGroup);
registerLazyComponents(Alpine);


// Sidebar Global Store
Alpine.store('sidebar', {
    open: window.innerWidth >= 1024 ? (localStorage.getItem('sidebar_expanded') !== 'false') : false,
    mobileOpen: false,

    toggle() {
        if (window.innerWidth >= 1024) {
            this.open = !this.open;
            localStorage.setItem('sidebar_expanded', this.open ? 'true' : 'false');
        } else {
            this.mobileOpen = !this.mobileOpen;
        }
    },

    closeMobile() {
        this.mobileOpen = false;
    }
});

// Theme & Appearance Global Store (Light, Dark, System)
const getInitialAppearance = () => {
    let mode = localStorage.getItem('appearance') || localStorage.getItem('theme');
    if (!mode) {
        const match = document.cookie.match(/(?:^|;\s*)appearance=([^;]+)/);
        if (match) mode = match[1];
    }
    return mode || 'system';
};

Alpine.store('appearance', {
    current: getInitialAppearance(),

    get isDark() {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        return this.current === 'dark' || (this.current === 'system' && prefersDark);
    },

    init() {
        this.apply();
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
            if (this.current === 'system') {
                this.apply();
            }
        });
    },

    set(mode) {
        this.current = mode;
        try {
            localStorage.setItem('appearance', mode);
            localStorage.setItem('theme', mode);
        } catch (e) {
            console.error('Failed to save appearance to localStorage', e);
        }

        document.cookie = `appearance=${mode};path=/;max-age=31536000;SameSite=Lax`;

        this.apply();
    },

    apply() {
        const isDark = this.isDark;
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    }
});

// Backwards compatibility alias for components calling $store.theme
Alpine.store('theme', Alpine.store('appearance'));

// Re-apply appearance before and after Livewire SPA navigations
document.addEventListener('livewire:navigating', () => {
    Alpine.store('appearance')?.apply();
});
document.addEventListener('livewire:navigated', () => {
    Alpine.store('appearance')?.apply();
});

// MutationObserver to ensure Livewire replaceHtmlAttributes does not strip dark mode
let isApplyingAppearance = false;
const appearanceObserver = new MutationObserver(() => {
    if (isApplyingAppearance) return;
    const store = Alpine.store('appearance');
    if (!store) return;
    const shouldBeDark = store.isDark;
    const isCurrentlyDark = document.documentElement.classList.contains('dark');
    if (shouldBeDark !== isCurrentlyDark) {
        isApplyingAppearance = true;
        document.documentElement.classList.toggle('dark', shouldBeDark);
        document.documentElement.style.colorScheme = shouldBeDark ? 'dark' : 'light';
        isApplyingAppearance = false;
    }
});
appearanceObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

// Global Toast / Notification System (rendered by <x-ui.toast-group>)
window.showToast = function (message, type = 'default', heading = null, options = {}) {
    let variant = type;
    if (variant === 'destructive' || variant === 'error') {
        variant = 'danger';
    } else if (variant === 'default') {
        variant = '';
    }

    const detail = {
        slots: { text: message, heading: heading || '' },
        dataset: { variant: variant || '' },
    };
    if (options.duration !== undefined) {
        detail.duration = options.duration;
    }
    document.dispatchEvent(new CustomEvent('toast-show', { detail }));

    // Dispatch legacy toast-notify for backward compatibility with custom listeners
    window.dispatchEvent(new CustomEvent('toast-notify', {
        detail: { message, type, heading, __bridged: true }
    }));
};
window.$toast = {
    show(message, heading = null, options = {}) {
        window.showToast(message, 'default', heading, options);
    },
    success(message, heading = null, options = {}) {
        window.showToast(message, 'success', heading, options);
    },
    error(message, heading = null, options = {}) {
        window.showToast(message, 'danger', heading, options);
    },
    danger(message, heading = null, options = {}) {
        window.showToast(message, 'danger', heading, options);
    },
    warning(message, heading = null, options = {}) {
        window.showToast(message, 'warning', heading, options);
    },
    info(message, heading = null, options = {}) {
        window.showToast(message, 'info', heading, options);
    },
};

// Bridge external toast-notify events into the toast group
window.addEventListener('toast-notify', (e) => {
    if (e.detail && !e.detail.__bridged) {
        let variant = e.detail.type || 'default';
        if (variant === 'destructive' || variant === 'error') variant = 'danger';
        else if (variant === 'default') variant = '';

        document.dispatchEvent(new CustomEvent('toast-show', {
            detail: {
                slots: { text: e.detail.message, heading: e.detail.heading || '' },
                dataset: { variant: variant }
            }
        }));
    }
});

// Slug Generation Utility
window.generateSlug = function (text) {
    if (!text) return '';
    return text
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s_-]+/g, '-')
        .replace(/^-+|-+$/g, '');
};

// SmartTable Export Utilities
window.exportToCsv = function (filename, columns, rows) {
    const headers = columns.map(c => `"${(c.label || c.name).replace(/"/g, '""')}"`).join(',');
    const dataRows = rows.map(row => {
        return columns.map(col => {
            const val = row[col.name];
            if (val === null || val === undefined) return '""';
            const strVal = typeof val === 'object' ? JSON.stringify(val) : String(val);
            return `"${strVal.replace(/"/g, '""')}"`;
        }).join(',');
    });
    const csvContent = '\uFEFF' + [headers, ...dataRows].join('\r\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', `${filename}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};

window.exportToJson = function (filename, columns, rows) {
    const cleanRows = rows.map(row => {
        const item = {};
        columns.forEach(col => {
            item[col.label || col.name] = row[col.name];
        });
        return item;
    });
    const jsonContent = JSON.stringify(cleanRows, null, 2);
    const blob = new Blob([jsonContent], { type: 'application/json;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', `${filename}.json`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
};

window.Alpine = Alpine;
window.Livewire = Livewire;
window.ProgressBar = progressBar;
window.Sortable = (Sortable && Sortable.default) ? Sortable.default : Sortable;
/**
 * Render an ApexCharts chart, loading the library on first use.
 * Returns a handle immediately; destroy() is safe to call before the chart finished loading.
 */
window.renderApexChart = function (el, options) {
    if (!el) return null;
    const handle = {
        chart: null,
        destroyed: false,
        destroy() {
            this.destroyed = true;
            this.chart?.destroy();
            this.chart = null;
        },
    };
    import('apexcharts').then((module) => {
        if (handle.destroyed) return;
        const Apex = module.default || module;
        handle.chart = new Apex(el, options);
        handle.chart.render();
    });
    return handle;
};
window.loadQRCode = async () => (await import('qrcode')).default;
window.loadFlatpickr = async () => (await import('flatpickr')).default;
window.loadDOMPurify = async () => (await import('dompurify')).default;
window.createCodeEditor = async (...args) => (await import('./lib/codemirror.js')).createCodeEditor(...args);
window.createRichEditor = async (...args) => (await import('./lib/tiptap-editor.js')).createRichEditor(...args);
window.richTextEditor = richTextEditor;
Alpine.data('richTextEditor', richTextEditor);
window.webauthn = webauthn;
window.http = http;
window.setButtonLoading = setButtonLoading;
window.resetButtonLoading = resetButtonLoading;
window.resetAllLoadingButtons = resetAllLoadingButtons;
initFormSubmitLoading();
initAjaxForms();

// Livewire's ESM build already auto-starts on DOMContentLoaded unless @livewireScripts defined
// window.livewireScriptConfig. Starting it twice re-registers Alpine plugins ("Cannot redefine property: $persist").
if (window.livewireScriptConfig !== undefined) {
    Livewire.start();
}
