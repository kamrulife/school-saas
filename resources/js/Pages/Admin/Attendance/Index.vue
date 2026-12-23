<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Briefcase, Clock3, Settings2, UserCheck, UserX, Users } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { today } from '../../../Utils/format';

const props = defineProps({
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
    byClass: { type: Array, default: () => [] },
    staffSummary: { type: Object, required: true },
    staffRows: { type: Array, default: () => [] },
    recentPunches: { type: Array, default: () => [] },
    settings: { type: Object, required: true },
    lookups: { type: Object, required: true },
});

const date = ref(props.filters.date || today());
const classId = ref(props.filters.class_id ? Number(props.filters.class_id) : '');
const sectionId = ref(props.filters.section_id ? Number(props.filters.section_id) : '');
const tab = ref(props.filters.tab || 'all');
const view = ref(props.filters.view || 'students');
const showSettings = ref(false);
const code = ref('');

const settingsForm = useForm({
    late_after: props.settings.late_after,
    sms_clock_in: props.settings.sms_clock_in,
    sms_clock_out: props.settings.sms_clock_out,
    sms_absent: props.settings.sms_absent,
});

const closeForm = useForm({
    date: props.filters.date,
    class_id: props.filters.class_id || null,
    section_id: props.filters.section_id || null,
    notify: true,
});

const scan = useForm({ code: '', date: props.filters.date || today() });
const sim = useForm({ pin: '', time: '' });

const sections = computed(() =>
    props.lookups.sections.filter((s) => !classId.value || Number(s.parent) === Number(classId.value)),
);

const stats = computed(() => (view.value === 'staff' ? props.staffSummary : props.summary));

const selectedClassLabel = computed(() => {
    if (!classId.value) return 'All classes';
    return props.lookups.classes.find((c) => Number(c.id) === Number(classId.value))?.label || 'Class';
});

function apply() {
    router.get(
        '/attendance',
        {
            date: date.value,
            class_id: view.value === 'students' && classId.value ? Number(classId.value) : undefined,
            section_id: view.value === 'students' && sectionId.value ? Number(sectionId.value) : undefined,
            tab: tab.value,
            view: view.value,
        },
        { preserveState: true, replace: true },
    );
}

watch([date, classId, sectionId], apply);
watch([tab, view], apply);

function setTab(name) {
    tab.value = name;
}

function setView(name) {
    view.value = name;
}

function pickClass(id) {
    classId.value = id === '' || id === null ? '' : Number(id);
    sectionId.value = '';
}

function pickSection(id) {
    sectionId.value = id === '' || id === null ? '' : Number(id);
}

function submitScan() {
    scan.code = code.value;
    scan.date = date.value;
    scan.post('/attendance/scan', { preserveScroll: true, onSuccess: () => (code.value = '') });
}

function closeDay() {
    closeForm.date = date.value;
    closeForm.class_id = classId.value || null;
    closeForm.section_id = sectionId.value || null;
    if (!confirm('Unmarked students will be marked Absent. Continue?')) return;
    closeForm.post('/attendance/close-day', { preserveScroll: true });
}

function statusClass(status) {
    return (
        {
            present: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200',
            late: 'bg-amber-100 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200',
            absent: 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-200',
            leave: 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-200',
            unmarked: 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        }[status] || 'bg-slate-100 text-slate-600'
    );
}
</script>

