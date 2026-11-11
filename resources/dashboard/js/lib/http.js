const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Thin fetch wrapper for dashboard endpoints: sends the CSRF token and JSON headers,
 * encodes plain-object bodies as JSON, and throws an HttpError for non-2xx responses.
 */
export class HttpError extends Error {
    constructor(response, data) {
        super(data?.message || response.statusText || 'Request failed');
        this.name = 'HttpError';
        this.status = response.status;
        this.data = data;
        this.response = response;
    }
}

const message = (key, fallback) => window.frnklnI18n?.[key] || fallback;

/**
 * Shows the standard toast for session expiry / rate limiting.
 */
function notifyStatus(status, background) {
    if (background) {
        return;
    }
    if (status === 419) {
        window.showToast?.(message('session_expired', 'Your session has expired. Please reload the page.'), 'warning');
    } else if (status === 429) {
        window.showToast?.(message('too_many_requests', 'Too many requests. Please wait a moment.'), 'warning');
    }
}

async function parse(response) {
    const type = response.headers.get('content-type') || '';
    if (response.status === 204) return null;

    return type.includes('application/json') ? response.json() : response.text();
}

export async function request(url, { method = 'GET', body, headers = {}, signal, background = false } = {}) {
    const isForm = body instanceof FormData;
    const init = {
        method,
        signal,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(method !== 'GET' ? { 'X-CSRF-TOKEN': csrfToken() } : {}),
            ...(background ? { 'X-Background-Poll': 'true' } : {}),
            ...(body !== undefined && !isForm ? { 'Content-Type': 'application/json' } : {}),
            ...headers,
        },
    };
    if (body !== undefined) {
        init.body = isForm || typeof body === 'string' ? body : JSON.stringify(body);
    }

    const response = await fetch(url, init);
    const data = await parse(response);

    if (!response.ok) {
        notifyStatus(response.status, background);
        throw new HttpError(response, data);
    }

    return data;
}

/**
 * Drop-in replacement for fetch(): same Response contract (res.ok, res.json(), res.blob()),
 * but always sends the CSRF token and AJAX headers and handles 419/429 like request().
 */
export async function raw(url, { headers = {}, background = false, ...init } = {}) {
    const method = String(init.method || 'GET').toUpperCase();
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...init,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(method !== 'GET' ? { 'X-CSRF-TOKEN': csrfToken() } : {}),
            ...(background ? { 'X-Background-Poll': 'true' } : {}),
            ...headers,
        },
    });

    if (!response.ok) {
        notifyStatus(response.status, background);
    }

    return response;
}

export const http = {
    request,
    raw,
    get: (url, options) => request(url, { ...options, method: 'GET' }),
    post: (url, body, options) => request(url, { ...options, method: 'POST', body }),
    put: (url, body, options) => request(url, { ...options, method: 'PUT', body }),
    patch: (url, body, options) => request(url, { ...options, method: 'PATCH', body }),
    delete: (url, options) => request(url, { ...options, method: 'DELETE' }),
};
