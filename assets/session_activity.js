import { fetchJson } from './json_fetch.js';

const refreshUrl = document.body.dataset.sessionRefreshUrl;
const csrfForm = document.getElementById('session-refresh-form');
const refreshInterval = 5 * 60 * 1000;

if (refreshUrl && csrfForm) {
    let lastActivity = Date.now();
    let lastRefresh = Date.now();
    let refreshInProgress = false;

    async function refreshSession() {
        if (refreshInProgress) {
            return;
        }

        refreshInProgress = true;
        try {
            const response = await fetchJson(refreshUrl, { method: 'POST' }, csrfForm);
            if (!response || response.status === 401 || response.status === 403) {
                return;
            }
            if (!response.ok) {
                throw new Error(`Session refresh failed with status ${response.status}`);
            }
            lastRefresh = Date.now();
        } finally {
            refreshInProgress = false;
        }
    }

    function recordActivity() {
        lastActivity = Date.now();
        if (lastActivity - lastRefresh >= refreshInterval) {
            refreshSession().catch((error) => console.error(error));
        }
    }

    ['pointerdown', 'keydown', 'input', 'touchstart', 'scroll'].forEach((event) => {
        document.addEventListener(event, recordActivity, { passive: true });
    });

    window.setInterval(() => {
        if (Date.now() - lastActivity < refreshInterval && Date.now() - lastRefresh >= refreshInterval) {
            refreshSession().catch((error) => console.error(error));
        }
    }, refreshInterval);
}
