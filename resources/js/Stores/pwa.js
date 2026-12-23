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

    const canInstall = computed(() => !!deferredPrompt.value && !standalone.value);
    // iOS Safari never fires `beforeinstallprompt`; show manual instructions instead.
    const showIosHint = computed(() => isIos && !standalone.value);
    // Show the favicon FAB even before Chrome fires beforeinstallprompt (often delayed on first visit).
    const showInstallUi = computed(
        () => !standalone.value && !dismissed.value && (canInstall.value || showIosHint.value || isInstallBrowser),
    );

    function init() {
        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPrompt.value = event;
        });
        window.addEventListener('appinstalled', () => {
            deferredPrompt.value = null;
            standalone.value = true;
        });
        window.matchMedia('(display-mode: standalone)').addEventListener?.('change', (event) => {
            standalone.value = event.matches || window.navigator.standalone === true;
        });
    }

    async function install() {
        if (!deferredPrompt.value) return false;
        deferredPrompt.value.prompt();
        await deferredPrompt.value.userChoice;
        deferredPrompt.value = null;
        return true;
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
