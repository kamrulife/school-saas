<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';

defineProps({ title: String });

const page = usePage();
const web = computed(() => page.props.web || {});
const t2 = computed(() => web.value.t2 || {});
const demo = computed(() => web.value.demo || {});
const banner = computed(() => t2.value.banner || demo.value.banner);
const tickers = computed(() => (web.value.tickers?.length ? web.value.tickers : demo.value.tickers) || []);
const boxes = computed(() => web.value.boxes || []);
const boxRows = computed(() => {
    const rows = [];
    for (let i = 0; i < boxes.value.length; i += 2) rows.push(boxes.value.slice(i, i + 2));
    return rows;
});
const videos = computed(() => web.value.videos || []);
const photos = computed(() => web.value.photos || []);
const events = computed(() => (t2.value.show_events === false ? [] : web.value.events) || []);
const messages = computed(() => {
    if (t2.value.show_messages === false) return [];
    return web.value.messages?.length ? web.value.messages : (demo.value.messages || []);
});
const important = computed(() => web.value.important || []);
const hotline = computed(() => t2.value.hotline || '/site/theme2/hotline1.jpg');
const map = computed(() => t2.value.map || '');

function lines(value) {
    return String(value || '').split(/\n|<br\s*\/?>/i).map((line) => line.trim()).filter(Boolean);
}

const msgSlide = ref(0);
const visibleMessages = computed(() => {
    const list = messages.value;
    if (list.length <= 2) return list;
    const i = msgSlide.value;
    return [list[i], list[i + 1]].filter(Boolean);
});
let msgTimer;
function startMsgSlide() {
    if (msgTimer) clearInterval(msgTimer);
    msgTimer = null;
    if (messages.value.length < 3) {
        msgSlide.value = 0;
        return;
    }
    msgTimer = setInterval(() => {
        const max = Math.max(0, messages.value.length - 2);
        msgSlide.value = msgSlide.value >= max ? 0 : msgSlide.value + 1;
    }, 3500);
}
onMounted(startMsgSlide);
onUnmounted(() => { if (msgTimer) clearInterval(msgTimer); });
watch(() => messages.value.length, startMsgSlide);

const vidSlide = ref(0);
const vidPlaying = ref(false);
let vidTimer;
const currentVideo = computed(() => videos.value[vidSlide.value] || null);
function youtubeId(embed) {
    const match = String(embed || '').match(/embed\/([^?&/]+)/);
    return match ? match[1] : '';
}
function videoThumb(embed) {
    const id = youtubeId(embed);
    return id ? `https://i.ytimg.com/vi/${id}/hqdefault.jpg` : '';
}
function startVidSlide() {
    if (vidTimer) clearInterval(vidTimer);
    vidTimer = null;
    if (videos.value.length < 2) return;
    vidTimer = setInterval(() => {
        if (vidPlaying.value) return;
        vidSlide.value = (vidSlide.value + 1) % videos.value.length;
    }, 4000);
}
function showVideo(index) {
    vidPlaying.value = false;
    vidSlide.value = index;
    startVidSlide();
}
function playVideo() {
    vidPlaying.value = true;
    if (vidTimer) clearInterval(vidTimer);
}
onMounted(startVidSlide);
onUnmounted(() => { if (vidTimer) clearInterval(vidTimer); });
watch(() => videos.value.length, () => {
    vidSlide.value = 0;
    vidPlaying.value = false;
    startVidSlide();
});

const anthemEl = ref(null);
const anthemOn = ref(false);
const anthemNow = ref(0);
const anthemDur = ref(0);
const anthemPct = computed(() => (anthemDur.value ? Math.min(100, (anthemNow.value / anthemDur.value) * 100) : 0));
function fmtTime(value) {
    const total = Math.max(0, Math.floor(Number(value) || 0));
    return `${Math.floor(total / 60)}:${String(total % 60).padStart(2, '0')}`;
}
function onAnthemTime() {
    const el = anthemEl.value;
    if (!el) return;
    anthemNow.value = el.currentTime || 0;
    anthemDur.value = Number.isFinite(el.duration) ? el.duration : 0;
}
function toggleAnthem() {
    const el = anthemEl.value;
    if (!el) return;
    if (el.paused) el.play().catch(() => {});
    else el.pause();
}
function seekAnthem(event) {
    const el = anthemEl.value;
    const bar = event.currentTarget;
    if (!el || !anthemDur.value || !bar) return;
    const rect = bar.getBoundingClientRect();
    const ratio = Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width));
    el.currentTime = ratio * anthemDur.value;
}
onUnmounted(() => { anthemEl.value?.pause(); });

</script>

