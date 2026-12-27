import { computed, ref } from 'vue';
import { defineStore } from 'pinia';

const DISMISS_KEY = 'nexus:install-dismissed';

export const usePwaStore = defineStore('pwa', () => {
    const deferredPrompt = ref(null);
    const standalone = ref(
        window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true,
    );
    const dismissed = ref(localStorage.getItem(DISMISS_KEY) === '1');

    const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;
    const isInstallBrowser = /chrome|chromium|edg|brave|samsungbrowser|opera|opr/i.test(navigator.userAgent)
        && !/firefox|fxios/i.test(navigator.userAgent);

    const canInstall = computed(() => false);
    const showIosHint = computed(() => false);
    const showInstallUi = computed(() => false);

    function init() {
        window.matchMedia('(display-mode: standalone)').addEventListener?.('change', (event) => {
            standalone.value = event.matches || window.navigator.standalone === true;
        });
    }

    async function install() {
        return false;
    }

    function dismiss() {
        dismissed.value = true;
        localStorage.setItem(DISMISS_KEY, '1');
    }

    return {
        standalone,
        dismissed,
        isIos,
        isInstallBrowser,
        canInstall,
        showIosHint,
        showInstallUi,
        init,
        install,
        dismiss,
    };
});
