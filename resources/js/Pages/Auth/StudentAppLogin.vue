<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Camera, KeyRound, LoaderCircle, QrCode, Wifi, WifiOff } from 'lucide-vue-next';
import OfflineScreen from '../../Components/OfflineScreen.vue';
import StudentAppSplash from '../../Components/StudentAppSplash.vue';

defineOptions({ layout: null });

defineProps({
    school: { type: Object, required: true },
});

const mode = ref('qr');
const scanning = ref(false);
const scanError = ref('');
const status = ref('');
const videoEl = ref(null);
let stream = null;
let raf = 0;
let detector = null;

const form = useForm({ token: '' });
const passwordForm = useForm({ email: '', password: '', remember: true });
const online = computed(() => (typeof navigator !== 'undefined' ? navigator.onLine : true));
const showOffline = ref(false);

async function startScan() {
    scanError.value = '';
    status.value = 'ক্যামেরা চালু হচ্ছে…';
    scanning.value = true;

    try {
        if (!('BarcodeDetector' in window)) {
            scanError.value = 'এই ডিভাইসে QR স্ক্যান সাপোর্ট নেই। কোড পেস্ট করুন অথবা পাসওয়ার্ড ব্যবহার করুন।';
            scanning.value = false;
            mode.value = 'paste';
            return;
        }

        detector = new window.BarcodeDetector({ formats: ['qr_code'] });
        stream = await navigator.mediaDevices.getUserMedia({
            audio: false,
            video: { facingMode: { ideal: 'environment' } },
        });
        if (videoEl.value) {
            videoEl.value.srcObject = stream;
            await videoEl.value.play();
        }
        status.value = 'পোর্টালের QR কোড ফ্রেমের ভিতরে রাখুন';
        tick();
    } catch {
        scanning.value = false;
        scanError.value = 'ক্যামেরা অনুমতি পাওয়া যায়নি।';
        status.value = '';
    }
}

function stopScan() {
    scanning.value = false;
    status.value = '';
    if (raf) cancelAnimationFrame(raf);
    raf = 0;
    stream?.getTracks()?.forEach((t) => t.stop());
    stream = null;
}

async function tick() {
    if (!scanning.value || !videoEl.value || !detector) return;
    try {
        const codes = await detector.detect(videoEl.value);
        if (codes?.length) {
            await handlePayload(codes[0].rawValue || '');
            return;
        }
    } catch {
        /* keep scanning */
    }
    raf = requestAnimationFrame(tick);
}

async function handlePayload(raw) {
    stopScan();
    status.value = 'সাইন ইন হচ্ছে…';
    let token = raw.trim();
    try {
        const data = JSON.parse(raw);
        if (data?.app === 'nexus-student' && data?.token) {
            token = data.token;
            if (data.url) localStorage.setItem('nexus.student.server', data.url);
        }
    } catch {
        /* plain */
    }
    form.token = token;
    form.post('/student-app/login/qr', {
        onError: () => {
            status.value = '';
            scanError.value = form.errors.token || 'QR লগইন ব্যর্থ হয়েছে।';
        },
        onFinish: () => {
            if (!form.hasErrors) status.value = '';
        },
    });
}

function submitPaste() {
    handlePayload(form.token);
}

function submitPassword() {
    passwordForm.post('/student-login', {
        onFinish: () => passwordForm.reset('password'),
    });
}

function onOnline() {
    showOffline.value = false;
}
function onOffline() {
    showOffline.value = true;
}

onMounted(() => {
    showOffline.value = !navigator.onLine;
    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);
    if (window.matchMedia('(max-width: 900px)').matches) startScan();
});

onBeforeUnmount(() => {
    stopScan();
    window.removeEventListener('online', onOnline);
    window.removeEventListener('offline', onOffline);
});
</script>

