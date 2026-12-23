<script setup>
import { reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle2, CircleOff, Eye, EyeOff } from 'lucide-vue-next';
import GatewayLogo from '../../../Components/GatewayLogo.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import ToggleSwitch from '../../../Components/ToggleSwitch.vue';
import { formatDate, formatMoney, titleCase } from '../../../Utils/format';

const props = defineProps({
    gateways: { type: Array, required: true },
    recent: { type: Array, default: () => [] },
    callbackBase: { type: String, required: true },
});

const forms = reactive(
    Object.fromEntries(
        props.gateways.map((g) => [
            g.key,
            {
                enabled: g.enabled,
                sandbox: g.sandbox,
                fields: Object.fromEntries(g.fields.map((f) => [f.name, f.value])),
                processing: false,
                errors: {},
            },
        ]),
    ),
);

const shown = reactive({});
const isShown = (gateway, field) => !!shown[`${gateway}.${field}`];
const toggle = (gateway, field) => (shown[`${gateway}.${field}`] = !shown[`${gateway}.${field}`]);

const help = {
    bkash: 'From bKash merchant onboarding (Tokenized Checkout): username, password, app key and app secret.',
    nagad: 'From Nagad merchant onboarding: merchant ID, merchant wallet number, Nagad PG public key and your merchant private key. Nagad (sandbox too) only answers from IP addresses they have whitelisted.',
    aamarpay: 'From the aamarPay merchant panel. Sandbox test: store ID "aamarpaytest", signature key "dbb74894e82415a2f7ff0ec3a97e4183".',
    sslcommerz: 'From the SSLCommerz merchant panel. Sandbox test: store ID "testbox", password "qwerty".',
    eps: 'From the EPS (eps.com.bd) merchant panel: merchant ID, store ID, username, password and hash key.',
    surokkhapay: 'From the Surokkha Pay merchant panel: API key and API secret.',
};

function flip(g, flag, value) {
    const form = forms[g.key];
    if (flag === 'sandbox' && !value && !confirm(`Switch ${g.label} to LIVE mode? Real money will be charged.`)) return;
    const previous = form[flag];
    form[flag] = value;
    form.processing = true;
    router.post('/settings/payments/toggle', { gateway: g.key, [flag]: value }, {
        preserveScroll: true,
        onError: () => (form[flag] = previous),
        onFinish: () => (form.processing = false),
    });
}

function save(g) {
    const form = forms[g.key];
    form.processing = true;
    router.post(
        '/settings/payments',
        { gateway: g.key, enabled: form.enabled, sandbox: form.sandbox, fields: form.fields },
        {
            preserveScroll: true,
            onError: (errors) => (form.errors = errors),
            onSuccess: () => (form.errors = {}),
            onFinish: () => (form.processing = false),
        },
    );
}
</script>

