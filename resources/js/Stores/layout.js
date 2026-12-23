import { ref, watch } from 'vue';
import { defineStore } from 'pinia';

const KEY = 'nexus:sidebar-collapsed';

export const useLayoutStore = defineStore('layout', () => {
    const sidebarCollapsed = ref(localStorage.getItem(KEY) === '1');

    watch(sidebarCollapsed, (value) => localStorage.setItem(KEY, value ? '1' : '0'));

    function toggleSidebar() {
        sidebarCollapsed.value = !sidebarCollapsed.value;
    }

    return { sidebarCollapsed, toggleSidebar };
});
