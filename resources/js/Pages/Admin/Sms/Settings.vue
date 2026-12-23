<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, CircleAlert, Eye, EyeOff, Send } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import ToggleSwitch from '../../../Components/ToggleSwitch.vue';

const props = defineProps({
    settings: { type: Object, required: true },
    configured: { type: Boolean, default: false },
});

const form = useForm({
    gateway: props.settings.gateway === 'none' ? 'surokkhait' : props.settings.gateway,
    api_key: props.settings.api_key || '',
});
const testForm = useForm({ phone: '' });
const showKey = ref(false);
const switching = ref(false);
const enabled = computed(() => props.settings.gateway === 'surokkhait');

function save() {
    form.gateway = 'surokkhait';
    form.post('/sms/settings', { preserveScroll: true });
}

function flip(value) {
    switching.value = true;
    router.post('/sms/settings/toggle', { enabled: value }, { preserveScroll: true, onFinish: () => (switching.value = false) });
}
</script>

<template>
    <Head title="SMS gateway" />
    <PageHeader title="SMS gateway" subtitle="Surokkhait API — attendance, dues and alerts are sent through this gateway.">
        <template #actions>
            <Link href="/attendance" class="btn btn-secondary">Attendance</Link>
            <Link href="/sms" class="btn btn-secondary">SMS outbox</Link>
        </template>
    </PageHeader>

    <div class="mx-auto grid max-w-3xl gap-5">
        <div
            class="flex items-start gap-3 rounded-xl px-4 py-3 text-sm"
            :class="configured ? 'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200' : 'bg-amber-500/10 text-amber-800 dark:text-amber-200'"
        >
            <component :is="configured ? CheckCircle2 : CircleAlert" class="mt-0.5 size-4 shrink-0" />
            <div class="flex-1">
                <p v-if="configured" class="font-semibold">Surokkhait is ON. New SMS are sent right away.</p>
                <p v-else class="font-semibold">SMS gateway is OFF. Messages are only saved in the outbox.</p>
                <p class="mt-1 text-xs opacity-80">Endpoint: https://surokkhait.com/api/smsapi · Rate limit 10/min</p>
            </div>
        </div>

        <form class="card space-y-4 p-5" @submit.prevent="save">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-white/5">
                <div>
                    <p class="font-semibold text-slate-900 dark:text-white">Surokkhait</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ enabled ? 'On — SMS are sent' : 'Off — outbox only' }}</p>
                </div>
                <ToggleSwitch :model-value="enabled" :disabled="switching" label="Turn the SMS gateway on or off" @update:model-value="flip" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label class="label">API key</label>
                    <button type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-300" @click="showKey = !showKey">
                        <component :is="showKey ? EyeOff : Eye" class="size-3.5" /> {{ showKey ? 'Hide' : 'Show' }}
                    </button>
                </div>
                <input v-model="form.api_key" :type="showKey ? 'text' : 'password'" autocomplete="off" spellcheck="false" class="input font-mono" placeholder="Paste your Surokkhait API key" />
                <p v-if="form.errors.api_key" class="field-error">{{ form.errors.api_key }}</p>
            </div>

            <p class="text-xs text-slate-500 dark:text-slate-400">
                Parameters: <code>api_key</code>, <code>number</code>, <code>message</code>, <code>type=text</code>. Keep the key private.
            </p>

            <div class="flex justify-end"><button class="btn btn-primary" :disabled="form.processing">Save API key</button></div>
        </form>

        <form v-if="configured" class="card flex flex-wrap items-end gap-3 p-5" @submit.prevent="testForm.post('/sms/settings/test', { preserveScroll: true })">
            <div class="min-w-[220px] flex-1">
                <label class="label">Send a test SMS</label>
                <input v-model="testForm.phone" type="tel" class="input" placeholder="01XXXXXXXXX" />
                <p v-if="testForm.errors.phone" class="field-error">{{ testForm.errors.phone }}</p>
            </div>
            <button class="btn btn-secondary" :disabled="testForm.processing"><Send class="size-4" /> Send test</button>
        </form>
    </div>
</template>
