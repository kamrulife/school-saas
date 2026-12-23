import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';

const APP_NAME = 'School';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/site.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: { base: null, includeAbsolute: false },
                compilerOptions: { isCustomElement: (tag) => tag === 'marquee' },
            },
        }),
        tailwindcss(),

        VitePWA({
            // We ship our own service worker (resources/js/sw.js) so we can control
            // Inertia-aware caching and the offline fallback page.
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'sw.js',
            injectRegister: false, // registered manually in resources/js/Services/pwa.js
            registerType: 'autoUpdate',
            manifestFilename: 'manifest.webmanifest',

            // Output lands in public/build; Laravel serves /sw.js and /manifest.webmanifest
            // from there (see routes/web.php) so the SW can control the whole origin.
            scope: '/',
            base: '/',

            manifest: {
                id: '/',
                // Served name is replaced at runtime with the website name (see /manifest.webmanifest).
                name: APP_NAME,
                short_name: APP_NAME,
                description: APP_NAME,
                lang: 'en',
                start_url: '/app',
                scope: '/',
                display: 'standalone',
                orientation: 'any',
                background_color: '#062816',
                theme_color: '#062816',
                categories: ['business', 'productivity', 'education'],
                icons: [
                    { src: '/icons/icon-192.png', sizes: '192x192', type: 'image/png', purpose: 'any' },
                    { src: '/icons/icon-512.png', sizes: '512x512', type: 'image/png', purpose: 'any' },
                    { src: '/icons/maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
                ],
                shortcuts: [
                    {
                        name: 'Staff QR login',
                        short_name: 'QR login',
                        url: '/app',
                        icons: [{ src: '/icons/icon-192.png', sizes: '192x192', type: 'image/png' }],
                    },
                    {
                        name: 'Dashboard',
                        short_name: 'Dashboard',
                        url: '/dashboard',
                        icons: [{ src: '/icons/icon-192.png', sizes: '192x192', type: 'image/png' }],
                    },
                ],
            },

            injectManifest: {
                // Paths below are relative to public/build.
                globPatterns: ['assets/**/*.{js,css,woff2,svg}'],
                // Precache URLs must be absolute, because the SW is served from "/sw.js".
                modifyURLPrefix: { 'assets/': '/build/assets/' },
                additionalManifestEntries: [
                    { url: '/offline.html', revision: String(Date.now()) },
                    { url: '/icons/icon-192.png', revision: null },
                    { url: '/icons/icon-512.png', revision: null },
                ],
                maximumFileSizeToCacheInBytes: 3 * 1024 * 1024,
            },

            devOptions: { enabled: false },
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
