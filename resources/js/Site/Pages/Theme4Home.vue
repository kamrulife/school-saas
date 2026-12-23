<script setup>
import { computed, nextTick, onMounted, onBeforeUnmount, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';

const props = defineProps({
    title: String,
    teachers: { type: Array, default: () => [] },
    notices: { type: Array, default: () => [] },
});

const page = usePage();
const web = computed(() => page.props.web || {});
const t4 = computed(() => web.value.t4 || {});
const slides = computed(() => (t4.value.show_slider === false ? [] : (web.value.sliders || [])));
const tickers = computed(() => web.value.tickers || []);
const messages = computed(() => (t4.value.show_messages === false ? [] : (web.value.messages || [])));
const boxes = computed(() => (web.value.boxes || []).filter((b) => b.items?.length));
const boxRows = computed(() => {
    const rows = [];
    for (let i = 0; i < boxes.value.length; i += 2) rows.push(boxes.value.slice(i, i + 2));
    return rows;
});
const sidebar = computed(() => web.value.sidebar || []);
const important = computed(() => web.value.important || []);
const official = computed(() => web.value.official || []);
const teachers = computed(() => (t4.value.show_teachers === false ? [] : props.teachers) || []);
const videos = computed(() => (t4.value.show_videos === false ? [] : (web.value.videos || [])));
const notices = computed(() => props.notices || []);
const aboutTitle = computed(() => t4.value.about_title || '');
const aboutBody = computed(() => t4.value.about_body || '');
const aboutImage = computed(() => t4.value.about_image || '');
const aboutUrl = computed(() => t4.value.about_url || '/demo/about');
/** Home shows a short excerpt like school2; full text is on the about page. */
const ABOUT_HOME_LIMIT = 220;
const aboutExcerpt = computed(() => {
    const plain = String(aboutBody.value)
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
    if (plain.length <= ABOUT_HOME_LIMIT) return plain;
    return `${plain.slice(0, ABOUT_HOME_LIMIT).replace(/\s+\S*$/, '').trim()}.....`;
});
const promo = computed(() => t4.value.promo || '');
const facebookUrl = computed(() => t4.value.facebook_url || '');
const homeNotices = computed(() => (notices.value || []).slice(0, 5));
/** Photo-gallery slot on school2 is the Notice card carousel. */
const cardNotices = computed(() => (t4.value.show_gallery === false ? [] : (notices.value || []).slice(0, 12)));
const noticeCardTitle = computed(() => t4.value.title_photos || 'Notice');
const noticeBadge = '/site/theme4/assets/images/notice.png';
const bnDigits = (n) => String(n).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);
function noticeHref(n) {
    return n.viewUrl || n.url || '/notice';
}

let carousels = [];

function destroyCarousels() {
    const $ = window.jQuery;
    if (!$) return;
    carousels.forEach((el) => {
        const $el = $(el);
        if ($el.data('owl.carousel')) $el.trigger('destroy.owl.carousel');
    });
    carousels = [];
}

