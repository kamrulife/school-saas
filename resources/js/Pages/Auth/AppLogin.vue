<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Camera, KeyRound, LoaderCircle, QrCode, Wifi, WifiOff } from 'lucide-vue-next';
import AppSplash from '../../Components/AppSplash.vue';

defineOptions({ layout: null });

defineProps({
    school: { type: Object, required: true },
});

const mode = ref('qr'); // qr | password
const scanning = ref(false);
const scanError = ref('');
const status = ref('');
const videoEl = ref(null);
const canvasEl = ref(null);
let stream = null;
let raf = 0;
let detector = null;

const form = useForm({ token: '' });
const passwordForm = useForm({ email: '', password: '', remember: true });

const online = computed(() => (typeof navigator !== 'undefined' ? navigator.onLine : true));

async function startScan() {
    scanError.value = '';
    status.value = 'Starting camera…';
    scanning.value = true;

    try {
        if (!('BarcodeDetector' in window)) {
            // Fallback: paste / manual token when BarcodeDetector is unavailable.
            scanError.value = 'This device cannot scan QR in-browser. Use “Paste code” or password login.';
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
        status.value = 'Point the camera at your staff QR code';
        tick();
    } catch (e) {
        scanning.value = false;
        scanError.value = 'Camera permission denied or unavailable.';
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
            const raw = codes[0].rawValue || '';
            await handlePayload(raw);
            return;
        }
    } catch {
        /* keep scanning */
    }

    raf = requestAnimationFrame(tick);
}

