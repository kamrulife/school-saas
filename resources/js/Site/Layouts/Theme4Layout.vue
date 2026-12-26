<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';

const page = usePage();
const web = computed(() => page.props.web || {});
const t4 = computed(() => web.value.t4 || {});
const path = computed(() => (page.url || '/').split('?')[0]);
const isHome = computed(() => path.value === '/' || path.value === '');
const name = computed(() => t4.value.name || web.value.name || '');
const address = computed(() => t4.value.address || '');
const phone = computed(() => t4.value.phone || '');
const email = computed(() => t4.value.email || '');
function bareCode(value, label) {
    let v = String(value || '').trim();
    const re = new RegExp(`^${label}\\s*[:：]?\\s*`, 'iu');
    return v.replace(re, '').trim() || v;
}
const eiin = computed(() => bareCode(t4.value.eiin, 'ইআইআইএন\\s*নং'));
const collegeCode = computed(() => bareCode(t4.value.college_code, 'কলেজ\\s*কোড'));
const logo = computed(() => t4.value.logo || web.value.logo);
const mobileLogo = computed(() => t4.value.mobile_logo || logo.value);
/** App bar / drawer mark — site favicon only (no banner / mobile logo). */
const favicon = computed(() => web.value.favicon || '/icons/icon.svg');
const menu = computed(() => web.value.menu || []);
const footer1 = computed(() => web.value.footer?.menu1 || []);
const footer2 = computed(() => web.value.footer?.menu2 || []);
const footerMenu1Title = computed(() => t4.value.footer_menu1_title || 'ফুটার মেনু');
const footerMenu2Title = computed(() => t4.value.footer_menu2_title || 'ফুটার মেনু');
const footerContactTitle = computed(() => t4.value.footer_contact_title || 'যোগাযোগের ঠিকানা');
const themeStyle = computed(() => ({
    '--t4-primary': /^#[0-9a-fA-F]{3,8}$/.test(String(t4.value.primary || '')) ? t4.value.primary : '#051939',
    '--t4-accent': /^#[0-9a-fA-F]{3,8}$/.test(String(t4.value.accent || '')) ? t4.value.accent : '#800505',
}));

const drawerOpen = ref(false);
const openGroups = ref({});
const whatsapp = computed(() => {
    const raw = String(web.value.whatsapp || t4.value.whatsapp || '').replace(/\D/g, '');
    return raw || '';
});

const tabs = computed(() => [
    { key: 'home', href: '/', label: 'হোম', icon: 'la-home' },
    { key: 'notice', href: '/notice', label: 'নোটিশ', icon: 'la-bullhorn' },
    { key: 'teachers', href: '/teachers', label: 'শিক্ষক', icon: 'la-user-tie' },
    { key: 'contact', href: '/contact', label: 'যোগাযোগ', icon: 'la-phone' },
]);

const activeTab = computed(() => {
    const here = path.value === '' ? '/' : path.value;
    const match = tabs.value.find((item) => (item.href === '/' ? here === '/' : here === item.href || here.startsWith(`${item.href}/`)));
    return match?.key || '';
});

function openDrawer() {
    drawerOpen.value = true;
    document.body.classList.add('t4-drawer-open');
}
function closeDrawer() {
    drawerOpen.value = false;
    document.body.classList.remove('t4-drawer-open');
}
function toggleDrawer() {
    if (drawerOpen.value) closeDrawer();
    else openDrawer();
}
function toggleGroup(key) {
    openGroups.value = { ...openGroups.value, [key]: !openGroups.value[key] };
}

function initNav() {
    const $ = window.jQuery;
    if (!$ || !$.fn.stellarNav) return;
    const nav = $('.stellarnav');
    if (!nav.length) return;
    if (nav.data('t4-nav')) return;
    nav.stellarNav({
        theme: 'dark',
        breakpoint: 960,
        position: 'right',
        phoneBtn: false,
        closeBtn: true,
    });
    nav.data('t4-nav', true);
}

onMounted(async () => {
    await nextTick();
    initNav();
});

watch(path, async () => {
    closeDrawer();
    await nextTick();
    const $ = window.jQuery;
    if ($?.fn.stellarNav) {
        const nav = $('.stellarnav');
        if (nav.length && !nav.find('.menu-toggle').length) {
            nav.removeData('t4-nav');
            initNav();
        }
    }
});

let stopInertia;
onMounted(() => {
    stopInertia = router.on('navigate', () => closeDrawer());
});
onBeforeUnmount(() => {
    stopInertia?.();
    closeDrawer();
});

