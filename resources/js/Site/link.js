import { reactive } from 'vue';

/** Prefix a same-site path with /s/{slug} when path tenancy is active. */
export function siteHref(href, base = '') {
    if (!href || href === '#') return href || '#';
    if (/^([a-z][a-z0-9+.-]*:|\/\/|#)/i.test(href)) return href;

    const path = href.startsWith('/') ? href : `/${href}`;
    if (!base) return path;
    if (path === '/') return base;
    if (path === base || path.startsWith(`${base}/`)) return path;

    return `${base}${path}`;
}

/** Path of a same-origin link to a website page (opened without reload), or null for anything else. */
export function internalPath(href, spa, base = '') {
    const resolved = siteHref(href, base);
    if (!resolved || resolved.startsWith('#')) return null;

    let url;
    try {
        url = new URL(resolved, window.location.origin);
    } catch {
        return null;
    }
    if (url.origin !== window.location.origin) return null;

    let relative = url.pathname;
    if (base && (relative === base || relative.startsWith(`${base}/`))) {
        relative = relative.slice(base.length) || '/';
    }

    if (relative === '/' || relative === '') {
        return url.pathname + url.search + url.hash;
    }

    const segment = decodeURIComponent(relative.replace(/^\//, '').split('/')[0] || '');

    return spa.includes(segment) ? url.pathname + url.search + url.hash : null;
}

export const isMobileView = () => window.innerWidth < 768;

/** Open dropdowns in the (mobile) menu, keyed by menu path. Shared so a click anywhere closes them all. */
export const openMenus = reactive(new Set());
