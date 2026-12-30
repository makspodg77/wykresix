import { generateCsrfToken } from './controllers/csrf_protection_controller.js';

export async function fetchJson(url, options = {}, form = null) {
    const headers = new Headers(options.headers ?? {});
    headers.set('Accept', 'application/json');

    if (form) {
        generateCsrfToken(form);
        const token = form.elements.namedItem('_csrf_token')?.value;
        if (token) {
            headers.set('X-CSRF-Token', token);
        }
    }

    const response = await fetch(url, { ...options, headers, credentials: 'same-origin' });
    const loginUrl = new URL(document.body.dataset.loginUrl, window.location.href);
    const redirectedToLogin = response.redirected && new URL(response.url).pathname === loginUrl.pathname;

    if (response.status === 401 || response.status === 403 || redirectedToLogin) {
        loginUrl.searchParams.set('session_expired', '1');
        window.location.replace(loginUrl);
        return null;
    }

    return response;
}
