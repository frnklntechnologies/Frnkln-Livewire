import { http } from './http.js';
import { setButtonLoading, resetButtonLoading } from './form-loading.js';

/**
 * Dashboard forms never reload the browser. Every form inside `[data-ajax-scope]` (the dashboard layout)
 * or marked `data-ajax-form` is handled here:
 *
 * - POST/PUT/PATCH/DELETE forms are sent in the background. The server side is
 *   App\Http\Middleware\AjaxFormResponse, which turns the controller's "redirect with flash" into JSON.
 *   - Redirect to another dashboard page → SPA navigation (Livewire.navigate), then the toast.
 *   - Redirect back to the same page → the page is re-rendered in place (Livewire.navigate keeping the
 *     scroll), so lists, counters and statuses reflect the change; inside `[data-ajax-forms]` (settings
 *     pages) or on forms marked `data-ajax-stay` nothing is re-rendered, only the toast is shown, unless
 *     the form is marked `data-ajax-refresh` (it changes something the page lists).
 *   - Validation errors → shown under the fields, plus an error toast.
 *   - File downloads → saved without leaving the page.
 * - GET forms (filters, searches) navigate with Livewire.navigate.
 * - Forms submitted from code with `form.submit()` go through the same path.
 *
 * Opt out with `data-no-ajax` (logout, language switch...). Submits already prevented by other handlers
 * (Alpine `@submit.prevent`, custom fetch logic) are left alone. Redirects that leave the dashboard
 * (another first path segment, e.g. the public site) use a normal browser navigation.
 */

const ERROR_ATTR = 'data-ajax-error';

const message = (key, fallback) => window.frnklnI18n?.[key] || fallback;

function isAjaxForm(form) {
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-ajax')) {
        return false;
    }

    if (form.target && form.target !== '_self') {
        return false;
    }

    return form.hasAttribute('data-ajax-form') || form.closest('[data-ajax-scope], [data-ajax-forms]') !== null;
}

function formMethod(form) {
    return (form.getAttribute('method') || 'GET').toUpperCase();
}

function staysOnPage(form) {
    if (form.hasAttribute('data-ajax-refresh')) {
        return false;
    }

    return form.hasAttribute('data-ajax-stay') || form.closest('[data-ajax-forms]') !== null;
}

function clearErrors(form) {
    form.querySelectorAll(`[${ERROR_ATTR}]`).forEach((node) => node.remove());
    form.querySelectorAll('[aria-invalid="true"][data-ajax-invalid]').forEach((field) => {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('data-ajax-invalid');
    });
}

/** `settings.site_title` → `settings[site_title]`, the name the input uses in the form. */
function fieldName(key) {
    const [first, ...rest] = key.split('.');

    return first + rest.map((part) => `[${part}]`).join('');
}

function showErrors(form, errors) {
    Object.entries(errors || {}).forEach(([key, messages]) => {
        const name = CSS.escape(fieldName(key));
        const field = form.querySelector(`[name="${name}"], [name="${name}[]"]`);
        if (!field) {
            return;
        }

        if (field.type !== 'hidden') {
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('data-ajax-invalid', '');
        }

        const note = document.createElement('p');
        note.setAttribute(ERROR_ATTR, '');
        note.className = 'text-xs text-destructive mt-1';
        note.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        (field.parentElement || form).appendChild(note);
    });
}

function toUrl(url) {
    try {
        return new URL(url, window.location.href);
    } catch {
        return null;
    }
}

function samePage(url) {
    const target = toUrl(url);

    return !target || (target.origin === window.location.origin && target.pathname === window.location.pathname);
}

/** Dashboard pages share the first path segment (the admin prefix); anything else is another app. */
function insideDashboard(url) {
    const target = toUrl(url);
    const section = (path) => path.split('/').filter(Boolean)[0] || '';

    return !!target && target.origin === window.location.origin && section(target.pathname) === section(window.location.pathname);
}

function toastAfterNavigation(text, type) {
    if (!text) {
        return;
    }

    document.addEventListener('livewire:navigated', () => window.showToast?.(text, type), { once: true });
}

function navigate(url, { preserveScroll = false } = {}) {
    if (window.Livewire?.navigate && insideDashboard(url)) {
        window.Livewire.navigate(url, { preserveScroll });
    } else {
        window.location.assign(url);
    }
}

