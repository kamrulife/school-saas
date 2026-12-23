import { ref } from 'vue';
import { defineStore } from 'pinia';
import { siteState } from '../Utils/site';

const STORAGE_KEY = 'admin-lang';

function initialLang() {
    const stored = localStorage.getItem(STORAGE_KEY);
    if (stored === 'en' || stored === 'bn') return stored;
    return siteState.language === 'en' ? 'en' : 'bn';
}

export const useLocaleStore = defineStore('locale', () => {
    const lang = ref(initialLang());

    function apply() {
        document.documentElement.lang = lang.value === 'bn' ? 'bn' : 'en';
    }

    function set(next) {
        lang.value = next === 'en' ? 'en' : 'bn';
        localStorage.setItem(STORAGE_KEY, lang.value);
        apply();
    }

    function init() {
        apply();
    }

    return { lang, set, init };
});