<template>
    <Head title="Student app login" />
    <StudentAppSplash />
    <OfflineScreen v-if="showOffline" variant="student" />

    <div class="student-login relative min-h-dvh overflow-hidden">
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute -top-20 -left-10 size-72 rounded-full bg-teal-400/25 blur-3xl" />
            <div class="absolute top-1/3 -right-16 size-80 rounded-full bg-amber-300/30 blur-3xl" />
            <div class="absolute bottom-0 inset-x-0 h-1/2 bg-gradient-to-t from-[#f7f1e6] to-transparent" />
        </div>

        <div class="relative mx-auto flex min-h-dvh max-w-md flex-col px-5 pb-8 pt-10">
            <div class="mb-7 text-center">
                <div class="mx-auto mb-4 flex size-24 items-center justify-center rounded-full bg-white p-1.5 shadow-xl ring-4 ring-amber-200/60">
                    <img src="/brand/student-logo.png" alt="School logo" class="size-full object-contain" />
                </div>
                <p class="text-[11px] font-semibold tracking-[0.28em] text-teal-800/80 uppercase">Student workspace</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight text-teal-950">Phakal Police Lines School &amp; College</h1>
                <p class="mt-1 text-sm text-teal-900/55">Lalmonirhat · শিক্ষার্থী ও অভিভাবক অ্যাপ</p>
            </div>

            <div class="mb-4 flex justify-center">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs ring-1"
                    :class="online ? 'bg-teal-600/10 text-teal-800 ring-teal-600/20' : 'bg-amber-500/10 text-amber-800 ring-amber-500/25'"
                >
                    <Wifi v-if="online" class="size-3.5" />
                    <WifiOff v-else class="size-3.5" />
                    {{ online ? 'অনলাইন' : 'অফলাইন' }}
                </span>
            </div>

            <div class="mb-5 grid grid-cols-3 gap-1 rounded-2xl bg-white/70 p-1 shadow-sm ring-1 ring-teal-900/10 backdrop-blur">
                <button type="button" class="rounded-xl px-2 py-2 text-xs font-semibold transition" :class="mode === 'qr' ? 'bg-teal-800 text-white' : 'text-teal-900/70'" @click="mode = 'qr'; startScan()">
                    <span class="inline-flex items-center gap-1"><Camera class="size-3.5" /> স্ক্যান</span>
                </button>
                <button type="button" class="rounded-xl px-2 py-2 text-xs font-semibold transition" :class="mode === 'paste' ? 'bg-teal-800 text-white' : 'text-teal-900/70'" @click="stopScan(); mode = 'paste'">
                    <span class="inline-flex items-center gap-1"><QrCode class="size-3.5" /> কোড</span>
                </button>
                <button type="button" class="rounded-xl px-2 py-2 text-xs font-semibold transition" :class="mode === 'password' ? 'bg-teal-800 text-white' : 'text-teal-900/70'" @click="stopScan(); mode = 'password'">
                    <span class="inline-flex items-center gap-1"><KeyRound class="size-3.5" /> পাসওয়ার্ড</span>
                </button>
            </div>

            <div v-if="mode === 'qr'" class="overflow-hidden rounded-[1.75rem] bg-teal-950 shadow-xl ring-1 ring-teal-900/20">
                <div class="relative aspect-[3/4]">
                    <video ref="videoEl" class="absolute inset-0 size-full object-cover" playsinline muted />
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                        <div class="size-56 rounded-3xl border-2 border-amber-300/90 shadow-[0_0_0_999px_rgba(8,47,58,0.45)]" />
                    </div>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-teal-950 to-transparent p-4 text-center text-sm text-teal-50/90">
                        <LoaderCircle v-if="form.processing" class="mx-auto mb-2 size-5 animate-spin text-amber-300" />
                        {{ status || 'QR কোড ফ্রেমের ভিতরে রাখুন' }}
                    </div>
                </div>
                <div class="flex gap-2 bg-teal-900/80 p-3">
                    <button type="button" class="btn flex-1 bg-amber-300 text-teal-950" @click="startScan">ক্যামেরা আবার</button>
                    <button type="button" class="btn flex-1 bg-white/10 text-white ring-1 ring-white/20" @click="stopScan">বন্ধ</button>
                </div>
            </div>

            <form v-else-if="mode === 'paste'" class="space-y-3 rounded-[1.75rem] bg-white/80 p-5 shadow-sm ring-1 ring-teal-900/10" @submit.prevent="submitPaste">
                <label class="block text-xs font-semibold tracking-wide text-teal-900/70 uppercase">QR টোকেন পেস্ট করুন</label>
                <textarea v-model="form.token" rows="4" class="w-full rounded-2xl border-0 bg-teal-50 px-4 py-3 text-sm text-teal-950 outline-none ring-1 ring-teal-900/10 focus:ring-amber-400/60" />
                <p v-if="form.errors.token || scanError" class="text-sm text-rose-600">{{ form.errors.token || scanError }}</p>
                <button type="submit" class="btn w-full bg-teal-800 font-semibold text-white" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="size-4 animate-spin" /> কোড দিয়ে সাইন ইন
                </button>
            </form>

            <form v-else class="space-y-3 rounded-[1.75rem] bg-white/80 p-5 shadow-sm ring-1 ring-teal-900/10" @submit.prevent="submitPassword">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-teal-900/70 uppercase">ইউজার আইডি / ইমেইল</label>
                    <input v-model="passwordForm.email" type="text" class="w-full rounded-2xl border-0 bg-teal-50 px-4 py-3 text-sm outline-none ring-1 ring-teal-900/10 focus:ring-amber-400/60" autocomplete="username" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-teal-900/70 uppercase">পাসওয়ার্ড</label>
                    <input v-model="passwordForm.password" type="password" class="w-full rounded-2xl border-0 bg-teal-50 px-4 py-3 text-sm outline-none ring-1 ring-teal-900/10 focus:ring-amber-400/60" autocomplete="current-password" />
                </div>
                <p v-if="passwordForm.errors.email" class="text-sm text-rose-600">{{ passwordForm.errors.email }}</p>
                <button type="submit" class="btn w-full bg-teal-800 font-semibold text-white" :disabled="passwordForm.processing">
                    <LoaderCircle v-if="passwordForm.processing" class="size-4 animate-spin" /> সাইন ইন
                </button>
            </form>

            <p v-if="scanError && mode === 'qr'" class="mt-3 text-center text-sm text-rose-600">{{ scanError }}</p>

            <p class="mt-auto pt-8 text-center text-xs text-teal-900/45">
                পোর্টালে লগইন করে <strong>অ্যাপ QR</strong> জেনারেট করুন, তারপর এখানে স্ক্যান করুন।
                <Link href="/student-login" class="mt-2 block text-teal-800 underline-offset-2 hover:underline">ওয়েব পোর্টাল লগইন</Link>
            </p>
        </div>
    </div>
</template>

<style scoped>
.student-login {
    background: linear-gradient(165deg, #d8eef2 0%, #f7f1e6 48%, #f3e7d3 100%);
    font-family: "Segoe UI", "Avenir Next", "Helvetica Neue", sans-serif;
}
</style>
