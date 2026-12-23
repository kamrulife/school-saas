<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SiteLink from './SiteLink.vue';
import Theme3Menu from './Theme3Menu.vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    nested: { type: Boolean, default: false },
    /** When true (mobile drawer), include items marked hide_on_top. */
    showHidden: { type: Boolean, default: false },
});

const page = usePage();
const open = ref(null);

/** Admin Website menu only — nothing hardcoded. */
const list = computed(() => {
    if (props.nested) return props.items || [];
    const source = props.items?.length
        ? props.items
        : (Array.isArray(page.props.web?.menu) ? page.props.web.menu : []);
    return props.showHidden ? source : source.filter((item) => !item.hide_on_top);
});

const isHomeItem = (item) => {
    const url = String(item?.url || '').trim();
    return url === '/' && !(item.children && item.children.length);
};

function toggle(event, item, index) {
    if (!item.children?.length || window.innerWidth >= 768) return;
    event.preventDefault();
    open.value = open.value === index ? null : index;
}
</script>

<template>
    <ul :id="nested ? null : 'menu'" :class="nested ? 'sub-menu' : 'nav navbar-nav f70'">
        <li
            v-for="(item, index) in list"
            :key="`${item.title}-${index}`"
            :class="isHomeItem(item) ? 'nav-item' : { 'menu-item': true, 'menu-item-has-children': item.children?.length, open: open === index }"
        >
            <SiteLink
                v-if="isHomeItem(item)"
                id="home"
                class="nav-link"
                :href="item.url"
                :new-tab="item.new_tab"
                :aria-label="item.title"
            >
                <span class="t3-home-ico">
                    <svg viewBox="0 0 576 512" xmlns="http://www.w3.org/2000/svg" width="20" height="20" aria-hidden="true">
                        <path d="M280.37 148.26L96 300.11V464a16 16 0 0 0 16 16l112.06-.29a16 16 0 0 0 15.92-16V368a16 16 0 0 1 16-16h64a16 16 0 0 1 16 16v95.64a16 16 0 0 0 16 16.05L464 480a16 16 0 0 0 16-16V300L295.67 148.26a12.19 12.19 0 0 0-15.3 0zM571.6 251.47L488 182.56V44.05a12 12 0 0 0-12-12h-56a12 12 0 0 0-12 12v72.61L318.47 43a48 48 0 0 0-61 0L4.34 251.47a12 12 0 0 0-1.6 16.9l25.5 31A12 12 0 0 0 45.15 301l235.22-193.74a12.19 12.19 0 0 1 15.3 0L530.9 301a12 12 0 0 0 16.9-1.6l25.5-31a12 12 0 0 0-1.7-16.93z" />
                    </svg>
                </span>
                <span class="t3-home-label">{{ item.title }}</span>
            </SiteLink>
            <template v-else>
                <SiteLink :href="item.url || '#'" :new-tab="item.new_tab" @click="toggle($event, item, index)">{{ item.title }}</SiteLink>
                <Theme3Menu v-if="item.children?.length" :items="item.children" nested />
            </template>
        </li>
    </ul>
</template>
