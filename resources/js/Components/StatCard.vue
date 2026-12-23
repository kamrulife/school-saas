<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Activity, ArrowDownRight, ArrowUpRight, Banknote, CalendarCheck, CheckCircle2, ClipboardList, GraduationCap, Layers, Megaphone, Users, Wallet } from 'lucide-vue-next';
import Sparkline from './Sparkline.vue';
import { useAdminLang } from '../Utils/adminLang';
import { formatValue } from '../Utils/format';

const { t } = useAdminLang();

const props = defineProps({
    stat: { type: Object, required: true }, // { key, label, value, format, change, trend? }
    caption: { type: String, default: 'vs previous period' },
});

const tones = {
    volume: { icon: Wallet, color: '#6366f1', bg: 'bg-brand-500/10 text-brand-600 dark:text-brand-300' },
    entries: { icon: Layers, color: '#0ea5e9', bg: 'bg-sky-500/10 text-sky-600 dark:text-sky-300' },
    active: { icon: Activity, color: '#f59e0b', bg: 'bg-amber-500/10 text-amber-600 dark:text-amber-300' },
    completion: { icon: CheckCircle2, color: '#10b981', bg: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300' },
    average: { icon: Wallet, color: '#ec4899', bg: 'bg-pink-500/10 text-pink-600 dark:text-pink-300' },
    count: { icon: Layers, color: '#0ea5e9', bg: 'bg-sky-500/10 text-sky-600 dark:text-sky-300' },
    rate: { icon: CheckCircle2, color: '#10b981', bg: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300' },
    students: { icon: GraduationCap, color: '#6366f1', bg: 'bg-brand-500/10 text-brand-600 dark:text-brand-300' },
    staff: { icon: Users, color: '#0ea5e9', bg: 'bg-sky-500/10 text-sky-600 dark:text-sky-300' },
    attendance: { icon: CalendarCheck, color: '#10b981', bg: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300' },
    collected: { icon: Banknote, color: '#6366f1', bg: 'bg-brand-500/10 text-brand-600 dark:text-brand-300' },
    due: { icon: Wallet, color: '#f59e0b', bg: 'bg-amber-500/10 text-amber-600 dark:text-amber-300' },
    admissions: { icon: ClipboardList, color: '#ec4899', bg: 'bg-pink-500/10 text-pink-600 dark:text-pink-300' },
    exams: { icon: Layers, color: '#8b5cf6', bg: 'bg-violet-500/10 text-violet-600 dark:text-violet-300' },
    notices: { icon: Megaphone, color: '#f43f5e', bg: 'bg-rose-500/10 text-rose-600 dark:text-rose-300' },
};

const fills = {
    volume: '#006A4E',
    entries: '#0B4F8A',
    active: '#B8860B',
    completion: '#1B7A3A',
    average: '#9F1239',
    count: '#0B4F8A',
    rate: '#1B7A3A',
    students: '#006A4E',
    staff: '#0B4F8A',
    attendance: '#1B7A3A',
    collected: '#B8860B',
    due: '#C2410C',
    admissions: '#9F1239',
    exams: '#1E3A8A',
    notices: '#B91C1C',
};

const tone = computed(() => tones[props.stat.key] ?? tones.entries);
const fill = computed(() => fills[props.stat.key] ?? '#006A4E');
const positive = computed(() => props.stat.change >= 0);
</script>

<template>
    <component :is="stat.href ? Link : 'div'" :href="stat.href || undefined" class="relative block overflow-hidden text-white shadow-sm" :style="{ background: fill }">
        <div class="px-4 py-3 pr-14">
            <p class="truncate text-[11px] font-semibold tracking-wide uppercase opacity-90">{{ t(stat.label) }}</p>
            <p class="mt-1 truncate text-2xl font-bold tabular-nums">
                {{ formatValue(stat.value, stat.format) }}
            </p>
            <p v-if="stat.hint" class="mt-1 truncate text-xs opacity-80">{{ t(stat.hint) }}</p>
            <p v-else-if="stat.change != null" class="mt-1 flex items-center gap-1 text-xs font-semibold">
                <component :is="positive ? ArrowUpRight : ArrowDownRight" class="size-3.5 shrink-0" />
                {{ Math.abs(stat.change) }}{{ stat.format === 'percent' ? ' pts' : '%' }}
                <span class="truncate font-normal opacity-80">{{ caption }}</span>
            </p>
        </div>
        <component :is="tone.icon" class="pointer-events-none absolute top-3 right-3 size-10 opacity-25" />
        <Sparkline v-if="stat.trend?.length" :data="stat.trend" color="#ffffff" class="h-7 w-full opacity-60" />
    </component>
</template>
