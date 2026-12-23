<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Share, X } from 'lucide-vue-next';
import { usePwaStore } from '../Stores/pwa';

const page = usePage();
const pwa = usePwaStore();
const tip = ref(false);

const visible = computed(() => pwa.showInstallUi);
const name = computed(() => page.props.site?.pwa_name || page.props.site?.site_name || page.props.appName || '');
const icon = computed(() => page.props.site?.favicon_url || page.props.site?.pwa_icon_url || '/icons/icon.svg');

async function onInstall() {
    if (pwa.canInstall) {
        await pwa.install();
        return;
    }
    tip.value = true;
}
</script>

<template>
    <Transition name="toast">
        <!-- Above MessengerDock FAB (desktop ~4.75rem, mobile ~5.75rem) -->
        <div
            v-if="visible"
            class="fixed inset-x-3 bottom-[11rem] z-[55] mx-auto max-w-md lg:right-6 lg:bottom-[9.5rem] lg:left-auto lg:mx-0 lg:w-96"
        >
            <div class="glass flex items-center gap-3 rounded-2xl p-3 pr-2 shadow-float">
                <span class="inline-flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white ring-1 ring-slate-200/80 dark:bg-slate-800 dark:ring-white/10">
                    <img :src="icon" alt="" class="size-9 object-contain" width="36" height="36" decoding="async">
                </span>
                <div class="min-w-0 flex-1 text-sm">
                    <p class="leading-tight font-semibold text-slate-900 dark:text-white">
                        {{ name ? `${name} ইনস্টল করুন` : 'অ্যাপ ইনস্টল করুন' }}
                    </p>
                    <p v-if="pwa.canInstall" class="mt-0.5 text-xs leading-snug text-slate-500 dark:text-slate-400">
                        ফুল-স্ক্রিন, দ্রুত ও অফলাইনে কাজ করে।
                    </p>
                    <p v-else-if="pwa.showIosHint" class="mt-0.5 text-xs leading-snug text-slate-500 dark:text-slate-400">
                        <Share class="inline size-3.5 -translate-y-px" /> চাপুন, তারপর <b>Add to Home Screen</b>।
                    </p>
                    <p v-else-if="tip" class="mt-0.5 text-xs leading-snug text-slate-500 dark:text-slate-400">
                        ব্রাউজার মেনু (⋮) → <b>Install app</b> বেছে নিন।
                    </p>
                    <p v-else class="mt-0.5 text-xs leading-snug text-slate-500 dark:text-slate-400">
                        হোম স্ক্রিনে অ্যাপ হিসেবে যোগ করুন।
                    </p>
                </div>
                <button
                    v-if="pwa.canInstall || !pwa.showIosHint"
                    type="button"
                    class="btn btn-primary shrink-0 px-3.5 py-2"
                    @click="onInstall"
                >
                    Install
                </button>
                <button type="button" class="btn-icon size-8 shrink-0" aria-label="Dismiss" @click="pwa.dismiss()">
                    <X class="size-4" />
                </button>
            </div>
        </div>
    </Transition>
</template>
