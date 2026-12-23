<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CheckCircle2, CircleAlert, Copy, ExternalLink } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import ToggleSwitch from '../../../Components/ToggleSwitch.vue';

const props = defineProps({
    connection: { type: Object, required: true },
    stats: { type: Object, required: true },
});

const form = useForm({
    enabled: props.connection.enabled,
    device_sn: props.connection.device_sn || '',
});

async function copy(text) {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        // ignore
    }
}
</script>

<template>
    <Head title="Attendance device API" />
    <PageHeader title="Attendance device API" subtitle="ZKTeco ADMS connection URLs and device settings.">
        <template #actions>
            <Link href="/attendance" class="btn btn-secondary">Attendance control</Link>
            <Link href="/sms/settings" class="btn btn-ghost">SMS gateway</Link>
        </template>
    </PageHeader>

    <div class="mx-auto grid max-w-3xl gap-5">
        <div
            class="flex items-start gap-3 rounded-xl px-4 py-3 text-sm"
            :class="connection.enabled ? 'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200' : 'bg-amber-500/10 text-amber-800 dark:text-amber-200'"
        >
            <component :is="connection.enabled ? CheckCircle2 : CircleAlert" class="mt-0.5 size-4 shrink-0" />
            <div class="flex-1">
                <p v-if="connection.enabled" class="font-semibold">API endpoint is active. Devices can push punches here.</p>
                <p v-else class="font-semibold">Marked as disabled in settings (endpoint still listens; turn on when ready).</p>
                <p class="mt-1 text-xs opacity-80">
                    Today’s punches: <strong>{{ stats.today_punches }}</strong>
                    <template v-if="stats.last_punch_at"> · Last: {{ stats.last_punch_at }} (PIN {{ stats.last_pin }})</template>
                </p>
            </div>
        </div>

        <form class="card space-y-4 p-5" @submit.prevent="form.post('/settings/attendance-device', { preserveScroll: true })">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-4 py-3 dark:bg-white/5">
                <div>
                    <p class="font-semibold text-slate-900 dark:text-white">Accept device punches</p>
                    <p class="text-xs text-slate-500">Save preferred device serial (optional).</p>
                </div>
                <ToggleSwitch v-model="form.enabled" label="Enable attendance device API" />
            </div>
            <div>
                <label class="label">Expected device SN (optional)</label>
                <input v-model="form.device_sn" class="input font-mono" placeholder="e.g. ABC123456" />
                <p class="mt-1 text-xs text-slate-500">For your reference — match with the machine’s serial number.</p>
            </div>
            <div class="flex justify-end">
                <button class="btn btn-primary" :disabled="form.processing">Save</button>
            </div>
        </form>

        <section class="card space-y-3 p-5">
            <h3 class="font-semibold text-slate-900 dark:text-white">Connection URLs</h3>
            <p class="text-sm text-slate-500">Put one of these in the ZKTeco ADMS / Cloud server URL field.</p>

            <div v-for="item in [
                { label: 'Recommended (API)', url: connection.api_url },
                { label: 'Device style (/iclock)', url: connection.iclock_url },
                { label: 'Alternate', url: connection.alt_url },
            ]" :key="item.url" class="rounded-xl border border-slate-200 p-3 dark:border-white/10">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ item.label }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <code class="min-w-0 flex-1 break-all text-sm text-slate-800 dark:text-slate-100">{{ item.url }}</code>
                    <button type="button" class="btn btn-ghost" @click="copy(item.url)"><Copy class="size-4" /> Copy</button>
                </div>
            </div>

            <ul class="list-disc space-y-1 pl-5 text-sm text-slate-600 dark:text-slate-300">
                <li>Method: <strong>POST</strong> (GET handshake also returns <code>OK</code>)</li>
                <li>Body: <code>SN</code>, <code>pin</code>, <code>time</code> — or ATTLOG text lines</li>
                <li>Success response: plain text <code>OK</code></li>
                <li>Map each person with <strong>ZKTeco PIN</strong> on student/employee profile</li>
            </ul>

            <Link href="/attendance" class="btn btn-secondary inline-flex">
                <ExternalLink class="size-4" /> Test punch from Attendance
            </Link>
        </section>
    </div>
</template>
