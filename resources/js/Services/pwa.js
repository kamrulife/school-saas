/**
 * PWA helpers: service-worker registration, page-cache warming and cleanup.
 */

export const PAGES_CACHE = 'nexus-pages-v1';
export const SHELL_CACHE = 'nexus-shell-v1'; // keep both in sync with resources/js/sw.js

export function registerServiceWorker() {
    // The SW is only built in production (`npm run build`); skip it under `vite dev`.
    if (!import.meta.env.PROD || !('serviceWorker' in navigator)) return;

    // Register ASAP so Chrome can fire `beforeinstallprompt` on the first visit.
    navigator.serviceWorker
        .register('/sw.js', { scope: '/', updateViaCache: 'none' })
        .then((registration) => {
            // Pick up new deployments while the app stays open (installed PWAs rarely reload).
            setInterval(() => registration.update().catch(() => {}), 60 * 60 * 1000);
        })
        .catch((error) => console.warn('[pwa] service worker registration failed:', error));
}

/**
 * Pre-fetch the main screens through the service worker so they are cached
 * and can be opened later without a connection (Inertia JSON visits).
 */
export async function warmPageCache(urls, version) {
    if (!import.meta.env.PROD || !navigator.onLine || !('serviceWorker' in navigator)) return;

    try {
        await navigator.serviceWorker.ready;
        // Not controlled yet (first ever load): the SW will claim clients, try again next navigation.
        if (!navigator.serviceWorker.controller) return;

        await Promise.allSettled(
            urls.map((url) =>
                fetch(url, {
                    credentials: 'same-origin',
                    headers: {
                        'X-Inertia': 'true',
                        'X-Inertia-Version': version ?? '',
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html, application/xhtml+xml',
                    },
                }),
            ),
        );
    } catch {
        /* warming is best-effort */
    }
}

/** Drop cached (authenticated) pages – call on logout so the next user never sees them. */
export async function clearPageCache() {
    if (!('caches' in window)) return;
    try {
        await Promise.all([caches.delete(PAGES_CACHE), caches.delete(SHELL_CACHE)]);
    } catch {
        /* ignore */
    }
}
