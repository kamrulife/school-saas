<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookOpen, CalendarRange, Clock, GraduationCap, Layers, LoaderCircle, Pencil, Plus, Save, Trash2 } from 'lucide-vue-next';
import EmptyState from '../../../Components/EmptyState.vue';
import FormField from '../../../Components/FormField.vue';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate } from '../../../Utils/format';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    sessions: { type: Array, required: true },
    classes: { type: Array, required: true },
    sections: { type: Array, required: true },
    shifts: { type: Array, required: true },
    subjects: { type: Array, required: true },
    groups: { type: Array, default: () => [] },
});

const network = useNetworkStore();
const toast = useToastStore();

const tabs = [
    { key: 'session', label: 'Sessions', one: 'session', icon: CalendarRange, hint: 'Academic years, e.g. 2026. Mark one as current.' },
    { key: 'class', label: 'Classes', one: 'class', icon: GraduationCap, hint: 'Order decides which class comes next when students are promoted.' },
    { key: 'section', label: 'Sections', one: 'section', icon: Layers, hint: 'Sections belong to a class, e.g. Six - A.' },
    { key: 'shift', label: 'Shifts', one: 'shift', icon: Clock, hint: 'e.g. Morning, Day.' },
    { key: 'subject', label: 'Subjects', one: 'subject', icon: BookOpen, hint: 'Assign a class so it shows for that class only. Leave class empty for school-wide subjects (Bangla, English…). Then assign teachers from Class teacher assign.' },
    { key: 'group', label: 'Groups', one: 'group', icon: Layers, hint: 'Science, Humanities, Business studies, or any stream you use.' },
];

const active = ref('session');
const subjectClassFilter = ref('');
const tab = computed(() => tabs.find((t) => t.key === active.value));

const rows = computed(() => {
    switch (active.value) {
        case 'session':
            return props.sessions.map((s) => ({
                id: s.id,
                title: s.name,
                meta: [s.starts_on && formatDate(s.starts_on), s.ends_on && formatDate(s.ends_on)].filter(Boolean).join(' - '),
                badge: s.is_current ? 'Current' : null,
                raw: s,
            }));
        case 'class':
            return props.classes.map((c) => ({ id: c.id, title: c.name, meta: `${c.students} student${c.students === 1 ? '' : 's'} · order ${c.position}`, raw: c }));
        case 'section':
            return props.sections.map((s) => ({ id: s.id, title: `${s.class_name} - ${s.name}`, meta: '', raw: s }));
        case 'shift':
            return props.shifts.map((s) => ({ id: s.id, title: s.name, meta: '', raw: s }));
        case 'group':
            return props.groups.map((g) => ({ id: g.id, title: g.name, meta: `order ${g.position}`, raw: g }));
        default: {
            const filter = subjectClassFilter.value === '' ? null : Number(subjectClassFilter.value);
            return props.subjects
                .filter((s) => {
                    if (filter === null) return true;
                    if (filter === 0) return !s.school_class_id;
                    return Number(s.school_class_id) === filter || !s.school_class_id;
                })
                .map((s) => ({ id: s.id, title: s.name, meta: [s.code, s.class_name].filter(Boolean).join(' · '), raw: s }));
        }
    }
});

const counts = computed(() => ({
    session: props.sessions.length,
    class: props.classes.length,
    section: props.sections.length,
    shift: props.shifts.length,
    subject: props.subjects.length,
    group: props.groups.length,
}));

/* -------------------------------- form -------------------------------- */
const showForm = ref(false);
const editing = ref(null);
const form = useForm({ name: '', starts_on: '', ends_on: '', is_current: false, position: 0, school_class_id: '', code: '' });

const blank = () => ({ name: '', starts_on: '', ends_on: '', is_current: false, position: props.classes.length + 1, school_class_id: '', code: '' });

function guard() {
    if (network.online) return true;
    toast.info('This action needs an internet connection.');
    return false;
}

