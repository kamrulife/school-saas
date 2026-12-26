<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';
import SiteMenu from '../Components/SiteMenu.vue';
import Theme2Layout from './Theme2Layout.vue';
import Theme3Layout from './Theme3Layout.vue';
import Theme4Layout from './Theme4Layout.vue';
import { isMobileView, openMenus, siteHref } from '../link';

const page = usePage();
const web = computed(() => page.props.web);
const previewOff = computed(() => {
    if (typeof window === 'undefined') return '?preview=off';
    const url = new URL(window.location.href);
    url.searchParams.set('preview', 'off');
    return `${url.pathname}${url.search}`;
});
const base = computed(() => web.value?.base || '');
const seo = computed(() => page.props.seo || {});

function setMeta(attr, key, content) {
    let el = document.head.querySelector(`meta[${attr}="${key}"]`);
    if (!content) {
        el?.remove();
        return;
    }
    if (!el) {
        el = document.createElement('meta');
        el.setAttribute(attr, key);
        document.head.appendChild(el);
    }
    el.setAttribute('content', content);
}

function setCanonical(href) {
    let el = document.head.querySelector('link[rel="canonical"]');
    if (!href) return;
    if (!el) {
        el = document.createElement('link');
        el.setAttribute('rel', 'canonical');
        document.head.appendChild(el);
    }
    el.setAttribute('href', href);
}

watch(seo, (value) => {
    window.__seoTitle = value?.title || '';
    if (value?.title) document.title = value.title;
    setMeta('name', 'description', value?.description || '');
    setMeta('name', 'keywords', value?.keywords || '');
    setMeta('name', 'robots', 'index, follow');
    setMeta('name', 'google-site-verification', value?.google_verification || '');
    setMeta('property', 'og:title', value?.og_title || '');
    setMeta('property', 'og:description', value?.og_description || '');
    setMeta('property', 'og:image', value?.og_image || '');
    setMeta('property', 'og:url', value?.url || '');
    setMeta('property', 'og:type', value?.type || 'website');
    setMeta('property', 'og:site_name', value?.site_name || '');
    setMeta('property', 'og:locale', 'bn_BD');
    setMeta('name', 'twitter:card', value?.og_image ? 'summary_large_image' : 'summary');
    setMeta('name', 'twitter:title', value?.og_title || '');
    setMeta('name', 'twitter:description', value?.og_description || '');
    setMeta('name', 'twitter:image', value?.og_image || '');
    setCanonical(value?.url || '');
}, { immediate: true });
const s = computed(() => web.value.settings);
const on = (key) => s.value[key] === '1';

const isHome = computed(() => page.component === 'Site/Home');
const footerCols = computed(() => {
    let n = 1;
    if (web.value.footer?.menu1?.length) n++;
    if (web.value.footer?.menu2?.length) n++;
    return n;
});
// The design's home page is built without Bootstrap; inner pages need it.
// Toggle these classes only. Replacing className dropped theme-2 on the first
// in-app visit, so theme CSS (including the inner-page content) did not apply until a full reload.
watch(isHome, (home) => {
    document.body.classList.toggle('is-home', home);
    document.body.classList.toggle('is-inner', !home);
    const bootstrap = document.getElementById('bootstrap-css');
    if (bootstrap) bootstrap.media = home ? 'not all' : 'all';
}, { immediate: true });

const tab = computed(() => {
    const path = decodeURI(page.url.split('?')[0]);
    const home = base.value || '/';
    const match = tabs.value.find((item) => {
        const href = siteHref(item.href, base.value);
        if (item.key === 'home') return path === home || path === `${home}/`;
        return path === href || path.startsWith(`${href}/`);
    });
    return match?.key || '';
});

// Mobile drawer menu (same behaviour as the original main.js).
function toggleNav() {
    if (isMobileView()) document.body.classList.toggle('app-nav-open');
}
function closeNav() {
    document.body.classList.remove('app-nav-open');
}
function closeMenus(event) {
    if (event?.target?.closest?.('.markermenu')) return;
    openMenus.clear();
}
function onResize() {
    if (!isMobileView()) closeNav();
}

// Header clock. Months follow the Bangla website.
const months = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
const bn = (n) => String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
const pad = (n) => (n < 10 ? '0' + n : String(n));
const date = ref('');
const time = ref('');
function tick() {
    const now = new Date();
    const hour = now.getHours() % 12 || 12;
    time.value = `${bn(pad(hour))} : ${bn(pad(now.getMinutes()))} : ${bn(pad(now.getSeconds()))} ${now.getHours() >= 12 ? 'PM' : 'AM'}`;
    date.value = `${bn(now.getDate())} ${months[now.getMonth()]} ${bn(now.getFullYear())}`;
}

