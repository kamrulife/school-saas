<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, CircleAlert, Eye, EyeOff, PlugZap } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    settings: { type: Object, required: true },
    configured: { type: Boolean, default: false },
});

const form = useForm({
    account_id: props.settings.account_id || '',
    client_id: props.settings.client_id || '',
    client_secret: props.settings.client_secret || '',
    timezone: props.settings.timezone || 'Asia/Dhaka',
});

const showSecret = ref(false);
const testing = ref(false);

function save() {
    form.post('/settings/zoom', { preserveScroll: true });
}

function test() {
    testing.value = true;
    router.post('/settings/zoom/test', {}, { preserveScroll: true, onFinish: () => (testing.value = false) });
}
</script>

<template>
    <Head title="Zoom API" />
    <PageHeader title="Zoom API" subtitle="Server-to-Server OAuth — create Zoom meetings for live classes from the admin panel.">
        <template #actions>
            <Link href="/live-class" class="btn btn-secondary">Live classes</Link>
        </template>
    </PageHeader>

    <div class="mx-auto grid max-w-3xl gap-5">
        <div
            class="flex items-start gap-3 rounded-xl px-4 py-3 text-sm"
            :class="configured ? 'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200' : 'bg-amber-500/10 text-amber-800 dark:text-amber-200'"
        >
            <component :is="configured ? CheckCircle2 : CircleAlert" class="mt-0.5 size-4 shrink-0" />
            <div>
                <p class="font-semibold">{{ configured ? 'Zoom credentials are saved.' : 'Add Zoom credentials to create meetings automatically.' }}</p>
                <p class="mt-1 text-xs opacity-80">
                    Zoom Marketplace → Develop → Build App → Server-to-Server OAuth. Scopes: <code>meeting:write:admin</code>, <code>user:read:admin</code>.
                </p>
            </div>
        </div>

        <form class="card space-y-4 p-5" @submit.prevent="save">
            <div>
                <label class="label">Account ID</label>
                <input v-model="form.account_id" type="text" class="input font-mono" autocomplete="off" spellcheck="false" placeholder="Zoom Account ID" />
                <p v-if="form.errors.account_id" class="field-error">{{ form.errors.account_id }}</p>
            </div>
            <div>
                <label class="label">Client ID</label>
                <input v-model="form.client_id" type="text" class="input font-mono" autocomplete="off" spellcheck="false" placeholder="Client ID" />
                <p v-if="form.errors.client_id" class="field-error">{{ form.errors.client_id }}</p>
            </div>
            <div>
                <div class="flex items-center justify-between">
                    <label class="label">Client Secret</label>
                    <button type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-300" @click="showSecret = !showSecret">
                        <component :is="showSecret ? EyeOff : Eye" class="size-3.5" /> {{ showSecret ? 'Hide' : 'Show' }}
                    </button>
                </div>
                <input v-model="form.client_secret" :type="showSecret ? 'text' : 'password'" class="input font-mono" autocomplete="off" spellcheck="false" placeholder="Client Secret" />
                <p v-if="form.errors.client_secret" class="field-error">{{ form.errors.client_secret }}</p>
            </div>
            <div>
                <label class="label">Timezone</label>
                <input v-model="form.timezone" type="text" class="input" placeholder="Asia/Dhaka" />
                <p v-if="form.errors.timezone" class="field-error">{{ form.errors.timezone }}</p>
            </div>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" class="btn btn-secondary" :disabled="!configured || testing" @click="test">
                    <PlugZap class="size-4" /> {{ testing ? 'Testing…' : 'Test connection' }}
                </button>
                <button class="btn btn-primary" :disabled="form.processing">Save</button>
            </div>
        </form>
    </div>
</template>
