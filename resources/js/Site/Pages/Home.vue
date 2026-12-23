<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import SiteMenu from '../Components/SiteMenu.vue';
import Theme2Home from './Theme2Home.vue';
import Theme3Home from './Theme3Home.vue';
import Theme4Home from './Theme4Home.vue';
import css from '../css/home.css?raw';

const props = defineProps({
    title: String,
    sliders: Array,
    events: Array,
    tickers: Array,
    messages: Array,
    governing: Array,
    harassment: Array,
    cabinet: Array,
    teachers: Array,
    attendance: Object,
    links: Object,
    boardResults: Array,
    hits: Object,
    today: Object,
    videos: { type: Array, default: () => [] },
    photos: { type: Array, default: () => [] },
    notices: { type: Array, default: () => [] },
    downloads: { type: Array, default: () => [] },
    scholars: { type: Array, default: () => [] },
    scholarsTitle: { type: String, default: 'কৃতি ছাত্রছাত্রী বৃন্দ' },
    intro: { type: Object, default: null },
    paymentGateways: { type: Array, default: () => [] },
    donateBanner: { type: String, default: '/site/images/donate-banner.jpg' },
});

const page = usePage();
const s = computed(() => page.props.web.settings);
const on = (key) => s.value[key] === '1';
const bn = (value) => String(value).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]);

const IMG = '/site/images/themes/campus-theme/assets/images/current-theme-img';
const AVATAR = '/icons/icon.svg';
const speed = computed(() => Math.max(1, Math.min(10, parseInt(s.value.web_ticker_speed, 10) || 3)));
const staffBlocks = computed(() => [
    ['teachers', s.value.web_label_teacher_attendance, s.value.web_label_teacher_count],
    ['staff', s.value.web_label_staff_row, s.value.web_label_staff_count],
]);
const facebookCover = computed(() => s.value.web_facebook_cover || s.value.web_banner_desktop || s.value.web_banner_mobile);
const facebookUrl = computed(() => s.value.web_facebook_page || '');
const youtubeClip = computed(() => {
    const url = String(s.value.web_youtube_video || '').trim();
    const file = /\.(mp4|webm|ogg)(\?|#|$)/i.test(url) ? url : '';
    const match = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/))([A-Za-z0-9_-]{11})/);
    return { file, thumb: match ? `https://img.youtube.com/vi/${match[1]}/hqdefault.jpg` : '' };
});

// Main slider (original main.js: 5 s autoplay, pause on hover, swipe).
const slide = ref(0);
let slideTimer;
let touchX = 0;
const msgAt = ref(0);
let msgTimer;
const messagePair = computed(() => {
    const list = props.messages || [];
    if (list.length <= 2) return list;
    return [list[msgAt.value % list.length], list[(msgAt.value + 1) % list.length]];
});
const tickerLoop = computed(() => [...(props.tickers || []), ...(props.tickers || [])]);
const vidAt = ref(0);
const vidPlaying = ref('');
let vidTimer;
const videoPair = computed(() => {
    const list = props.videos || [];
    if (list.length <= 2) return list;
    const start = vidAt.value % list.length;
    return [list[start], list[(start + 1) % list.length]];
});
function ytThumb(video) {
    const src = `${video?.embed || ''} ${video?.url || ''}`;
    const match = src.match(/(?:embed\/|v=|youtu\.be\/|shorts\/)([A-Za-z0-9_-]{11})/);
    return match ? `https://i.ytimg.com/vi/${match[1]}/hqdefault.jpg` : '';
}
function startVideos() {
    clearInterval(vidTimer);
    if ((props.videos?.length || 0) > 2 && !vidPlaying.value) {
        vidTimer = setInterval(() => {
            vidAt.value = (vidAt.value + 2) % props.videos.length;
        }, 4000);
    }
}
function playVideo(video) {
    if (!video.embed) {
        if (video.url) window.open(video.url, '_blank', 'noopener');
        return;
    }
    vidPlaying.value = video.embed;
    clearInterval(vidTimer);
}
const quickLinks = computed(() => [
    ...(s.value.web_show_services === '1' ? props.links?.services || [] : []),
    ...(s.value.web_show_logins === '1' ? props.links?.logins || [] : []),
]);
function goTo(i) {
    const total = props.sliders.length;
    slide.value = ((i % total) + total) % total;
}
const startSlides = () => {
    clearInterval(slideTimer);
    if (props.sliders.length > 1) slideTimer = setInterval(() => goTo(slide.value + 1), 5000);
};
const stopSlides = () => clearInterval(slideTimer);
function touchEnd(e) {
    const endX = e.changedTouches[0].clientX;
    if (touchX - endX > 50) goTo(slide.value + 1);
    else if (endX - touchX > 50) goTo(slide.value - 1);
}

