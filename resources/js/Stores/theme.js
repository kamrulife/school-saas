import { ref } from 'vue';
import { defineStore } from 'pinia';
import { siteState } from '../Utils/site';

const STORAGE_KEY = 'nexus:theme';

export const useThemeStore = defineStore('theme', () => {
    // A choice made in this browser wins; otherwise the default saved in General Settings.
    const mode = ref(localStorage.getItem(STORAGE_KEY) || siteState.theme || 'system'); // light | dark | system
    const isDark = ref(document.documentElement.classList.contains('dark'));

    const media = window.matchMedia('(prefers-color-scheme: dark)');

    function apply() {
        const dark = mode.value === 'dark' || (mode.value === 'system' && media.matches);
        isDark.value = dark;

        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        document.getElementById('theme-color')?.setAttribute('content', dark ? '#0b0f1a' : '#f6f7fb');
    }

    function set(next) {
        mode.value = next;
        localStorage.setItem(STORAGE_KEY, next);
        apply();
    }

    function toggle() {
        set(isDark.value ? 'light' : 'dark');
    }

    function init() {
        apply();
        media.addEventListener('change', () => mode.value === 'system' && apply());
    }

    return { mode, isDark, set, toggle, init };
});
