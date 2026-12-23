<script setup>
import { computed } from 'vue';
import { titleCase } from '../Utils/format';

const props = defineProps({
    status: { type: String, required: true },
    label: { type: String, default: null },
});

const tones = {
    pending: 'bg-amber-500/10 text-amber-700 ring-amber-500/20 dark:text-amber-300',
    active: 'bg-brand-500/10 text-brand-700 ring-brand-500/20 dark:text-brand-300',
    completed: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300',
    success: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300',
    failed: 'bg-red-500/10 text-red-700 ring-red-500/20 dark:text-red-300',
    queued: 'bg-violet-500/10 text-violet-700 ring-violet-500/25 dark:text-violet-300',
    paid: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300',
    unpaid: 'bg-rose-500/10 text-rose-700 ring-rose-500/20 dark:text-rose-300',
    partial: 'bg-amber-500/10 text-amber-700 ring-amber-500/20 dark:text-amber-300',
    approved: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300',
    rejected: 'bg-rose-500/10 text-rose-700 ring-rose-500/20 dark:text-rose-300',
};
const dots = {
    pending: 'bg-amber-500',
    active: 'bg-brand-500',
    completed: 'bg-emerald-500',
    success: 'bg-emerald-500',
    failed: 'bg-red-500',
    queued: 'bg-violet-500',
    paid: 'bg-emerald-500',
    unpaid: 'bg-rose-500',
    partial: 'bg-amber-500',
    approved: 'bg-emerald-500',
    rejected: 'bg-rose-500',
};

const tone = computed(() => tones[props.status] ?? 'bg-slate-500/10 text-slate-600 ring-slate-500/20 dark:text-slate-300');
const dot = computed(() => dots[props.status] ?? 'bg-slate-400');
</script>

<template>
    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 whitespace-nowrap" :class="tone">
        <i class="inline-block size-1.5 rounded-full" :class="dot" />
        {{ label ?? titleCase(status) }}
    </span>
</template>
