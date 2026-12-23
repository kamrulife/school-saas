<script setup>
import { onMounted, ref } from 'vue';

const props = defineProps({
    minMs: { type: Number, default: 1700 },
});

const visible = ref(true);
const leaving = ref(false);

onMounted(() => {
    const start = performance.now();
    const finish = () => {
        const wait = Math.max(0, props.minMs - (performance.now() - start));
        setTimeout(() => {
            leaving.value = true;
            setTimeout(() => {
                visible.value = false;
            }, 480);
        }, wait);
    };

    if (document.readyState === 'complete') finish();
    else window.addEventListener('load', finish, { once: true });
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="visible"
            class="student-splash fixed inset-0 z-[9999] flex flex-col items-center justify-center px-6"
            :class="leaving ? 'student-splash--out' : ''"
            aria-hidden="true"
        >
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute inset-0 bg-gradient-to-b from-[#0c4a5e] via-[#1a5f6e] to-[#f3e7d3]" />
                <div class="absolute top-16 left-1/2 size-80 -translate-x-1/2 rounded-full bg-amber-300/25 blur-3xl" />
                <div class="absolute bottom-10 inset-x-0 h-40 bg-gradient-to-t from-[#f7f1e6] to-transparent" />
            </div>

            <div class="relative flex flex-col items-center text-center">
                <div class="splash-mark mb-6 flex size-36 items-center justify-center rounded-full bg-white p-2 shadow-[0_25px_70px_rgba(12,74,94,0.35)] ring-4 ring-amber-200/50">
                    <img src="/brand/student-logo.png" alt="School logo" class="size-full object-contain" />
                </div>
                <p class="text-[11px] font-semibold tracking-[0.32em] text-amber-100 uppercase">Student app</p>
                <h1 class="mt-2 max-w-[16rem] text-xl font-semibold leading-snug text-white drop-shadow">
                    Phakal Police Lines School &amp; College
                </h1>
                <p class="mt-2 text-sm text-teal-50/80">Lalmonirhat · শিক্ষার্থী পোর্টাল</p>
                <div class="mt-10 h-1.5 w-32 overflow-hidden rounded-full bg-white/25">
                    <div class="splash-bar h-full rounded-full bg-gradient-to-r from-teal-300 via-amber-300 to-orange-400" />
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.student-splash {
    transition: opacity 0.48s ease, transform 0.48s ease;
}
.student-splash--out {
    opacity: 0;
    transform: scale(1.04);
}
.splash-mark {
    animation: pop 0.75s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.splash-bar {
    width: 42%;
    animation: load 1.35s ease-in-out infinite;
}
@keyframes pop {
    from {
        opacity: 0;
        transform: translateY(14px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes load {
    0% {
        transform: translateX(-130%);
    }
    100% {
        transform: translateX(280%);
    }
}
</style>
