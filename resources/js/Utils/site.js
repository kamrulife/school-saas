import { reactive } from 'vue';
import { setCurrency } from './format';

/** Site-wide settings mirrored from the shared Inertia prop `site` (General Settings). */
export const siteState = reactive({ name: '', theme: 'system', language: 'bn' });

/** Sidebar logo for the active admin language, then the theme logo if that language has none. */
export function adminLogoUrl(site, { isDark = false, lang = 'bn' } = {}) {
    const s = site ?? {};
    const languageLogo = lang === 'en' ? s.logo_en_url : s.logo_bn_url;
    if (languageLogo) return languageLogo;
    if (isDark) return s.dark_logo_url || s.header_logo_url || s.light_logo_url || null;
    return s.light_logo_url || s.header_logo_url || s.dark_logo_url || null;
}

const DEFAULT_FAVICON = '/icons/icon.svg';

/** Apply name, currency and favicon. Safe to call on every navigation. */
export function applySite(site) {
    if (!site) return;

    siteState.name = site.site_name || site.school_name_bn || '';
    siteState.theme = site.theme ?? 'system';
    siteState.language = site.language === 'en' ? 'en' : 'bn';
    setCurrency(site.currency);

    const link = document.querySelector('link[rel="icon"]');
    if (!link) return;

    const href = site.favicon_url || DEFAULT_FAVICON;
    if (link.getAttribute('href') !== href) {
        // Only the bundled default is an SVG; uploaded favicons are png/ico/jpg/webp.
        if (site.favicon_url) link.removeAttribute('type');
        else link.setAttribute('type', 'image/svg+xml');
        link.setAttribute('href', href);
    }
}
