<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    CalendarCheck,
    ClipboardList,
    GraduationCap,
    Megaphone,
    Table2,
} from 'lucide-vue-next';
import PageHeader from '../../Components/PageHeader.vue';
import StatCard from '../../Components/StatCard.vue';
import { formatDate } from '../../Utils/format';

const props = defineProps({
    role: { type: String, default: 'teacher' },
    isAdmin: { type: Boolean, default: false },
    stats: { type: Array, required: true },
    assignments: { type: Array, required: true },
    homework: { type: Array, required: true },
    notices: { type: Array, required: true },
    tools: { type: Array, required: true },
});

const toolIcon = {
    Attendance: CalendarCheck,
    'Enter marks': ClipboardList,
    Homework: BookOpen,
    Timetable: Table2,
    'Question papers': BookOpen,
    Notices: Megaphone,
    'Assign teachers': GraduationCap,
    Employees: GraduationCap,
};

const subtitle = computed(() =>
    props.isAdmin
        ? 'School-wide teaching overview. Assign subjects under Class teacher assign so each teacher sees their own desk.'
        : 'Your classes, homework and staff notices in one place.',
);
</script>

<template>
    <Head title="Teacher panel" />

    <PageHeader title="Teacher panel" :subtitle="subtitle">
        <template #actions>
            <Link href="/marks" class="btn btn-secondary">Enter marks</Link>
            <Link href="/attendance" class="btn btn-primary">Attendance</Link>
        </template>
    </PageHeader>

    <section class="mb-5 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" aria-label="Overview">
        <StatCard v-for="stat in stats" :key="stat.key + stat.label" :stat="stat" />
    </section>

    <section class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <Link
            v-for="tool in tools"
            :key="tool.href"
            :href="tool.href"
            class="card group flex items-start gap-3 p-4 transition hover:-translate-y-0.5 hover:shadow-float"
        >
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-500/10 text-brand-700 dark:text-brand-300">
                <component :is="toolIcon[tool.name] || BookOpen" class="size-5" />
            </span>
            <span class="min-w-0">
                <span class="flex items-center gap-1 font-semibold text-slate-900 dark:text-white">
                    {{ tool.name }}
                    <ArrowRight class="size-3.5 opacity-0 transition group-hover:opacity-100" />
                </span>
                <span class="mt-0.5 block text-xs text-slate-500">{{ tool.hint }}</span>
            </span>
        </Link>
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">
                        {{ isAdmin ? 'Teacher · subject links' : 'Assigned subjects' }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ isAdmin ? 'From Class teacher assign' : 'Classes you teach' }}
                    </p>
                </div>
                <Link v-if="isAdmin" href="/r/teacher-subjects" class="text-sm font-semibold text-brand-600 dark:text-brand-300">Manage</Link>
            </div>
            <ul v-if="assignments.length" class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="a in assignments" :key="a.id" class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900 dark:text-white">{{ a.subject }}</p>
                        <p class="text-xs text-slate-500">
                            {{ a.class_name }}
                            <template v-if="isAdmin && a.teacher"> · {{ a.teacher }}</template>
                        </p>
                    </div>
                    <BookOpen class="size-4 shrink-0 text-slate-300" />
                </li>
            </ul>
            <div v-else class="px-5 py-10 text-center text-sm text-slate-500">
                <p class="font-medium text-slate-700 dark:text-slate-200">No subjects linked yet</p>
                <p class="mt-1">
                    {{ isAdmin
                        ? 'Link each class and subject to a teacher under Class teacher assign.'
                        : 'Ask the office to assign your subjects under Class teacher assign.' }}
                </p>
                <Link v-if="isAdmin" href="/r/teacher-subjects" class="btn btn-primary mt-4">Assign teachers</Link>
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">
                        {{ isAdmin ? 'Recent homework' : 'Your homework' }}
                    </h2>
                    <p class="text-xs text-slate-500">Due dates and class</p>
                </div>
                <Link href="/r/homework" class="text-sm font-semibold text-brand-600 dark:text-brand-300">Open</Link>
            </div>
            <ul v-if="homework.length" class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="h in homework" :key="h.id" class="px-5 py-3 text-sm">
                    <p class="font-medium text-slate-900 dark:text-white">{{ h.title }}</p>
                    <p class="text-xs text-slate-500">
                        <template v-if="h.class_name">{{ h.class_name }}</template>
                        <template v-if="h.subject"> · {{ h.subject }}</template>
                        <template v-if="h.due_on"> · due {{ formatDate(h.due_on) }}</template>
                    </p>
                </li>
            </ul>
            <p v-else class="px-5 py-10 text-center text-sm text-slate-400">
                No homework yet.
                <Link href="/r/homework" class="font-semibold text-brand-600 dark:text-brand-300">Add homework</Link>
            </p>
        </section>

        <section class="card overflow-hidden lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">Staff notices</h2>
                    <p class="text-xs text-slate-500">Pinned and recent notes for staff</p>
                </div>
                <Link href="/r/notices" class="text-sm font-semibold text-brand-600 dark:text-brand-300">All notices</Link>
            </div>
            <ul v-if="notices.length" class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="n in notices" :key="n.id" class="px-5 py-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-medium text-slate-900 dark:text-white">{{ n.title }}</p>
                        <span v-if="n.is_pinned" class="rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-amber-700 uppercase dark:text-amber-300">Pinned</span>
                        <span v-if="n.published_on" class="text-xs text-slate-400">{{ formatDate(n.published_on) }}</span>
                    </div>
                    <p v-if="n.excerpt" class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ n.excerpt }}</p>
                </li>
            </ul>
            <p v-else class="px-5 py-10 text-center text-sm text-slate-400">No staff notices.</p>
        </section>
    </div>
</template>