<template>
    <Head title="Payment gateways" />
    <PageHeader title="Payment gateways" subtitle="Let students and parents pay fees online from the portal. Turn on the gateways you have merchant accounts for." />

    <div class="grid gap-5 lg:grid-cols-2">
        <form v-for="g in gateways" :key="g.key" class="card space-y-4 p-5" @submit.prevent="save(g)">
            <div class="flex items-center justify-between gap-3">
                <h2
                    class="flex items-center"
                    :class="g.key === 'surokkhapay' ? 'h-16' : 'h-14 rounded-xl bg-white px-3 ring-1 ring-slate-200 dark:ring-white/10'"
                    :title="g.label"
                >
                    <span class="block" :class="g.key === 'surokkhapay' ? 'h-14 max-w-[240px]' : 'h-10'">
                        <GatewayLogo :gateway="g.key" />
                    </span>
                    <span class="sr-only">{{ g.label }}</span>
                </h2>
                <div class="flex items-center gap-3">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="g.ready ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400'"
                    >
                        <component :is="g.ready ? CheckCircle2 : CircleOff" class="size-3.5" />
                        {{ g.ready ? (g.sandbox ? 'On · test mode' : 'On · live') : 'Off' }}
                    </span>
                    <ToggleSwitch
                        :model-value="forms[g.key].enabled"
                        :disabled="forms[g.key].processing"
                        :label="`Turn ${g.label} on or off`"
                        @update:model-value="(v) => flip(g, 'enabled', v)"
                    />
                </div>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ help[g.key] }}</p>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 dark:bg-white/5">
                <div>
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ forms[g.key].sandbox ? 'Test mode (sandbox)' : 'Live mode' }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ forms[g.key].sandbox ? 'No real money is charged.' : 'Real payments are taken.' }}</p>
                </div>
                <ToggleSwitch
                    :model-value="!forms[g.key].sandbox"
                    :disabled="forms[g.key].processing"
                    :label="`${g.label} live mode`"
                    @update:model-value="(live) => flip(g, 'sandbox', !live)"
                />
            </div>

            <div v-for="f in g.fields" :key="f.name">
                <div class="flex items-center justify-between">
                    <label class="label">{{ f.label }}</label>
                    <button
                        v-if="f.secret"
                        type="button"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-300"
                        @click="toggle(g.key, f.name)"
                    >
                        <component :is="isShown(g.key, f.name) ? EyeOff : Eye" class="size-3.5" />
                        {{ isShown(g.key, f.name) ? 'Hide' : 'Show' }}
                    </button>
                </div>
                <textarea
                    v-if="f.multiline"
                    v-model="forms[g.key].fields[f.name]"
                    rows="3"
                    class="input font-mono text-xs"
                    :class="{ 'secret-text': f.secret && !isShown(g.key, f.name) }"
                    spellcheck="false"
                />
                <input
                    v-else
                    v-model="forms[g.key].fields[f.name]"
                    :type="f.secret && !isShown(g.key, f.name) ? 'password' : 'text'"
                    autocomplete="off"
                    spellcheck="false"
                    class="input font-mono"
                />
                <p v-if="forms[g.key].errors[`fields.${f.name}`]" class="field-error">{{ forms[g.key].errors[`fields.${f.name}`] }}</p>
            </div>

            <div class="flex justify-end">
                <button class="btn btn-primary" :disabled="forms[g.key].processing">Save {{ g.label }}</button>
            </div>
        </form>
    </div>

    <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">
        Callback and IPN addresses start with <span class="font-mono">{{ callbackBase }}</span> — they are sent to the gateway automatically.
        Live payments need the site on a public domain with HTTPS.
    </p>

    <section class="card mt-6 overflow-x-auto">
        <h2 class="px-5 pt-5 font-semibold text-slate-900 dark:text-white">Recent online payments</h2>
        <table class="mt-3 w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-slate-200 text-xs text-slate-500 uppercase dark:border-white/10 dark:text-slate-400">
                <tr>
                    <th class="px-5 py-2">Date</th>
                    <th class="px-3 py-2">Student</th>
                    <th class="px-3 py-2">Invoice</th>
                    <th class="px-3 py-2">Gateway</th>
                    <th class="px-3 py-2">Amount</th>
                    <th class="px-3 py-2">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="p in recent" :key="p.id" class="border-t border-slate-100 text-slate-700 dark:border-white/5 dark:text-slate-200">
                    <td class="px-5 py-2">{{ formatDate(p.created_at) }}</td>
                    <td class="px-3 py-2">{{ p.student }}</td>
                    <td class="px-3 py-2">{{ p.invoice_no }}</td>
                    <td class="px-3 py-2">
                        <span
                            class="inline-flex h-7 items-center"
                            :class="p.gateway_key === 'surokkhapay' ? '' : 'rounded-md bg-white px-1.5 ring-1 ring-slate-200 dark:ring-white/10'"
                        ><GatewayLogo :gateway="p.gateway_key" /></span>
                        <p class="font-mono text-xs text-slate-400">{{ p.bank_tran_id || p.tran_id }}</p>
                    </td>
                    <td class="px-3 py-2">{{ formatMoney(p.amount, true) }}</td>
                    <td class="px-3 py-2">
                        <StatusBadge :status="p.status === 'paid' ? 'success' : p.status === 'pending' ? 'pending' : 'failed'" :label="titleCase(p.status)" />
                        <p v-if="p.message" class="mt-1 max-w-[260px] text-xs text-rose-600 dark:text-rose-400">{{ p.message }}</p>
                    </td>
                </tr>
                <tr v-if="!recent.length">
                    <td colspan="6" class="px-5 py-8 text-center text-slate-400">No online payments yet.</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>

<style scoped>
.secret-text {
    -webkit-text-security: disc;
}
</style>
