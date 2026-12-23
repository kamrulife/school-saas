<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import GatewayLogo from '../../Components/GatewayLogo.vue';
import SiteLink from '../Components/SiteLink.vue';

const props = defineProps({
    sliders: { type: Array, default: () => [] },
    events: { type: Array, default: () => [] },
    messages: { type: Array, default: () => [] },
    links: { type: Object, default: () => ({}) },
    photos: { type: Array, default: () => [] },
    videos: { type: Array, default: () => [] },
    notices: { type: Array, default: () => [] },
    downloads: { type: Array, default: () => [] },
    scholars: { type: Array, default: () => [] },
    scholarsTitle: { type: String, default: 'কৃতি ছাত্রছাত্রী বৃন্দ' },
    intro: { type: Object, default: null },
    paymentGateways: { type: Array, default: () => [] },
    donateBanner: { type: String, default: '/site/images/donate-banner.jpg' },
    teachers: { type: Array, default: () => [] },
});

const page = usePage();
const s = computed(() => page.props.web?.settings || {});
const on = (key) => s.value[key] === '1';
const slide = ref(0);
const section = ref('');
const keyword = ref('');
const quoteAt = ref(0);
const quotes = [
    { text: 'আল্লাহর ভয় মানুষকে অন্য সকল ভয় হইতে মুক্তি দেয়।', name: 'ইবনে সীনা' },
    { text: 'আমাকে একটি শিক্ষিত মা দাও , আমি তোমাকে শিক্ষিত জাতি দেব ।', name: 'নেপোলিয়ন বোনাপার্ট' },
    { text: 'যাহারা সৎ পথ অবলম্বন করিয়া জীবিকা নির্বাহ করেন, তাহারা আল্লাহ এর প্রিয় বন্ধু।', name: 'আল হাদিস' },
];
const downloadLoop = computed(() => {
    const rows = props.downloads || [];
    if (!rows.length) return [];
    const one = [];
    while (one.length < 10) one.push(...rows);
    return [...one, ...one];
});
const logos = computed(() => {
    const rows = [...(props.links.important || []), ...(page.props.web?.footer?.more_links || [])];
    return rows.filter((item) => item.image);
});
function fillMarquee(items) {
    if (!items.length) return [];
    const one = [];
    while (one.length < 16) one.push(...items);
    return [...one, ...one];
}
const logoLoop = computed(() => fillMarquee(logos.value));
const photoLoop = computed(() => fillMarquee(props.photos));
const teacherLoop = computed(() => fillMarquee(props.teachers || []));
const galleryVideos = computed(() => fillMarquee(props.videos || []));
const scholarLoop = computed(() => fillMarquee(props.scholars || []));
function videoThumb(video) {
    const src = `${video?.embed || ''} ${video?.url || ''}`;
    const match = src.match(/(?:embed\/|v=|youtu\.be\/|shorts\/)([A-Za-z0-9_-]{11})/);
    return match ? `https://i.ytimg.com/vi/${match[1]}/hqdefault.jpg` : '';
}
function videoHref(video) {
    return video?.url || video?.embed || '/video-gallery';
}
const linksTitle = computed(() => {
    const title = String(s.value.web_title_important_links || '').trim();
    if (!title || title.toLowerCase() === 'important links') return 'গুরুত্বপূর্ণ লিঙ্ক';
    return title;
});
const youtubeId = computed(() => {
    const src = `${s.value.web_youtube_video || ''} ${s.value.web_youtube_url || ''}`;
    const match = src.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|embed\/)([A-Za-z0-9_-]{11})/);
    return match ? match[1] : '';
});
const youtubeMp4 = computed(() => /\.(mp4|webm|ogg)(\?|#|$)/i.test(String(s.value.web_youtube_video || '')));
const showYoutube = computed(() => on('web_show_youtube') && (s.value.web_youtube_url || youtubeId.value || youtubeMp4.value));
const donate = useForm({ name: '', phone: '', amount: '', note: '', gateway: '' });
const presets = [100, 500, 1000, 5000];
function give(gateway) {
    if (!gateway) return;
    donate.gateway = gateway;
    donate.post('/donate', { preserveScroll: true });
}
const searches = [
    { value: '/student', label: 'শিক্ষার্থী' },
    { value: '/teachers', label: 'শিক্ষক' },
    { value: '/downloads', label: 'ডাউনলোড' },
    { value: '/vacation', label: 'ছুটির তালিকা' },
    { value: '/result', label: 'ফলাফল' },
    { value: '/notice', label: 'বিজ্ঞপ্তি' },
    { value: '/photo-gallery', label: 'ফটো গ্যালারী' },
];

let timer;
let quoteTimer;
function start() {
    stop();
    if (props.sliders.length < 2) return;
    timer = setInterval(() => { slide.value = (slide.value + 1) % props.sliders.length; }, 5000);
}
function stop() { clearInterval(timer); }
function startQuotes() {
    clearInterval(quoteTimer);
    if (quotes.length < 2) return;
    quoteTimer = setInterval(() => { quoteAt.value = (quoteAt.value + 1) % quotes.length; }, 4000);
}
function prevQuote() {
    quoteAt.value = (quoteAt.value + quotes.length - 1) % quotes.length;
    startQuotes();
}
function nextQuote() {
    quoteAt.value = (quoteAt.value + 1) % quotes.length;
    startQuotes();
}
function searchNow() {
    if (!section.value) return;
    const query = keyword.value.trim();
    router.visit(section.value + (query ? `?q=${encodeURIComponent(query)}` : ''));
}

const teacherVp = ref(null);
const videoVp = ref(null);
const photoVp = ref(null);
const pairBoxes = [
    [teacherVp, '--t3-tc', 2],
    [videoVp, '--t3-vc', 2],
    [photoVp, '--t3-pc', 2],
];
const pairRos = [];
function sizePairCards(box, name, count = 2) {
    if (!box) return;
    if (window.matchMedia('(min-width: 768px)').matches) {
        box.style.removeProperty(name);
        return;
    }
    const gap = 12 * (count - 1);
    box.style.setProperty(name, `${Math.max(64, Math.floor((box.clientWidth - gap) / count))}px`);
}
onMounted(() => {
    start();
    startQuotes();
    nextTick(() => {
        pairBoxes.forEach(([box, name, count]) => {
            sizePairCards(box.value, name, count);
            if (box.value && window.ResizeObserver) {
                const ro = new ResizeObserver(() => sizePairCards(box.value, name, count));
                ro.observe(box.value);
                pairRos.push(ro);
            }
        });
    });
});
onBeforeUnmount(() => {
    stop();
    clearInterval(quoteTimer);
    pairRos.forEach((ro) => ro.disconnect());
});
</script>

<template>
    <section v-if="(on('web_show_slider') && sliders.length) || notices.length" class="top_section">
        <div class="container">
            <div v-if="on('web_show_slider') && sliders.length" class="col-md-9" style="position: relative;">
                <section class="slider t3-slider">
                    <a v-for="(item, index) in sliders" :key="index" class="t3-slide" :class="{ on: slide === index }">
                        <img :src="item.image" :alt="item.caption || ''">
                    </a>
                </section>
            </div>
            <div v-if="notices.length" :class="on('web_show_slider') && sliders.length ? 'col-md-3' : 'col-md-12'">
                <aside class="t3-notices">
                    <div class="t3-notices-head">
                        <h3><i class="fa fa-bullhorn"></i> নোটিশ</h3>
                        <SiteLink href="/notice">সব নোটিশ</SiteLink>
                    </div>
                    <ul>
                        <li v-for="(item, index) in notices" :key="'n-' + index">
                            <SiteLink :href="item.url">
                                <span class="t3-ndate">
                                    <b>{{ item.day }}</b>
                                    <small>{{ item.month }} {{ item.year }}</small>
                                </span>
                                <span class="t3-ntitle">{{ item.title }}</span>
                            </SiteLink>
                        </li>
                    </ul>
                </aside>
            </div>
        </div>
    </section>

    <div v-if="on('web_show_messages') && messages.length" class="management-committee-cards">
        <article v-for="(item, index) in messages.slice(0, 2)" :key="'m-' + index" class="management-c-card">
            <div class="card-body">
                <div class="card-body-rm">
                    <SiteLink :href="item.url">
                        <div class="profile-image">
                            <img v-if="item.photo" :src="item.photo" :alt="item.heading">
                        </div>
                    </SiteLink>
                    <SiteLink :href="item.url"><div class="name">{{ item.heading }}</div></SiteLink>
                </div>
                <div class="designation">
                    <p class="t3-msg-text">{{ item.excerpt }}</p>
                    <SiteLink :href="item.url" class="details">বিস্তারিত</SiteLink>
                </div>
            </div>
        </article>
    </div>

    <section v-if="intro" class="t3-history t3-mob-only">
        <div class="container">
            <article class="t3-history-card">
                <header class="t3-sec-head">
                    <h2>{{ intro.title || 'প্রতিষ্ঠানের ইতিহাস' }}</h2>
                    <span class="t3-sec-ornament"></span>
                </header>
                <div class="t3-history-body">
                    <div v-if="intro.image" class="t3-history-media">
                        <img :src="intro.image" :alt="intro.title">
                    </div>
                    <div class="t3-history-copy">
                        <p>{{ intro.excerpt }}</p>
                        <SiteLink class="t3-history-more" :href="intro.url">বিস্তারিত পড়ুন <i class="fa fa-chevron-right"></i></SiteLink>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <section v-if="scholarLoop.length" class="t3-scholars-band t3-mob-only">
        <div class="container">
            <header class="t3-sec-head">
                <h2>{{ scholarsTitle || 'কৃতি ছাত্রছাত্রী বৃন্দ' }}</h2>
                <span class="t3-sec-ornament"></span>
            </header>
            <div class="t3-scholar-viewport">
                <div class="t3-scholar-row">
                    <SiteLink v-for="(item, index) in scholarLoop" :key="'sc-' + index" href="/scholar-students" class="t3-scholar-card">
                        <span class="t3-scholar-star"><i class="fa fa-star"></i></span>
                        <span class="t3-scholar-photo">
                            <img v-if="item.photo" :src="item.photo" :alt="item.name">
                            <i v-else class="fa fa-user"></i>
                        </span>
                        <strong>{{ item.name }}</strong>
                        <em v-if="item.category || item.designation">
                            <span v-if="item.category">{{ item.category }}</span>
                            <span v-if="item.designation">{{ item.designation }}</span>
                        </em>
                        <small v-if="item.class_name || item.period">
                            <span v-if="item.class_name">{{ item.class_name }}</span>
                            <span v-if="item.period">{{ item.period }}</span>
                        </small>
                    </SiteLink>
                </div>
            </div>
        </div>
    </section>

    <section class="t3-donate-wrap t3-mob-only">
        <div class="container">
            <div class="modern-search-card t3-donate">
                <div class="search-header">
                    <i class="fa fa-heart search-header-icon"></i>
                    <h3 class="search-title">মুক্ত হস্তে দান করুন</h3>
                </div>
                <form class="search-body t3-donate-form" @submit.prevent="give(paymentGateways[0]?.key)">
                    <div class="t3-donate-grid">
                        <label>
                            <span>নাম</span>
                            <input v-model="donate.name" type="text" maxlength="120" placeholder="আপনার নাম" required>
                            <em v-if="donate.errors.name">{{ donate.errors.name }}</em>
                        </label>
                        <label>
                            <span>মোবাইল</span>
                            <input v-model="donate.phone" type="text" maxlength="20" placeholder="01XXXXXXXXX" required>
                            <em v-if="donate.errors.phone">{{ donate.errors.phone }}</em>
                        </label>
                        <label>
                            <span>পরিমাণ (৳)</span>
                            <input v-model="donate.amount" type="number" min="10" step="1" placeholder="যেমন ৫০০" required>
                            <em v-if="donate.errors.amount">{{ donate.errors.amount }}</em>
                        </label>
                        <label>
                            <span>নোট</span>
                            <input v-model="donate.note" type="text" maxlength="300" placeholder="ঐচ্ছিক">
                            <em v-if="donate.errors.note">{{ donate.errors.note }}</em>
                        </label>
                    </div>
                    <div class="t3-donate-presets">
                        <button v-for="amount in presets" :key="'m-' + amount" type="button" :class="{ on: Number(donate.amount) === amount }" @click="donate.amount = amount">৳{{ amount }}</button>
                    </div>
                    <div v-if="paymentGateways.length" class="t3-donate-gates">
                        <button v-for="gateway in paymentGateways" :key="'mg-' + gateway.key" type="button" :disabled="donate.processing" @click="give(gateway.key)">
                            <GatewayLogo :gateway="gateway.key" />
                            <span>{{ gateway.label }}</span>
                        </button>
                    </div>
                    <p v-else class="t3-donate-wait">পেমেন্ট গেটওয়ে এখন চালু নেই।</p>
                    <em v-if="donate.errors.gateway">{{ donate.errors.gateway }}</em>
                </form>
            </div>
        </div>
    </section>

    <section class="main_home">
        <div class="container">
            <div class="row t3-classic-row">
                <div class="col-md-3 t3-classic-left">
                    <div class="modern-search-card t3-home-search">
                        <div class="search-header">
                            <i class="fa fa-search search-header-icon"></i>
                            <h3 class="search-title">অনুসন্ধান করুন</h3>
                        </div>
                        <form class="search-body modern-search-form" @submit.prevent="searchNow">
                            <div class="search-form-group">
                                <label class="search-label"><i class="fa fa-list-ul"></i> বিভাগ নির্বাচন করুন</label>
                                <div class="select-wrapper">
                                    <select v-model="section" class="modern-select" required>
                                        <option value="">-- একটি বিভাগ নির্বাচন করুন --</option>
                                        <option v-for="item in searches" :key="item.value" :value="item.value">{{ item.label }}</option>
                                    </select>
                                    <i class="fa fa-chevron-down select-arrow"></i>
                                </div>
                            </div>
                            <div class="search-form-group">
                                <label class="search-label"><i class="fa fa-keyboard-o"></i> কীওয়ার্ড লিখুন</label>
                                <div class="input-wrapper">
                                    <i class="fa fa-search input-icon"></i>
                                    <input v-model="keyword" class="modern-input" type="text" placeholder="এখানে লিখুন...">
                                </div>
                            </div>
                            <div class="search-form-group">
                                <button type="submit" class="modern-search-btn">
                                    <span class="btn-content"><i class="fa fa-search"></i> <span class="btn-text">অনুসন্ধান করুন</span></span>
                                    <span class="btn-shimmer"></span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <aside v-if="links.important?.length" class="modern-search-card t3-links">
                        <div class="search-header">
                            <i class="fa fa-link search-header-icon"></i>
                            <h3 class="search-title">{{ linksTitle }}</h3>
                        </div>
                        <div class="search-body">
                            <ul>
                                <li v-for="(item, index) in links.important" :key="'l-' + index">
                                    <SiteLink :href="item.url"><i class="fa fa-angle-right"></i><span>{{ item.title }}</span></SiteLink>
                                </li>
                            </ul>
                        </div>
                    </aside>
                </div>

                <div class="col-md-6 t3-classic-center t3-desk-only">
                    <section v-if="intro" class="t3-school-intro">
                        <div class="text-center cal_event">
                            <h3>{{ intro.title || 'বিদ্যালয় পরিচিতি ও ইতিহাস' }}</h3>
                        </div>
                        <div class="school_about">
                            <div v-if="intro.image" class="page_featured">
                                <img :src="intro.image" :alt="intro.title || 'বিদ্যালয় পরিচিতি'">
                            </div>
                            <div class="excerpt-desktop">
                                <div class="excerpt-content rich-text-content">
                                    <p>{{ intro.excerpt }}</p>
                                </div>
                            </div>
                            <p>
                                <SiteLink class="read-more" :href="intro.url">বিস্তারিত পড়ুন <i class="fa fa-chevron-right"></i></SiteLink>
                            </p>
                        </div>
                    </section>

                    <div class="modern-search-card t3-donate t3-center-donate">
                        <div class="search-header">
                            <i class="fa fa-heart search-header-icon"></i>
                            <h3 class="search-title">মুক্ত হস্তে দান করুন</h3>
                        </div>
                        <form class="search-body t3-donate-form" @submit.prevent="give(paymentGateways[0]?.key)">
                            <div class="t3-donate-grid">
                                <label>
                                    <span>নাম</span>
                                    <input v-model="donate.name" type="text" maxlength="120" placeholder="আপনার নাম" required>
                                    <em v-if="donate.errors.name">{{ donate.errors.name }}</em>
                                </label>
                                <label>
                                    <span>মোবাইল</span>
                                    <input v-model="donate.phone" type="text" maxlength="20" placeholder="01XXXXXXXXX" required>
                                    <em v-if="donate.errors.phone">{{ donate.errors.phone }}</em>
                                </label>
                                <label>
                                    <span>পরিমাণ (৳)</span>
                                    <input v-model="donate.amount" type="number" min="10" step="1" placeholder="যেমন ৫০০" required>
                                    <em v-if="donate.errors.amount">{{ donate.errors.amount }}</em>
                                </label>
                                <label>
                                    <span>নোট</span>
                                    <input v-model="donate.note" type="text" maxlength="300" placeholder="ঐচ্ছিক">
                                    <em v-if="donate.errors.note">{{ donate.errors.note }}</em>
                                </label>
                            </div>
                            <div class="t3-donate-presets">
                                <button v-for="amount in presets" :key="'d-' + amount" type="button" :class="{ on: Number(donate.amount) === amount }" @click="donate.amount = amount">৳{{ amount }}</button>
                            </div>
                            <div v-if="paymentGateways.length" class="t3-donate-gates">
                                <button v-for="gateway in paymentGateways" :key="'dg-' + gateway.key" type="button" :disabled="donate.processing" @click="give(gateway.key)">
                                    <GatewayLogo :gateway="gateway.key" />
                                    <span>{{ gateway.label }}</span>
                                </button>
                            </div>
                            <p v-else class="t3-donate-wait">পেমেন্ট গেটওয়ে এখন চালু নেই।</p>
                            <em v-if="donate.errors.gateway">{{ donate.errors.gateway }}</em>
                        </form>
                    </div>
                </div>

                <div class="col-md-3 t3-classic-right t3-desk-only">
                    <div v-if="scholars.length" class="student-corner t3-side-scholars">
                        <div class="widged">
                            <SiteLink href="/scholar-students">
                                <h3>{{ scholarsTitle || 'কৃতি ছাত্রছাত্রী বৃন্দ' }}</h3>
                            </SiteLink>
                            <div class="t3-side-scholar-viewport">
                                <div class="t3-side-scholar-track">
                                    <SiteLink
                                        v-for="(item, index) in scholars"
                                        :key="'ss-' + index"
                                        href="/scholar-students"
                                        class="t3-scholar-card t3-side-scholar-card"
                                    >
                                        <span class="t3-scholar-star"><i class="fa fa-star"></i></span>
                                        <span class="t3-scholar-photo">
                                            <img v-if="item.photo" :src="item.photo" :alt="item.name">
                                            <i v-else class="fa fa-user"></i>
                                        </span>
                                        <span class="t3-side-scholar-copy">
                                            <strong>{{ item.name }}</strong>
                                            <em v-if="item.category || item.designation">
                                                <span v-if="item.category">{{ item.category }}</span>
                                                <span v-if="item.designation">{{ item.designation }}</span>
                                            </em>
                                            <small v-if="item.class_name || item.period">
                                                <span v-if="item.class_name">{{ item.class_name }}</span>
                                                <span v-if="item.period">{{ item.period }}</span>
                                            </small>
                                        </span>
                                    </SiteLink>
                                </div>
                            </div>
                        </div>
                    </div>
                    <template v-else>
                        <div class="student-corner events t3-dl-box">
                            <div class="widged">
                                <SiteLink href="/downloads"><h3>ডাউনলোড</h3></SiteLink>
                                <div class="up_marquee1 demo2 t3-dl-marquee">
                                    <div v-if="downloadLoop.length" class="t3-dl-track">
                                        <a v-for="(file, index) in downloadLoop" :key="'dl-' + index" class="t3-dl-item" :href="file.url" target="_blank" rel="noopener">
                                            <i class="fa fa-cloud-download"></i>
                                            <span>{{ file.title }}</span>
                                        </a>
                                    </div>
                                    <p v-else class="t3-dl-empty">এখন কোনো ফাইল নেই</p>
                                </div>
                            </div>
                        </div>
                        <div class="home_latest">
                            <div class="student-corner">
                                <div class="widged">
                                    <h3 class="t3-quote-head">
                                        <span>বাণী চিরন্তনী</span>
                                        <span class="carousel-controls">
                                            <button type="button" class="prev" aria-label="আগের বাণী" @click="prevQuote"><i class="fa fa-caret-left"></i></button>
                                            <button type="button" class="next" aria-label="পরের বাণী" @click="nextQuote"><i class="fa fa-caret-right"></i></button>
                                        </span>
                                    </h3>
                                    <div class="section-content t3-quote-body">
                                        <blockquote class="quote">
                                            <p><i class="fa fa-quote-left"></i></p>
                                            <p>{{ quotes[quoteAt].text }}</p>
                                        </blockquote>
                                        <p class="people">
                                            <span class="name">--- {{ quotes[quoteAt].name }}</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    <div v-if="showYoutube" class="youtube_sidebar_card t3-desk-youtube t3-side-youtube">
                        <div class="youtube-board-title"><i class="fa fa-youtube-play"></i> {{ s.web_youtube_title || 'ইউটুবে আমরা' }}</div>
                        <div class="youtube_video_container">
                            <a class="video_wrapper" :href="s.web_youtube_url || (youtubeId ? `https://www.youtube.com/watch?v=${youtubeId}` : '/video-gallery')" target="_blank" rel="noopener">
                                <video v-if="youtubeMp4" :src="s.web_youtube_video" autoplay loop muted playsinline></video>
                                <img v-else-if="youtubeId" :src="`https://img.youtube.com/vi/${youtubeId}/hqdefault.jpg`" alt="">
                                <span class="video_overlay">
                                    <span class="play_icon"><i class="fa fa-play"></i></span>
                                    <span class="live_badge">{{ s.web_youtube_button || 'সাবস্ক্রাইব করুন' }}</span>
                                </span>
                            </a>
                            <div class="youtube_footer">
                                <a class="yt_btn" :href="s.web_youtube_url || '/video-gallery'" target="_blank" rel="noopener">
                                    <i class="fa fa-youtube-play"></i> {{ s.web_youtube_visit || 'আমাদের চ্যানেল ভিজিট করুন' }}
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row t3-home-row">
                <div class="col-md-6 t3-home-left">
                    <div v-if="on('web_show_teachers') && teacherLoop.length" class="t3-teachers">
                        <header class="t3-sec-head">
                            <h2>{{ s.web_title_teachers || 'আমাদের শিক্ষকমণ্ডলী' }}</h2>
                            <span class="t3-sec-ornament"></span>
                        </header>
                        <div ref="teacherVp" class="t3-teacher-viewport">
                            <div class="t3-teacher-row">
                                <a v-for="(t, index) in teacherLoop" :key="'t-' + index" :href="t.url || '/teachers'" class="t3-teacher-card">
                                    <span class="t3-teacher-photo">
                                        <img v-if="t.photo" :src="t.photo" :alt="t.name">
                                        <i v-else class="fa fa-user"></i>
                                    </span>
                                    <strong>{{ t.name }}</strong>
                                    <em v-if="t.designation">{{ t.designation }}</em>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 t3-home-right">
                    <div v-if="galleryVideos.length" class="t3-videos">
                        <header class="t3-sec-head">
                            <h2>ভিডিও গ্যালারী</h2>
                            <span class="t3-sec-ornament"></span>
                        </header>
                        <div ref="videoVp" class="t3-video-viewport">
                            <div class="t3-video-row">
                                <a v-for="(video, index) in galleryVideos" :key="'v-' + index" class="t3-video-card" :href="videoHref(video)" target="_blank" rel="noopener">
                                    <span class="t3-video-thumb">
                                        <img v-if="videoThumb(video)" :src="videoThumb(video)" :alt="video.title">
                                        <i class="fa fa-play-circle"></i>
                                    </span>
                                    <strong>{{ video.title }}</strong>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div v-if="photoLoop.length" class="t3-photos">
                        <header class="t3-sec-head">
                            <h2>ফটো গ্যালারী</h2>
                            <span class="t3-sec-ornament"></span>
                        </header>
                        <div ref="photoVp" class="t3-photo-viewport">
                            <div class="t3-photo-row">
                                <a v-for="(item, index) in photoLoop" :key="'p-' + index" class="t3-photo-card" :href="item.url || '/photo-gallery'">
                                    <span class="t3-photo-thumb">
                                        <img :src="item.image" :alt="item.title || ''">
                                    </span>
                                    <strong>{{ item.title }}</strong>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section v-if="logoLoop.length || photoLoop.length" class="home_carosal">
        <div class="t3-logo-row">
            <a v-for="(item, index) in (logoLoop.length ? logoLoop : photoLoop)" :key="'g-' + index" :href="item.url || '/photo-gallery'" target="_blank" rel="noopener" class="t3-logo">
                <img :src="item.image" :alt="item.title || ''">
            </a>
        </div>
    </section>
</template>
