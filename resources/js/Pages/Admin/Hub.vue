<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { useAdminLang } from '../../Utils/adminLang';
import {
    ArrowRight,
    Award,
    BookOpen,
    CalendarDays,
    ClipboardList,
    DatabaseBackup,
    FileBadge,
    FileSpreadsheet,
    FileText,
    Gauge,
    Globe,
    GraduationCap,
    IdCard,
    KeyRound,
    LayoutGrid,
    ListChecks,
    Printer,
    School,
    Settings2,
    Shield,
    Stamp,
    Users,
} from 'lucide-vue-next';
const { t } = useAdminLang();

const props = defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    links: { type: Array, required: true },
});

const iconByHref = {
    '/r/exams': ClipboardList,
    '/marks': BookOpen,
    '/results': FileSpreadsheet,
    '/results/sheet': FileSpreadsheet,
    '/settings/marksheet': Stamp,
    '/points': Gauge,
    '/question-papers': FileText,
    '/r/exam-routines': CalendarDays,
    '/admit-cards': IdCard,
    '/seat-plan': LayoutGrid,
    '/results/public': Globe,
    '/settings/general': Settings2,
    '/print': Printer,
    '/print/testimonials': Award,
    '/print/pass-certificates': FileBadge,
    '/print/marksheets': FileSpreadsheet,
    '/settings/certificate': Stamp,
    '/academics': School,
    '/r/setup-entries': ListChecks,
    '/staff': Users,
    '/roles': Shield,
    '/r/notification-notes': KeyRound,
    '/backup': DatabaseBackup,
};

const tileColors = ['#006A4E', '#0B4F8A', '#1B7A3A', '#B8860B', '#9F1239', '#0F766E', '#1E3A8A', '#C2410C'];

const hasGroups = computed(() => props.links.some((item) => item.group));

const sections = computed(() => {
    if (!hasGroups.value) {
        return [{ name: null, items: props.links }];
    }
    const groups = new Map();
    for (const item of props.links) {
        const key = item.group || 'Other';
        if (!groups.has(key)) groups.set(key, []);
        groups.get(key).push(item);
    }
    return [...groups.entries()].map(([name, items]) => ({ name, items }));
});

function iconFor(item) {
    return iconByHref[item.href] || GraduationCap;
}
</script>

<template>
    <Head :title="t(title)" />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-[#d7e3db] bg-white px-4 py-3 shadow-sm dark:border-white/10 dark:bg-surface-dark">
        <div class="flex min-w-0 items-center gap-3">
            <span class="h-8 w-1 shrink-0 rounded-sm bg-[#006A4E]" />
            <div class="min-w-0">
                <h1 class="text-base font-bold text-[#06382c] lg:text-lg dark:text-white">{{ t(title) }}</h1>
                <p v-if="subtitle" class="text-xs text-slate-500 dark:text-slate-400">{{ t(subtitle) }}</p>
            </div>
        </div>
        <p class="text-xs font-semibold text-[#006A4E]">{{ links.length }} {{ t('options') }}</p>
    </div>

    <div class="space-y-3">
        <section v-for="(section, index) in sections" :key="section.name || index" class="overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
            <header v-if="section.name" class="flex items-center gap-2 border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <span class="h-4 w-1 rounded-sm bg-[#006A4E]" />
                <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t(section.name) }}</h2>
            </header>
            <div class="grid gap-2 p-3 sm:grid-cols-2 xl:grid-cols-3">
                <Link
                    v-for="(item, itemIndex) in section.items"
                    :key="item.href"
                    :href="item.href"
                    class="group flex items-center gap-3 rounded border border-[#e4eee8] bg-white px-3 py-2.5 transition hover:border-[#006A4E] hover:bg-[#f4faf6] dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10"
                >
                    <span class="flex size-9 shrink-0 items-center justify-center text-white" :style="{ background: tileColors[(index + itemIndex) % tileColors.length] }">
                        <component :is="iconFor(item)" class="size-4" />
                    </span>
                    <span class="min-w-0 flex-1 text-left">
                        <span class="block truncate text-sm font-semibold text-[#06382c] dark:text-white">{{ t(item.name) }}</span>
                        <span class="block truncate text-[11px] text-slate-500">{{ t(item.hint) }}</span>
                    </span>
                    <ArrowRight class="size-4 shrink-0 text-[#006A4E]" />
                </Link>
            </div>
        </section>
    </div>
</template>