async function handlePayload(raw) {
    stopScan();
    status.value = 'Signing you in…';

    let token = raw.trim();
    try {
        const data = JSON.parse(raw);
        if (data?.app === 'nexus-staff' && data?.token) {
            token = data.token;
            if (data.url && typeof localStorage !== 'undefined') {
                localStorage.setItem('nexus.staff.server', data.url);
            }
        }
    } catch {
        /* plain token */
    }

    form.token = token;
    form.post('/mobile/login/qr', {
        onError: () => {
            status.value = '';
            scanError.value = form.errors.token || 'QR login failed.';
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
    passwordForm.post('/admin', {
        onFinish: () => passwordForm.reset('password'),
    });
}

onMounted(() => {
    // Auto-start camera on capable phones for a premium app feel.
    if (window.matchMedia('(max-width: 900px)').matches) {
        startScan();
    }
});

onBeforeUnmount(stopScan);
</script>

<template>
    <Head title="Staff app login" />
    <AppSplash />

    <div class="app-login relative min-h-dvh overflow-hidden text-white">
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute -top-24 -left-16 size-72 rounded-full bg-emerald-500/20 blur-3xl" />
            <div class="absolute top-1/3 -right-20 size-80 rounded-full bg-red-600/20 blur-3xl" />
            <div class="absolute bottom-0 left-1/3 size-96 rounded-full bg-emerald-400/10 blur-3xl" />
            <div class="absolute inset-0 opacity-[0.07]" style="background-image: radial-gradient(circle at 1px 1px, #fff 1px, transparent 0); background-size: 22px 22px" />
        </div>

        <div class="relative mx-auto flex min-h-dvh max-w-md flex-col px-5 pb-8 pt-10">
            <div class="mb-8 text-center">
                <div class="mx-auto mb-4 flex size-24 items-center justify-center rounded-full bg-white p-1.5 shadow-lg ring-2 ring-white/20">
                    <img src="/brand/school-logo.png" alt="School logo" class="size-full object-contain" />
                </div>
                <p class="text-[11px] font-semibold tracking-[0.28em] text-emerald-200/80 uppercase">Staff workspace</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight">Phakal Police Lines School &amp; College</h1>
                <p class="mt-1 text-sm text-white/55">Lalmonirhat · Est. 2005</p>
                <p class="mt-3 text-sm text-white/60">Scan your panel QR to sign in. Same roles &amp; permissions as the website.</p>
            </div>

            <div class="mb-4 flex items-center justify-center gap-2 text-xs">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 ring-1"
                    :class="online ? 'bg-emerald-400/10 text-emerald-200 ring-emerald-400/30' : 'bg-amber-400/10 text-amber-200 ring-amber-400/30'"
                >
                    <Wifi v-if="online" class="size-3.5" />
                    <WifiOff v-else class="size-3.5" />
                    {{ online ? 'Online sync ready' : 'Offline mode' }}
                </span>
            </div>

            <div class="mb-5 grid grid-cols-3 gap-1 rounded-2xl bg-white/5 p-1 ring-1 ring-white/10">
                <button type="button" class="rounded-xl px-2 py-2 text-xs font-semibold transition" :class="mode === 'qr' ? 'bg-white text-slate-900' : 'text-white/70'" @click="mode = 'qr'; startScan()">
                    <span class="inline-flex items-center gap-1"><Camera class="size-3.5" /> Scan</span>
                </button>
                <button type="button" class="rounded-xl px-2 py-2 text-xs font-semibold transition" :class="mode === 'paste' ? 'bg-white text-slate-900' : 'text-white/70'" @click="stopScan(); mode = 'paste'">
                    <span class="inline-flex items-center gap-1"><QrCode class="size-3.5" /> Code</span>
                </button>
                <button type="button" class="rounded-xl px-2 py-2 text-xs font-semibold transition" :class="mode === 'password' ? 'bg-white text-slate-900' : 'text-white/70'" @click="stopScan(); mode = 'password'">
                    <span class="inline-flex items-center gap-1"><KeyRound class="size-3.5" /> Password</span>
                </button>
            </div>

            <div v-if="mode === 'qr'" class="overflow-hidden rounded-[1.75rem] bg-black/40 ring-1 ring-white/15">
                <div class="relative aspect-[3/4] bg-slate-950">
                    <video ref="videoEl" class="absolute inset-0 size-full object-cover" playsinline muted />
                    <canvas ref="canvasEl" class="hidden" />
                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                        <div class="size-56 rounded-3xl border-2 border-emerald-300/80 shadow-[0_0_0_999px_rgba(2,6,23,0.45)]" />
                    </div>
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-4 text-center text-sm text-white/80">
                        <LoaderCircle v-if="form.processing" class="mx-auto mb-2 size-5 animate-spin text-emerald-300" />
                        {{ status || 'Align QR inside the frame' }}
                    </div>
                </div>
                <div class="flex gap-2 p-3">
                    <button type="button" class="btn flex-1 bg-white text-slate-900" @click="startScan">Restart camera</button>
                    <button type="button" class="btn flex-1 bg-white/10 text-white ring-1 ring-white/20" @click="stopScan">Stop</button>
                </div>
            </div>

            <form v-else-if="mode === 'paste'" class="space-y-3 rounded-[1.75rem] bg-white/5 p-5 ring-1 ring-white/10" @submit.prevent="submitPaste">
                <label class="block text-xs font-semibold tracking-wide text-white/70 uppercase">Paste QR token</label>
                <textarea v-model="form.token" rows="4" class="w-full rounded-2xl border-0 bg-black/30 px-4 py-3 text-sm text-white outline-none ring-1 ring-white/15 focus:ring-emerald-300/50" placeholder='{"app":"nexus-staff","token":"..."}' />
                <p v-if="form.errors.token || scanError" class="text-sm text-rose-300">{{ form.errors.token || scanError }}</p>
                <button type="submit" class="btn w-full bg-emerald-500 font-semibold text-white" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="size-4 animate-spin" /> Sign in with code
                </button>
            </form>

            <form v-else class="space-y-3 rounded-[1.75rem] bg-white/5 p-5 ring-1 ring-white/10" @submit.prevent="submitPassword">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-white/70 uppercase">Email or username</label>
                    <input v-model="passwordForm.email" type="text" class="w-full rounded-2xl border-0 bg-black/30 px-4 py-3 text-sm text-white outline-none ring-1 ring-white/15 focus:ring-emerald-300/50" autocomplete="username" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-white/70 uppercase">Password</label>
                    <input v-model="passwordForm.password" type="password" class="w-full rounded-2xl border-0 bg-black/30 px-4 py-3 text-sm text-white outline-none ring-1 ring-white/15 focus:ring-emerald-300/50" autocomplete="current-password" />
                </div>
                <p v-if="passwordForm.errors.email" class="text-sm text-rose-300">{{ passwordForm.errors.email }}</p>
                <button type="submit" class="btn w-full bg-emerald-500 font-semibold text-white" :disabled="passwordForm.processing">
                    <LoaderCircle v-if="passwordForm.processing" class="size-4 animate-spin" /> Sign in
                </button>
            </form>

            <p v-if="scanError && mode === 'qr'" class="mt-3 text-center text-sm text-rose-300">{{ scanError }}</p>

            <p class="mt-auto pt-8 text-center text-xs text-white/45">
                Open Profile on the web panel → show Staff app QR → scan here.
                <Link href="/admin" class="mt-2 block text-emerald-200 underline-offset-2 hover:underline">Desktop staff login</Link>
            </p>
        </div>
    </div>
</template>

<style scoped>
.app-login {
    background:
        radial-gradient(1200px 600px at 10% -10%, rgba(6, 95, 70, 0.35), transparent 55%),
        radial-gradient(900px 500px at 90% 10%, rgba(185, 28, 28, 0.22), transparent 50%),
        linear-gradient(165deg, #062816 0%, #0a1628 45%, #07111f 100%);
    font-family: "Segoe UI", "Avenir Next", "Helvetica Neue", sans-serif;
}
</style>