<template>
    <Head title="Attendance control" />
    <PageHeader title="Attendance control" subtitle="Class-wise students and separate staff attendance.">
        <template #actions>
            <Link href="/sms/settings" class="btn btn-secondary">SMS credentials</Link>
            <button type="button" class="btn btn-ghost" @click="showSettings = !showSettings">
                <Settings2 class="size-4" /> Settings
            </button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex rounded-lg border border-slate-200 p-1 dark:border-white/10">
            <button type="button" class="btn" :class="view === 'students' ? 'btn-primary' : 'btn-ghost'" @click="setView('students')">
                <Users class="size-4" /> Students
            </button>
            <button type="button" class="btn" :class="view === 'staff' ? 'btn-primary' : 'btn-ghost'" @click="setView('staff')">
                <Briefcase class="size-4" /> Staff
            </button>
        </div>
        <input v-model="date" type="date" class="input w-auto" />
    </div>

    <div v-if="view === 'students'" class="card mb-4 space-y-3 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Class filter</p>
                <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ selectedClassLabel }}</p>
            </div>
            <button
                v-if="classId"
                type="button"
                class="text-xs font-semibold text-brand-700 hover:underline dark:text-brand-300"
                @click="pickClass('')"
            >Clear class</button>
        </div>
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="rounded-lg px-3 py-1.5 text-sm font-semibold transition"
                :class="!classId ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15'"
                @click="pickClass('')"
            >All classes</button>
            <button
                v-for="c in lookups.classes"
                :key="c.id"
                type="button"
                class="rounded-lg px-3 py-1.5 text-sm font-semibold transition"
                :class="Number(classId) === Number(c.id) ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15'"
                @click="pickClass(c.id)"
            >{{ c.label }}</button>
        </div>
        <div v-if="classId && sections.length" class="border-t border-slate-100 pt-3 dark:border-white/5">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Section filter</p>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                    :class="!sectionId ? 'bg-slate-800 text-white dark:bg-white dark:text-slate-900' : 'bg-slate-50 text-slate-600 ring-1 ring-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10'"
                    @click="pickSection('')"
                >All sections</button>
                <button
                    v-for="s in sections"
                    :key="s.id"
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                    :class="Number(sectionId) === Number(s.id) ? 'bg-slate-800 text-white dark:bg-white dark:text-slate-900' : 'bg-slate-50 text-slate-600 ring-1 ring-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10'"
                    @click="pickSection(s.id)"
                >{{ s.short }}</button>
            </div>
        </div>
    </div>

    <div v-if="showSettings" class="card mb-4 space-y-4 p-5">
        <h3 class="font-semibold text-slate-900 dark:text-white">Attendance & SMS rules</h3>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="settingsForm.post('/attendance/settings', { preserveScroll: true })">
            <div>
                <label class="label">Late after</label>
                <input v-model="settingsForm.late_after" type="time" class="input" />
            </div>
            <div class="space-y-2 self-end text-sm">
                <label class="flex items-center gap-2"><input v-model="settingsForm.sms_clock_in" type="checkbox" class="size-4 accent-brand-600" /> SMS on Clock In</label>
                <label class="flex items-center gap-2"><input v-model="settingsForm.sms_clock_out" type="checkbox" class="size-4 accent-brand-600" /> SMS on Clock Out</label>
                <label class="flex items-center gap-2"><input v-model="settingsForm.sms_absent" type="checkbox" class="size-4 accent-brand-600" /> SMS on Absent</label>
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button class="btn btn-primary" :disabled="settingsForm.processing">Save rules</button>
            </div>
        </form>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-emerald-400/40" @click="setTab('present')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Present</span>
                <UserCheck class="size-4 text-emerald-600" />
            </div>
            <p class="mt-2 text-3xl font-bold text-emerald-700 dark:text-emerald-300">{{ stats.present }}</p>
        </button>
        <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-amber-400/40" @click="setTab('late')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Late</span>
                <Clock3 class="size-4 text-amber-600" />
            </div>
            <p class="mt-2 text-3xl font-bold text-amber-700 dark:text-amber-300">{{ stats.late }}</p>
        </button>
        <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-rose-400/40" @click="setTab('absent')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Absent / Unmarked</span>
                <UserX class="size-4 text-rose-600" />
            </div>
            <p class="mt-2 text-3xl font-bold text-rose-700 dark:text-rose-300">{{ (stats.absent || 0) + (stats.unmarked || 0) }}</p>
        </button>
        <button type="button" class="card p-4 text-left" @click="setTab('all')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ view === 'staff' ? 'Staff' : 'Students' }}</span>
                <Users class="size-4 text-slate-500" />
            </div>
            <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-white">{{ stats.total }}</p>
        </button>
    </div>

    <div class="mb-4 grid gap-4 lg:grid-cols-2">
        <form v-if="view === 'students'" class="card flex flex-wrap items-end gap-3 p-4" @submit.prevent="submitScan">
            <div class="min-w-56 flex-1">
                <label class="label">Scan or type student ID</label>
                <input v-model="code" type="text" class="input" placeholder="STU:2600001" />
                <p v-if="scan.errors.code" class="field-error">{{ scan.errors.code }}</p>
            </div>
            <button class="btn btn-primary" :disabled="scan.processing">Mark present</button>
            <button type="button" class="btn btn-secondary" :disabled="closeForm.processing" @click="closeDay">
                Close day + SMS
            </button>
        </form>

        <form class="card space-y-3 p-4" @submit.prevent="sim.post('/attendance/simulate-device', { preserveScroll: true })">
            <div>
                <p class="font-semibold text-slate-900 dark:text-white">Test device punch</p>
                <p class="text-xs text-slate-500">Test without Postman / ZK machine — enter a student or staff ZKTeco PIN.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">ZKTeco PIN</label>
                    <input v-model="sim.pin" class="input font-mono" placeholder="e.g. 1001" required />
                    <p v-if="sim.errors.pin" class="field-error">{{ sim.errors.pin }}</p>
                </div>
                <div>
                    <label class="label">Time (optional)</label>
                    <input v-model="sim.time" type="datetime-local" class="input" />
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="btn btn-primary" :disabled="sim.processing">Send punch</button>
                <p class="self-center text-xs text-slate-500">1st punch = Clock In · 2nd punch = Clock Out</p>
            </div>
        </form>
    </div>

    <section v-if="recentPunches.length" class="card mb-4 overflow-x-auto">
        <header class="border-b border-slate-100 px-4 py-3 dark:border-white/5">
            <h3 class="font-semibold text-slate-900 dark:text-white">Today’s device punches</h3>
            <p class="text-xs text-slate-500">Entries here confirm that device or test punches are working.</p>
        </header>
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-2">PIN</th>
                    <th class="px-4 py-2">Name</th>
                    <th class="px-4 py-2">Type</th>
                    <th class="px-4 py-2">In</th>
                    <th class="px-4 py-2">Out</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Device</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="p in recentPunches" :key="p.id">
                    <td class="px-4 py-2 font-mono">{{ p.user_id }}</td>
                    <td class="px-4 py-2">{{ p.name }}</td>
                    <td class="px-4 py-2 capitalize">{{ p.person_type || '—' }}</td>
                    <td class="px-4 py-2 font-mono">{{ p.clock_in || '—' }}</td>
                    <td class="px-4 py-2 font-mono">{{ p.clock_out || '—' }}</td>
                    <td class="px-4 py-2">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusClass((p.status || '').toLowerCase())">{{ p.status }}</span>
                    </td>
                    <td class="px-4 py-2 text-xs text-slate-500">{{ p.device_sn || '—' }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <div class="mb-3 flex flex-wrap gap-2">
        <button type="button" class="btn" :class="tab === 'all' ? 'btn-primary' : 'btn-ghost'" @click="setTab('all')">All</button>
        <button type="button" class="btn" :class="tab === 'present' ? 'btn-primary' : 'btn-ghost'" @click="setTab('present')">Present</button>
        <button type="button" class="btn" :class="tab === 'late' ? 'btn-primary' : 'btn-ghost'" @click="setTab('late')">Late</button>
        <button type="button" class="btn" :class="tab === 'absent' ? 'btn-primary' : 'btn-ghost'" @click="setTab('absent')">Absent</button>
    </div>

    <!-- Students: class-wise blocks -->
    <div v-if="view === 'students'" class="space-y-4">
        <section v-for="block in byClass" :key="block.label" class="card overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-white/5 dark:bg-white/5">
                <div>
                    <h3 class="font-semibold text-slate-900 dark:text-white">{{ block.label }}</h3>
                    <p class="text-xs text-slate-500">{{ block.total }} listed</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200">P {{ block.present }}</span>
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">L {{ block.late }}</span>
                    <span class="rounded-full bg-rose-100 px-2.5 py-1 text-rose-800 dark:bg-rose-500/15 dark:text-rose-200">A {{ block.absent }}</span>
                </div>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2">Roll</th>
                            <th class="px-4 py-2">Student</th>
                            <th class="px-4 py-2">Status</th>
                            <th class="px-4 py-2">Clock In</th>
                            <th class="px-4 py-2">Clock Out</th>
                            <th class="px-4 py-2">Source</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in block.rows" :key="row.id">
                            <td class="px-4 py-2.5">{{ row.roll_no ?? '—' }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium">{{ row.name }}</div>
                                <div class="text-xs text-slate-400">{{ row.student_uid }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusClass(row.status)">{{ row.status }}</span>
                            </td>
                            <td class="px-4 py-2.5 font-mono">{{ row.clock_in || '—' }}</td>
                            <td class="px-4 py-2.5 font-mono">{{ row.clock_out || '—' }}</td>
                            <td class="px-4 py-2.5 text-xs uppercase text-slate-500">{{ row.source || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <p v-if="!byClass.length" class="card px-4 py-10 text-center text-slate-400">No students for these filters.</p>
    </div>

    <!-- Staff: separate panel -->
    <section v-else class="card overflow-x-auto">
        <header class="border-b border-slate-100 px-4 py-3 dark:border-white/5">
            <h3 class="font-semibold text-slate-900 dark:text-white">Staff attendance</h3>
            <p class="text-xs text-slate-500">Teachers & employees — separate from student classes.</p>
        </header>
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Designation</th>
                    <th class="px-4 py-3">ZK PIN</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Clock In</th>
                    <th class="px-4 py-3">Clock Out</th>
                    <th class="px-4 py-3">Source</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in staffRows" :key="row.id">
                    <td class="px-4 py-2.5 font-medium">{{ row.name }}</td>
                    <td class="px-4 py-2.5">{{ row.designation }}{{ row.department ? ` · ${row.department}` : '' }}</td>
                    <td class="px-4 py-2.5 font-mono text-xs">{{ row.zk_user_id || '—' }}</td>
                    <td class="px-4 py-2.5">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusClass(row.status)">{{ row.status }}</span>
                    </td>
                    <td class="px-4 py-2.5 font-mono">{{ row.clock_in || '—' }}</td>
                    <td class="px-4 py-2.5 font-mono">{{ row.clock_out || '—' }}</td>
                    <td class="px-4 py-2.5 text-xs uppercase text-slate-500">{{ row.source || '—' }}</td>
                </tr>
                <tr v-if="!staffRows.length">
                    <td colspan="7" class="px-4 py-10 text-center text-slate-400">No staff in this list.</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>