async function downloadFrom(response) {
    const disposition = response.headers.get('content-disposition') || '';
    const name = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposition)?.[1] || 'download';
    const url = URL.createObjectURL(await response.blob());
    const link = Object.assign(document.createElement('a'), { href: url, download: decodeURIComponent(name) });
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function navigateWithQuery(form, submitter) {
    const target = toUrl(form.getAttribute('action') || window.location.href) || new URL(window.location.href);
    const params = new URLSearchParams();
    new FormData(form, submitter || undefined).forEach((value, key) => {
        if (typeof value === 'string') {
            params.append(key, value);
        }
    });
    target.search = params.toString();
    navigate(target.toString());
}

function handleSaved(form, data) {
    const type = data.type || 'success';

    if (data.reload) {
        // The flash stays in the session: the next page render shows it.
        navigate(data.redirect || window.location.href, { preserveScroll: samePage(data.redirect || '') });
        return;
    }

    if (data.redirect && !samePage(data.redirect)) {
        toastAfterNavigation(data.message, type);
        navigate(data.redirect);
        return;
    }

    form.dispatchEvent(new CustomEvent('ajax-form-saved', { bubbles: true, detail: data }));

    if (staysOnPage(form) || !window.Livewire?.navigate) {
        if (data.message) {
            window.showToast?.(data.message, type);
        }
        return;
    }

    toastAfterNavigation(data.message, type);
    navigate(data.redirect || window.location.href, { preserveScroll: true });
}

async function submit(form, submitter) {
    if (form.getAttribute('aria-busy') === 'true') {
        return;
    }

    const body = new FormData(form, submitter || undefined);
    const button = submitter || form.querySelector('button[type="submit"], input[type="submit"]');

    form.setAttribute('aria-busy', 'true');
    if (button) {
        setButtonLoading(button);
    }
    clearErrors(form);

    try {
        const response = await http.raw(form.getAttribute('action') || window.location.href, {
            method: 'POST',
            body,
            // Same request a browser form would make (controllers keep their redirect branch, validation
            // errors come back through the session); only X-Ajax-Form tells the middleware to answer in JSON.
            headers: { 'X-Ajax-Form': '1', Accept: 'text/html,application/xhtml+xml', 'X-Requested-With': '' },
        });
        const contentType = response.headers.get('content-type') || '';

        if (contentType.includes('application/json')) {
            const data = await response.json().catch(() => ({}));

            if (response.status === 422) {
                showErrors(form, data.errors);
                window.showToast?.(data.message || message('validation_failed', 'Please check the highlighted fields.'), 'danger');
                return;
            }

            if (!response.ok) {
                if (![419, 429].includes(response.status)) {
                    window.showToast?.(data.message || message('request_failed', 'Something went wrong. Please try again.'), 'danger');
                }
                return;
            }

            handleSaved(form, data);
            return;
        }

        if (response.ok && /attachment/i.test(response.headers.get('content-disposition') || '')) {
            await downloadFrom(response);
            return;
        }

        if (response.ok) {
            // The action answered with a page instead of a redirect: show the current page again.
            navigate(window.location.href, { preserveScroll: true });
            return;
        }

        if (![419, 429].includes(response.status)) {
            window.showToast?.(message('request_failed', 'Something went wrong. Please try again.'), 'danger');
        }
    } catch {
        window.showToast?.(message('request_failed', 'Something went wrong. Please try again.'), 'danger');
    } finally {
        form.removeAttribute('aria-busy');
        if (button) {
            resetButtonLoading(button);
        }
        form.dispatchEvent(new CustomEvent('ajax-form-done', { bubbles: true }));
    }
}

/**
 * Entry point shared by real submit events and `form.submit()` calls.
 */
function handle(form, submitter) {
    if (formMethod(form) === 'GET') {
        navigateWithQuery(form, submitter);
    } else {
        submit(form, submitter);
    }
}

export function initAjaxForms() {
    if (typeof window === 'undefined') return;

    // Bubble phase: Alpine / inline handlers on the form run first and may prevent the submit.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !isAjaxForm(form)) {
            return;
        }

        event.preventDefault();
        handle(form, event.submitter);
    });

    // `form.submit()` skips the submit event (hidden delete forms, auto-submitting toggles...).
    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function submitInBackground() {
        if (isAjaxForm(this)) {
            handle(this, null);
            return;
        }

        nativeSubmit.call(this);
    };
}
