<script setup>
import { onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import { WifiOff } from 'lucide-vue-next';
import FooterCredit from '../Components/FooterCredit.vue';
import ThemeToggle from '../Components/ThemeToggle.vue';
import ToastContainer from '../Components/ToastContainer.vue';
import { useNetworkStore } from '../Stores/network';

const network = useNetworkStore();
onMounted(() => network.init());
</script>

<template>
    <div class="relative flex min-h-dvh flex-col items-center justify-center bg-slate-50 px-4 py-10 dark:bg-slate-950">
        <div class="absolute top-[max(1rem,env(safe-area-inset-top))] right-4 z-10">
            <ThemeToggle />
        </div>

        <div class="w-full max-w-sm">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-slate-900 sm:p-7">
                <div
                    v-if="!network.online"
                    class="mb-5 flex items-start gap-2.5 rounded-xl bg-amber-50 px-3.5 py-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200"
                >
                    <WifiOff class="mt-0.5 size-4 shrink-0" />
                    You're offline. Connect to the internet to continue.
                </div>
                <slot />
            </div>

            <div class="mt-6 flex flex-col items-center gap-1 text-center text-xs text-slate-400">
                <FooterCredit side="left" />
                <FooterCredit side="right" />
                <Link href="/" class="mt-1 text-slate-500 hover:text-slate-800 dark:hover:text-slate-200">Back to website</Link>
            </div>
        </div>

        <ToastContainer />
    </div>
</template>