function initCarousels() {
    const $ = window.jQuery;
    if (!$ || !$.fn.owlCarousel) return;
    destroyCarousels();
    // Options mirrored from school2 assets/front/assets/js/main*.js
    const map = [
        ['.slider-active', {
            loop: true, dots: true, nav: true, margin: 15, autoplay: true, smartSpeed: 2000, autoplayTimeout: 6000, animateOut: 'fadeOut',
            navText: ["<i class='las la-arrow-left'></i>", "<i class='las la-arrow-right'></i>"],
            responsive: { 0: { items: 1 }, 1000: { items: 1 } },
        }],
        ['.speech-active', {
            loop: true, dots: true, nav: false, margin: 0, autoplay: true, smartSpeed: 1000, autoplayTimeout: 5000, autoplayHoverPause: true,
            responsive: { 0: { items: 1 }, 768: { items: 2 }, 1000: { items: 2 } },
        }],
        ['.teacher_list', {
            loop: true, dots: true, nav: false, margin: 15, autoplay: true, smartSpeed: 1000, autoplayTimeout: 5000,
            responsive: { 0: { items: 1 }, 480: { items: 2 }, 768: { items: 3 }, 1000: { items: 4 } },
        }],
        ['.video-list', {
            loop: true, dots: true, nav: false, margin: 15, autoplay: true, smartSpeed: 1000, autoplayTimeout: 5000,
            responsive: { 0: { items: 1 }, 768: { items: 2 }, 1000: { items: 3 } },
        }],
        ['.blog-active', {
            loop: true, dots: true, nav: false, margin: 5, autoplay: true, smartSpeed: 1000, autoplayTimeout: 5000,
            responsive: { 0: { items: 1 }, 480: { items: 2 }, 768: { items: 2 }, 1000: { items: 3 } },
        }],
    ];
    map.forEach(([sel, opts]) => {
        const el = document.querySelector(sel);
        if (!el || !el.children.length) return;
        const $el = $(el);
        if ($el.hasClass('owl-loaded')) {
            $el.trigger('destroy.owl.carousel');
            $el.removeClass('owl-loaded owl-hidden');
            $el.find('.owl-stage-outer').children().unwrap();
        }
        $el.owlCarousel(opts);
        carousels.push(el);
    });
}

onMounted(async () => {
    await nextTick();
    setTimeout(initCarousels, 50);
});
onBeforeUnmount(destroyCarousels);
watch([slides, messages, teachers, videos, cardNotices], async () => {
    await nextTick();
    setTimeout(initCarousels, 50);
});

function ytThumb(video) {
    if (video.thumb) return video.thumb;
    const src = `${video?.embed || ''} ${video?.url || ''}`;
    const match = src.match(/(?:embed\/|v=|youtu\.be\/|shorts\/)([A-Za-z0-9_-]{11})/);
    return match ? `https://i.ytimg.com/vi/${match[1]}/mqdefault.jpg` : '';
}
</script>

