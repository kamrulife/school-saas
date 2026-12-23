<script setup>
import { onMounted } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { WifiOff } from 'lucide-vue-next';
import AppLogo from '../Components/AppLogo.vue';
import FooterCredit from '../Components/FooterCredit.vue';
import ThemeToggle from '../Components/ThemeToggle.vue';
import ToastContainer from '../Components/ToastContainer.vue';
import { useNetworkStore } from '../Stores/network';

const network = useNetworkStore();
const page = usePage();
onMounted(() => network.init());
</script>

<template>
    <div class="relative flex min-h-dvh flex-col items-center px-4 py-10 pt-[max(2.5rem,env(safe-area-inset-top))] pb-[max(2.5rem,env(safe-area-inset-bottom))]">
        <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
            <div class="absolute -top-40 -left-32 size-[28rem] rounded-full bg-brand-500/25 blur-3xl dark:bg-brand-500/20" />
            <div class="absolute -right-32 bottom-0 size-[26rem] rounded-full bg-violet-500/25 blur-3xl dark:bg-violet-600/20" />
        </div>

        <div class="absolute top-[max(1rem,env(safe-area-inset-top))] right-4"><ThemeToggle /></div>

        <div class="w-full max-w-2xl">
            <div class="mb-8 flex justify-center"><AppLogo :size="44" /></div>
            <div class="glass rounded-3xl p-6 shadow-float sm:p-8">
                <div v-if="!network.online" class="mb-5 flex items-start gap-2.5 rounded-xl bg-amber-500/10 px-3.5 py-3 text-sm text-amber-800 dark:text-amber-200">
                    <WifiOff class="mt-0.5 size-4 shrink-0" /> Connect to the internet to continue.
                </div>
                <slot />
            </div>
            <p class="mt-5 text-center text-sm text-slate-500">
                <Link href="/admin" class="font-semibold text-brand-600 dark:text-brand-300">Admin</Link>
                <span class="mx-2">·</span>
                <Link href="/student-login" class="font-semibold text-brand-600 dark:text-brand-300">Student / Parent</Link>
            </p>
            <div class="mt-4 flex flex-col items-center gap-1 text-center">
                <FooterCredit side="left" />
                <FooterCredit side="right" />
            </div>
        </div>
        <ToastContainer />
    </div>
</template>
