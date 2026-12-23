<script setup>
import { router, usePage } from '@inertiajs/vue3';
import SiteLink from './SiteLink.vue';
import { internalPath, isMobileView, openMenus } from '../link';

const props = defineProps({
    items: { type: Array, required: true },
    prefix: { type: String, default: '' },
});

const page = usePage();
const key = (i) => `${props.prefix}${i}`;

// Dropdown headings: on phones a tap opens the dropdown; elsewhere the link is followed.
function openParent(event, item, i) {
    event.preventDefault();
    event.stopPropagation();

    if (isMobileView() || item.url === '#') {
        if (!isMobileView()) return;
        const k = key(i);
        if (openMenus.has(k)) openMenus.delete(k);
        else openMenus.add(k);
        return;
    }

    const path = item.new_tab ? null : internalPath(item.url, page.props.web.spa);
    if (path) router.visit(path);
    else window.open(item.url, item.new_tab ? '_blank' : '_self');
}
</script>

<template>
    <template v-for="(item, i) in items" :key="key(i)">
        <li v-if="item.children.length" class="has-submenu">
            <a :href="item.url" @click="openParent($event, item, i)">{{ item.title }}<button type="button" class="submenu-toggle">{{ openMenus.has(key(i)) ? '▲' : '▼' }}</button></a>
            <ul class="submenu" :class="{ active: openMenus.has(key(i)) }" @click.stop>
                <MenuItems :items="item.children" :prefix="`${key(i)}-`" />
            </ul>
        </li>
        <li v-else class="">
            <SiteLink :href="item.url" :new-tab="item.new_tab">{{ item.title }}</SiteLink>
        </li>
    </template>
</template>