<template>
    <Head :title="title" />

    <div v-if="slides.length" class="slider-section">
        <div class="slider-content">
            <div class="slider-active owl-carousel">
                <div v-for="(slide, i) in slides" :key="'s-' + i" class="slider_wrpp">
                    <div class="slide_image">
                        <a href="#"><img :src="slide.image" :alt="slide.caption || t4.name"></a>
                    </div>
                    <div v-if="slide.caption" class="slider-padding">
                        <div class="container">
                            <div class="slider-item">
                                <h1 class="slider-title">{{ slide.caption }}</h1>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-if="tickers.length" class="top-scroll-section5">
        <div class="alert" role="alert">
            <div class="scroll-section5">
                <div class="row">
                    <div class="col-md-12">
                        <div class="top_scroll2">
                            <div class="scroll5-left">
                                <div id="scroll5-left"><span>{{ t4.ticker_title || 'জরুরী ঘোষণা' }} :</span></div>
                            </div>
                            <div class="scroll5-right">
                                <marquee direction="left" scrollamount="5" onmouseover="this.stop()" onmouseout="this.start()">
                                    <SiteLink v-for="(item, i) in tickers" :key="'t-' + i" :href="item.url || '#'">
                                        <i class="las la-exclamation-circle"></i> {{ item.title }}
                                    </SiteLink>
                                </marquee>
                            </div>
                            <div class="scroolbar5">
                                <button type="button" data-bs-dismiss="alert" aria-label="Close"><span aria-hidden="true">×</span></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="elitesDesign_main_section">
        <div class="row">
            <div class="col-lg-9 col-md-9">
                <div v-if="aboutTitle || aboutExcerpt" class="about_section">
                    <div class="row">
                        <div class="col-lg-12 col-md-12">
                            <h3 class="about-title"><i class="las la-address-card"></i> {{ aboutTitle }}</h3>
                            <div v-if="aboutImage" class="about_image">
                                <img :src="aboutImage" :alt="aboutTitle">
                            </div>
                            <div class="about_content">
                                <p>{{ aboutExcerpt }}</p>
                                <SiteLink :href="aboutUrl">বিস্তারিত</SiteLink>
                            </div>
                        </div>
                    </div>
                </div>

                <section v-if="messages.length" class="speech-section">
                    <div class="row">
                        <div class="col-lg-12 col-md-12">
                            <div class="speech-active owl-carousel">
                                <div v-for="(msg, i) in messages" :key="'msg-' + i" class="speech-wrpp">
                                    <h4 class="about-title"><i class="las la-address-book"></i> {{ msg.heading }}</h4>
                                    <div v-if="msg.photo" class="speech-image">
                                        <img :src="msg.photo" :alt="msg.name || msg.heading">
                                    </div>
                                    <div class="speech-content">
                                        <p>{{ msg.excerpt || msg.name }}</p>
                                        <SiteLink :href="msg.url || '#'">বিস্তারিত</SiteLink>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <div v-if="promo" class="widget_area" style="margin: 16px 0;">
                    <img :src="promo" alt="" style="width: 100%; height: auto;">
                </div>

                <section v-if="boxes.length" class="category_section">
                    <div v-for="(row, ri) in boxRows" :key="'br-' + ri" class="row">
                        <div v-for="(box, bi) in row" :key="'b-' + ri + '-' + bi" class="col-lg-6 col-md-6">
                            <div class="category_item">
                                <h3 :class="box.title_class || 'information-title1'">
                                    <i class="las la-bars"></i> {{ box.title }}
                                </h3>
                                <div class="cat_item_padding">
                                    <div v-if="box.icon" class="category_image">
                                        <img :src="box.icon" :alt="box.title">
                                    </div>
                                    <div class="cat_menu">
                                        <ul class="menu">
                                            <li v-for="(item, ii) in box.items" :key="'bi-' + ii">
                                                <i class="las la-check"></i>
                                                <SiteLink :href="item.url || '#'">{{ item.title }}</SiteLink>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-lg-3 col-md-3">
                <div v-if="sidebar.length" class="academic_information">
                    <ul class="menu">
                        <li v-for="(link, i) in sidebar" :key="'sb-' + i">
                            <SiteLink :href="link.url || '#'">
                                <i class="lar la-arrow-alt-circle-right"></i> {{ link.title }}
                            </SiteLink>
                        </li>
                    </ul>
                </div>

                <div class="notic_board">
                    <div class="notic_board_title">
                        <i class="las la-bars"></i> {{ t4.title_notices || 'নোটিশ বোর্ড' }}
                    </div>
                    <div class="noitc_board_item">
                        <marquee direction="up" height="200" scrollamount="3" onmouseover="this.stop()" onmouseout="this.start()">
                            <ul>
                                <li v-for="(notice, i) in homeNotices" :key="'n-' + i">
                                    <i class="lar la-arrow-alt-circle-right"></i>
                                    <SiteLink :href="notice.url || '/notice'">
                                        <strong>{{ bnDigits(String(i + 1).padStart(2, '0')) }}-</strong> {{ notice.title }}
                                    </SiteLink>
                                </li>
                                <li v-if="!homeNotices.length">
                                    <i class="lar la-arrow-alt-circle-right"></i>
                                    <SiteLink href="/notice">নোটিশ দেখুন</SiteLink>
                                </li>
                            </ul>
                        </marquee>
                    </div>
                </div>

                <div v-if="important.length" class="official_link">
                    <div class="oLink_litle">
                        <i class="las la-bars"></i> {{ t4.title_important || 'গুরুত্বপূর্ণ লিংক' }}
                    </div>
                    <div class="oLink_menu">
                        <ul class="menu">
                            <li v-for="(link, i) in important" :key="'im-' + i">
                                <SiteLink :href="link.url || '#'" blank>
                                    <i class="lar la-arrow-alt-circle-right"></i> {{ link.title }}
                                </SiteLink>
                            </li>
                        </ul>
                    </div>
                </div>

                <div v-if="official.length" class="official_link">
                    <div class="oLink_litle">
                        <i class="las la-bars"></i> {{ t4.title_official || 'অফিসিয়াল লিংক' }}
                    </div>
                    <div class="oLink_menu">
                        <ul class="menu">
                            <li v-for="(link, i) in official" :key="'of-' + i">
                                <SiteLink :href="link.url || '#'" blank>
                                    <i class="lar la-arrow-alt-circle-right"></i> {{ link.title }}
                                </SiteLink>
                            </li>
                        </ul>
                    </div>
                </div>

                <div v-if="facebookUrl" class="widget_area" style="margin-top: 16px;">
                    <iframe
                        :src="`https://www.facebook.com/plugins/page.php?href=${encodeURIComponent(facebookUrl)}&tabs=timeline&width=340&height=320&small_header=false&adapt_container_width=true&hide_cover=false&show_facepile=true`"
                        width="100%"
                        height="320"
                        style="border:none;overflow:hidden"
                        scrolling="no"
                        frameborder="0"
                        allowfullscreen
                        allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                        title="Facebook"
                    />
                </div>
            </div>
        </div>
    </section>

    <section v-if="teachers.length" class="teacher_section">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12">
                    <div class="teacher_title">
                        {{ t4.title_teachers || 'Our Teacher' }}
                        <div class="icon_image">
                            <img src="/site/theme4/assets/images/icon-image.png" alt="">
                        </div>
                    </div>
                    <div class="teacher_list owl-carousel">
                        <div v-for="(teacher, i) in teachers" :key="'te-' + i" class="teacher_wrpp">
                            <div class="teacher_image">
                                <img :src="teacher.photo || '/icons/icon.svg'" :alt="teacher.name">
                            </div>
                            <div class="teacher_content">
                                <h4 class="teacher_name">
                                    <SiteLink :href="teacher.url || '/teachers'">{{ teacher.name }}</SiteLink>
                                </h4>
                                <h6 class="teacher_deg">{{ teacher.designation }}</h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div v-if="videos.length" class="video-seciton">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12">
                    <div class="video-section-wrpp">
                        <div class="video-seciton-title">{{ t4.title_videos || 'Video Gallery' }}</div>
                        <div class="video-seciton-img">
                            <img src="/site/theme4/assets/images/icon-image.png" alt="">
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="video-list owl-carousel">
                        <div v-for="(video, i) in videos" :key="'v-' + i" class="video-wrpp">
                            <div class="video-item">
                                <img :src="ytThumb(video)" :alt="video.title">
                                <a :href="video.url || video.embed" class="video-icon" target="_blank" rel="noopener">
                                    <i class="la la-play"></i>
                                </a>
                            </div>
                            <div class="video-title">
                                <a :href="video.url || video.embed" target="_blank" rel="noopener">{{ video.title }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section v-if="cardNotices.length" class="blog-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12">
                    <div class="sec-content">
                        <h1 class="sec-title teacher_title" style="margin-bottom: 0;">
                            {{ noticeCardTitle }}
                            <div class="icon_image secIcon">
                                <img src="/site/theme4/assets/images/heading-line.png" alt="">
                            </div>
                        </h1>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="blog-active owl-carousel">
                        <div v-for="(notice, i) in cardNotices" :key="'bn-' + i" class="blog-wrpp">
                            <figure class="blog-image">
                                <SiteLink :href="noticeHref(notice)">
                                    <img :src="notice.image || noticeBadge" alt="জরুরী নোটিশ">
                                </SiteLink>
                            </figure>
                            <div class="blog-item">
                                <h1 class="blog-title">
                                    <SiteLink :href="noticeHref(notice)">
                                        <strong>{{ String(i + 1).padStart(2, '0') }}-</strong> {{ notice.title }}
                                    </SiteLink>
                                </h1>
                                <div class="blog-btn">
                                    <SiteLink :href="noticeHref(notice)">
                                        <i class="las la-angle-right"></i> বিস্তারিত
                                    </SiteLink>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
