<script setup>
import { onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { LoaderCircle, QrCode, RefreshCw, Smartphone } from 'lucide-vue-next';
import { formatDate } from '../../Utils/format';
import { useNetworkStore } from '../../Stores/network';
import { useToastStore } from '../../Stores/toast';

defineProps({
    user_name: { type: String, required: true },
    role: { type: String, required: true },
    app_login_url: { type: String, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();
const qr = ref(null);
const loading = ref(false);

function xsrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function loadQr() {
    if (!network.online) {
        toast.info('QR বানাতে ইন্টারনেট লাগবে।');
        return;
    }
    loading.value = true;
    try {
        const res = await fetch('/portal/app-qr/generate', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('Failed');
        qr.value = await res.json();
        toast.success('QR রেডি — ১৫ মিনিটের মধ্যে স্ক্যান করুন।');
    } catch {
        toast.warning('QR তৈরি করা যায়নি। আবার চেষ্টা করুন।');
    } finally {
        loading.value = false;
    }
}

onMounted(loadQr);
</script>

<template>
    <Head title="অ্যাপ QR লগইন" />

    <div class="mx-auto max-w-3xl space-y-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white">স্টুডেন্ট অ্যাপ QR</h1>
            <p class="mt-1 text-sm text-slate-500">ফোনের স্টুডেন্ট অ্যাপে স্ক্যান করে লগইন করুন। পারমিশন ওয়েব পোর্টালের মতোই থাকবে।</p>
        </div>

        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900 sm:p-8">
            <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                <div class="flex size-64 shrink-0 items-center justify-center rounded-[1.75rem] bg-gradient-to-b from-teal-50 to-amber-50 p-4 ring-1 ring-teal-900/10 dark:from-slate-800 dark:to-slate-800 dark:ring-white/10">
                    <div v-if="qr?.qr_svg" class="size-full" v-html="qr.qr_svg" />
                    <div v-else class="flex flex-col items-center gap-2 text-slate-400">
                        <QrCode class="size-16" />
                        <LoaderCircle v-if="loading" class="size-5 animate-spin" />
                    </div>
                </div>

                <div class="min-w-0 flex-1 space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl bg-teal-600/10 text-teal-700 dark:text-teal-300">
                            <Smartphone class="size-5" />
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-white">{{ user_name }}</p>
                            <p class="text-sm text-slate-500">{{ role }}</p>
                        </div>
                    </div>

                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-300">
                        <li>ফোনে স্টুডেন্ট অ্যাপ খুলুন অথবা <span class="font-medium">{{ app_login_url }}</span> যান।</li>
                        <li><strong>স্ক্যান</strong> চাপুন এবং এই QR দেখান।</li>
                        <li>লগইন হয়ে পোর্টালের সব ফিচার ব্যবহার করুন।</li>
                    </ol>

                    <p v-if="qr?.expires_at" class="text-sm text-slate-500">মেয়াদ {{ formatDate(qr.expires_at) }} · একবার ব্যবহার</p>

                    <button type="button" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white" :disabled="loading" @click="loadQr">
                        <LoaderCircle v-if="loading" class="size-4 animate-spin" />
                        <RefreshCw v-else class="size-4" />
                        {{ qr ? 'নতুন QR' : 'QR তৈরি করুন' }}
                    </button>
                </div>
            </div>
        </section>
    </div>
</template>