// Teacher corner slider: 4 visible (2 on phones), steps every 5 s.
const teacherSlider = ref(null);
const teacherStep = ref(0);
const teacherOffset = ref(0);
let teacherTimer;
const slidesToShow = () => (window.innerWidth < 768 ? 2 : 4);
function updateTeachers() {
    const first = teacherSlider.value?.querySelector('.teacher-slide');
    teacherOffset.value = first ? teacherStep.value * (first.offsetWidth + 15) : 0;
}
function nextTeacher() {
    const max = Math.max(0, props.teachers.length - slidesToShow());
    teacherStep.value = teacherStep.value < max ? teacherStep.value + 1 : 0;
    updateTeachers();
}

onMounted(async () => {
    if (['2', '3', '4'].includes(page.props.web?.design)) return;
    startSlides();
    await nextTick();
    updateTeachers();
    teacherTimer = setInterval(nextTeacher, 5000);
    window.addEventListener('resize', updateTeachers);
    if (props.messages.length > 2) {
        msgTimer = setInterval(() => {
            msgAt.value = (msgAt.value + 1) % props.messages.length;
        }, 4000);
    }
    startVideos();
});
onBeforeUnmount(() => {
    stopSlides();
    clearInterval(teacherTimer);
    clearInterval(msgTimer);
    clearInterval(vidTimer);
    window.removeEventListener('resize', updateTeachers);
});
</script>