watch(() => web.value?.design, (design) => {
    document.body.classList.toggle('theme-2', design === '2');
    document.body.classList.toggle('theme-3', design === '3');
    document.body.classList.toggle('theme-4', design === '4');
    document.body.classList.toggle('theme-1', !['2', '3', '4'].includes(design));
}, { immediate: true });

const developer = computed(() => web.value.developer || {});
const developerParts = computed(() => String(developer.value.text || '').split('{icon}'));

const tabs = computed(() => [
    { href: '/', key: 'home', icon: 'fa-home', label: s.value.web_home_label || 'হোম' },
    { href: s.value.web_tab_notice_url || '/notice', key: 'notice', icon: 'fa-bullhorn', label: s.value.web_tab_notice_label || 'নোটিশ' },
    { href: s.value.web_tab_result_url || '/result', key: 'result', icon: 'fa-graduation-cap', label: s.value.web_tab_result_label || 'ফলাফল' },
    { href: s.value.web_tab_gallery_url || '/photo-gallery', key: 'gallery', icon: 'fa-picture-o', label: s.value.web_tab_gallery_label || 'গ্যালারি' },
]);

let clock;
let stopNavigate;
onMounted(() => {
    tick();
    clock = setInterval(tick, 1000);
    document.addEventListener('click', closeMenus);
    window.addEventListener('resize', onResize);
    stopNavigate = router.on('navigate', () => {
        closeNav();
        closeMenus();
    });
});
onBeforeUnmount(() => {
    clearInterval(clock);
    document.removeEventListener('click', closeMenus);
    window.removeEventListener('resize', onResize);
    stopNavigate?.();
});
</script>