function menuPath(url) {
    if (!url || url === '#') return null;
    let raw = String(url).trim();
    try {
        if (/^https?:\/\//i.test(raw)) raw = new URL(raw).pathname;
    } catch {
        /* keep raw */
    }
    const clean = raw.split('?')[0].replace(/\/+$/, '');
    return clean === '' ? '/' : clean;
}

function isHomeItem(item) {
    const p = menuPath(item?.url);
    return p === '/' || /^হোম$|^home$/i.test(String(item?.title || '').trim());
}

function isActiveItem(item) {
    const p = menuPath(item?.url);
    const here = path.value === '' ? '/' : path.value;
    if (p === '/') return here === '/';
    if (p && (here === p || here.startsWith(`${p}/`))) return true;
    return (item?.children || []).some((child) => isActiveItem(child));
}

function itemClasses(item) {
    const home = isHomeItem(item);
    const active = isActiveItem(item);
    return {
        'menu-item-has-children': !!item.children?.length,
        'has-sub': !!item.children?.length,
        'menu-item-home': home,
        'current-menu-item': active,
        'current_page_item': active,
    };
}
</script>

<template>
    <div class="container main_website theme-4-root" :style="themeStyle">
        <!-- Desktop banner (unchanged) -->
        <header class="elitesDesign_banner">
            <div class="banner">
                <SiteLink href="/">
                    <img v-if="logo" :src="logo" :alt="name">
                    <strong v-else>{{ name }}</strong>
                </SiteLink>
            </div>
        </header>

        <!-- Mobile app top bar -->
        <header class="t4-appbar" aria-label="অ্যাপ হেডার">
            <SiteLink href="/" class="t4-appbar-brand" @click="closeDrawer">
                <span class="t4-appbar-logo">
                    <img :src="favicon" :alt="name">
                </span>
                <span class="t4-appbar-text">
                    <span class="t4-appbar-name">{{ name }}</span>
                    <span v-if="eiin" class="t4-appbar-meta">ইআইআইএন {{ eiin }}</span>
                </span>
            </SiteLink>
            <div class="t4-appbar-actions">
                <a v-if="phone" class="t4-appbar-call" :href="`tel:${String(phone).replace(/[^\d+]/g, '')}`" aria-label="কল">
                    <i class="las la-phone" aria-hidden="true"></i>
                </a>
                <button type="button" class="t4-appbar-menu" :aria-expanded="drawerOpen ? 'true' : 'false'" aria-label="মেনু" @click="toggleDrawer">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </header>

        <div class="mobile-logo">
            <SiteLink href="/">
                <img v-if="mobileLogo" :src="mobileLogo" :alt="name">
                <strong v-else>{{ name }}</strong>
            </SiteLink>
        </div>

        <div class="menu-section" id="myHeader">
            <div class="stellarnav dark">
                <ul id="menu-main-menu" class="menu">
                    <li
                        v-for="(item, i) in menu"
                        :key="'m-' + i"
                        class="menu-item"
                        :class="itemClasses(item)"
                    >
                        <SiteLink :href="item.url || '#'" :new-tab="item.new_tab" :aria-current="isActiveItem(item) ? 'page' : null">
                            <i v-if="isHomeItem(item)" class="las la-home" aria-hidden="true"></i>
                            {{ item.title }}
                        </SiteLink>
                        <ul v-if="item.children?.length" class="sub-menu">
                            <li
                                v-for="(child, j) in item.children"
                                :key="'c-' + i + '-' + j"
                                class="menu-item"
                                :class="{ 'current-menu-item': isActiveItem(child), 'current_page_item': isActiveItem(child) }"
                            >
                                <SiteLink :href="child.url || '#'" :new-tab="child.new_tab">{{ child.title }}</SiteLink>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>

        <div class="t4-app-content">
            <slot v-if="isHome" />
            <div v-else class="t4-inner">
                <slot />
            </div>
        </div>

        <div class="footer-section">
            <div class="container">
                <div class="footer_color">
                    <div class="row">
                        <div class="elitesDesign-3 elitesDesign-m2">
                            <div class="footer_wrpp">
                                <div class="footer-menu-title">{{ footerMenu1Title }}</div>
                                <div class="footer-menu">
                                    <ul class="menu">
                                        <li v-for="(link, i) in footer1" :key="'f1-' + i">
                                            <i class="las la-plus"></i>
                                            <SiteLink :href="link.url || '#'">{{ link.title }}</SiteLink>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="elitesDesign-3 elitesDesign-m2">
                            <div class="footer_wrpp">
                                <div class="footer-menu-title">{{ footerMenu2Title }}</div>
                                <div class="footer-menu">
                                    <ul class="menu">
                                        <li v-for="(link, i) in footer2" :key="'f2-' + i">
                                            <i class="las la-plus"></i>
                                            <SiteLink :href="link.url || '#'">{{ link.title }}</SiteLink>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="elitesDesign-3 elitesDesign-m1">
                            <div class="footer_wrpp">
                                <div class="footer-menu-title">{{ footerContactTitle }}</div>
                                <div v-if="address" class="f-address-content">
                                    <div class="footer-icon"><i class="la la-map-marker-alt"></i></div>
                                    {{ address }}
                                </div>
                                <div v-if="phone" class="f-address-content">
                                    <div class="footer-icon"><i class="la la-phone"></i></div>
                                    {{ phone }}
                                </div>
                                <div v-if="email" class="f-address-content">
                                    <div class="footer-icon"><i class="lar la-envelope"></i></div>
                                    <a :href="`mailto:${email}`">{{ email }}</a>
                                </div>
                                <div v-if="eiin" class="f-address-content">
                                    <div class="footer-icon"><i class="la la-star-half-alt"></i></div>
                                    ইআইআইএন নং : {{ eiin }}
                                </div>
                                <div v-if="collegeCode" class="f-address-content">
                                    <div class="footer-icon"><i class="la la-home"></i></div>
                                    কলেজ কোড : {{ collegeCode }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bottom-footer-section footer_color">
            <div class="container">
                <div class="row">
                    <div class="col-md-6 col-sm-6">
                        <div class="copy-right">{{ t4.copyright || web.copyright }}</div>
                    </div>
                    <div class="col-md-6 col-sm-6">
                        <div class="design-developed">
                            {{ t4.footer_note || 'সকল কারিগরি সহযোগিতায়' }}
                            <a :href="t4.footer_url || 'https://school.xeneex.com'" target="_blank" rel="noopener">{{ t4.footer_name || 'Xeneex School' }}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile drawer + bottom tabs (CSS-hidden on desktop) -->
        <div class="t4-backdrop" :class="{ 'is-open': drawerOpen }" @click="closeDrawer"></div>
        <aside class="t4-drawer" :class="{ 'is-open': drawerOpen }" aria-label="অ্যাপ মেনু">
            <div class="t4-drawer-head">
                <div class="t4-drawer-brand">
                    <img :src="favicon" :alt="name">
                    <div>
                        <strong>{{ name }}</strong>
                        <span v-if="address">{{ address }}</span>
                    </div>
                </div>
                <button type="button" class="t4-drawer-close" aria-label="বন্ধ" @click="closeDrawer">
                    <i class="las la-times" aria-hidden="true"></i>
                </button>
            </div>
            <nav class="t4-drawer-nav">
                <template v-for="(item, i) in menu" :key="'d-' + i">
                    <div v-if="item.children?.length" class="t4-drawer-group" :class="{ 'is-open': openGroups[i] || isActiveItem(item) }">
                        <button type="button" class="t4-drawer-link t4-drawer-toggle" @click="toggleGroup(i)">
                            <span>{{ item.title }}</span>
                            <i class="las la-angle-down" aria-hidden="true"></i>
                        </button>
                        <div class="t4-drawer-sub">
                            <SiteLink
                                v-for="(child, j) in item.children"
                                :key="'dc-' + i + '-' + j"
                                :href="child.url || '#'"
                                :new-tab="child.new_tab"
                                class="t4-drawer-sublink"
                                :class="{ 'is-active': isActiveItem(child) }"
                                @click="closeDrawer"
                            >{{ child.title }}</SiteLink>
                        </div>
                    </div>
                    <SiteLink
                        v-else
                        :href="item.url || '#'"
                        :new-tab="item.new_tab"
                        class="t4-drawer-link"
                        :class="{ 'is-active': isActiveItem(item) }"
                        @click="closeDrawer"
                    >
                        <i v-if="isHomeItem(item)" class="las la-home" aria-hidden="true"></i>
                        {{ item.title }}
                    </SiteLink>
                </template>
            </nav>
            <div class="t4-drawer-foot">
                <a v-if="phone" :href="`tel:${String(phone).replace(/[^\d+]/g, '')}`"><i class="las la-phone"></i> {{ phone }}</a>
                <a v-if="email" :href="`mailto:${email}`"><i class="las la-envelope"></i> {{ email }}</a>
            </div>
        </aside>

        <nav class="t4-tabbar" aria-label="মোবাইল মেনু">
            <SiteLink
                v-for="item in tabs"
                :key="item.key"
                :href="item.href"
                class="t4-tab"
                :class="{ 'is-active': activeTab === item.key }"
                @click="closeDrawer"
            >
                <i class="las" :class="item.icon" aria-hidden="true"></i>
                <span>{{ item.label }}</span>
            </SiteLink>
            <button type="button" class="t4-tab t4-tab-more" :class="{ 'is-active': drawerOpen }" @click="toggleDrawer">
                <i class="las la-th-large" aria-hidden="true"></i>
                <span>মেনু</span>
            </button>
        </nav>

        <a
            v-if="whatsapp"
            class="t4-wa"
            :href="`https://wa.me/${whatsapp}`"
            target="_blank"
            rel="noopener"
            aria-label="WhatsApp"
        >
            <i class="lab la-whatsapp" aria-hidden="true"></i>
        </a>
    </div>
</template>
