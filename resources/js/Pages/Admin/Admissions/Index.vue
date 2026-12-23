<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    ClipboardList,
    Eye,
    Megaphone,
    Search,
    Trash2,
} from 'lucide-vue-next';
import EmptyState from '../../../Components/EmptyState.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { formatDate, formatMoney, titleCase } from '../../../Utils/format';

const props = defineProps({
    applications: { type: Array, required: true },
    pagination: { type: Object, required: true },
    filters: { type: Object, required: true },
    counts: { type: Object, required: true },
});

const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? 'pending');

const tabs = computed(() => [
    { value: 'pending', label: 'Pending', count: props.counts.pending },
    { value: 'awaiting_payment', label: 'Awaiting pay', count: props.counts.awaiting_payment || 0 },
    { value: 'selected', label: 'Selected', count: props.counts.selected },
    { value: 'waiting', label: 'Waiting', count: props.counts.waiting },
    { value: 'approved', label: 'Approved', count: props.counts.approved },
    { value: 'rejected', label: 'Rejected', count: props.counts.rejected },
    { value: '', label: 'All', count: null },
]);

function statusMeta(a) {
    if (!a.completed) {
        return { status: 'unpaid', label: 'Awaiting payment' };
    }
    if (a.list_status === 'selected' && a.status === 'pending') {
        return { status: 'success', label: 'Selected' };
    }
    if (a.list_status === 'waiting' && a.status === 'pending') {
        return { status: 'queued', label: 'Waiting' };
    }
    if (a.status === 'approved') return { status: 'success', label: 'Approved' };
    if (a.status === 'rejected') return { status: 'failed', label: 'Rejected' };
    return { status: 'pending', label: titleCase(a.status) };
}

function feePercent(a) {
    if (!a.fee_amount) return a.fee_paid > 0 ? 100 : 0;
    return Math.min(100, Math.round((Number(a.fee_paid) / Number(a.fee_amount)) * 100));
}

function apply() {
    router.get('/admissions', { q: q.value || undefined, status: status.value || undefined }, { preserveState: true, replace: true });
}

let debounce;
watch(q, () => {
    clearTimeout(debounce);
    debounce = setTimeout(apply, 350);
});
watch(status, apply);

function destroy(a) {
    if (a.status === 'approved' || a.student_id) {
        return;
    }
    if (!confirm(`Delete application "${a.name}" (${a.ref_no})?`)) return;
    router.delete(`/admissions/${a.id}`, { preserveScroll: true });
}

function blast(list) {
    useForm({ list }).post('/admissions/blast');
}
</script>

<template>
    <Head title="Admissions" />

    <PageHeader title="Admissions" :subtitle="`${counts.pending} pending · ${counts.awaiting_payment || 0} awaiting payment · ${counts.approved} admitted`">
        <template #actions>
            <a href="/apply" target="_blank" class="btn btn-secondary">Public form</a>
            <button type="button" class="btn btn-secondary" @click="blast('selected')">
                <Megaphone class="size-4" /> SMS selected
            </button>
            <button type="button" class="btn btn-secondary" @click="blast('waiting')">
                <Megaphone class="size-4" /> SMS waiting
            </button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <button
            v-for="tab in tabs"
            :key="tab.value || 'all'"
            type="button"
            class="inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm font-medium transition"
            :class="status === tab.value
                ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900'
                : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-300'"
            @click="status = tab.value"
        >
            {{ tab.label }}
            <span
                v-if="tab.count != null"
                class="rounded-md px-1.5 py-0.5 text-xs tabular-nums"
                :class="status === tab.value ? 'bg-white/20' : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'"
            >{{ tab.count }}</span>
        </button>
    </div>

    <div class="relative mb-5 max-w-xl">
        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
        <input v-model="q" type="search" placeholder="Search name, reference or phone" class="input pl-9" />
    </div>

    <EmptyState
        v-if="applications.length === 0"
        :icon="ClipboardList"
        title="No applications"
        description="New applications from the public form will show up here."
        class="card"
    />

    <ul v-else class="grid gap-3">
        <li
            v-for="a in applications"
            :key="a.id"
            class="group relative overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-white/20"
        >
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <Link :href="`/admissions/${a.id}`" class="flex min-w-0 flex-1 items-center gap-3.5">
                    <img
                        v-if="a.photo_url"
                        :src="a.photo_url"
                        :alt="a.name"
                        class="size-14 shrink-0 rounded-2xl object-cover ring-1 ring-slate-200/80 dark:ring-white/10"
                    />
                    <span
                        v-else
                        class="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-lg font-bold text-sky-700 ring-1 ring-sky-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-500/20"
                    >{{ a.name?.[0] || '?' }}</span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate text-base font-semibold text-slate-900 dark:text-white">{{ a.name }}</p>
                            <StatusBadge v-bind="statusMeta(a)" />
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ a.ref_no }}</span>
                            <span v-if="a.exam_roll" class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">{{ a.exam_roll }}</span>
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">{{ a.class_name || '—' }}</span>
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">{{ a.father_phone || 'No phone' }}</span>
                        </div>
                    </div>
                </Link>

                <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end sm:justify-center">
                    <div class="min-w-[8.5rem]">
                        <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                            <span>Fee</span>
                            <span class="tabular-nums font-medium text-slate-700 dark:text-slate-200">
                                {{ formatMoney(a.fee_paid) }} / {{ formatMoney(a.fee_amount) }}
                            </span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                            <div
                                class="h-full rounded-full transition-all"
                                :class="feePercent(a) >= 100 ? 'bg-emerald-500' : 'bg-sky-500'"
                                :style="{ width: `${feePercent(a)}%` }"
                            />
                        </div>
                        <p class="mt-1 text-right text-xs text-slate-400">{{ formatDate(a.created_at) }}</p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <Link :href="`/admissions/${a.id}`" class="btn-icon size-9 text-slate-600" title="Open">
                            <Eye class="size-4" />
                        </Link>
                        <button
                            v-if="a.status !== 'approved' && !a.student_id"
                            type="button"
                            class="btn-icon size-9 text-rose-600"
                            title="Delete"
                            @click="destroy(a)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                </div>
            </div>
        </li>
    </ul>

    <div v-if="pagination.last > 1" class="mt-4 flex justify-between">
        <Link v-if="pagination.prev" :href="pagination.prev" class="btn btn-ghost"><ChevronLeft class="size-4" /> Prev</Link>
        <span v-else />
        <Link v-if="pagination.next" :href="pagination.next" class="btn btn-ghost">Next <ChevronRight class="size-4" /></Link>
    </div>
</template>
