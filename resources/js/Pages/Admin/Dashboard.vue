<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Banknote,
    Bell,
    BookOpen,
    Bus,
    CalendarCheck,
    ClipboardList,
    GraduationCap,
    Library,
    Megaphone,
    MessageSquare,
    Printer,
    Receipt,
    School,
    Table2,
    Users,
    Wallet,
} from 'lucide-vue-next';
import AreaChart from '../../Components/AreaChart.vue';
import EmptyState from '../../Components/EmptyState.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatCard from '../../Components/StatCard.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { useAdminLang } from '../../Utils/adminLang';
import { formatDate, formatMoney, titleCase } from '../../Utils/format';

const { t } = useAdminLang();

const props = defineProps({
    session: { type: String, default: null },
    stats: { type: Array, required: true },
    attendanceChart: { type: Object, required: true },
    feesChart: { type: Object, required: true },
    studentsByClass: { type: Array, required: true },
    gender: { type: Array, required: true },
    feeStatus: { type: Array, required: true },
    modules: { type: Array, required: true },
    actions: { type: Array, required: true },
    recentAdmissions: { type: Array, required: true },
    recentPayments: { type: Array, required: true },
    recentNotices: { type: Array, required: true },
});

const icons = {
    Students: GraduationCap,
    Admissions: ClipboardList,
    Academics: School,
    Promotions: GraduationCap,
    'ID cards & print': Printer,
    Exams: ClipboardList,
    Marks: BookOpen,
    Results: Receipt,
    Attendance: CalendarCheck,
    Homework: BookOpen,
    Timetable: Table2,
    Fees: Receipt,
    'Income & expenses': Wallet,
    Accounts: Wallet,
    Employees: Users,
    Leave: ClipboardList,
    Payroll: Banknote,
    'Staff attendance': CalendarCheck,
    Notices: Megaphone,
    Messages: MessageSquare,
    SMS: Bell,
    Library: Library,
    Transport: Bus,
    Hostels: School,
};

const subtitle = computed(() => {
    const year = props.session ? `${t('Session')} ${props.session}` : t('School summary');
    return `${year} · ${t('Students, fees, exams and attendance')}`;
});

const tileColors = ['#006A4E', '#0B4F8A', '#1B7A3A', '#B8860B', '#9F1239', '#0F766E', '#1E3A8A', '#C2410C'];

const genderEn = { male: 'Boys', female: 'Girls', other: 'Other' };
const feeEn = { paid: 'Paid', partial: 'Partial', unpaid: 'Unpaid' };

function withShare(items) {
    const total = items.reduce((sum, row) => sum + Number(row.value || 0), 0);
    return {
        total,
        rows: items.map((row) => ({
            ...row,
            percent: total ? Math.round((Number(row.value) / total) * 100) : 0,
        })),
    };
}

const genderShare = computed(() => withShare(props.gender));
const feeShare = computed(() => withShare(props.feeStatus));
const classTotal = computed(() => props.studentsByClass.reduce((sum, row) => sum + Number(row.value || 0), 0));
const classMax = computed(() => Math.max(...props.studentsByClass.map((row) => Number(row.value) || 0), 1));

const genderTone = { male: '#0B4F8A', female: '#9F1239', other: '#64748B' };
const feeTone = { paid: '#1B7A3A', partial: '#B8860B', unpaid: '#C2410C' };
</script>

