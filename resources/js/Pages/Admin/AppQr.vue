<script setup>
import { onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { LoaderCircle, QrCode, RefreshCw, Smartphone } from 'lucide-vue-next';
import PageHeader from '../../Components/PageHeader.vue';
import { formatDate } from '../../Utils/format';
import { useNetworkStore } from '../../Stores/network';
import { useToastStore } from '../../Stores/toast';

const props = defineProps({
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
        toast.info('Generating a QR needs an internet connection.');
        return;
    }
    loading.value = true;
    try {
        const res = await fetch('/mobile/qr', {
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
        toast.success('QR ready — scan within 15 minutes.');
    } catch {
        toast.warning('Could not generate QR. Try again.');
    } finally {
        loading.value = false;
    }
}

onMounted(loadQr);
</script>

<template>
    <Head title="App QR login" />

    <PageHeader
        title="Staff app QR login"
        subtitle="Generate a one-time QR code, then scan it from the phone app to sign in with your role & permissions."
    />

    <div class="mx-auto grid max-w-3xl gap-4">
        <section class="card p-5 sm:p-8">
            <div class="flex flex-col items-center gap-6 sm:flex-row sm:items-start">
                <div class="flex size-64 shrink-0 items-center justify-center rounded-[1.75rem] bg-white p-4 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                    <div v-if="qr?.qr_svg" class="size-full" v-html="qr.qr_svg" />
                    <div v-else class="flex flex-col items-center gap-2 text-slate-400">
                        <QrCode class="size-16" />
                        <LoaderCircle v-if="loading" class="size-5 animate-spin" />
                    </div>
                </div>

                <div class="min-w-0 flex-1 space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                            <Smartphone class="size-5" />
                        </span>
                        <div>
                            <p class="font-semibold text-slate-900 dark:text-white">{{ user_name }}</p>
                            <p class="text-sm capitalize text-slate-500">{{ role }} account</p>
                        </div>
                    </div>

                    <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-300">
                        <li>Open the staff app on your phone (or visit <span class="font-medium text-slate-800 dark:text-slate-100">{{ app_login_url }}</span>).</li>
                        <li>Tap <strong>Scan</strong> and point at this QR.</li>
                        <li>You will be signed in with the same access as this web account.</li>
                    </ol>

                    <p v-if="qr?.expires_at" class="text-sm text-slate-500">
                        Expires {{ formatDate(qr.expires_at) }} · one-time use
                    </p>

                    <button type="button" class="btn btn-primary" :disabled="loading" @click="loadQr">
                        <LoaderCircle v-if="loading" class="size-4 animate-spin" />
                        <RefreshCw v-else class="size-4" />
                        {{ qr ? 'Generate new QR' : 'Generate QR' }}
                    </button>
                </div>
            </div>
        </section>
    </div>
</template>
