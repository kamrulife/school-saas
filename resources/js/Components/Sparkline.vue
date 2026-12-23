<script setup>
import { computed, useId } from 'vue';

/** Responsive sparkline: scales to its container (set a height via class, e.g. `h-8 w-full`). */
const props = defineProps({
    data: { type: Array, default: () => [] },
    color: { type: String, default: '#6366f1' },
});

const gradientId = `spark-${useId()}`;
const W = 120;
const H = 32;

const points = computed(() => {
    const values = props.data.length > 1 ? props.data : [0, 0];
    const min = Math.min(...values);
    const max = Math.max(...values);
    const range = max - min || 1;
    const pad = 3;

    return values.map((v, i) => [(i / (values.length - 1)) * W, pad + (1 - (v - min) / range) * (H - pad * 2)]);
});

const line = computed(() => points.value.map(([x, y], i) => `${i === 0 ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)}`).join(' '));
const area = computed(() => `${line.value} L${W},${H} L0,${H} Z`);
</script>

<template>
    <svg :viewBox="`0 0 ${W} ${H}`" preserveAspectRatio="none" fill="none" aria-hidden="true">
        <defs>
            <linearGradient :id="gradientId" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" :stop-color="color" stop-opacity="0.25" />
                <stop offset="100%" :stop-color="color" stop-opacity="0" />
            </linearGradient>
        </defs>
        <path :d="area" :fill="`url(#${gradientId})`" />
        <path :d="line" :stroke="color" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
    </svg>
</template>
