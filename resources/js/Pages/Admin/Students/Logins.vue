<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, KeyRound, Printer, RefreshCw, UserPlus } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import DefaultAvatar from '../../../Components/DefaultAvatar.vue';

const props = defineProps({
    filters: { type: Object, required: true },
    rows: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const filter = ref({
    school_class_id: props.filters.school_class_id ?? '',
    section_id: props.filters.section_id ?? '',
    q: props.filters.q ?? '',
});
const kind = ref('student');
const showPasswords = ref(true);
const selected = ref([]);

const sections = computed(() =>
    props.lookups.sections.filter((s) => !filter.value.school_class_id || s.parent === Number(filter.value.school_class_id)),
);
const allSelected = computed(() => props.rows.length > 0 && selected.value.length === props.rows.length);
const missingCount = computed(() => props.rows.filter((r) => !r[kind.value]).length);

watch(() => props.rows, () => (selected.value = selected.value.filter((id) => props.rows.some((r) => r.id === id))));

function applyFilters() {
    router.get('/student-logins', {
        school_class_id: filter.value.school_class_id || undefined,
        section_id: filter.value.section_id || undefined,
        q: filter.value.q.trim() || undefined,
    }, { preserveState: true, preserveScroll: true });
}

function toggleAll() {
    selected.value = allSelected.value ? [] : props.rows.map((r) => r.id);
}

const form = useForm({ kind: 'student', mode: 'missing', ids: [] });

function run(mode) {
    const ids = selected.value.length ? selected.value : props.rows.map((r) => r.id);
    if (!ids.length) return;
    if (mode === 'reset' && !confirm(`Reset ${kind.value} passwords for ${ids.length} student(s)? Old passwords will stop working.`)) return;
    form.kind = kind.value;
    form.mode = mode;
    form.ids = ids;
    form.post('/student-logins', { preserveScroll: true });
}

function printSheet() {
    const params = new URLSearchParams({ kind: kind.value });
    if (filter.value.school_class_id) params.set('school_class_id', filter.value.school_class_id);
    if (filter.value.section_id) params.set('section_id', filter.value.section_id);
    if (filter.value.q.trim()) params.set('q', filter.value.q.trim());
    selected.value.forEach((id) => params.append('ids[]', id));
    window.open(`/student-logins/print?${params}`, '_blank');
}
</script>

<template>
    <Head title="Student logins" />
    <PageHeader title="Student logins" subtitle="User ID and password for the student / parent portal (/student-login).">
        <template #actions>
            <button type="button" class="btn btn-secondary" @click="printSheet"><Printer class="size-4" /> Print sheet</button>
        </template>
    </PageHeader>

    <div class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label class="label">Login for</label>
            <select v-model="kind" class="input">
                <option value="student">Students</option>
                <option value="parent">Parents</option>
            </select>
        </div>
        <div>
            <label class="label">Class</label>
            <select v-model="filter.school_class_id" class="input" @change="filter.section_id = ''; applyFilters()">
                <option value="">All classes</option>
                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Section</label>
            <select v-model="filter.section_id" class="input" @change="applyFilters">
                <option value="">All sections</option>
                <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
            </select>
        </div>
        <div class="lg:col-span-2">
            <label class="label">Search</label>
            <input v-model="filter.q" type="search" class="input" placeholder="Name, student ID or roll" @keyup.enter="applyFilters" />
        </div>
    </div>

    <div class="card mb-4 flex flex-wrap items-center gap-2 p-3">
        <p class="mr-auto text-sm text-slate-600 dark:text-slate-300">
            {{ selected.length ? `${selected.length} selected` : `All ${rows.length} shown` }}
            · <span class="font-semibold">{{ missingCount }}</span> without {{ kind }} login
        </p>
        <button type="button" class="btn btn-secondary" @click="showPasswords = !showPasswords">
            <component :is="showPasswords ? EyeOff : Eye" class="size-4" /> {{ showPasswords ? 'Hide' : 'Show' }} passwords
        </button>
        <button type="button" class="btn btn-primary" :disabled="form.processing || !rows.length" @click="run('missing')">
            <UserPlus class="size-4" /> Create missing logins
        </button>
        <button type="button" class="btn btn-danger" :disabled="form.processing || !rows.length" @click="run('reset')">
            <RefreshCw class="size-4" /> Reset passwords
        </button>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="border-b border-slate-200 text-xs text-slate-500 uppercase dark:border-white/10 dark:text-slate-400">
                <tr>
                    <th class="w-10 px-3 py-3"><input type="checkbox" :checked="allSelected" class="size-4 accent-brand-600" @change="toggleAll" /></th>
                    <th class="px-3 py-3">Student</th>
                    <th class="px-3 py-3">Class</th>
                    <th class="px-3 py-3">Roll</th>
                    <th class="px-3 py-3">User ID</th>
                    <th class="px-3 py-3">Password</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.id" class="border-t border-slate-100 text-slate-700 dark:border-white/5 dark:text-slate-200">
                    <td class="px-3 py-2.5"><input v-model="selected" type="checkbox" :value="row.id" class="size-4 accent-brand-600" /></td>
                    <td class="px-3 py-2.5">
                        <div class="flex items-center gap-3">
                            <DefaultAvatar :src="row.photo_url" :alt="row.name" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900 dark:text-white">{{ row.name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">ID {{ row.uid }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-3 py-2.5">{{ row.class_name ?? '—' }}{{ row.section_name ? ` - ${row.section_name}` : '' }}</td>
                    <td class="px-3 py-2.5">{{ row.roll_no ?? '—' }}</td>
                    <template v-if="row[kind]">
                        <td class="px-3 py-2.5">
                            <p class="font-mono font-semibold text-slate-900 dark:text-white">{{ row[kind].username }}</p>
                            <p v-if="row[kind].email" class="text-xs text-slate-500 dark:text-slate-400">{{ row[kind].email }}</p>
                        </td>
                        <td class="px-3 py-2.5">
                            <span v-if="row[kind].password" class="font-mono font-semibold text-slate-900 dark:text-white">{{ showPasswords ? row[kind].password : '••••••' }}</span>
                            <span v-else class="text-xs text-amber-600 dark:text-amber-400">Changed by user — reset to see</span>
                        </td>
                    </template>
                    <td v-else colspan="2" class="px-3 py-2.5">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-500 dark:bg-white/5 dark:text-slate-400"><KeyRound class="size-3.5" /> No login yet</span>
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td colspan="6" class="px-3 py-10 text-center text-slate-500 dark:text-slate-400">No students found.</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
