/// <reference lib="webworker" />
/**
 * Service worker (built by vite-plugin-pwa, `injectManifest` strategy).
 *
 * Caching strategy
 *  - Build assets + offline page ... precached (versioned, instant start)
 *  - HTML navigations and Inertia JSON visits ... network-first, cached copy when offline
 *  - Everything else (POST/PUT/DELETE, /sync/*) ... never touched; offline writes are
 *    queued in IndexedDB by the app itself (see Services/offlineSync.js)
 */
import { clientsClaim } from 'workbox-core';
import { cleanupOutdatedCaches, matchPrecache, precacheAndRoute } from 'workbox-precaching';
import { registerRoute, setCatchHandler } from 'workbox-routing';
import { CacheFirst, NetworkFirst, StaleWhileRevalidate } from 'workbox-strategies';
import { ExpirationPlugin } from 'workbox-expiration';

const PAGES_CACHE = 'nexus-pages-v1'; // keep in sync with Services/pwa.js
const DAY = 24 * 60 * 60;

self.skipWaiting();
clientsClaim();

precacheAndRoute(self.__WB_MANIFEST);
cleanupOutdatedCaches();

const isSameOrigin = (url) => url.origin === self.location.origin;
const NEVER_CACHE = [/^\/sync\//, /^\/logout/, /^\/sw\.js$/, /^\/manifest/, /^\/pwa-icon\//, /^\/up$/, /^\/build\//, /^\/@/];

const SHELL_CACHE = 'nexus-shell-v1';
const SHELL_KEY = '/__app-shell';
const SITE_SHELL_KEY = '/__site-shell';

// Only cache clean 200s – a redirected response can't be served to a navigation request.
const cleanResponsesOnly = {
    cacheWillUpdate: async ({ response }) => (response && response.status === 200 && !response.redirected ? response : null),
};

/**
 * Inertia apps mostly navigate via JSON, so many pages are cached as JSON only – there is no HTML
 * for them. When the user opens such a page directly while offline (launching the installed app,
 * pull-to-refresh, a bookmark…) we rebuild the document: take the last saved HTML "shell"
 * (same root template for every page) and swap in the cached page object (`data-page`).
 */
const rememberShell = {
    cacheDidUpdate: async ({ request, newResponse }) => {
        // The public website is a separate Inertia app with its own root template, so it gets its own shell.
        if (request.mode === 'navigate' && newResponse.headers.get('content-type')?.includes('text/html')) {
            const html = await newResponse.clone().text();
            if (html.includes('data-page=')) {
                const key = html.includes('name="website-shell"') ? SITE_SHELL_KEY : SHELL_KEY;
                await (await caches.open(SHELL_CACHE)).put(key, new Response(html, { headers: newResponse.headers }));
            }
        }
    },
};

const escapeAttribute = (value) => value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#039;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

async function documentFromCachedPage(request) {
    const json = await (await caches.open(PAGES_CACHE)).match(new Request(request.url, { headers: { 'X-Inertia': 'true' } }));
    if (!json) return null;

    const page = await json.text();
    let component = '';
    try {
        component = JSON.parse(page).component ?? '';
    } catch {
        return null;
    }
    const shell = await (await caches.open(SHELL_CACHE)).match(component.startsWith('Site/') ? SITE_SHELL_KEY : SHELL_KEY);
    if (!shell) return null;

    const html = (await shell.text()).replace(/data-page="[^"]*"/, () => `data-page="${escapeAttribute(page)}"`);

    return new Response(html, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

// Prefer the freshest cached data (Inertia JSON is refreshed on every visit) over an older HTML copy.
const preferFreshestCachedPage = {
    cachedResponseWillBeUsed: async ({ request, cachedResponse }) => {
        if (request.mode !== 'navigate') return cachedResponse;
        return (await documentFromCachedPage(request)) ?? cachedResponse;
    },
};

// 1. Pages: full-page navigations and Inertia XHR visits (`X-Inertia` header).
//    The cache honours `Vary: X-Inertia`, so HTML and JSON variants never collide.
registerRoute(
    ({ request, url }) =>
        request.method === 'GET' &&
        isSameOrigin(url) &&
        !NEVER_CACHE.some((pattern) => pattern.test(url.pathname)) &&
        (request.mode === 'navigate' || request.headers.has('X-Inertia')),
    new NetworkFirst({
        cacheName: PAGES_CACHE,
        // No short timeout: a slow page was swapped for a cached copy, so the first visit looked unfinished until reload.
        plugins: [cleanResponsesOnly, rememberShell, preferFreshestCachedPage, new ExpirationPlugin({ maxEntries: 60, maxAgeSeconds: 14 * DAY, purgeOnQuotaError: true })],
    }),
);

// 2. Hashed build assets not covered by the precache manifest (lazy chunks).
registerRoute(
    ({ url }) => isSameOrigin(url) && url.pathname.startsWith('/build/assets/'),
    new CacheFirst({
        cacheName: 'nexus-assets-v1',
        plugins: [new ExpirationPlugin({ maxEntries: 120, maxAgeSeconds: 30 * DAY, purgeOnQuotaError: true })],
    }),
);

// 3. Icons & static images.
registerRoute(
    ({ url }) => isSameOrigin(url) && !url.pathname.startsWith('/pwa-icon/') && (url.pathname.startsWith('/icons/') || /\.(?:png|svg|ico|webp)$/.test(url.pathname)),
    new StaleWhileRevalidate({
        cacheName: 'nexus-icons-v1',
        plugins: [new ExpirationPlugin({ maxEntries: 40, maxAgeSeconds: 60 * DAY })],
    }),
);

// Offline fallback: a page we've never visited → friendly offline screen.
// Inertia visits get a plain network error, which the app turns into a toast.
setCatchHandler(async ({ request }) => {
    if (request.mode === 'navigate') {
        return (await matchPrecache('/offline.html')) ?? Response.error();
    }

    return Response.error();
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') self.skipWaiting();
});
