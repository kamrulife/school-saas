<script setup>
import { computed } from 'vue';
import { formatValue } from '../Utils/format';

const props = defineProps({
    items: { type: Array, required: true }, // [{ label, value }]
    format: { type: String, default: 'number' },
    empty: { type: String, default: 'No data yet' },
});

const max = computed(() => Math.max(...props.items.map((i) => Number(i.value) || 0), 1));
const colors = ['bg-brand-500', 'bg-sky-500', 'bg-emerald-500', 'bg-amber-500', 'bg-violet-500', 'bg-pink-500', 'bg-rose-500'];
</script>

<template>
    <p v-if="items.length === 0" class="py-8 text-center text-sm text-slate-400">{{ empty }}</p>
    <ul v-else class="space-y-3">
        <li v-for="(row, i) in items" :key="row.label">
            <div class="mb-1 flex items-center justify-between gap-3 text-sm">
                <span class="truncate font-medium text-slate-700 dark:text-slate-200">{{ row.label }}</span>
                <span class="shrink-0 font-semibold text-slate-900 tabular-nums dark:text-white">{{ formatValue(row.value, format) }}</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-white/[0.06]">
                <div class="h-full rounded-full transition-all duration-700" :class="colors[i % colors.length]" :style="{ width: Math.max(((Number(row.value) || 0) / max) * 100, row.value ? 3 : 0) + '%' }" />
            </div>
        </li>
    </ul>
</template>
