<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';
import Theme3Inner from '../Components/Theme3Inner.vue';
import Theme3Menu from '../Components/Theme3Menu.vue';

const page = usePage();
const web = computed(() => page.props.web || {});
const s = computed(() => web.value.settings || {});
const on = (key) => s.value[key] === '1';
/** Nav comes only from Website menu (সাইট মেনু) — no code-injected items. */
const menuAll = computed(() => web.value.menu || []);
const menuTop = computed(() => menuAll.value.filter((item) => !item.hide_on_top));
const tickers = computed(() => (web.value.tickers || []).filter((item) => item?.title));
const tickerLoop = computed(() => (tickers.value.length ? [...tickers.value, ...tickers.value] : []));
const tickerLabel = computed(() => s.value.web_title_ticker || 'বিজ্ঞপ্তি');
const developer = computed(() => web.value.developer || {});
const developerParts = computed(() => String(developer.value.text || '').split('{icon}'));
const footerCols = computed(() => {
    let n = 1;
    if (web.value.footer?.menu1?.length) n++;
    if (web.value.footer?.menu2?.length) n++;
    return n;
});
const navOpen = ref(false);
const barePage = computed(() => ['Site/Home', 'Site/DonateThanks', 'Site/IdScan', 'Site/AdmitScan'].includes(page.component));
const path = computed(() => decodeURI((page.url || '/').split('?')[0]));
const tabs = computed(() => [
    { href: '/', key: 'home', icon: 'fa-home', label: s.value.web_home_label || 'হোম' },
    { href: s.value.web_tab_notice_url || '/notice', key: 'notice', icon: 'fa-bullhorn', label: s.value.web_tab_notice_label || 'নোটিশ' },
    { href: s.value.web_tab_result_url || '/result', key: 'result', icon: 'fa-graduation-cap', label: s.value.web_tab_result_label || 'ফলাফল' },
    { href: s.value.web_tab_gallery_url || '/photo-gallery', key: 'gallery', icon: 'fa-picture-o', label: s.value.web_tab_gallery_label || 'গ্যালারি' },
]);
const tabOn = (href) => href === '/' ? path.value === '/' : path.value === href || path.value.startsWith(href + '/');

watch(() => page.url, () => { navOpen.value = false; });
watch(navOpen, (open) => {
    document.body.classList.toggle('t3-nav-open', open);
});
onBeforeUnmount(() => document.body.classList.remove('t3-nav-open'));
</script>

