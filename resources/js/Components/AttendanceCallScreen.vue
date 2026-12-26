<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import axios from 'axios';
import { Phone, PhoneOff, User, Volume2 } from 'lucide-vue-next';

const incomingCall = ref(null);
const callState = ref('ringing'); // 'ringing' | 'connected'
const ringtoneBlocked = ref(false);
const audioEl = ref(null);
const ringAudioEl = ref(null);
let pollTimer = null;

const DEFAULT_RINGTONE_URL = '/audio/attendance/ringtone.mp3';

const statusLabels = {
    present: 'Present (P)',
    late: 'Late (LT)',
    absent: 'Absent (A)',
    leave: 'Leave (LV)',
};

const statusColors = {
    present: 'bg-emerald-500/20 text-emerald-200 ring-emerald-400/40',
    late: 'bg-amber-500/20 text-amber-200 ring-amber-400/40',
    absent: 'bg-rose-500/20 text-rose-200 ring-rose-400/40',
    leave: 'bg-sky-500/20 text-sky-200 ring-sky-400/40',
};

function startRingtone() {
    stopRingtone();
    ringtoneBlocked.value = false;
    if (navigator.vibrate) {
        navigator.vibrate([300, 150, 300, 150, 300]);
    }
    if (!ringAudioEl.value) return;
    ringAudioEl.value.src = DEFAULT_RINGTONE_URL;
    ringAudioEl.value.loop = true;
    ringAudioEl.value.play().catch(() => {
        ringtoneBlocked.value = true;
    });
}

function stopRingtone() {
    ringtoneBlocked.value = false;
    if (ringAudioEl.value) {
        ringAudioEl.value.pause();
        ringAudioEl.value.currentTime = 0;
        ringAudioEl.value.removeAttribute('src');
        ringAudioEl.value.load();
    }
    if (navigator.vibrate) {
        navigator.vibrate(0);
    }
}

async function checkPendingCall() {
    if (incomingCall.value) return;
    try {
        const { data } = await axios.get('/portal/attendance-call/pending');
        if (data?.call) {
            incomingCall.value = data.call;
            callState.value = 'ringing';
            setTimeout(startRingtone, 100);
        }
    } catch {
        // ignore transient polling errors
    }
}

async function acceptCall() {
    stopRingtone();
    if (!audioEl.value || !incomingCall.value?.audio_url) return;
    callState.value = 'connected';
    try {
        audioEl.value.src = incomingCall.value.audio_url;
        await audioEl.value.play();
    } catch {
        endCall();
    }
}

function endCall() {
    stopRingtone();
    if (audioEl.value) {
        audioEl.value.pause();
        audioEl.value.currentTime = 0;
        audioEl.value.removeAttribute('src');
        audioEl.value.load();
    }
    incomingCall.value = null;
    callState.value = 'ringing';
}

onMounted(() => {
    checkPendingCall();
    pollTimer = window.setInterval(checkPendingCall, 5000);
});

onBeforeUnmount(() => {
    if (pollTimer) clearInterval(pollTimer);
    endCall();
});
</script>

<template>
    <div
        v-if="incomingCall"
        class="fixed inset-0 z-[100] flex flex-col items-center justify-between bg-slate-950/95 px-6 py-10 text-white backdrop-blur-md"
    >
        <audio ref="audioEl" @ended="endCall" />
        <audio ref="ringAudioEl" />

        <!-- School Info -->
        <div class="flex flex-col items-center text-center">
            <img
                v-if="incomingCall.school_logo"
                :src="incomingCall.school_logo"
                :alt="incomingCall.school_name"
                class="mb-3 size-16 rounded-2xl bg-white/10 object-contain p-1.5 ring-1 ring-white/20"
            />
            <h2 v-if="incomingCall.school_name" class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                {{ incomingCall.school_name }}
            </h2>
            <p v-if="incomingCall.branch_name" class="mt-0.5 text-xs font-medium text-sky-300">
                {{ incomingCall.branch_name }}
            </p>
            <p v-if="incomingCall.address" class="mt-1 max-w-xs text-xs text-slate-400">
                {{ incomingCall.address }}
            </p>
            <p v-if="incomingCall.phone" class="mt-0.5 text-xs text-slate-400">
                {{ incomingCall.phone }}
            </p>
        </div>

        <!-- Student & Status -->
        <div class="flex flex-col items-center text-center">
            <div class="relative mb-4">
                <div
                    v-if="callState === 'ringing'"
                    class="absolute -inset-2 animate-ping rounded-full bg-emerald-500/25"
                />
                <img
                    v-if="incomingCall.student_photo"
                    :src="incomingCall.student_photo"
                    :alt="incomingCall.student_name"
                    class="relative size-28 rounded-full object-cover ring-4 ring-white/20"
                />
                <div
                    v-else
                    class="relative flex size-28 items-center justify-center rounded-full bg-slate-800 text-slate-300 ring-4 ring-white/20"
                >
                    <User class="size-12" />
                </div>
            </div>

            <p class="text-xs uppercase tracking-widest text-slate-400">
                {{ callState === 'ringing' ? 'Incoming Attendance Call...' : 'Connected · Playing Voice' }}
            </p>
            <h3 class="mt-1 text-2xl font-bold">{{ incomingCall.student_name }}</h3>
            <span
                class="mt-3 inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 text-xs font-semibold ring-1"
                :class="statusColors[incomingCall.status] || statusColors.present"
            >
                <Phone class="size-3.5" />
                {{ statusLabels[incomingCall.status] || incomingCall.status }}
            </span>

            <button
                v-if="callState === 'ringing' && ringtoneBlocked"
                type="button"
                class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-xs font-semibold text-white ring-1 ring-white/25 hover:bg-white/25"
                @click="startRingtone"
            >
                <Volume2 class="size-4" /> Unmute Ringtone
            </button>
        </div>

        <!-- Bottom Action Buttons -->
        <div v-if="callState === 'ringing'" class="flex w-full max-w-xs items-center justify-around">
            <div class="flex flex-col items-center gap-2">
                <button
                    type="button"
                    class="flex size-16 items-center justify-center rounded-full bg-emerald-600 text-white shadow-xl transition hover:bg-emerald-500 active:scale-95"
                    aria-label="Accept Call"
                    @click="acceptCall"
                >
                    <Phone class="size-7" />
                </button>
                <span class="text-xs text-slate-300">Accept</span>
            </div>

            <div class="flex flex-col items-center gap-2">
                <button
                    type="button"
                    class="flex size-16 items-center justify-center rounded-full bg-rose-600 text-white shadow-xl transition hover:bg-rose-500 active:scale-95"
                    aria-label="Decline Call"
                    @click="endCall"
                >
                    <PhoneOff class="size-7" />
                </button>
                <span class="text-xs text-slate-300">Decline</span>
            </div>
        </div>

        <div v-else class="flex flex-col items-center gap-2">
            <button
                type="button"
                class="flex size-16 items-center justify-center rounded-full bg-rose-600 text-white shadow-xl transition hover:bg-rose-500 active:scale-95"
                aria-label="End Call"
                @click="endCall"
            >
                <PhoneOff class="size-7" />
            </button>
            <span class="text-xs text-slate-400">Auto-disconnects after audio</span>
        </div>
    </div>
</template>
