<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import LiveChat from './LiveChat.vue';
import { useAdminLang } from '../Utils/adminLang';

const page = usePage();
const { t } = useAdminLang();
const open = ref(false);
const bootstrap = ref(null);
const unread = ref(0);
const alert = ref(null);
const focusId = ref(0);
let timer = null;
let alertTimer = null;
let known = null;
let audio = null;
let baseTitle = '';

const role = computed(() => page.props.auth?.user?.role || '');
const base = computed(() => (String(page.url).startsWith('/portal') ? '/portal/live-chat' : '/live-chat'));
const visible = computed(() => {
    const path = String(page.url).split('?')[0];
    if (path === '/live-chat' || path === '/portal/live-chat') return false;
    return ['admin', 'teacher', 'staff', 'accountant', 'student'].includes(role.value);
});

function ding() {
    try {
        audio = audio || new AudioContext();
        const now = audio.currentTime;
        const gain = audio.createGain();
        gain.connect(audio.destination);
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(0.07, now + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.42);
        [784, 1046].forEach((freq, index) => {
            const osc = audio.createOscillator();
            osc.type = 'sine';
            osc.frequency.value = freq;
            osc.connect(gain);
            osc.start(now + index * 0.12);
            osc.stop(now + index * 0.12 + 0.16);
        });
    } catch {
        /* sound needs a browser that allows a short tone */
    }
}

function showAlert(payload) {
    if (!payload) return;
    ding();
    if (!payload.name) return;
    alert.value = payload;
    clearTimeout(alertTimer);
    alertTimer = setTimeout(() => {
        alert.value = null;
    }, 7000);
}

async function refreshBadge() {
    if (!visible.value || open.value) return;
    try {
        const { data } = await window.axios.get(`${base.value}/poll`);
        const rows = data.conversations || [];
        const total = rows.reduce((sum, row) => sum + (row.unread || 0), 0);
        if (known !== null && total > known) {
            const fresh = rows.find((row) => row.unread);
            if (fresh?.person) {
                showAlert({
                    id: fresh.person.id,
                    name: fresh.person.name,
                    body: fresh.last_body || '',
                    photo: fresh.person.photo || '',
                });
            }
        }
        known = total;
        unread.value = total;
    } catch {
        unread.value = 0;
    }
}

async function toggle() {
    open.value = !open.value;
    alert.value = null;
    if (open.value && !bootstrap.value) {
        const { data } = await window.axios.get(`${base.value}/state`);
        bootstrap.value = data;
    }
    if (!open.value) {
        known = null;
        refreshBadge();
    }
}

async function openAlert() {
    const id = alert.value?.id || 0;
    alert.value = null;
    focusId.value = 0;
    open.value = true;
    if (!bootstrap.value) {
        const { data } = await window.axios.get(`${base.value}/state`);
        bootstrap.value = data;
    }
    focusId.value = id;
}

onMounted(() => {
    baseTitle = document.title;
    refreshBadge();
    timer = setInterval(refreshBadge, 4000);
});

onUnmounted(() => {
    clearInterval(timer);
    clearTimeout(alertTimer);
    if (baseTitle) document.title = baseTitle;
});

watch(unread, (count) => {
    if (!baseTitle) return;
    document.title = count ? `(${count}) ${baseTitle}` : baseTitle;
});
</script>

<template>
    <div v-if="visible" class="dock">
        <button v-if="alert" type="button" class="ping-card" @click="openAlert">
            <span class="ava">
                <img v-if="alert.photo" :src="alert.photo" alt="">
                <span v-else>{{ (alert.name || '?').slice(0, 1) }}</span>
            </span>
            <span class="ping-copy">
                <small>{{ t('New message') }}</small>
                <strong>{{ alert.name }}</strong>
                <em>{{ alert.body }}</em>
            </span>
        </button>
        <div v-if="open" class="panel">
            <LiveChat v-if="bootstrap" compact :base="base" :bootstrap="bootstrap" :focus-id="focusId" @incoming="showAlert" />
        </div>
        <button type="button" class="fab" :class="{ pulse: !open && unread }" :aria-label="t('Live chat')" @click="toggle">
            <svg v-if="!open" viewBox="0 0 36 36" aria-hidden="true">
                <path fill="#fff" d="M18 5C10.3 5 4 10.6 4 17.4c0 3.8 1.9 7.2 4.9 9.5V31l4.4-2.4c1.5.4 3.1.6 4.7.6 7.7 0 14-5.6 14-12.4S25.7 5 18 5z" />
                <path fill="#006A4E" d="M20.7 19.6 16.2 15l-6.3 4.6 7.4-7.8 4.6 4.6 6.2-4.6z" />
            </svg>
            <span v-else class="x">×</span>
            <b v-if="!open && unread">{{ unread > 9 ? '9+' : unread }}</b>
        </button>
    </div>
</template>

<style scoped>
.fab, .panel { position: fixed; right: 1.25rem; z-index: 60; }
.fab {
    bottom: 4.75rem;
    width: 62px;
    height: 62px;
    border: 0;
    border-radius: 50%;
    background: radial-gradient(circle at 30% 30%, #1a8f6a, #006a4e 55%, #044832);
    box-shadow: 0 10px 24px rgba(0, 106, 78, 0.35);
    cursor: pointer;
    display: grid;
    place-items: center;
}
.fab svg { width: 36px; height: 36px; }
.x { color: #fff; font-size: 34px; line-height: 1; }
.fab b {
    position: absolute;
    top: -2px;
    right: -2px;
    min-width: 20px;
    height: 20px;
    padding: 0 5px;
    border-radius: 999px;
    background: #f42a41;
    color: #fff;
    font-size: 11px;
    line-height: 20px;
}
.fab.pulse { animation: chat-pulse 1.3s ease-in-out infinite; }
@keyframes chat-pulse {
    50% { box-shadow: 0 0 0 8px rgba(244, 42, 65, 0.28), 0 10px 24px rgba(0, 106, 78, 0.35); }
}
.ping-card {
    position: fixed;
    top: 4.75rem;
    right: 1.25rem;
    z-index: 70;
    display: flex;
    gap: 10px;
    align-items: center;
    width: min(320px, calc(100vw - 1.5rem));
    padding: 10px 12px;
    border: 0;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 14px 40px rgba(6, 56, 44, 0.28);
    text-align: left;
    cursor: pointer;
}
.ava {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    overflow: hidden;
    flex: none;
    display: grid;
    place-items: center;
    background: #006a4e;
    color: #fff;
    font-weight: 700;
}
.ava img { width: 100%; height: 100%; object-fit: cover; }
.ping-copy { min-width: 0; display: grid; }
.ping-copy small { color: #006a4e; font-size: 11px; font-weight: 700; }
.ping-copy strong { color: #06382c; font-size: 14px; }
.ping-copy em {
    color: #5d6b66;
    font-style: normal;
    font-size: 12px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.panel {
    bottom: 9.1rem;
    width: min(390px, calc(100vw - 1.5rem));
    height: min(560px, calc(100dvh - 11rem));
    overflow: hidden;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 18px 50px rgba(6, 56, 44, 0.28);
}
@media (max-width: 1023px) {
    .fab { bottom: 5.75rem; }
    .panel { bottom: 10rem; height: min(520px, calc(100dvh - 12.5rem)); }
}
</style>
