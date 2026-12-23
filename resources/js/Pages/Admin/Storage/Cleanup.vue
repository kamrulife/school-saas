<script setup>
import { computed, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { HardDrive, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    targets: { type: Array, required: true },
    total_bytes: { type: Number, required: true },
    total_size: { type: String, required: true },
    auto_clean: { type: Object, default: null },
});

function fmtWhen(iso) {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString();
    } catch {
        return iso;
    }
}

const page = usePage();
const flashOk = computed(() => page.props.flash?.success || '');
const flashErr = computed(() => page.props.flash?.error || '');

const selected = ref(
    Object.fromEntries(props.targets.filter((t) => t.safe && t.can_clean).map((t) => [t.key, true])),
);

const selectedKeys = computed(() =>
    props.targets.filter((t) => selected.value[t.key] && t.can_clean).map((t) => t.key),
);

const selectedBytes = computed(() =>
    props.targets.filter((t) => selected.value[t.key]).reduce((sum, t) => sum + (t.bytes || 0), 0),
);

const form = useForm({ keys: [] });

function cleanSelected() {
    if (!selectedKeys.value.length) return;
    const risky = props.targets.filter((t) => selected.value[t.key] && !t.safe);
    const msg = risky.length
        ? `Delete ${selectedKeys.value.length} item(s), including: ${risky.map((t) => t.label).join(', ')}?`
        : `Clean ${selectedKeys.value.length} selected item(s)?`;
    if (!window.confirm(msg)) return;
    form.keys = selectedKeys.value;
    form.post('/storage/cleanup', { preserveScroll: true });
}

function cleanOne(key) {
    const target = props.targets.find((t) => t.key === key);
    if (!target?.can_clean) return;
    const msg = target.safe
        ? `Clean “${target.label}” (${target.size})?`
        : `Permanently delete “${target.label}” (${target.size})? Make sure you have another copy.`;
    if (!window.confirm(msg)) return;
    form.keys = [key];
    form.post('/storage/cleanup', { preserveScroll: true });
}
</script>

<template>
    <Head title="Storage cleanup" />
    <PageHeader
        title="Storage cleanup"
        subtitle="Remove temp Chrome profiles, cache, logs, and optional project archives. Uploads are not touched."
    >
        <template #actions>
            <button
                type="button"
                class="btn btn-primary"
                :disabled="!selectedKeys.length || form.processing"
                @click="cleanSelected"
            >
                <Trash2 class="size-4" />
                Clean selected
            </button>
        </template>
    </PageHeader>

    <p v-if="flashOk" class="mb-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200">
        {{ flashOk }}
    </p>
    <p v-if="flashErr" class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800 dark:border-rose-900/40 dark:bg-rose-950/40 dark:text-rose-200">
        {{ flashErr }}
    </p>

    <div
        v-if="auto_clean?.enabled"
        class="mb-4 rounded-xl border border-emerald-200/80 bg-emerald-50/80 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-900/40 dark:bg-emerald-950/30 dark:text-emerald-100"
    >
        <p class="font-semibold">Auto-clean every {{ auto_clean.interval_hours }} hours</p>
        <p class="mt-1 text-emerald-800/90 dark:text-emerald-200/90">{{ auto_clean.scope }}</p>
        <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-emerald-700 dark:text-emerald-300">
            <span>Last run: <b>{{ fmtWhen(auto_clean.last_at) }}</b></span>
            <span>Next due: <b>{{ fmtWhen(auto_clean.next_at) }}</b></span>
        </p>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div class="card flex items-center gap-3 px-4 py-3">
            <HardDrive class="size-8 text-slate-400" />
            <div>
                <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Cleanable now</p>
                <p class="text-2xl font-bold tabular-nums">{{ total_size }}</p>
            </div>
        </div>
        <div class="card px-4 py-3">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Selected</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">
                {{ selectedBytes ? (selectedBytes / 1048576).toFixed(1) + ' MB' : '0 B' }}
            </p>
        </div>
        <div class="card px-4 py-3">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Items</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ targets.filter((t) => t.can_clean).length }} / {{ targets.length }}</p>
        </div>
    </div>

    <ul class="card divide-y divide-slate-100 dark:divide-white/5">
        <li v-for="target in targets" :key="target.key" class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <input
                    v-model="selected[target.key]"
                    type="checkbox"
                    class="mt-1 size-4 rounded border-slate-300"
                    :disabled="!target.can_clean"
                >
                <div class="min-w-0">
                    <p class="font-semibold">
                        {{ target.label }}
                        <span
                            v-if="!target.safe"
                            class="ml-2 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold tracking-wide text-amber-800 uppercase dark:bg-amber-950/50 dark:text-amber-200"
                        >Careful</span>
                    </p>
                    <p class="mt-0.5 text-sm text-slate-500">{{ target.description }}</p>
                    <p class="mt-1 truncate font-mono text-[11px] text-slate-400">{{ target.path }}</p>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-3 sm:pl-4">
                <div class="text-right">
                    <p class="font-semibold tabular-nums">{{ target.size }}</p>
                    <p class="text-xs text-slate-400">{{ target.items }} item{{ target.items === 1 ? '' : 's' }}</p>
                </div>
                <button
                    type="button"
                    class="btn btn-secondary"
                    :disabled="!target.can_clean || form.processing"
                    @click="cleanOne(target.key)"
                >
                    Clean
                </button>
            </div>
        </li>
    </ul>
</template>
