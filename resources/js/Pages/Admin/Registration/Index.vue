<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    ClipboardList,
    GraduationCap,
    Plus,
    Search,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import EmptyState from '../../../Components/EmptyState.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { formatDate, titleCase } from '../../../Utils/format';

const props = defineProps({
    pending: { type: Array, required: true },
    students: { type: Array, required: true },
    filters: { type: Object, required: true },
    counts: { type: Object, default: () => ({ pending: 0, awaiting_payment: 0, registered: 0 }) },
});

const q = ref(props.filters.q ?? '');
let debounce;
watch(q, () => {
    clearTimeout(debounce);
    debounce = setTimeout(() => router.get('/registration', { q: q.value || undefined }, { preserveState: true, replace: true }), 350);
});

const statusTone = { active: 'success', inactive: 'pending', transferred: 'queued', passed_out: 'active' };

function listBadge(a) {
    if (a.list_status === 'selected') return { status: 'success', label: 'Selected' };
    if (a.list_status === 'waiting') return { status: 'queued', label: 'Waiting' };
    return { status: 'pending', label: 'Pending' };
}
</script>

<template>
    <Head title="Registration" />

    <div class="relative mb-6 overflow-hidden rounded-2xl border border-slate-200/80 bg-linear-to-br from-slate-50 via-white to-teal-50/50 p-5 sm:p-6 dark:border-white/10 dark:from-slate-900 dark:via-slate-900 dark:to-slate-800/80">
        <div class="pointer-events-none absolute -top-16 -right-10 size-48 rounded-full bg-teal-200/35 blur-3xl dark:bg-teal-500/10" />
        <div class="pointer-events-none absolute -bottom-20 -left-10 size-56 rounded-full bg-sky-200/30 blur-3xl dark:bg-sky-500/10" />
        <div class="relative flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="hidden text-2xl font-bold tracking-tight text-slate-900 lg:block dark:text-white">Registration</h1>
                <p class="text-sm text-slate-500 lg:mt-1 dark:text-slate-400">Admit pending applications or open an existing student record.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-2 rounded-xl border border-amber-200/80 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300">
                        <ClipboardList class="size-3.5" /> {{ counts.pending }} ready to admit
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-xl border border-rose-200/80 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                        {{ counts.awaiting_payment || 0 }} awaiting payment
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-xl border border-emerald-200/80 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <Users class="size-3.5" /> {{ counts.registered }} active students
                    </span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link href="/admissions" class="btn btn-secondary">All admissions</Link>
                <Link href="/students/create" class="btn btn-primary"><Plus class="size-4" /> New student</Link>
            </div>
        </div>
    </div>

    <div class="relative mb-5 max-w-xl">
        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
        <input v-model="q" type="search" placeholder="Search registered students by name, ID or phone" class="input pl-9" />
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03]">
            <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/20">
                        <UserPlus class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Pending applications</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Paid applications waiting for approval</p>
                    </div>
                </div>
                <Link href="/admissions?status=pending" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700 hover:text-teal-800 dark:text-teal-300">
                    View all <ArrowRight class="size-4" />
                </Link>
            </header>

            <EmptyState
                v-if="!pending.length"
                :icon="ClipboardList"
                title="No pending applications"
                description="Complete applications from the public form will appear here."
            />

            <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="a in pending" :key="a.id">
                    <Link
                        :href="`/admissions/${a.id}`"
                        class="group flex items-center gap-3.5 px-5 py-3.5 transition hover:bg-slate-50/90 dark:hover:bg-white/[0.03]"
                    >
                        <img
                            v-if="a.photo_url"
                            :src="a.photo_url"
                            :alt="a.name"
                            class="size-12 shrink-0 rounded-xl object-cover ring-1 ring-slate-200/80 dark:ring-white/10"
                        />
                        <span
                            v-else
                            class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-base font-bold text-amber-700 ring-1 ring-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/20"
                        >{{ a.name?.[0] || '?' }}</span>

                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-semibold text-slate-900 dark:text-white">{{ a.name }}</span>
                                <StatusBadge v-bind="listBadge(a)" />
                            </span>
                            <span class="mt-1 flex flex-wrap gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ a.ref_no }}</span>
                                <span v-if="a.exam_roll" class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">{{ a.exam_roll }}</span>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">{{ a.class_name || '—' }}</span>
                                <span v-if="a.father_phone" class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">{{ a.father_phone }}</span>
                            </span>
                        </span>

                        <span class="hidden shrink-0 text-right sm:block">
                            <span class="block text-xs text-slate-400">{{ formatDate(a.created_at) }}</span>
                            <span class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-teal-700 opacity-0 transition group-hover:opacity-100 dark:text-teal-300">
                                Review <ArrowRight class="size-3.5" />
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm dark:border-white/10 dark:bg-white/[0.03]">
            <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700 ring-1 ring-teal-100 dark:bg-teal-500/15 dark:text-teal-300 dark:ring-teal-500/20">
                        <GraduationCap class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Recently registered</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Latest student records on the roll</p>
                    </div>
                </div>
                <Link href="/students" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700 hover:text-teal-800 dark:text-teal-300">
                    All students <ArrowRight class="size-4" />
                </Link>
            </header>

            <EmptyState
                v-if="!students.length"
                :icon="Users"
                title="No students found"
                description="Approve an application or add a student manually."
            />

            <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="s in students" :key="s.id">
                    <Link
                        :href="`/students/${s.id}`"
                        class="group flex items-center gap-3.5 px-5 py-3.5 transition hover:bg-slate-50/90 dark:hover:bg-white/[0.03]"
                    >
                        <img
                            v-if="s.photo_url"
                            :src="s.photo_url"
                            :alt="s.name"
                            class="size-12 shrink-0 rounded-xl object-cover ring-1 ring-slate-200/80 dark:ring-white/10"
                        />
                        <span
                            v-else
                            class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-base font-bold text-teal-700 ring-1 ring-teal-100 dark:bg-teal-500/15 dark:text-teal-300 dark:ring-teal-500/20"
                        >{{ s.name?.[0] || '?' }}</span>

                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-semibold text-slate-900 dark:text-white">{{ s.name }}</span>
                                <StatusBadge :status="statusTone[s.status] ?? s.status" :label="titleCase((s.status || '').replaceAll('_', ' '))" />
                            </span>
                            <span class="mt-1 flex flex-wrap gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ s.student_uid }}</span>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">
                                    {{ s.class_name || '—' }}<template v-if="s.section_name"> · {{ s.section_name }}</template>
                                </span>
                                <span v-if="s.roll_no" class="rounded-md bg-slate-100 px-2 py-0.5 dark:bg-white/10">Roll {{ s.roll_no }}</span>
                            </span>
                        </span>

                        <span class="hidden shrink-0 text-right sm:block">
                            <span class="block text-xs text-slate-400">{{ s.admitted_on ? formatDate(s.admitted_on) : '—' }}</span>
                            <span class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-teal-700 opacity-0 transition group-hover:opacity-100 dark:text-teal-300">
                                Open <ArrowRight class="size-3.5" />
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
