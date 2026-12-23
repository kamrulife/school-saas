<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import MenuItems from './MenuItems.vue';
import SiteLink from './SiteLink.vue';

const props = defineProps({ cls: { type: String, default: '' } });

const page = usePage();
const menuLabel = computed(() => page.props.web?.settings?.web_menu_label || 'মেনু');

/** Only Website menu (admin) items — nothing injected from code. */
const items = computed(() => {
    const list = Array.isArray(page.props.web?.menu) ? page.props.web.menu : [];
    return props.cls === 'desk' ? list.filter((item) => !item.hide_on_top) : list;
});

const isHomeItem = (item) => {
    const url = String(item?.url || '').trim();
    return url === '/' && !(item.children && item.children.length);
};
</script>

<template>
    <div class="quickSection">
        <p class="app-drawer-title">{{ menuLabel }}</p>
        <div id="ddsidemenubar" class="markermenu" :class="cls">
            <ul>
                <template v-for="(item, i) in items" :key="`${cls}-top-${i}`">
                    <li v-if="isHomeItem(item)" class="nav-item">
                        <SiteLink id="home" class="nav-link" :href="item.url" :new-tab="item.new_tab">
                            <span>
                                <svg viewBox="0 0 576 512" xmlns="http://www.w3.org/2000/svg" width="20" height="20" aria-hidden="true">
                                    <path d="M280.37 148.26L96 300.11V464a16 16 0 0 0 16 16l112.06-.29a16 16 0 0 0 15.92-16V368a16 16 0 0 1 16-16h64a16 16 0 0 1 16 16v95.64a16 16 0 0 0 16 16.05L464 480a16 16 0 0 0 16-16V300L295.67 148.26a12.19 12.19 0 0 0-15.3 0zM571.6 251.47L488 182.56V44.05a12 12 0 0 0-12-12h-56a12 12 0 0 0-12 12v72.61L318.47 43a48 48 0 0 0-61 0L4.34 251.47a12 12 0 0 0-1.6 16.9l25.5 31A12 12 0 0 0 45.15 301l235.22-193.74a12.19 12.19 0 0 1 15.3 0L530.9 301a12 12 0 0 0 16.9-1.6l25.5-31a12 12 0 0 0-1.7-16.93z"></path>
                                </svg>
                            </span>
                            <span class="home-label">{{ item.title }}</span>
                        </SiteLink>
                    </li>
                    <MenuItems v-else :items="[item]" :prefix="`${cls}-${i}-`" />
                </template>
            </ul>
        </div>
    </div>
</template>