<template>
    <Theme2Home v-if="page.props.web?.design === '2'" v-bind="props" />
    <Theme3Home v-else-if="page.props.web?.design === '3'" v-bind="props" />
    <Theme4Home v-else-if="page.props.web?.design === '4'" v-bind="props" />
    <template v-else>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="TechContentTop">
        <div class="topHolder">
            <div class="contentLeftMain">
                <SiteMenu />
            </div>

            <div class="contentMiddle">
                <div class="contentOne">
                    <h2 id="allheadCaption">{{ page.props.web.name }}</h2>
                </div>
                <div v-if="on('web_show_slider') && sliders.length" class="contentTwo">
                    <div id="container">
                        <div id="lofslidecontent45" class="lof-slidecontent" @mouseenter="stopSlides" @mouseleave="startSlides" @touchstart.passive="touchX = $event.touches[0].clientX" @touchend.passive="touchEnd">
                            <div class="lof-main-outer">
                                <button class="lof-previous" @click="goTo(slide - 1)">❮</button>
                                <ul class="lof-main-wapper" :style="{ transform: `translateX(-${slide * 100}%)` }">
                                    <li v-for="(item, i) in sliders" :key="i">
                                        <img :src="item.image" :alt="item.caption" :loading="i ? 'lazy' : null">
                                    </li>
                                </ul>
                                <button class="lof-next" @click="goTo(slide + 1)">❯</button>
                                <div class="slider-dots">
                                    <button v-for="(item, i) in sliders" :key="i" type="button" class="slider-dot" :class="{ active: i === slide }" @click="goTo(i)"></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="contentRight">
                <div v-if="on('web_show_events')" class="topNews">
                    <h2 id="noticeHead">
                        <i class="fa fa-calendar" aria-hidden="true"></i>
                        {{ s.web_title_events }}
                    </h2>
                    <div class="noticeDivision">
                        <ul class="currentevent">
                            <li v-for="(event, i) in events" :key="i">
                                <SiteLink :href="event.url">
                                    <span class="notice-date"><span class="notice-day">{{ event.day }}</span><span class="notice-month">{{ event.month }}</span></span>
                                    <span class="notice-copy">
                                        <span class="notice-title">{{ event.title }}</span>
                                        <span class="notice-year">{{ event.year }}</span>
                                    </span>
                                </SiteLink>
                            </li>
                        </ul>
                    </div>
                    <SiteLink class="notice-more" href="/event">{{ s.web_events_more }}</SiteLink>
                </div>
                <div v-if="on('web_show_digital')" class="digitalContent">
                    <h2>{{ s.web_digital_title }}</h2>
                    <img class="digital-art" :src="`${IMG}/digital-content.jpg`" alt="">
                    <h3>
                        <SiteLink :href="s.web_digital_url" blank>{{ s.web_digital_text }}</SiteLink>
                    </h3>
                </div>
            </div>
        </div>

        <div v-if="on('web_show_ticker') && tickers.length" class="noticeBar">
            <span class="t1m-tag">{{ s.web_title_ticker_tag || 'নোটিশ' }}</span>
            <div class="t1m-scroll">
                <div class="t1m-track">
                    <SiteLink v-for="(ticker, i) in tickerLoop" :key="'m-' + i" :href="ticker.url">{{ ticker.title }}</SiteLink>
                </div>
            </div>
            <marquee class="t1-marquee" behavior="scroll" :scrollamount="speed">
                <SiteLink v-for="(ticker, i) in tickers" :key="i" :href="ticker.url" style="text-decoration: none;color:white" :title="ticker.title">
                    <span>***{{ ticker.title }}***</span>
                </SiteLink>
            </marquee>
        </div>

        <div v-if="quickLinks.length" class="t1m-apps">
            <SiteLink v-for="(link, i) in quickLinks" :key="'app-' + i" :href="link.url" blank class="t1m-app">
                <img v-if="link.image" :src="link.image" :alt="link.title">
                <span>{{ link.title }}</span>
            </SiteLink>
        </div>

        <div v-if="on('web_show_messages') && messages.length" class="t1m-msgs">
            <article v-for="(message, i) in messagePair" :key="msgAt + '-' + i" class="t1m-card">
                <img v-if="message.photo" :src="message.photo" :alt="message.heading">
                <span v-else class="t1m-fallback">{{ message.heading?.slice(0, 1) }}</span>
                <h3>{{ message.heading }}</h3>
                <p>{{ message.excerpt }}</p>
                <SiteLink :href="message.url">{{ s.web_label_read_more || 'আরও পড়ুন' }}</SiteLink>
            </article>
        </div>

        <div v-if="on('web_show_intro') && intro" class="t1-intro">
            <div class="t1-intro-inner">
                <h2 id="allheadCaption">{{ intro.title }}</h2>
                <div class="t1-intro-body">
                    <img v-if="intro.image" :src="intro.image" :alt="intro.title">
                    <div>
                        <p>{{ intro.excerpt }}</p>
                        <SiteLink class="t1-intro-more" :href="intro.url">{{ s.web_label_read_more || 'আরও পড়ুন' }}</SiteLink>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="on('web_show_messages') && messages.length" class="contentBottom">
            <div v-for="(message, i) in messages" :key="i" :class="i === 0 ? 'bottomLeft' : 'bottomRight'">
                <h2 id="allheadCaption">{{ message.heading }}</h2>
                <p id="Beangladiscrription2">
                    <img v-if="message.photo" id="disImage" :src="message.photo" :alt="message.heading">
                    {{ message.excerpt }}
                    <SiteLink :href="message.url">
                        <img :src="`${IMG}/more-b.png`" alt="Read More">
                    </SiteLink>
                </p>
            </div>
        </div>
    </div>

    <div v-if="(on('web_show_governing') && governing.length) || (on('web_show_teachers') && teachers.length)" class="scServices">
        <div v-if="on('web_show_governing') && governing.length" class="bottomLeftfoot">
            <h2 id="allheadCaption">{{ s.web_title_governing }}</h2>
            <table class="managingBoard">
                <tbody>
                    <tr>
                        <th width="30%">{{ s.web_label_name }}</th>
                        <th width="25%">{{ s.web_label_category }}</th>
                        <th width="45%" style="text-align: center;">{{ s.web_label_designation }}</th>
                    </tr>
                    <tr v-for="(p, i) in governing" :key="i">
                        <td>{{ p.name }}</td>
                        <td>{{ p.category }}</td>
                        <td style="text-align: center;"><p>{{ p.designation }}</p></td>
                    </tr>
                </tbody>
            </table>
            <SiteLink href="/governing-body" id="Readmore2">
                <img :src="`${IMG}/more-b.png`" alt="Read More">
            </SiteLink>
        </div>

        <div v-if="on('web_show_teachers') && teachers.length" class="bottomLeftfoot">
            <h2 id="allheadCaption">{{ s.web_title_teachers }}</h2>
            <div class="teacher-slider-container">
                <div id="teacherSlider" ref="teacherSlider" class="teacher-slider" :style="{ transform: `translateX(-${teacherOffset}px)` }">
                    <div v-for="(t, i) in teachers" :key="i" class="teacher-slide">
                        <img :src="t.photo || AVATAR" :alt="t.name">
                        <p>{{ t.name }}</p>
                        <div class="designation">{{ t.designation }}</div>
                    </div>
                </div>
            </div>
            <SiteLink href="/teachers" id="Readmore2" style="margin-top: 25px;display: inline-block;">
                <img :src="`${IMG}/more-b.png`" alt="View All Teachers">
            </SiteLink>
        </div>
    </div>

    <div v-if="(on('web_show_harassment') && harassment.length) || (on('web_show_cabinet') && cabinet.length)" class="scServices">
        <div v-if="on('web_show_harassment') && harassment.length" class="bottomLeftfoot">
            <h2 id="allheadCaption">{{ s.web_title_harassment }}</h2>
            <table class="managingBoard">
                <tbody>
                    <tr>
                        <th width="40%">{{ s.web_label_name }}</th>
                        <th width="40%">{{ s.web_label_category }}</th>
                        <th width="20%">{{ s.web_label_designation }}</th>
                    </tr>
                    <tr v-for="(p, i) in harassment" :key="i">
                        <td>{{ p.name }}</td>
                        <td>{{ p.category }}</td>
                        <td>{{ p.designation }}</td>
                    </tr>
                </tbody>
            </table>
            <SiteLink href="/harassment-committee" id="Readmore2">
                <img :src="`${IMG}/more-b.png`" alt="Read More">
            </SiteLink>
        </div>

        <div v-if="on('web_show_cabinet') && cabinet.length" class="bottomLeftfoot">
            <h2 id="allheadCaption">{{ s.web_title_cabinet }}</h2>
            <table class="managingBoard">
                <tbody>
                    <tr>
                        <th width="40%">{{ s.web_label_name }}</th>
                        <th width="20%">{{ s.web_label_roll }}</th>
                        <th width="20%">{{ s.web_label_class }}</th>
                        <th width="20%">{{ s.web_label_designation }}</th>
                    </tr>
                    <tr v-for="(p, i) in cabinet" :key="i">
                        <td>{{ p.name }}</td>
                        <td>{{ p.roll }}</td>
                        <td>{{ p.class_name }}</td>
                        <td>{{ p.designation }}</td>
                    </tr>
                </tbody>
            </table>
            <SiteLink href="/student-cabinet" id="Readmore2">
                <img :src="`${IMG}/more-b.png`" alt="Read More">
            </SiteLink>
        </div>
    </div>

    <div class="TechContent">
        <div class="contentLeftMainll">
            <div v-if="on('web_show_notices') && notices.length" class="otherSection t1-home-strip">
                <h2 id="noteheadText">{{ s.web_title_notices || 'বিজ্ঞপ্তি' }}</h2>
                <ul class="linkItemStu">
                    <li v-for="(notice, i) in notices" :key="'n-' + i" :class="i === notices.length - 1 ? 'last' : ''">
                        <SiteLink :href="notice.url">{{ notice.title }}</SiteLink>
                    </li>
                </ul>
                <SiteLink href="/notice" class="t1-strip-more">{{ s.web_label_read_more || 'আরও পড়ুন' }}</SiteLink>
            </div>

            <div v-if="on('web_show_downloads') && downloads.length" class="otherSection t1-home-strip">
                <h2 id="noteheadText">{{ s.web_title_downloads || 'ডাউনলোড' }}</h2>
                <ul class="linkItemStu">
                    <li v-for="(file, i) in downloads" :key="'dl-' + i" :class="i === downloads.length - 1 ? 'last' : ''">
                        <a :href="file.url" target="_blank" rel="noopener">{{ file.title }}</a>
                    </li>
                </ul>
                <SiteLink href="/downloads" class="t1-strip-more">{{ s.web_label_read_more || 'আরও পড়ুন' }}</SiteLink>
            </div>

            <div v-if="on('web_show_scholars') && scholars.length" class="otherSection t1-home-scholars">
                <h2 id="noteheadText">{{ scholarsTitle || s.web_title_scholars || 'কৃতি ছাত্রছাত্রী বৃন্দ' }}</h2>
                <div class="t1-scholar-row">
                    <article v-for="(person, i) in scholars.slice(0, 8)" :key="'sc-' + i" class="t1-scholar">
                        <img :src="person.photo || AVATAR" :alt="person.name">
                        <div>
                            <strong>{{ person.name }}</strong>
                            <span v-if="person.designation">{{ person.designation }}</span>
                        </div>
                    </article>
                </div>
                <SiteLink href="/scholar-students" class="t1-strip-more">{{ s.web_label_read_more || 'আরও পড়ুন' }}</SiteLink>
            </div>

            <section v-if="on('web_show_photos') && photos.length" class="t1m-photos">
                <div class="t1m-vids-head">
                    <h2>{{ s.web_title_photos || 'ফটো গ্যালারী' }}</h2>
                    <SiteLink href="/photo-gallery">{{ s.web_label_all_photos || 'সব ছবি' }}</SiteLink>
                </div>
                <div class="t1m-photo-grid">
                    <SiteLink v-for="(photo, i) in photos" :key="'photo-' + i" :href="photo.url" class="t1m-photo">
                        <img :src="photo.image" :alt="photo.title">
                    </SiteLink>
                </div>
            </section>

            <section v-if="on('web_show_videos') && videos.length" class="t1m-vids">
                <div class="t1m-vids-head">
                    <h2>{{ s.web_title_videos || 'ভিডিও গ্যালারী' }}</h2>
                    <SiteLink href="/video-gallery">{{ s.web_label_all_videos || 'সব ভিডিও' }}</SiteLink>
                </div>
                <div class="t1m-vid-row" :key="vidAt">
                    <article v-for="(video, i) in videoPair" :key="vidAt + '-' + i" class="t1m-vid">
                        <div class="t1m-vid-frame">
                            <iframe v-if="video.embed && vidPlaying === video.embed" :src="`${video.embed}?autoplay=1&rel=0`" :title="video.title" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                            <button v-else type="button" class="t1m-vid-hit" @click="playVideo(video)">
                                <img :src="ytThumb(video)" :alt="video.title">
                                <span class="t1m-play" aria-hidden="true"></span>
                            </button>
                        </div>
                        <p>{{ video.title }}</p>
                    </article>
                </div>
            </section>

            <div v-if="on('web_show_students_corner') && links.students_corner.length" class="otherSection">
                <h2 id="noteheadText">{{ s.web_title_students_corner }}</h2>
                <ul class="linkItemStu">
                    <li v-for="(link, i) in links.students_corner" :key="i" :class="i === links.students_corner.length - 1 ? 'last' : ''">
                        <SiteLink :href="link.url" blank>{{ link.title }}</SiteLink>
                    </li>
                </ul>
            </div>

            <br>

            <div class="dpartmntf">
                <h3>{{ today.month }}</h3>
                <h2>{{ today.day }}</h2>
                <h4>{{ today.year }}</h4>
                <p>{{ s.web_attendance_note }}</p>
            </div>
            <template v-if="on('web_show_youtube')">
                <div class="notic_board_title" style=" padding: 12px 10px 9px 10px; line-height: 12px; color: #fff; ">{{ s.web_youtube_title }}</div>
                <div class="facebook-content" style=" padding: 10px 0; ">
                    <a class="yt-btn" :href="s.web_youtube_url || '#'" :target="s.web_youtube_url ? '_blank' : null" rel="noopener" :style="youtubeClip.thumb ? { backgroundImage: `url('${youtubeClip.thumb}')` } : null">
                        <video v-if="youtubeClip.file" :src="youtubeClip.file" autoplay loop muted playsinline></video>
                        <span class="yt-btn-label"><i class="fa fa-youtube-play" aria-hidden="true"></i> {{ s.web_youtube_button || 'সাবস্ক্রাইব করুন' }}</span>
                    </a>
                </div>
            </template>
        </div>

        <div class="contentMiddleBot">
            <template v-if="on('web_show_attendance')">
                <h2 id="allheadCaptionbc">{{ s.web_title_attendance }}</h2>
                <div class="footcontentMiddle">
                    <div class="hajira-holder">
                        <div class="dpartmnt">
                            <SiteLink href="/student-attendance" id="departMentCaption6">{{ s.web_label_student_attendance }}</SiteLink>
                            <table>
                                <tbody>
                                    <tr>
                                        <th width="15%">{{ s.web_label_class }}</th>
                                        <th width="30%">{{ s.web_label_class_count }}</th>
                                        <th width="20%">{{ s.web_label_present }}</th>
                                        <th width="35%">{{ s.web_label_date }}</th>
                                    </tr>
                                    <tr v-for="(row, i) in attendance.students" :key="i">
                                        <td width="15%">{{ row.class }}</td>
                                        <td width="30%">{{ row.total }}</td>
                                        <td width="20%">{{ row.present }}</td>
                                        <td width="35%">{{ attendance.date_bn }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="dpartmnt">
                            <SiteLink href="/student-attendance" id="departMentCaption01">{{ s.web_label_staff_attendance }}<br>&nbsp;</SiteLink>
                            <table>
                                <tbody>
                                    <template v-for="[key, heading, label] in staffBlocks" :key="key">
                                        <tr>
                                            <th colspan="5">{{ heading }}</th>
                                        </tr>
                                        <tr>
                                            <td>{{ label }}</td>
                                            <td>{{ s.web_label_present }}</td>
                                            <td>{{ s.web_label_leave }}</td>
                                            <td>{{ s.web_label_absent }}</td>
                                            <td>{{ s.web_label_date }}</td>
                                        </tr>
                                        <tr>
                                            <td>{{ attendance[key].total }}</td>
                                            <td>{{ attendance[key].present }}</td>
                                            <td>{{ attendance[key].leave }}</td>
                                            <td>{{ attendance[key].absent }}</td>
                                            <td>{{ attendance.date }}</td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </template>

            <div v-if="on('web_show_corners') && links.corners?.length" class="cornerBoxes">
                <article v-for="(corner, i) in links.corners" :key="'corner-' + i" class="cornerBox">
                    <h3 class="cornerBox-title" :style="{ background: corner.color || 'var(--web-primary)' }">
                        <i class="fa fa-folder-open" aria-hidden="true"></i> {{ corner.title }}
                    </h3>
                    <div class="cornerBox-body">
                        <img v-if="corner.icon" class="cornerBox-icon" :src="corner.icon" :alt="corner.title">
                        <ul class="cornerBox-list">
                            <li v-for="(item, j) in corner.items" :key="j">
                                <SiteLink :href="item.url" blank>{{ item.title }}</SiteLink>
                            </li>
                        </ul>
                    </div>
                </article>
            </div>
        </div>

        <div class="studentHolder">
            <div v-if="links.important.length" class="otherSectionLeft">
                <h2 id="noteheadText">{{ s.web_title_important_links }}</h2>
                <ul class="linkItem">
                    <li v-for="(link, i) in links.important" :key="i">
                        <SiteLink :href="link.url" blank>{{ link.title }}</SiteLink>
                    </li>
                </ul>
            </div>

            <div v-if="on('web_show_counter')" class="visitorBox">
                <h2 class="visitorBox-title"><i class="fa fa-bar-chart" aria-hidden="true"></i> {{ s.web_title_counter }}</h2>
                <div class="visitorBox-body">
                    <div class="visitorBox-label"><i class="fa fa-users" aria-hidden="true"></i> {{ s.web_label_visitors }}</div>
                    <div class="visitorBox-digits">
                        <span v-for="(d, i) in bn(String(hits.total).padStart(6, '0'))" :key="i">{{ d }}</span>
                    </div>
                    <div class="visitorBox-today">
                        <span><i class="fa fa-eye" aria-hidden="true"></i> {{ s.web_label_visitors_today }}</span>
                        <strong>{{ bn(hits.today) }}</strong>
                    </div>
                </div>
            </div>

            <SiteLink v-if="s.web_ad_image" class="advertisement-link-img" :href="s.web_ad_url || '#'" :blank="!!s.web_ad_url">
                <div class="leftActop" :style="`background-image:url('${s.web_ad_image}'); background-size:100% 100%; border:none; height:210px; margin-bottom:20px;`"></div>
            </SiteLink>

            <template v-if="on('web_show_facebook')">
                <div class="notic_board_title" style=" padding: 12px 10px 9px 10px; line-height: 12px; color: #fff; ">{{ s.web_facebook_title }}</div>
                <div class="fbCard">
                    <a class="fbCard-cover" :href="facebookUrl || '#'" :target="facebookUrl ? '_blank' : null" rel="noopener" :style="facebookCover ? { backgroundImage: `url('${facebookCover}')` } : null"></a>
                    <div class="fbCard-profile">
                        <a class="fbCard-logo" :href="facebookUrl || '#'" :target="facebookUrl ? '_blank' : null" rel="noopener">
                            <img v-if="s.web_facebook_logo" :src="s.web_facebook_logo" alt="">
                            <i v-else class="fa fa-facebook"></i>
                        </a>
                        <div class="fbCard-info">
                            <a class="fbCard-name" :href="facebookUrl || '#'" :target="facebookUrl ? '_blank' : null" rel="noopener">{{ s.web_facebook_name || page.props.web.name }} <i class="fa fa-check-circle"></i></a>
                            <div class="fbCard-meta">{{ s.web_facebook_followers || s.web_label_facebook_fallback }}</div>
                        </div>
                    </div>
                    <div class="fbCard-actions">
                        <a class="fbCard-btn fbCard-btn--primary" :href="facebookUrl || '#'" :target="facebookUrl ? '_blank' : null" rel="noopener"><i class="fa fa-thumbs-up"></i> {{ s.web_label_facebook_follow }}</a>
                        <a class="fbCard-btn" :href="facebookUrl || '#'" :target="facebookUrl ? '_blank' : null" rel="noopener"><i class="fa fa-external-link"></i> {{ s.web_label_facebook_open }}</a>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div v-if="(on('web_show_results') && boardResults.length) || (on('web_show_services') && links.services.length)" class="contentBottomResults">
        <div class="bottomLeft">
            <template v-if="on('web_show_results') && boardResults.length">
                <h2 id="allheadCaptionb">{{ s.web_title_results }}</h2>
                <table v-for="group in boardResults" :key="group.exam">
                    <tbody>
                        <tr>
                            <th colspan="11">{{ group.exam }} {{ s.web_label_result_suffix }}</th>
                        </tr>
                        <tr>
                            <td>{{ s.web_label_year }}</td>
                            <td>{{ s.web_label_examinees }}</td>
                            <td>{{ s.web_label_passed }}</td>
                            <td>{{ s.web_label_grade_aplus || 'A+' }}</td>
                            <td>{{ s.web_label_grade_a || 'A' }}</td>
                            <td>{{ s.web_label_grade_aminus || 'A-' }}</td>
                            <td>{{ s.web_label_grade_b || 'B' }}</td>
                            <td>{{ s.web_label_grade_c || 'C' }}</td>
                            <td>{{ s.web_label_grade_d || 'D' }}</td>
                            <td>{{ s.web_label_grade_f || 'F' }}</td>
                            <td>{{ s.web_label_percent }}</td>
                        </tr>
                        <tr v-for="row in group.rows" :key="row.year">
                            <td>{{ row.year }}</td>
                            <td v-for="(cell, i) in row.cells" :key="i">{{ cell }}</td>
                            <td>{{ row.percent }}</td>
                        </tr>
                    </tbody>
                </table>
                <SiteLink href="/exam-results" id="Readmore">
                    <img :src="`${IMG}/more-b.png`" alt="Read More">
                </SiteLink>
            </template>
        </div>

        <div class="bottomRight">
            <template v-if="on('web_show_services')">
                <div v-for="(link, i) in links.services" :key="i" class="singledown clearfix">
                    <img v-if="link.image" :src="link.image" :alt="link.title">
                    <h2>
                        <SiteLink :href="link.url" blank>{{ link.title }}</SiteLink>
                    </h2>
                </div>
            </template>
        </div>
    </div>

    <div v-if="on('web_show_logins') && links.logins.length" class="extra-content-bottom contentBottomResults">
        <div class="extra-bottom bottomRight">
            <div v-for="(link, i) in links.logins" :key="i" class="extra-singledown singledown clearfix">
                <img v-if="link.image" :src="link.image" :alt="link.title">
                <h2><SiteLink :href="link.url" blank>{{ link.title }}</SiteLink></h2>
            </div>
        </div>
    </div>
    </template>
</template>
