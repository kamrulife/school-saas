<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';
import Theme2Aside from '../Components/Theme2Aside.vue';

const page = usePage();
const web = computed(() => page.props.web || {});
const t2 = computed(() => web.value.t2 || {});
const demo = computed(() => web.value.demo || {});
const path = computed(() => (page.url || '/').split('?')[0]);
const isHome = computed(() => path.value === '/');
const fullWidth = computed(() => {
    const current = path.value;
    return current === '/apply' || current.startsWith('/apply/')
        || current === '/admit-card' || current === '/certificate' || current === '/results/public'
        || current === '/notice' || current.startsWith('/notice/')
        || current === '/contact' || current.startsWith('/contact/')
        || current === '/teachers' || current.startsWith('/teachers/');
});
const name = computed(() => t2.value.name || demo.value.name || '');
const address = computed(() => t2.value.address || demo.value.address || '');
const phone = computed(() => t2.value.phone || demo.value.phone || '');
const email = computed(() => t2.value.email || demo.value.email || '');
const logo = computed(() => t2.value.logo || web.value.logo || demo.value.logo);
const accent = computed(() => t2.value.accent || '#e48257');
const slides = computed(() => {
    if (t2.value.show_slider === false) return [];
    return web.value.sliders?.length ? web.value.sliders : (demo.value.sliders || []);
});
const menu = computed(() => {
    const items = (web.value.menu || []).filter((item) => !item.hide_on_top);
    return items.length ? items : (demo.value.menu || []);
});
function themeHex(value, fallback) {
    return /^#[0-9a-fA-F]{3,8}$/.test(String(value || '')) ? value : fallback;
}
const themeStyle = computed(() => ({
    '--t2-primary': themeHex(t2.value.primary, '#3a6351'),
    '--t2-accent': themeHex(accent.value, '#e48257'),
}));
const navOpen = ref(false);
const openMenu = ref(null);
const tabOn = (href) => path.value === href || (href !== '/' && path.value.startsWith(href));
function toggleSub(event, item, index) {
    if (!item.children?.length) return;
    event.preventDefault();
    openMenu.value = openMenu.value === index ? null : index;
}
watch(path, () => { navOpen.value = false; });
watch(navOpen, (open) => { if (!open) openMenu.value = null; });

onMounted(async () => {
    await nextTick();
    const $ = window.jQuery;
    if (!$) return;
    const slider = $('#front-image-slider');
    if (slider.length && $.fn.responsiveSlides && !slider.data('rslides')) {
        slider.responsiveSlides({
            auto: true,
            pager: false,
            nav: true,
            speed: 2000,
            maxwidth: 960,
            namespace: 'callbacks',
        });
    }
    if ($(window).width() < 980) {
        $('#jmenu .show-menu').on('click', function () {
            $('.mzr-responsive').slideToggle(400, 'linear');
        });
        $('#jmenu a.submenu').on('click', function () {
            $('#jmenu a.submenu').siblings().addClass('sibling-toggle');
            $(this).parent().find('.mzr-content').removeClass('sibling-toggle').addClass('slide-visible').slideToggle(400, 'linear');
        });
    }
});
</script>

