<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SiteLink from './SiteLink.vue';

const page = usePage();
const web = computed(() => page.props.web || {});
const t2 = computed(() => web.value.t2 || {});
const showMessages = computed(() => web.value.t2?.show_messages !== false);
const messages = computed(() => {
    if (!showMessages.value) return [];
    return web.value.messages?.length ? web.value.messages : (web.value.demo?.messages || []);
});
const hotline = computed(() => web.value.t2?.hotline || '/site/theme2/hotline1.jpg');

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
    <div class="four columns right-side-bar" id="right-content">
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

        <div v-for="message in messages" :key="message.heading" class="column block t2-home-message">
            <SiteLink :href="message.url || '#'">
                <h5 class="bk-org title" style="padding: 5px;">{{ message.heading }}</h5>
                <p v-if="message.photo" style="text-align:center">
                    <img :alt="message.name || message.heading" :src="message.photo" style="border-style:solid; border-width:0; height:100px; margin:0 40px; width:100px">
                </p>
                <p v-if="message.name" style="text-align:center"><strong>{{ message.name }}</strong></p>
                <p v-if="lines(message.role).length" style="text-align:center"><strong><template v-for="(line, i) in lines(message.role)" :key="i"><br v-if="i">{{ line }}</template></strong></p>
            </SiteLink>
        </div>

        <div v-if="web.important?.length" class="column block">
            <h5 class="bk-org title">গুরুত্বপূর্ণ লিঙ্ক</h5>
            <ul>
                <li v-for="link in web.important" :key="link.url + link.title">
                    <SiteLink :href="link.url" blank>{{ link.title }}</SiteLink>
                </li>
            </ul>
        </div>

        <div class="column block">
            <h5 class="bk-org title">{{ t2.hotline_title || 'জরুরি হটলাইন' }}</h5>
            <img alt="জরুরি হটলাইন" :src="hotline" style="width:220px">
        </div>

        <div class="column block t2-anthem-side">
            <h5 class="bk-org title">{{ t2.anthem_label || 'জাতীয় সংগীত' }}</h5>
            <div v-if="t2.anthem" class="t2-anthem-play">
                <div class="t2-anthem-top">
                    <span class="t2-anthem-icon" aria-hidden="true"><i class="fa fa-music"></i></span>
                    <span class="t2-anthem-text">
                        <strong>{{ t2.anthem_label || 'জাতীয় সংগীত' }}</strong>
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
</template>