<template>
    <Head :title="title" />
    <div id="contents" class="sixteen columns">
        <div class="twelve columns" id="left-content">
            <div class="row mainwrapper">
                <div v-if="tickers.length" class="t2-news" aria-label="নোটিশ">
                    <span class="t2-news-label">নোটিশ</span>
                    <div class="t2-news-view">
                        <div class="t2-news-track">
                            <SiteLink v-for="(item, i) in tickers" :key="'a' + i + item.title" :href="item.url || '#'">{{ item.title }}</SiteLink>
                            <SiteLink v-for="(item, i) in tickers" :key="'b' + i + item.title" :href="item.url || '#'" aria-hidden="true" tabindex="-1">{{ item.title }}</SiteLink>
                        </div>
                    </div>
                </div>
                <div v-if="banner" class="pm">
                    <a href="#" target="_blank">
                        <img :src="banner" width="100%" alt="banner">
                    </a>
                </div>

                <div v-if="tickers.length" class="scroll" style="height:40px;font-size:20px">
                    <marquee direction="left" scrollamount="4" @mouseover="$event.target.stop()" @mouseout="$event.target.start()">
                        <ul style="display: inline-flex;">
                            <li v-for="item in tickers" :key="item.url + item.title" style="display: inline-block;font-size:20px;color:blue">
                                <SiteLink :href="item.url || '#'">
                                    <p style="text-align: justify;"><span style="font-size: 14px; color:#444444">{{ item.title }}</span></p>
                                </SiteLink>
                            </li>
                        </ul>
                    </marquee>
                </div>

                <div class="row"></div>
                <div v-for="(pair, row) in boxRows" :key="row" class="row">
                    <div v-for="(box, index) in pair" :id="'box-' + (row * 2 + index + 1)" :key="box.title" class="six columns service-box box" style="height: auto;">
                        <h4>{{ box.title }}</h4>
                        <img :src="box.icon" alt="" width="100">
                        <ul class="caption fade-caption" style="margin:0">
                            <li v-for="item in box.items" :key="item.title + item.url">
                                <SiteLink :href="item.url">{{ item.title }}</SiteLink>
                            </li>
                        </ul>
                    </div>
                </div>

                <div v-if="messages.length" class="t2-msg-slider">
                    <div class="t2-msg-pair" :key="msgSlide">
                        <SiteLink v-for="message in visibleMessages" :key="message.url + message.heading" :href="message.url || '#'" class="t2-msg-card">
                            <span class="t2-msg-body">
                                <span class="t2-msg-head">{{ message.heading }}</span>
                                <img v-if="message.photo" class="t2-msg-photo" :src="message.photo" :alt="message.name || message.heading">
                                <strong v-if="message.name">{{ message.name }}</strong>
                                <span v-for="(line, i) in lines(message.role)" :key="i" class="t2-msg-role">{{ line }}</span>
                            </span>
                        </SiteLink>
                    </div>
                </div>

                <br><br>
                <div v-if="videos.length" class="row t2-vids-desktop">
                    <h4>ভিডিও গ্যালারী</h4>
                    <hr>
                    <div v-for="video in videos" :key="video.embed" class="four columns columns" style="text-align: center;">
                        <div class="row">
                            <div style="padding: 5px;" class="col-md-4">
                                <iframe frameborder="0" width="100%" :src="video.embed" :title="video.title"></iframe>
                            </div>
                        </div>
                    </div>
                    <br>
                </div>
                <div v-if="currentVideo" class="t2-vids">
                    <div class="t2-vids-head">
                        <h4>ভিডিও গ্যালারী</h4>
                        <SiteLink href="/video-gallery">সব ভিডিও</SiteLink>
                    </div>
                    <article class="t2-vid-card" :key="vidSlide">
                        <div class="t2-vid-frame">
                            <iframe v-if="vidPlaying" :src="currentVideo.embed + '?autoplay=1&rel=0'" :title="currentVideo.title" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                            <button v-else type="button" class="t2-vid-poster" @click="playVideo">
                                <img :src="videoThumb(currentVideo.embed)" :alt="currentVideo.title">
                                <span class="t2-vid-play" aria-hidden="true"></span>
                            </button>
                        </div>
                        <p>{{ currentVideo.title }}</p>
                    </article>
                    <div v-if="videos.length > 1" class="t2-vid-dots">
                        <button v-for="(video, i) in videos" :key="video.embed" type="button" :class="{ on: vidSlide === i }" :aria-label="video.title" @click="showVideo(i)"></button>
                    </div>
                </div>
                <div v-if="photos.length" class="row t2-photos-desktop">
                    <h4>ফটো গ্যালারী</h4>
                    <hr>
                    <div v-for="photo in photos" :key="photo.image" class="four columns" style="text-align: center;">
                        <a :href="'/demo/gallery'"><img :src="photo.image" :alt="photo.title || 'ফটো'" style="width:100%;height:140px;object-fit:cover"></a>
                    </div>
                    <br>
                </div>
                <div v-if="photos.length" class="t2-photos">
                    <div class="t2-vids-head">
                        <h4>ফটো গ্যালারী</h4>
                        <SiteLink href="/demo/gallery">সব ছবি</SiteLink>
                    </div>
                    <div class="t2-photo-grid">
                        <a v-for="photo in photos" :key="photo.image" class="t2-photo-tile" :href="photo.image" target="_blank" rel="noopener">
                            <img :src="photo.image" :alt="photo.title || 'ফটো'">
                            <span v-if="photo.title">{{ photo.title }}</span>
                        </a>
                    </div>
                </div>

                <div v-if="map" class="row t2-map">
                    <h4>গুগল ম্যাপ</h4>
                    <hr>
                    <iframe :src="map" width="100%" height="320" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="গুগল ম্যাপ"></iframe>
                </div>

                <div v-if="events.length" class="row">
                    <h4>ইভেন্ট</h4>
                    <hr>
                    <ul class="caption fade-caption">
                        <li v-for="event in events" :key="event.url">
                            <SiteLink :href="event.url">{{ event.title }}</SiteLink>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="four columns right-side-bar" id="right-content">
            <div v-for="message in messages" :key="message.url + message.heading" class="column block t2-home-message">
                <SiteLink :href="message.url || '#'">
                    <h5 class="bk-org title" style="padding: 5px;">{{ message.heading }}</h5>
                    <p v-if="message.photo" style="text-align:center">
                        <img :alt="message.name || message.heading" :src="message.photo" style="border-style:solid; border-width:0px; height:100px; margin-left:40px; margin-right:40px; width:100px">
                    </p>
                    <p v-if="message.name" style="text-align:center"><strong><span style="color:#000000">{{ message.name }}</span></strong></p>
                    <p v-if="lines(message.role).length" style="text-align:center"><strong><template v-for="(line, i) in lines(message.role)" :key="i"><br v-if="i">{{ line }}</template></strong></p>
                </SiteLink>
            </div>
            <div v-if="important.length" class="column block">
                <h5 class="bk-org title">গুরুত্বপূর্ণ লিঙ্ক</h5>
                <ul>
                    <li v-for="link in important" :key="link.url + link.title">
                        <SiteLink :href="link.url" blank>{{ link.title }}</SiteLink>
                    </li>
                </ul>
            </div>
            <div class="column block">
                <h5 class="bk-org title">{{ t2.hotline_title || 'জরুরি হটলাইন' }}</h5>
                <img alt="জরুরি হটলাইন" :src="hotline" style="width:220px">
            </div>
            <div class="column block t2-anthem-side">
                <h5 class="bk-org title">{{ t2.anthem_label || 'জাতীয় সংগীত' }}</h5>
                <div v-if="t2.anthem" class="t2-anthem-play">
                    <div class="t2-anthem-top">
                        <span class="t2-anthem-icon" aria-hidden="true"><i class="fa fa-music"></i></span>
                        <span class="t2-anthem-text">
                            <strong>{{ t2.anthem_label || 'জাতীয় সংগীত' }}</strong>
                            <small>আমার সোনার বাংলা</small>
                        </span>
                    </div>
                    <div class="t2-anthem-bar">
                        <button type="button" class="t2-anthem-btn" :aria-label="anthemOn ? 'বিরতি' : 'চালান'" @click="toggleAnthem">
                            <i :class="anthemOn ? 'fa fa-pause' : 'fa fa-play'"></i>
                        </button>
                        <button type="button" class="t2-anthem-track" aria-label="সময়" @click="seekAnthem">
                            <span :style="{ width: anthemPct + '%' }"></span>
                        </button>
                        <span class="t2-anthem-time">{{ fmtTime(anthemNow) }} / {{ fmtTime(anthemDur) }}</span>
                    </div>
                </div>
                <audio v-if="t2.anthem" ref="anthemEl" class="t2-anthem-audio" controls preload="metadata" @timeupdate="onAnthemTime" @loadedmetadata="onAnthemTime" @play="anthemOn = true" @pause="anthemOn = false">
                    <source :src="t2.anthem" type="audio/mpeg">
                </audio>
            </div>
        </div>
    </div>
</template>

<style>
#front-image-slider img { height: 220px; }
#contents .pm > a > img { width: 100%; height: 380px; }
#contents .scroll { background: #E6E7E8; padding: 5px 0 0 0; }
#contents marquee { padding: 5px; }
#right-content .block { display: block !important; }
.t2-map { clear: both; margin-top: 12px; }
.t2-map iframe { display: block; width: 100%; height: 320px; }
@media (max-width: 480px) {
    #contents iframe { height: 215px !important; }
    #contents .scroll { margin: 0 0 40px 0; }
    #contents .pm > a > img { width: 100%; height: 215px; }
}
</style>
