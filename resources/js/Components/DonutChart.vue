<script setup>
import { computed } from 'vue';

const props = defineProps({
    items: { type: Array, required: true }, // [{ key, label, value }]
    size: { type: Number, default: 168 },
    centerLabel: { type: String, default: 'Total' },
});

const colors = {
    pending: '#f59e0b',
    active: '#6366f1',
    completed: '#10b981',
    male: '#6366f1',
    female: '#ec4899',
    other: '#94a3b8',
    paid: '#10b981',
    partial: '#f59e0b',
    unpaid: '#f43f5e',
};
const fallback = ['#6366f1', '#0ea5e9', '#f59e0b', '#10b981', '#ec4899'];

const R = 42;
const C = 2 * Math.PI * R;

const total = computed(() => props.items.reduce((sum, i) => sum + i.value, 0));

const segments = computed(() => {
    let offset = 0;
    return props.items.map((item, index) => {
        const fraction = total.value ? item.value / total.value : 0;
        const length = fraction * C;
        const segment = {
            ...item,
            color: colors[item.key] ?? fallback[index % fallback.length],
            percent: Math.round(fraction * 100),
            dash: `${Math.max(length - 2, 0)} ${C - Math.max(length - 2, 0)}`, // 2px gap between slices
            offset: -offset,
        };
        offset += length;
        return segment;
    });
});
</script>

<template>
    <div class="flex flex-col items-center gap-5 sm:flex-row sm:justify-center lg:flex-col xl:flex-row">
        <div class="relative shrink-0" :style="{ width: size + 'px', height: size + 'px' }">
            <svg viewBox="0 0 100 100" class="size-full -rotate-90">
                <circle cx="50" cy="50" :r="R" fill="none" stroke-width="10" class="stroke-slate-100 dark:stroke-white/[0.06]" />
                <circle
                    v-for="s in segments"
                    :key="s.key"
                    cx="50"
                    cy="50"
                    :r="R"
                    fill="none"
                    stroke-width="10"
                    stroke-linecap="round"
                    :stroke="s.color"
                    :stroke-dasharray="s.dash"
                    :stroke-dashoffset="s.offset"
                    class="transition-all duration-700"
                />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-2xl font-bold text-slate-900 tabular-nums dark:text-white">{{ total }}</span>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ centerLabel }}</span>
            </div>
        </div>

        <ul class="w-full max-w-56 space-y-2.5 text-sm">
            <li v-for="s in segments" :key="s.key" class="flex items-center justify-between gap-3">
                <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300">
                    <i class="inline-block size-2.5 rounded-full" :style="{ backgroundColor: s.color }" />{{ s.label }}
                </span>
                <span class="font-semibold text-slate-900 tabular-nums dark:text-white">
                    {{ s.value }} <span class="text-xs font-normal text-slate-400">({{ s.percent }}%)</span>
                </span>
            </li>
        </ul>
    </div>
</template>
