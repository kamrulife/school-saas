import '../css/app.css';
import './bootstrap';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createPinia } from 'pinia';

import AdminLayout from './Layouts/AdminLayout.vue';
import GuestLayout from './Layouts/GuestLayout.vue';
import PlatformLayout from './Layouts/PlatformLayout.vue';
import PortalLayout from './Layouts/PortalLayout.vue';
import PrintLayout from './Layouts/PrintLayout.vue';
import PublicLayout from './Layouts/PublicLayout.vue';
import SaasLayout from './Layouts/SaasLayout.vue';
import { enqueueMutation, startMutationAutoSync } from './Services/mutationQueue';
import { registerServiceWorker } from './Services/pwa';
import { useNetworkStore } from './Stores/network';
import { usePwaStore } from './Stores/pwa';
import { useLocaleStore } from './Stores/locale';
import { useThemeStore } from './Stores/theme';
import { useToastStore } from './Stores/toast';
import { applySite, siteState } from './Utils/site';


createInertiaApp({
    title: (title) => (title ? `${title} · ${siteState.name}` : siteState.name),

    // Pages under Auth/ use the guest layout, everything else the admin shell.
    // Layouts are persistent: the sidebar / bottom bar never re-mount between visits.
    resolve: async (name) => {
        const page = await resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue'));

        // Only assign a default when the page did not set `layout` (including `null` for full-bleed screens).
        if (page.default.layout === undefined) {
            page.default.layout = name.startsWith('Auth/') || name === 'Platform/Login'
                ? GuestLayout
                : name.startsWith('Saas/')
                    ? SaasLayout
                    : name.startsWith('Platform/')
                        ? PlatformLayout
                        : name.startsWith('Public/')
                            ? PublicLayout
                            : name.startsWith('Print/')
                                ? PrintLayout
                                : name.startsWith('Portal/')
                                    ? PortalLayout
                                    : AdminLayout;
        }

        return page;
    },

    setup({ el, App, props, plugin }) {
        const pinia = createPinia();

        const app = createApp({ render: () => h(App, props) }).use(plugin).use(pinia);

        // Site name / currency / favicon from General Settings (kept in sync on every visit).
        applySite(props.initialPage.props.site);
        router.on('navigate', (event) => applySite(event.detail.page.props.site));

        // Clean up demo sandbox records when the user closes/leaves the tab in a demo session.
        let isDemoSession = Boolean(props.initialPage.props.demo?.is_demo_session);
        router.on('navigate', (event) => {
            isDemoSession = Boolean(event.detail.page.props.demo?.is_demo_session);
        });
        window.addEventListener('pagehide', () => {
            if (isDemoSession && navigator.sendBeacon) {
                navigator.sendBeacon('/demo/cleanup');
            }
        });

        // Global stores that must exist before the first paint.
        useLocaleStore(pinia).init();
        useThemeStore(pinia).init();
        usePwaStore(pinia).init();

        // Queue write visits while offline; flush when connectivity returns.
        router.on('before', async (event) => {
            const visit = event.detail.visit;
            const method = String(visit.method || 'get').toLowerCase();
            if (!navigator.onLine && ['post', 'put', 'patch', 'delete'].includes(method)) {
                const queued = await enqueueMutation(visit);
                if (queued) {
                    event.preventDefault();
                    useToastStore(pinia).info('Saved offline — will sync when you are online.', { duration: 3200 });
                }
            }
        });

        // A visit that never got an HTTP answer (offline, dead Wi-Fi, server down) throws a raw network error.
        // Flag the server as unreachable (a probe will recover it) and show a friendly message.
        router.on('exception', (event) => {
            if (!event.detail.exception?.response) {
                event.preventDefault();
                useNetworkStore(pinia).markUnreachable();
                useToastStore(pinia).warning("Can't reach the server. Pages you've opened before and your offline queue still work.", { duration: 3500 });
            }
        });
        router.on('success', () => useNetworkStore(pinia).markReachable());

        startMutationAutoSync(router);

        app.mount(el);
        registerServiceWorker();

        return app;
    },

    progress: {
        color: '#6366f1',
        showSpinner: false,
    },
});