<template>
    <Head :title="t('Dashboard')" />

    <PageHeader title="Dashboard" :subtitle="subtitle">
        <template #actions>
            <Link
                v-for="action in actions.slice(0, 3)"
                :key="action.href"
                :href="action.href"
                class="btn hidden sm:inline-flex"
                :class="action.href.includes('students/create') || action.href === '/fees' ? 'btn-primary' : 'btn-secondary'"
            >
                {{ t(action.name) }}
            </Link>
        </template>
    </PageHeader>

    <section class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="School overview">
        <StatCard v-for="stat in stats" :key="stat.key" :stat="stat" />
    </section>

    <section v-if="actions.length" class="mt-4 flex gap-2 overflow-x-auto pb-1 sm:hidden" aria-label="Quick actions">
        <Link v-for="action in actions" :key="action.href" :href="action.href" class="btn btn-secondary shrink-0 text-xs">
            {{ t(action.name) }}
        </Link>
    </section>

    <section class="mt-4 grid items-stretch gap-3 lg:grid-cols-3">
        <div class="flex flex-col overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm lg:col-span-2 dark:border-white/10 dark:bg-surface-dark">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center gap-2">
                    <span class="h-4 w-1 rounded-sm bg-[#006A4E]" />
                    <div>
                        <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Attendance') }}</h2>
                        <p class="text-[11px] text-slate-500">{{ t('Last 14 days') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 text-[11px] text-slate-600 dark:text-slate-300">
                    <span class="flex items-center gap-1.5"><i class="inline-block size-2 rounded-sm bg-[#1B7A3A]" />{{ t('Present') }}</span>
                    <span class="flex items-center gap-1.5"><i class="inline-block size-2 rounded-sm bg-[#F42A41]" />{{ t('Absent') }}</span>
                </div>
            </header>
            <div class="flex-1 px-3 py-3">
                <AreaChart :labels="attendanceChart.labels" :series="attendanceChart.series" :height="220" />
            </div>
        </div>

        <div class="flex flex-col overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
            <header class="flex items-center gap-2 border-b border-[#e4eee8] bg-[#f4f7fb] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <span class="h-4 w-1 rounded-sm bg-[#0B4F8A]" />
                <div>
                    <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Students by gender') }}</h2>
                    <p class="text-[11px] text-slate-500">{{ t('Active students') }}</p>
                </div>
            </header>
            <ul class="flex-1 divide-y divide-[#eef3f0] dark:divide-white/10">
                <li v-for="row in genderShare.rows" :key="row.key" class="flex items-center gap-3 px-4 py-3">
                    <span class="size-2.5 shrink-0 rounded-sm" :style="{ background: genderTone[row.key] || '#64748B' }" />
                    <span class="w-16 text-sm text-slate-700 dark:text-slate-200">{{ t(genderEn[row.key] || row.label) }}</span>
                    <span class="h-1.5 min-w-0 flex-1 bg-[#eef3f0] dark:bg-white/10">
                        <span class="block h-full" :style="{ width: row.percent + '%', background: genderTone[row.key] || '#64748B' }" />
                    </span>
                    <span class="w-8 text-right text-sm font-bold tabular-nums text-[#06382c] dark:text-white">{{ row.value }}</span>
                    <span class="w-10 text-right text-xs tabular-nums text-slate-500">{{ row.percent }}%</span>
                </li>
            </ul>
            <footer class="mt-auto flex items-center justify-between border-t border-[#e4eee8] bg-[#f7faf8] px-4 py-2.5 text-sm dark:border-white/10 dark:bg-white/5">
                <span class="font-semibold text-[#06382c] dark:text-white">{{ t('Total') }}</span>
                <span class="font-bold tabular-nums text-[#06382c] dark:text-white">{{ genderShare.total }}</span>
            </footer>
        </div>
    </section>

    <section class="mt-3 grid items-stretch gap-3 lg:grid-cols-3">
        <div class="flex flex-col overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm lg:col-span-2 dark:border-white/10 dark:bg-surface-dark">
            <header class="flex items-center justify-between gap-2 border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center gap-2">
                    <span class="h-4 w-1 rounded-sm bg-[#1B7A3A]" />
                    <div>
                        <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Fee collection') }}</h2>
                        <p class="text-[11px] text-slate-500">{{ t('Last 6 months') }}</p>
                    </div>
                </div>
                <Link href="/fees" class="inline-flex items-center gap-1 rounded border border-[#c5ddd0] bg-white px-2.5 py-1 text-xs font-semibold text-[#006A4E] hover:bg-[#e7f5ee] dark:border-white/10 dark:bg-transparent">
                    {{ t('View fees') }} <ArrowRight class="size-3.5" />
                </Link>
            </header>
            <div class="flex-1 px-3 py-3">
                <AreaChart :labels="feesChart.labels" :series="feesChart.series" :height="220" />
            </div>
        </div>

        <div class="flex flex-col overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
            <header class="flex items-center gap-2 border-b border-[#e4eee8] bg-[#fbf8f1] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <span class="h-4 w-1 rounded-sm bg-[#B8860B]" />
                <div>
                    <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Invoice status') }}</h2>
                    <p class="text-[11px] text-slate-500">{{ t('Paid, partial and unpaid') }}</p>
                </div>
            </header>
            <ul class="flex-1 divide-y divide-[#eef3f0] dark:divide-white/10">
                <li v-for="row in feeShare.rows" :key="row.key" class="flex items-center gap-3 px-4 py-3">
                    <span class="size-2.5 shrink-0 rounded-sm" :style="{ background: feeTone[row.key] || '#64748B' }" />
                    <span class="w-20 text-sm text-slate-700 dark:text-slate-200">{{ t(feeEn[row.key] || row.label) }}</span>
                    <span class="h-1.5 min-w-0 flex-1 bg-[#eef3f0] dark:bg-white/10">
                        <span class="block h-full" :style="{ width: row.percent + '%', background: feeTone[row.key] || '#64748B' }" />
                    </span>
                    <span class="w-8 text-right text-sm font-bold tabular-nums text-[#06382c] dark:text-white">{{ row.value }}</span>
                    <span class="w-10 text-right text-xs tabular-nums text-slate-500">{{ row.percent }}%</span>
                </li>
            </ul>
            <footer class="mt-auto flex items-center justify-between border-t border-[#e4eee8] bg-[#f7faf8] px-4 py-2.5 text-sm dark:border-white/10 dark:bg-white/5">
                <span class="font-semibold text-[#06382c] dark:text-white">{{ t('Total') }}</span>
                <span class="font-bold tabular-nums text-[#06382c] dark:text-white">{{ feeShare.total }}</span>
            </footer>
        </div>
    </section>

    <section class="mt-3 overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
        <header class="flex items-center justify-between gap-2 border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <div class="flex items-center gap-2">
                <span class="h-4 w-1 rounded-sm bg-[#006A4E]" />
                <div>
                    <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Students by class') }}</h2>
                    <p class="text-[11px] text-slate-500">{{ t('Active total') }} {{ classTotal }}</p>
                </div>
            </div>
            <Link href="/students" class="inline-flex items-center gap-1 rounded border border-[#c5ddd0] bg-white px-2.5 py-1 text-xs font-semibold text-[#006A4E] hover:bg-[#e7f5ee] dark:border-white/10 dark:bg-transparent">
                {{ t('All students') }} <ArrowRight class="size-3.5" />
            </Link>
        </header>
        <p v-if="studentsByClass.length === 0" class="px-4 py-8 text-center text-sm text-slate-500">{{ t('No classes yet') }}</p>
        <div v-else class="grid lg:grid-cols-2">
            <div
                v-for="(row, index) in studentsByClass"
                :key="row.label"
                class="flex items-center gap-3 border-[#eef3f0] px-4 py-2.5 odd:bg-[#fbfefc] dark:border-white/10 dark:odd:bg-white/[0.02]"
                :class="index < studentsByClass.length - (studentsByClass.length % 2 === 0 ? 2 : 1) ? 'border-b' : 'border-b lg:border-b-0'"
            >
                <span class="w-5 text-xs tabular-nums text-slate-400">{{ index + 1 }}</span>
                <span class="w-20 truncate text-sm font-medium text-[#06382c] dark:text-white">{{ row.label }}</span>
                <span class="h-2 min-w-0 flex-1 bg-[#e7eee9] dark:bg-white/10">
                    <span class="block h-full bg-[#006A4E]" :style="{ width: Math.max((Number(row.value) / classMax) * 100, row.value ? 3 : 0) + '%' }" />
                </span>
                <span class="w-8 text-right text-sm font-bold tabular-nums text-[#06382c] dark:text-white">{{ row.value }}</span>
            </div>
        </div>
    </section>

    <section class="mt-3 overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark" aria-label="All modules">
        <header class="flex items-center gap-2 border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <span class="h-4 w-1 rounded-sm bg-[#006A4E]" />
            <div>
                <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Modules') }}</h2>
                <p class="text-[11px] text-slate-500">{{ t('Quick access') }}</p>
            </div>
        </header>
        <div class="grid gap-2 p-3 sm:grid-cols-2 xl:grid-cols-4">
            <Link
                v-for="(item, index) in modules"
                :key="item.href + item.name"
                :href="item.href"
                class="group flex items-center gap-3 rounded border border-[#e4eee8] bg-white px-3 py-2.5 transition hover:border-[#006A4E] hover:bg-[#f4faf6] dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10"
            >
                <span class="flex size-9 shrink-0 items-center justify-center text-white" :style="{ background: tileColors[index % tileColors.length] }">
                    <component :is="icons[item.name] || School" class="size-4" />
                </span>
                <span class="min-w-0 flex-1 text-left">
                    <span class="block truncate text-sm font-semibold text-[#06382c] dark:text-white">{{ t(item.name) }}</span>
                    <span class="block truncate text-[11px] text-slate-500">{{ t(item.hint) }}</span>
                </span>
                <span class="text-sm font-bold tabular-nums text-[#006A4E] dark:text-emerald-300">{{ item.count }}</span>
            </Link>
        </div>
    </section>

    <section class="mt-3 grid items-stretch gap-3 lg:grid-cols-3">
        <div class="flex flex-col overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
            <header class="flex items-center justify-between gap-2 border-b border-[#e4eee8] bg-[#f4f7fb] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center gap-2">
                    <span class="h-4 w-1 rounded-sm bg-[#0B4F8A]" />
                    <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Admissions') }}</h2>
                </div>
                <Link href="/admissions" class="text-xs font-semibold text-[#0B4F8A] hover:underline">{{ t('View') }}</Link>
            </header>
            <EmptyState v-if="recentAdmissions.length === 0" :icon="ClipboardList" :title="t('No applications yet')" />
            <ul v-else class="divide-y divide-[#eef3f0] dark:divide-white/10">
                <li v-for="row in recentAdmissions" :key="row.id" class="flex items-center gap-3 px-4 py-2.5">
                    <span class="flex size-8 shrink-0 items-center justify-center bg-[#e8eef6] text-xs font-bold text-[#0B4F8A]">{{ (row.name || '?').slice(0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ row.name }}</p>
                        <p class="text-xs text-slate-500">{{ row.class || '—' }} · {{ row.ref }}</p>
                    </div>
                    <StatusBadge :status="row.status" />
                </li>
            </ul>
        </div>

        <div class="flex flex-col overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
            <header class="flex items-center justify-between gap-2 border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center gap-2">
                    <span class="h-4 w-1 rounded-sm bg-[#1B7A3A]" />
                    <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Recent fees') }}</h2>
                </div>
                <Link href="/fees" class="text-xs font-semibold text-[#006A4E] hover:underline">{{ t('View') }}</Link>
            </header>
            <EmptyState v-if="recentPayments.length === 0" :icon="Banknote" :title="t('No payments yet')" />
            <ul v-else class="divide-y divide-[#eef3f0] dark:divide-white/10">
                <li v-for="row in recentPayments" :key="row.id" class="flex items-center gap-3 px-4 py-2.5">
                    <span class="flex size-8 shrink-0 items-center justify-center bg-[#e7f5ee] text-xs font-bold text-[#1B7A3A]">{{ (row.name || '?').slice(0, 1) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ row.name }}</p>
                        <p class="text-xs text-slate-500">{{ titleCase(row.method) }} · {{ formatDate(row.paid_on) }}</p>
                    </div>
                    <p class="shrink-0 text-sm font-bold tabular-nums text-[#06382c] dark:text-white">{{ formatMoney(row.amount) }}</p>
                </li>
            </ul>
        </div>

        <div class="flex flex-col overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
            <header class="flex items-center justify-between gap-2 border-b border-[#e4eee8] bg-[#fbf6f7] px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <div class="flex items-center gap-2">
                    <span class="h-4 w-1 rounded-sm bg-[#9F1239]" />
                    <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('Notices') }}</h2>
                </div>
                <Link href="/r/notices" class="text-xs font-semibold text-[#9F1239] hover:underline">{{ t('View') }}</Link>
            </header>
            <EmptyState v-if="recentNotices.length === 0" :icon="Megaphone" :title="t('No notices yet')" />
            <ul v-else class="divide-y divide-[#eef3f0] dark:divide-white/10">
                <li v-for="row in recentNotices" :key="row.id" class="flex items-center gap-3 px-4 py-2.5">
                    <span class="flex size-8 shrink-0 items-center justify-center bg-[#f8e8ec] text-[#9F1239]"><Megaphone class="size-3.5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-white">{{ row.title }}</p>
                        <p class="text-xs text-slate-500">{{ formatDate(row.published_on) }}</p>
                    </div>
                    <StatusBadge v-if="row.pinned" status="active" :label="t('Pinned')" />
                </li>
            </ul>
        </div>
    </section>
</template>
