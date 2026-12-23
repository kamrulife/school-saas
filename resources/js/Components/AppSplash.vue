<script setup>
import { onMounted, ref } from 'vue';

const props = defineProps({
    minMs: { type: Number, default: 1600 },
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
            }, 450);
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
            class="app-splash fixed inset-0 z-[9999] flex flex-col items-center justify-center text-white"
            :class="leaving ? 'app-splash--out' : ''"
            aria-hidden="true"
        >
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -top-24 left-1/2 size-[28rem] -translate-x-1/2 rounded-full bg-emerald-500/15 blur-3xl" />
                <div class="absolute bottom-0 right-0 size-72 rounded-full bg-red-600/15 blur-3xl" />
                <div class="absolute inset-0 opacity-[0.06]" style="background-image: radial-gradient(circle at 1px 1px, #fff 1px, transparent 0); background-size: 20px 20px" />
            </div>

            <div class="relative flex flex-col items-center px-8 text-center">
                <div class="splash-logo mb-6 flex size-36 items-center justify-center rounded-full bg-white p-2 shadow-[0_20px_60px_rgba(0,0,0,0.35)] ring-4 ring-white/15">
                    <img src="/brand/school-logo.png" alt="School logo" class="size-full object-contain" />
                </div>
                <p class="text-[11px] font-semibold tracking-[0.3em] text-emerald-200/90 uppercase">Staff app</p>
                <h1 class="mt-2 max-w-xs text-xl font-semibold leading-snug tracking-tight">
                    Phakal Police Lines School &amp; College
                </h1>
                <p class="mt-2 text-sm text-white/55">Lalmonirhat · Est. 2005</p>

                <div class="mt-10 h-1 w-28 overflow-hidden rounded-full bg-white/10">
                    <div class="splash-bar h-full rounded-full bg-gradient-to-r from-emerald-500 via-white to-red-500" />
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.app-splash {
    background: linear-gradient(165deg, #062816 0%, #0a1628 48%, #07111f 100%);
    transition: opacity 0.45s ease, transform 0.45s ease;
}
.app-splash--out {
    opacity: 0;
    transform: scale(1.03);
}
.splash-logo {
    animation: splash-pop 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.splash-bar {
    width: 40%;
    animation: splash-load 1.4s ease-in-out infinite;
}
@keyframes splash-pop {
    from {
        opacity: 0;
        transform: translateY(12px) scale(0.92);
    }
    to {
        opacity: 1;
        transform: none;
    }
}
@keyframes splash-load {
    0% {
        transform: translateX(-120%);
    }
    100% {
        transform: translateX(280%);
    }
}
</style>