<template>
    <div class="t3-shell" :class="{ 't3-nav-open': navOpen }">
        <header class="t3-appbar">
            <button type="button" class="t3-app-menu" aria-label="মেনু" :aria-expanded="navOpen" @click="navOpen = !navOpen">
                <span></span><span></span><span></span>
            </button>
            <SiteLink href="/" class="t3-app-brand">
                <img v-if="web.logo" :src="web.logo" alt="">
                <strong>{{ web.name }}</strong>
            </SiteLink>
            <a v-if="web.tel" class="t3-app-call" :href="web.tel" aria-label="ফোন">☎</a>
        </header>

        <div class="t3-backdrop" @click="navOpen = false"></div>
        <aside class="t3-drawer" aria-label="মোবাইল মেনু">
            <div class="t3-drawer-head">
                <img v-if="web.logo" :src="web.logo" alt="">
                <div>
                    <strong>{{ web.name }}</strong>
                    <small v-if="s.web_address">{{ s.web_address }}</small>
                </div>
            </div>
            <nav class="t3-drawer-nav">
                <Theme3Menu :items="menuAll" show-hidden />
            </nav>
        </aside>

        <header class="sch-blue-header">
            <div class="sch-top-nav">
                <div class="hold-div">
                    <div class="sch-meta-data">
                        <span v-if="s.web_eiin"><b>{{ s.web_eiin }}</b></span>
                        <span v-if="s.web_college_code"><b>{{ s.web_college_code }}</b></span>
                    </div>
                </div>
            </div>
            <div class="sch-content-wrap">
                <div class="sch-brand-side">
                    <img v-if="web.logo" class="sch-brand-mark" :src="web.logo" alt="">
                    <div class="sch-brand-text">
                        <SiteLink href="/"><h1 class="sch-name">{{ web.name }}</h1></SiteLink>
                        <div v-if="s.web_address" class="sch-motto">
                            <i class="fa fa-book"></i>
                            {{ s.web_address }}
                        </div>
                    </div>
                </div>
                <div class="sch-contact-group">
                    <div v-if="s.web_phone" class="sch-info-box">
                        <div class="sch-icon-wrapper"><i class="fa fa-phone"></i></div>
                        <div class="sch-details">
                            <span>জরুরী যোগাযোগ</span>
                            <b><a :href="web.tel">{{ s.web_phone }}</a></b>
                        </div>
                    </div>
                    <div v-if="s.web_email" class="sch-info-box">
                        <div class="sch-icon-wrapper"><i class="fa fa-envelope"></i></div>
                        <div class="sch-details">
                            <span>ইমেইল আইডি</span>
                            <b><a :href="`mailto:${s.web_email}`">{{ s.web_email }}</a></b>
                        </div>
                    </div>
                    <button type="button" class="navbar-toggle" aria-label="মেনু" @click="navOpen = !navOpen">
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                        <span class="icon-bar"></span>
                    </button>
                </div>
            </div>
        </header>

        <div class="desk-hide collapse navbar-collapse" :class="{ in: navOpen }">
            <Theme3Menu :items="menuTop" />
        </div>

        <section class="main_menu">
            <div class="f100" id="nav">
                <div class="container">
                    <nav class="navbar navbar-default">
                        <div class="collapse navbar-collapse">
                            <Theme3Menu :items="menuTop" />
                        </div>
                    </nav>
                </div>
            </div>
        </section>

        <section v-if="tickers.length && on('web_show_ticker')" class="t3-ticker">
            <div class="container">
                <div class="clearfix breaking_news_sec">
                    <div class="col-md-1 col-sm-2 col-xs-4 bkn_left">
                        <div class="breaking_news">{{ tickerLabel }}</div>
                    </div>
                    <div class="col-md-11 col-sm-10 col-xs-8 running-txt">
                        <div class="marquee" style="visibility: visible; display: block;">
                            <ul class="top_marquee">
                                <li v-for="(item, index) in tickerLoop" :key="'tk-' + index">
                                    <SiteLink :href="item.url || '/notice'">
                                        * <i class="fa fa-sign-out"></i> {{ item.title }}
                                    </SiteLink>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <slot v-if="barePage" />
        <Theme3Inner v-else>
            <slot />
        </Theme3Inner>

        <footer class="site-footer">
            <div class="sf-main" :style="{ '--sf-cols': footerCols }">
                <section v-if="web.footer?.menu1?.length" class="sf-col">
                    <h2 class="sf-title">{{ s.web_footer_menu1_title || 'ফুটার মেনু' }}</h2>
                    <ul class="sf-menu">
                        <li v-for="(link, i) in web.footer.menu1" :key="'m1-' + i">
                            <SiteLink :href="link.url">{{ link.title }}</SiteLink>
                        </li>
                    </ul>
                </section>
                <section v-if="web.footer?.menu2?.length" class="sf-col">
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

        <nav class="t3-tabbar" aria-label="মোবাইল মেনু">
            <SiteLink v-for="item in tabs" :key="item.key" :href="item.href" :class="{ 'is-on': tabOn(item.href) }">
                <i class="fa" :class="item.icon" aria-hidden="true"></i>
                <span>{{ item.label }}</span>
            </SiteLink>
            <button type="button" class="t3-tab-more" :class="{ 'is-on': navOpen }" @click="navOpen = !navOpen">
                <i class="fa fa-th-large" aria-hidden="true"></i>
                <span>{{ s.web_menu_label || 'মেনু' }}</span>
            </button>
        </nav>
    </div>
</template>
