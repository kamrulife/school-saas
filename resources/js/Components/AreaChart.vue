<script setup>
import { computed, ref, useId } from 'vue';
import { formatMoney } from '../Utils/format';

/**
 * Dependency-free responsive area chart.
 * Each series is scaled to its own maximum so metrics with different units
 * (money vs. counts) can share one canvas; real values show in the tooltip.
 */
const props = defineProps({
    labels: { type: Array, required: true },
    series: { type: Array, required: true }, // [{ name, data: number[], color?, format? }]
    height: { type: Number, default: 240 },
});

const uid = useId();
const W = 640;
const H = 240;
const PAD_TOP = 14;
const PAD_BOTTOM = 6;

const palette = ['#6366f1', '#10b981', '#f59e0b'];
const moneyNames = ['Volume', 'Collected'];
const defaultFormat = (series, v) => (series.format === 'currency' || moneyNames.includes(series.name) ? formatMoney(v) : new Intl.NumberFormat('en-US').format(v));

const count = computed(() => props.labels.length);
const xAt = (i) => (count.value < 2 ? W / 2 : (i / (count.value - 1)) * W);

const lines = computed(() =>
    props.series.map((series, index) => {
        const max = Math.max(...series.data, 1);
        const pts = series.data.map((v, i) => [xAt(i), PAD_TOP + (1 - v / max) * (H - PAD_TOP - PAD_BOTTOM)]);

        let d = pts.length ? `M${pts[0][0].toFixed(1)},${pts[0][1].toFixed(1)}` : '';
        for (let i = 1; i < pts.length; i++) {
            const [x0, y0] = pts[i - 1];
            const [x1, y1] = pts[i];
            const mid = ((x0 + x1) / 2).toFixed(1);
            d += ` C${mid},${y0.toFixed(1)} ${mid},${y1.toFixed(1)} ${x1.toFixed(1)},${y1.toFixed(1)}`;
        }

        return {
            ...series,
            color: series.color ?? palette[index % palette.length],
            id: `${uid}-${index}`,
            pts,
            line: d,
            area: pts.length ? `${d} L${W},${H} L0,${H} Z` : '',
            // Only the first series gets a filled area – keeps the chart readable.
            filled: index === 0,
        };
    }),
);

const xLabels = computed(() => {
    const n = count.value;
    if (n === 0) return [];
    const picks = n <= 7 ? [...Array(n).keys()] : [0, Math.round((n - 1) * 0.25), Math.round((n - 1) * 0.5), Math.round((n - 1) * 0.75), n - 1];
    return [...new Set(picks)].map((i) => ({ i, text: props.labels[i], left: count.value < 2 ? 50 : (i / (n - 1)) * 100 }));
});

/* hover / touch */
const box = ref(null);
const active = ref(null);

function onMove(event) {
    if (!box.value || count.value === 0) return;
    const rect = box.value.getBoundingClientRect();
    const ratio = Math.min(Math.max((event.clientX - rect.left) / rect.width, 0), 1);
    active.value = count.value < 2 ? 0 : Math.round(ratio * (count.value - 1));
}

const tooltipLeft = computed(() => {
    if (active.value === null) return 0;
    const pct = count.value < 2 ? 50 : (active.value / (count.value - 1)) * 100;
    return Math.min(Math.max(pct, 14), 86); // keep inside the card
});
const activeLeft = computed(() => (active.value === null ? 0 : count.value < 2 ? 50 : (active.value / (count.value - 1)) * 100));
</script>

<template>
    <div class="select-none">
        <div
            ref="box"
            class="relative w-full touch-pan-y"
            :style="{ height: height + 'px' }"
            @pointermove="onMove"
            @pointerdown="onMove"
            @pointerleave="active = null"
        >
            <svg :viewBox="`0 0 ${W} ${H}`" preserveAspectRatio="none" class="absolute inset-0 size-full overflow-visible" role="img" aria-label="Trend chart">
                <defs>
                    <linearGradient v-for="l in lines" :id="l.id" :key="l.id" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" :stop-color="l.color" stop-opacity="0.28" />
                        <stop offset="100%" :stop-color="l.color" stop-opacity="0" />
                    </linearGradient>
                </defs>

                <!-- grid -->
                <line v-for="n in 4" :key="n" x1="0" :x2="W" :y1="(H / 4) * (n - 1) + PAD_TOP / 2" :y2="(H / 4) * (n - 1) + PAD_TOP / 2" class="stroke-slate-200 dark:stroke-white/[0.07]" stroke-dasharray="4 6" vector-effect="non-scaling-stroke" />

                <template v-for="l in lines" :key="l.id">
                    <path v-if="l.filled" :d="l.area" :fill="`url(#${l.id})`" />
                    <path :d="l.line" fill="none" :stroke="l.color" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                </template>
            </svg>

            <!-- hover guide + dots (HTML so they don't stretch with the SVG) -->
            <template v-if="active !== null">
                <div class="pointer-events-none absolute inset-y-0 w-px bg-slate-300 dark:bg-white/20" :style="{ left: activeLeft + '%' }" />
                <span
                    v-for="l in lines"
                    :key="l.id"
                    class="pointer-events-none absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white shadow dark:border-slate-900"
                    :style="{ left: activeLeft + '%', top: (l.pts[active]?.[1] / H) * 100 + '%', backgroundColor: l.color }"
                />

                <div class="glass pointer-events-none absolute top-0 z-10 min-w-32 -translate-x-1/2 rounded-xl px-3 py-2 text-xs shadow-float" :style="{ left: tooltipLeft + '%' }">
                    <p class="mb-1 font-semibold text-slate-900 dark:text-white">{{ labels[active] }}</p>
                    <p v-for="l in lines" :key="l.id" class="flex items-center justify-between gap-4 text-slate-600 dark:text-slate-300">
                        <span class="flex items-center gap-1.5"><i class="inline-block size-2 rounded-full" :style="{ backgroundColor: l.color }" />{{ l.name }}</span>
                        <b class="tabular-nums">{{ typeof l.format === 'function' ? l.format(l.data[active]) : defaultFormat(l, l.data[active]) }}</b>
                    </p>
                </div>
            </template>
        </div>

        <div class="relative mt-2 h-4 text-[11px] text-slate-400 dark:text-slate-500">
            <span v-for="x in xLabels" :key="x.i" class="absolute -translate-x-1/2 whitespace-nowrap first:translate-x-0 last:-translate-x-full" :style="{ left: x.left + '%' }">{{ x.text }}</span>
        </div>
    </div>
</template>
