<script setup>
import { reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import GatewayLogo from '../../Components/GatewayLogo.vue';
import ToggleSwitch from '../../Components/ToggleSwitch.vue';
import PlatformLayout from '../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });

const props = defineProps({
    gateways: { type: Array, required: true },
    sms: { type: Object, required: true },
});

const forms = reactive(Object.fromEntries(props.gateways.map((g) => [g.key, {
    enabled: g.enabled,
    sandbox: g.sandbox,
    fields: Object.fromEntries(g.fields.map((f) => [f.name, f.value])),
    processing: false,
}])));

const help = {
    bkash: 'bKash Tokenized Checkout: username, password, app key, app secret.',
    nagad: 'Nagad merchant ID, wallet number, PG public key এবং merchant private key।',
    aamarpay: 'aamarPay Store ID ও signature key। Sandbox: aamarpaytest / dbb74894e82415a2f7ff0ec3a97e4183।',
    sslcommerz: 'SSLCommerz Store ID ও password। Sandbox: testbox / qwerty।',
    eps: 'EPS merchant ID, store ID, username, password, hash key।',
    surokkhapay: 'Surokkha Pay API key ও API secret।',
};

function save(g) {
    const form = forms[g.key];
    form.processing = true;
    router.post('/platform/billing', {
        gateway: g.key,
        enabled: form.enabled,
        sandbox: form.sandbox,
        fields: form.fields,
    }, { preserveScroll: true, onFinish: () => { form.processing = false; } });
}

function flip(g, flag, value) {
    const form = forms[g.key];
    form[flag] = value;
    form.processing = true;
    router.post('/platform/billing/toggle', { gateway: g.key, [flag]: value }, {
        preserveScroll: true,
        onFinish: () => { form.processing = false; },
    });
}

const sms = useForm({ api_key: '', enabled: props.sms.enabled });
const test = useForm({ phone: '' });
const showKey = ref(false);
</script>

<template>
    <Head title="Billing & SMS" />
    <div>
        <h1 class="text-2xl font-bold tracking-tight">পেমেন্ট ও এসএমএস</h1>
        <p class="mt-1 text-sm text-slate-500">স্কুল কেনার চেকআউটে যে গেটওয়ে চালু ও পূরণ করা থাকবে, শুধু সেগুলো দেখাবে। স্কুল অ্যাডমিনের নিজের গেটওয়ে আলাদা।</p>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <form v-for="g in gateways" :key="g.key" class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" @submit.prevent="save(g)">
            <div class="flex items-center justify-between gap-3">
                <span class="flex h-12 items-center rounded-xl bg-white px-3 ring-1 ring-slate-200">
                    <span class="block h-8"><GatewayLogo :gateway="g.key" /></span>
                </span>
                <div class="flex items-center gap-2">
                    <span class="rounded-full px-2 py-1 text-xs font-semibold" :class="g.ready ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                        {{ g.ready ? (forms[g.key].sandbox ? 'চালু · টেস্ট' : 'চালু · লাইভ') : 'বন্ধ' }}
                    </span>
                    <ToggleSwitch :model-value="forms[g.key].enabled" :disabled="forms[g.key].processing" :label="g.label" @update:model-value="(v) => flip(g, 'enabled', v)" />
                </div>
            </div>
            <p class="text-xs text-slate-500">{{ help[g.key] }}</p>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-sm">
                <span>{{ forms[g.key].sandbox ? 'টেস্ট মোড' : 'লাইভ মোড' }}</span>
                <ToggleSwitch :model-value="!forms[g.key].sandbox" :disabled="forms[g.key].processing" label="Live" @update:model-value="(live) => flip(g, 'sandbox', !live)" />
            </div>
            <label v-for="field in g.fields" :key="field.name" class="block text-sm">
                {{ field.label }}
                <textarea v-if="field.multiline" v-model="forms[g.key].fields[field.name]" rows="3" class="mt-1 w-full rounded-lg border px-3 py-2 font-mono text-xs" :placeholder="field.saved ? 'সেভ আছে — খালি রাখলে আগেরটাই থাকবে' : ''" />
                <input v-else v-model="forms[g.key].fields[field.name]" :type="field.secret ? 'password' : 'text'" class="mt-1 w-full rounded-lg border px-3 py-2" :placeholder="field.saved ? 'সেভ আছে — খালি রাখলে আগেরটাই থাকবে' : ''">
            </label>
            <button class="rounded-xl bg-violet-700 px-4 py-2 text-sm font-semibold text-white" :disabled="forms[g.key].processing">সেভ</button>
        </form>

        <form class="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" @submit.prevent="sms.post('/platform/billing/sms', { preserveScroll: true })">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold">এসএমএস গেটওয়ে</h2>
                    <p class="text-xs text-slate-500">Surokkhait — অর্ডার ও স্কুল চালুর খবর ক্রেতার ফোনে যাবে।</p>
                </div>
                <ToggleSwitch v-model="sms.enabled" label="SMS" />
            </div>
            <p class="text-xs" :class="sms.configured || (sms.enabled && sms.saved) ? 'text-emerald-700' : 'text-amber-700'">
                {{ props.sms.configured ? 'চালু আছে।' : 'বন্ধ, অথবা API key নেই।' }}
            </p>
            <label class="block text-sm">
                API key
                <input v-model="sms.api_key" :type="showKey ? 'text' : 'password'" class="mt-1 w-full rounded-lg border px-3 py-2 font-mono" :placeholder="props.sms.saved ? 'সেভ আছে — খালি রাখলে আগেরটাই থাকবে' : 'Surokkhait API key'">
            </label>
            <div class="flex items-center justify-between">
                <button type="button" class="text-xs font-semibold text-violet-700" @click="showKey = !showKey">{{ showKey ? 'লুকান' : 'দেখুন' }}</button>
                <button class="rounded-xl bg-violet-700 px-4 py-2 text-sm font-semibold text-white" :disabled="sms.processing">সেভ</button>
            </div>
            <p v-if="sms.errors.api_key" class="text-xs text-rose-600">{{ sms.errors.api_key }}</p>
            <div class="flex gap-2 border-t border-slate-100 pt-3">
                <input v-model="test.phone" class="w-full rounded-lg border px-3 py-2 text-sm" placeholder="01XXXXXXXXX">
                <button type="button" class="shrink-0 rounded-lg border px-3 py-2 text-sm font-semibold" :disabled="test.processing" @click="test.post('/platform/billing/sms/test', { preserveScroll: true })">টেস্ট</button>
            </div>
            <p v-if="test.errors.phone" class="text-xs text-rose-600">{{ test.errors.phone }}</p>
        </form>
    </div>
</template>