<template>
    <a class="skip-link" href="#jmenu">Jump to Menu</a>
    <a class="skip-link" href="#btnLang">Jump to Language</a>

    <div class="container" :class="{ 't2-nav-open': navOpen }" :style="themeStyle">
        <header class="t2-appbar">
            <SiteLink href="/" class="t2-appbar-brand">
                <img v-if="logo" :src="logo" alt="">
                <span>{{ name }}</span>
            </SiteLink>
            <button type="button" class="t2-appbar-menu" :aria-expanded="navOpen" aria-label="মেনু" @click="navOpen = !navOpen">
                <i class="fa" :class="navOpen ? 'fa-times' : 'fa-bars'" aria-hidden="true"></i>
            </button>
        </header>
        <div v-show="navOpen" class="t2-nav-backdrop" @click="navOpen = false"></div>
        <div class="sixteen columns" style="background-color: #393232; box-shadow: 0 1px 5px #999999;height:40px;">
            <div :style="{ display: 'inline-block', float: 'left', width: '960px', borderBottom: `4px solid ${accent}` }">
                <div class="col" id="div-lang" style="height: 25px;">
                    <div id="newNavigation"></div>
                    <div id="div-lang-sel" style="float: left;">
                        <div style="float: left;margin-left: 5px; font-size: 14px;text-align:center">
                            <SiteLink href="/">{{ name }}</SiteLink>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sixteen columns">
            <div v-if="slides.length" class="callbacks_container" style="box-shadow: 0 1px 5px #999999;">
                <ul class="rslides" id="front-image-slider">
                    <li v-for="slide in slides" :key="slide.image">
                        <img :src="slide.image" :alt="slide.caption || name" width="960" height="220">
                    </li>
                </ul>
            </div>
            <div class="header-site-info" id="header-site-info">
                <div>
                    <div id="logo">
                        <SiteLink v-if="logo" title="Home" href="/"><img alt="Home" :src="logo"></SiteLink>
                    </div>
                    <div class="clearfix" id="site-name-wrapper">
                        <span id="site-name">
                            <SiteLink title="Home" href="/">{{ name }}</SiteLink>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="sixteen columns" id="jmenu">
            <div class="sixteen columns">
                <a href="javascript:;" class="show-menu menu-head"> মেনু নির্বাচন করুন</a>
                <div role="navigation" id="dawgdrops">
                    <ul class="meganizr mzr-slide mzr-responsive">
                        <li class="col0"><SiteLink title="Home" href="/" :style="{ backgroundImage: 'url(/site/theme2/assets/images/icon/home_dark.png)', marginTop: '5px' }"><span class="t2-home-label">হোম</span></SiteLink></li>
                        <li v-for="(item, i) in menu" :key="item.title + item.url" :class="['col' + Math.min(i + 1, 9), 'mzr-drop', { 't2-sub-open': openMenu === i }]">
                            <SiteLink :href="item.url || '#'" class="submenu" :new-tab="item.new_tab" @click="toggleSub($event, item, i)">{{ item.title }}</SiteLink>
                            <div v-if="item.children?.length" class="mzr-content drop-one-columns">
                                <div class="one-col">
                                    <h6></h6>
                                    <ul class="mzr-links">
                                        <li v-for="child in item.children" :key="child.title + child.url">
                                            <SiteLink :href="child.url || '#'" :new-tab="child.new_tab">{{ child.title }}</SiteLink>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <slot v-if="isHome" />
        <div v-else id="contents" class="sixteen columns" :key="path">
            <div :class="fullWidth ? 'sixteen columns' : 'twelve columns'" id="left-content">
                <div class="t2-page"><slot /></div>
            </div>
            <Theme2Aside v-if="!fullWidth" />
        </div>

        <div class="footer-artwork" id="footer-artwork">&nbsp;</div>
        <div class="footer-wrapper full-width" id="footer-wrapper">
            <div id="footer-menu">
                <span style="font-weight: bold;">{{ name }}</span>
                <br>
                <span v-if="address">ঠিকানাঃ {{ address }}</span>
                <br v-if="address">
                <span v-if="phone">মোবাইলঃ {{ phone }}</span>
                <br v-if="phone">
                <span v-if="email">ইমেইলঃ <a :href="`mailto:${email}`">{{ email }}</a></span>
            </div>
            <div class="footer-credit" id="footer">
                <span style="font-weight: bold;">{{ t2.footer_note }}</span>
                <br>
                <span style="font-weight: bold; font-size: 14px;"><a :href="t2.footer_url || '#'" target="_blank" rel="noopener"> {{ t2.footer_name }}</a></span><br>
                <span style="font-weight: bold;">{{ t2.footer_address }}</span>
                <span style="font-weight: bold;">{{ t2.footer_phone }}</span>
                <br>
                <span style="font-weight: bold;">{{ t2.footer_label }}</span>
                <span style="font-weight: bold; font-size: 14px;"><a :href="t2.footer_url || '#'" target="_blank" rel="noopener"> {{ t2.footer_name }}</a></span><br>
            </div>
        </div>
        <nav class="t2-tabbar" aria-label="মেনু">
            <SiteLink href="/" :class="{ 'is-on': tabOn('/') }"><i class="fa fa-home" aria-hidden="true"></i><span>হোম</span></SiteLink>
            <SiteLink href="/notice" :class="{ 'is-on': tabOn('/notice') }"><i class="fa fa-bullhorn" aria-hidden="true"></i><span>নোটিশ</span></SiteLink>
            <SiteLink href="/demo/gallery" :class="{ 'is-on': tabOn('/demo/gallery') }"><i class="fa fa-picture-o" aria-hidden="true"></i><span>গ্যালারি</span></SiteLink>
            <SiteLink href="/contact" :class="{ 'is-on': tabOn('/contact') }"><i class="fa fa-phone" aria-hidden="true"></i><span>যোগাযোগ</span></SiteLink>
            <a href="#menu" :class="{ 'is-on': navOpen }" @click.prevent="navOpen = !navOpen"><i class="fa fa-th-large" aria-hidden="true"></i><span>মেনু</span></a>
        </nav>
    </div>
</template>