function openNew() {
    if (!guard()) return;
    editing.value = null;
    form.defaults(blank());
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

function openEdit(row) {
    if (!guard()) return;
    editing.value = row;
    const r = row.raw;
    form.defaults({
        ...blank(),
        name: r.name ?? '',
        starts_on: r.starts_on ?? '',
        ends_on: r.ends_on ?? '',
        is_current: !!r.is_current,
        position: r.position ?? 0,
        school_class_id: r.school_class_id ?? '',
        code: r.code ?? '',
    });
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

function submit() {
    if (!guard()) return;
    const options = { preserveScroll: true, onSuccess: () => (showForm.value = false) };

    if (editing.value) form.put(`/academics/${active.value}/${editing.value.id}`, options);
    else form.post(`/academics/${active.value}`, options);
}

function remove(row) {
    if (!guard()) return;
    if (window.confirm(`Delete "${row.title}"?`)) router.delete(`/academics/${active.value}/${row.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Academics" />

    <PageHeader title="Academics" subtitle="Set up sessions, classes, sections, shifts, subjects and groups.">
        <template #actions>
            <button type="button" class="btn btn-primary" @click="openNew"><Plus class="size-[18px]" /> Add {{ tab.one }}</button>
        </template>
    </PageHeader>

    <!-- Tabs -->
    <div class="mb-4 grid grid-cols-3 gap-2 sm:flex sm:flex-wrap sm:gap-2" role="tablist">
        <button
            v-for="t in tabs"
            :key="t.key"
            type="button"
            role="tab"
            :aria-selected="active === t.key"
            class="inline-flex min-w-0 w-full cursor-pointer items-center justify-center gap-1 rounded-full border px-2 py-2 text-xs font-semibold transition active:scale-95 sm:w-auto sm:shrink-0 sm:gap-2 sm:px-4 sm:text-sm"
            :class="active === t.key ? 'border-transparent bg-brand-600 text-white shadow-md shadow-brand-500/25' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300 dark:hover:bg-white/10'"
            @click="active = t.key"
        >
            <component :is="t.icon" class="size-3.5 shrink-0 sm:size-4" />
            <span class="truncate">{{ t.label }}</span>
            <span class="shrink-0 rounded-full bg-black/10 px-1.5 text-[10px] sm:text-[11px] dark:bg-white/15">{{ counts[t.key] }}</span>
        </button>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-3 sm:px-5 dark:border-white/5">
            <p class="min-w-0 flex-1 text-sm text-slate-500 dark:text-slate-400">{{ tab.hint }}</p>
            <select
                v-if="active === 'subject'"
                v-model="subjectClassFilter"
                class="input w-auto max-w-[220px] text-sm"
            >
                <option value="">All subjects</option>
                <option value="0">School-wide only</option>
                <option v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
            </select>
            <Link
                v-if="active === 'subject'"
                href="/r/teacher-subjects"
                class="text-sm font-semibold text-sky-600 hover:underline"
            >Assign teachers →</Link>
        </div>

        <EmptyState v-if="rows.length === 0" :icon="tab.icon" :title="`No ${tab.label.toLowerCase()} yet`" :description="`Add your first ${tab.one}.`">
            <button type="button" class="btn btn-primary" @click="openNew"><Plus class="size-[18px]" /> Add {{ tab.one }}</button>
        </EmptyState>

        <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="row in rows" :key="row.id" class="flex items-center gap-3 px-4 py-3 sm:px-5">
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2">
                        <span class="truncate font-semibold text-slate-900 dark:text-white">{{ row.title }}</span>
                        <span v-if="row.badge" class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-500/20 dark:text-emerald-300">{{ row.badge }}</span>
                    </p>
                    <p v-if="row.meta" class="truncate text-sm text-slate-500 dark:text-slate-400">{{ row.meta }}</p>
                </div>
                <div class="flex gap-1">
                    <button type="button" class="btn-icon size-9" :aria-label="`Edit ${row.title}`" @click="openEdit(row)"><Pencil class="size-[18px]" /></button>
                    <button type="button" class="btn-icon size-9 hover:text-rose-600" :aria-label="`Delete ${row.title}`" @click="remove(row)"><Trash2 class="size-[18px]" /></button>
                </div>
            </li>
        </ul>
    </div>

    <Modal :show="showForm" :title="`${editing ? 'Edit' : 'Add'} ${tab.one}`" @close="showForm = false">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField v-if="active === 'section'" label="Class" for="a_class" :error="form.errors.school_class_id">
                <select id="a_class" v-model="form.school_class_id" class="input" :class="{ 'input-error': form.errors.school_class_id }">
                    <option value="" disabled>Select class</option>
                    <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </FormField>

            <FormField :label="active === 'section' ? 'Section name' : 'Name'" for="a_name" :error="form.errors.name">
                <input id="a_name" v-model="form.name" type="text" maxlength="80" class="input" :class="{ 'input-error': form.errors.name }" :placeholder="active === 'session' ? '2026' : active === 'class' ? 'Class Six' : active === 'section' ? 'A' : active === 'shift' ? 'Morning' : 'Mathematics'" autofocus />
            </FormField>

            <template v-if="active === 'session'">
                <div class="grid grid-cols-2 gap-4">
                    <FormField label="Starts on" for="a_start" :error="form.errors.starts_on"><input id="a_start" v-model="form.starts_on" type="date" class="input" /></FormField>
                    <FormField label="Ends on" for="a_end" :error="form.errors.ends_on"><input id="a_end" v-model="form.ends_on" type="date" class="input" :class="{ 'input-error': form.errors.ends_on }" /></FormField>
                </div>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700 dark:text-slate-200">
                    <input v-model="form.is_current" type="checkbox" class="size-4 rounded accent-brand-600" /> This is the current session
                </label>
            </template>

            <FormField v-if="active === 'class' || active === 'group'" label="Order" for="a_pos" :error="form.errors.position" hint="Lower numbers come first.">
                <input id="a_pos" v-model.number="form.position" type="number" min="0" max="999" class="input" :class="{ 'input-error': form.errors.position }" />
            </FormField>

            <template v-if="active === 'subject'">
                <FormField label="Code" for="a_code" :error="form.errors.code"><input id="a_code" v-model="form.code" type="text" maxlength="20" class="input" placeholder="e.g. MAT" /></FormField>
                <FormField label="Class" for="a_sclass" :error="form.errors.school_class_id">
                    <select id="a_sclass" v-model="form.school_class_id" class="input">
                        <option value="">All classes</option>
                        <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </FormField>
            </template>

            <div class="flex flex-col-reverse gap-2.5 pt-2 sm:flex-row sm:justify-end">
                <button type="button" class="btn btn-secondary" @click="showForm = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" />
                    {{ form.processing ? 'Saving…' : 'Save' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