<template>
    <div v-if="web.previewing" class="theme-preview-bar">
        ডেমো প্রিভিউ — ডিজাইন {{ web.previewing }}। লাইভ সাইটের থিম বদলায়নি।
        <a :href="previewOff">বন্ধ করুন</a>
    </div>
    <Theme2Layout v-if="web.design === '2'">
        <slot />
    </Theme2Layout>
    <Theme3Layout v-else-if="web.design === '3'">
        <slot />
    </Theme3Layout>
    <Theme4Layout v-else-if="web.design === '4'">
        <slot />
    </Theme4Layout>
    <div v-else class="wrapperSection">
        <div class="banerZone">
            <SiteLink href="/">
                <img v-if="s.web_banner_desktop" class="desktop-logo" :src="s.web_banner_desktop" :alt="web.name">
                <img v-if="s.web_banner_mobile" class="mobile-logo" :src="s.web_banner_mobile" :alt="web.name">
                <span class="mobile-name">{{ web.name }}</span>
                <h1 v-if="!s.web_banner_desktop" class="desktop-name">{{ web.name }}</h1>
            </SiteLink>
            <button type="button" class="app-menu-btn" aria-label="মেনু" @click.prevent.stop="toggleNav"><span></span><span></span><span></span></button>
            <a class="app-call" :href="web.tel" aria-label="ফোন">&#9742;</a>
        </div>

        <div class="menuSection">
            <div class="menuLeft">
                <template v-if="on('web_show_clock')">
                    <p id="FRSDATE">{{ date }}</p>
                    <p id="FRSTIME">{{ time }}</p>
                </template>
                <template v-if="on('web_show_anthem')">
                    <p>{{ s.web_anthem_label }}</p>
                    <audio controls preload="metadata" style="height:24px; margin-top:5px;">
                        <source :src="s.web_anthem_audio" type="audio/mpeg">
                        Your browser does not support the audio element.
                    </audio>
                </template>
            </div>

            <div class="menuRight">
                <ul class="nav-c info-link-top">
                    <li v-if="s.web_eiin"><a href="#" @click.prevent>{{ s.web_eiin }}</a></li>
                    <li v-if="s.web_phone"><a :href="web.tel" target="_blank">{{ s.web_phone }}</a></li>
                </ul>
                <button class="mobile-menu-toggle" @click.stop="toggleNav">{{ s.web_menu_label || 'মেনু' }} ☰</button>
            </div>
        </div>

        <div class="desktop-header-menu-section">
            <SiteMenu cls="desk" />
        </div>
        <div class="mobile-header-menu-section">
            <SiteMenu />
        </div>

        <slot />

        <footer class="site-footer">
            <div class="sf-main" :style="{ '--sf-cols': footerCols }">
                <section v-if="web.footer.menu1?.length" class="sf-col">
                    <h2 class="sf-title">{{ s.web_footer_menu1_title || 'ফুটার মেনু' }}</h2>
                    <ul class="sf-menu">
                        <li v-for="(link, i) in web.footer.menu1" :key="'m1-' + i">
                            <SiteLink :href="link.url">{{ link.title }}</SiteLink>
                        </li>
                    </ul>
                </section>

                <section v-if="web.footer.menu2?.length" class="sf-col">
                    <h2 class="sf-title">{{ s.web_footer_menu2_title || 'ফুটার মেনু' }}</h2>
                    <ul class="sf-menu">
                        <li v-for="(link, i) in web.footer.menu2" :key="'m2-' + i">
                            <SiteLink :href="link.url">{{ link.title }}</SiteLink>
                        </li>
                    </ul>
                </section>

                <section class="sf-col">
                    <h2 class="sf-title">{{ s.web_footer_contact_title || 'যোগাযোগের ঠিকানা' }}</h2>
                    <ul class="sf-contact">
                        <li v-if="s.web_address">
                            <i class="fa fa-map-marker" aria-hidden="true"></i>
                            <span class="sf-address">{{ s.web_address }}</span>
                        </li>
                        <li v-if="s.web_phone">
                            <i class="fa fa-phone" aria-hidden="true"></i>
                            <a :href="web.tel">{{ s.web_phone }}</a>
                        </li>
                        <li v-if="s.web_email">
                            <i class="fa fa-envelope" aria-hidden="true"></i>
                            <a :href="`mailto:${s.web_email}`">{{ s.web_email }}</a>
                        </li>
                        <li v-if="s.web_eiin">
                            <i class="fa fa-star" aria-hidden="true"></i>
                            <span>{{ s.web_eiin }}</span>
                        </li>
                        <li v-if="s.web_college_code">
                            <i class="fa fa-home" aria-hidden="true"></i>
                            <span>{{ s.web_college_code }}</span>
                        </li>
                    </ul>
                </section>
            </div>

            <div class="sf-bar">
                <p>{{ web.copyright }}</p>
                <p v-if="developer.text" class="sf-support">
                    <a :href="developer.url || 'https://school.xeneex.com/'" target="_blank" rel="noopener">
                        <template v-for="(part, i) in developerParts" :key="i">
                            <img v-if="i > 0" :src="developer.icon" alt="" class="sf-dev-icon" decoding="async">
                            <span :class="i > 0 ? 'sf-dev-name' : ''">{{ part }}</span>
                        </template>
                    </a>
                </p>
            </div>
        </footer>
    </div>

    <a v-if="web.whatsapp && web.design !== '4'" :href="`https://wa.me/${web.whatsapp}`" class="bubble-chat" :style="['2', '3'].includes(web.design) ? { position: 'fixed', right: '18px', bottom: '80px', width: '56px', height: '56px', maxWidth: '56px', maxHeight: '56px', padding: '0', margin: '0', borderRadius: '50%', overflow: 'hidden', display: 'flex', alignItems: 'center', justifyContent: 'center', background: '#25D366', zIndex: 9999, boxShadow: '0 4px 10px rgba(0,0,0,.25)' } : null" target="_blank" rel="noopener">
        <img src="/site/images/themes/campus-theme/assets/images/whatsapp.svg?v=3" alt="Chat" width="56" height="56" :style="['2', '3'].includes(web.design) ? { width: '56px', height: '56px', maxWidth: '56px', maxHeight: '56px', display: 'block' } : null">
    </a>

    <div v-if="web.design !== '3' && web.design !== '4'" class="app-backdrop" @click="closeNav"></div>
    <nav v-if="web.design !== '3' && web.design !== '4'" class="app-tabbar" :aria-label="s.web_menu_label || 'মেনু'">
        <SiteLink v-for="item in tabs" :key="item.key" :href="item.href" :class="{ 'is-active': tab === item.key }"><i class="fa" :class="item.icon" aria-hidden="true"></i><span>{{ item.label }}</span></SiteLink>
        <a href="#menu" class="app-tab-more" @click.prevent.stop="toggleNav"><i class="fa fa-th-large" aria-hidden="true"></i><span>{{ s.web_menu_label || 'মেনু' }}</span></a>
    </nav>
</template>

<style>
.theme-preview-bar {
    position: sticky;
    top: 0;
    z-index: 10000;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px 14px;
    padding: 8px 14px;
    background: #4c1d95;
    color: #fff;
    font: 600 14px/1.4 "Hind Siliguri", sans-serif;
    text-align: center;
}
.theme-preview-bar a { color: #fff; text-decoration: underline; }
</style>
