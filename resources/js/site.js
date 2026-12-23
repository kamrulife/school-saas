import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

import SiteLayout from './Site/Layouts/SiteLayout.vue';

// Public school website: a separate Inertia app (no Tailwind, original theme CSS) with a persistent layout.
let schoolName = '';

createInertiaApp({
    title: (title) => window.__seoTitle || (title ? `${title} | ${schoolName}` : schoolName),

    resolve: async (name) => {
        const page = await resolvePageComponent(`./Site/Pages/${name.replace(/^Site\//, '')}.vue`, import.meta.glob('./Site/Pages/*.vue'));
        page.default.layout ??= SiteLayout;

        return page;
    },

    setup({ el, App, props, plugin }) {
        schoolName = props.initialPage.props.web?.name ?? '';

        createApp({ render: () => h(App, props) }).use(plugin).mount(el);

        window.addEventListener('load', () => window.Fancybox?.bind('[data-fancybox]'));
    },

    progress: {
        color: '#ffcc00',
        showSpinner: false,
    },
});
