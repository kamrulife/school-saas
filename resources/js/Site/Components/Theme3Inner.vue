<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SiteLink from './SiteLink.vue';

const page = usePage();
const web = computed(() => page.props.web || {});
const s = computed(() => web.value.settings || {});
const title = computed(() => page.props.title || page.props.heading || web.value.name || '');
const path = computed(() => decodeURI((page.url || '/').split('?')[0]));
const links = computed(() => web.value.important || []);
const wide = computed(() => {
    const p = path.value;
    return p === '/apply' || p.startsWith('/apply/')
        || p === '/contact'
        || p === '/results/public'
        || p === '/admit-card'
        || p === '/certificate';
});
const showAside = computed(() => !wide.value && links.value.length > 0);
</script>

<template>
    <section class="t3-inner">
        <div class="container">
            <nav class="t3-crumb" aria-label="ব্রেডক্রাম্ব">
                <SiteLink href="/">হোম</SiteLink>
                <span aria-hidden="true">/</span>
                <strong>{{ title }}</strong>
            </nav>
            <div class="row">
                <div :class="showAside ? 'col-md-9' : 'col-md-12'">
                    <div class="t3-inner-main">
                        <slot />
                    </div>
                </div>
                <aside v-if="showAside" class="col-md-3 t3-inner-aside">
                    <div class="menu-container">
                        <div class="menu-header">{{ s.web_title_important_links || 'গুরুত্বপূর্ণ লিঙ্ক' }}</div>
                        <ul class="menu-list">
                            <li v-for="(item, i) in links" :key="'il-' + i" class="menu-item">
                                <SiteLink class="menu-link" :href="item.url" blank>{{ item.title }}</SiteLink>
                            </li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</template>
