<script setup>
import { computed } from 'vue';
import { RefreshCw, WifiOff } from 'lucide-vue-next';
import { useNetworkStore } from '../Stores/network';

const props = defineProps({
    variant: { type: String, default: 'student' }, // student | staff
    title: { type: String, default: '' },
    message: { type: String, default: '' },
});

const network = useNetworkStore();

const copy = computed(() => {
    if (props.variant === 'staff') {
        return {
            title: props.title || 'No internet connection',
            message: props.message || 'You are offline. Opened pages still work. New changes will sync when you reconnect.',
            retry: 'Try again',
            badge: 'Offline mode',
        };
    }

    return {
        title: props.title || 'ইন্টারনেট নেই',
        message: props.message || 'আপনি এখন অফলাইনে আছেন। আগে খোলা পেজগুলো ব্যবহার করতে পারবেন। নেট এলে ডাটা আপডেট হবে।',
        retry: 'আবার চেষ্টা করুন',
        badge: 'অফলাইন মোড',
    };
});

async function retry() {
    await network.probe();
}
</script>

<template>
    <div class="offline-screen fixed inset-0 z-[9000] flex items-center justify-center px-6" role="alertdialog" aria-live="assertive">
        <div class="pointer-events-none absolute inset-0">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,#0c4a5e_0%,#0a1628_55%,#071018_100%)]" />
            <div class="absolute top-1/4 left-1/2 size-[28rem] -translate-x-1/2 rounded-full bg-amber-400/10 blur-3xl" />
            <div class="absolute inset-0 opacity-[0.05]" style="background-image: radial-gradient(circle at 1px 1px, #fff 1px, transparent 0); background-size: 18px 18px" />
        </div>

        <div class="relative w-full max-w-sm overflow-hidden rounded-[2rem] bg-white/8 p-7 text-center text-white shadow-2xl ring-1 ring-white/15 backdrop-blur-xl">
            <div class="mx-auto mb-5 flex size-20 items-center justify-center rounded-[1.5rem] bg-gradient-to-br from-amber-400/25 to-teal-400/20 ring-1 ring-white/20">
                <WifiOff class="size-9 text-amber-200" stroke-width="1.75" />
            </div>

            <span class="inline-flex rounded-full bg-amber-400/15 px-3 py-1 text-[11px] font-semibold tracking-[0.2em] text-amber-100 uppercase ring-1 ring-amber-300/25">
                {{ copy.badge }}
            </span>

            <h2 class="mt-4 text-2xl font-semibold tracking-tight">{{ copy.title }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-white/65">{{ copy.message }}</p>

            <div class="mx-auto mt-6 h-px w-24 bg-gradient-to-r from-transparent via-amber-300/60 to-transparent" />

            <button
                type="button"
                class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-teal-500 to-amber-500 px-4 py-3 text-sm font-semibold text-slate-950 shadow-lg transition active:scale-[0.98]"
                @click="retry"
            >
                <RefreshCw class="size-4" />
                {{ copy.retry }}
            </button>

            <p class="mt-4 text-xs text-white/40">Phakal Police Lines School &amp; College</p>
        </div>
    </div>
</template>
