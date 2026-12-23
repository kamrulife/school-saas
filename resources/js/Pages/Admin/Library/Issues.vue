<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate, formatMoney } from '../../../Utils/format';

const props = defineProps({
    rows: { type: Array, required: true },
    filters: { type: Object, required: true },
    books: { type: Array, required: true },
    lookups: { type: Object, required: true },
    fine_per_day: { type: Number, required: true },
    defaults: { type: Object, required: true },
});

const studentQ = ref('');
const students = computed(() => props.lookups.students || []);
const filteredStudents = computed(() => {
    const q = studentQ.value.trim().toLowerCase();
    if (!q) return students.value.slice(0, 80);
    return students.value.filter((s) => s.label.toLowerCase().includes(q)).slice(0, 80);
});

const form = useForm({
    book_id: '',
    student_id: '',
    issued_on: props.defaults.issued_on,
    due_on: props.defaults.due_on,
    note: '',
});

const returning = ref(null);
const returnForm = useForm({
    returned_on: props.defaults.returned_on,
    fine: 0,
    note: '',
});

const statusTabs = [
    { key: 'open', label: 'Open' },
    { key: 'overdue', label: 'Overdue' },
    { key: 'returned', label: 'Returned' },
    { key: 'all', label: 'All' },
];

function setStatus(status) {
    router.get('/library/issues', { status }, { preserveState: true, replace: true });
}

function submitIssue() {
    form.post('/library/issues', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('note');
            form.book_id = '';
            form.student_id = '';
            form.issued_on = props.defaults.issued_on;
            form.due_on = props.defaults.due_on;
            studentQ.value = '';
        },
    });
}

function openReturn(row) {
    returning.value = row;
    returnForm.returned_on = props.defaults.returned_on;
    returnForm.fine = row.suggested_fine ?? 0;
    returnForm.note = row.note || '';
    returnForm.clearErrors();
}

function submitReturn() {
    if (!returning.value) return;
    returnForm.post(`/library/issues/${returning.value.id}/return`, {
        preserveScroll: true,
        onSuccess: () => {
            returning.value = null;
            returnForm.reset();
            returnForm.returned_on = props.defaults.returned_on;
        },
    });
}

</script>

<template>
    <Head title="Issue & return" />
    <PageHeader title="Issue & return" subtitle="Lend books to students and record returns with late fines.">
        <template #actions>
            <Link href="/library" class="btn btn-secondary">Overview</Link>
            <Link href="/library/books" class="btn btn-secondary">Books</Link>
        </template>
    </PageHeader>

    <form class="card mb-5 space-y-4 p-5" @submit.prevent="submitIssue">
        <h3 class="font-semibold">Issue a book</h3>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <label class="label">Book (available only)</label>
                <select v-model="form.book_id" class="input" required>
                    <option value="">Select book</option>
                    <option v-for="b in books" :key="b.id" :value="b.id">{{ b.label }} ({{ b.available }} left)</option>
                </select>
                <p v-if="form.errors.book_id" class="field-error">{{ form.errors.book_id }}</p>
            </div>
            <div>
                <label class="label">Issued on</label>
                <input v-model="form.issued_on" type="date" class="input" required />
            </div>
            <div class="lg:col-span-2">
                <label class="label">Student</label>
                <input v-model="studentQ" class="input mb-2" placeholder="Search student…" />
                <select v-model="form.student_id" class="input" required>
                    <option value="">Select student</option>
                    <option v-for="s in filteredStudents" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
                <p v-if="form.errors.student_id" class="field-error">{{ form.errors.student_id }}</p>
            </div>
            <div>
                <label class="label">Due on</label>
                <input v-model="form.due_on" type="date" class="input" required />
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="label">Note</label>
                <input v-model="form.note" class="input" />
            </div>
        </div>
        <div class="flex justify-end">
            <button class="btn btn-primary" :disabled="form.processing">Issue book</button>
        </div>
    </form>

    <div class="mb-3 flex flex-wrap gap-2">
        <button
            v-for="t in statusTabs"
            :key="t.key"
            type="button"
            class="rounded-xl border px-3 py-2 text-sm font-medium"
            :class="filters.status === t.key ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900' : 'border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.03]'"
            @click="setStatus(t.key)"
        >
            {{ t.label }}
        </button>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[860px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs uppercase text-slate-500 dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Issue</th>
                    <th class="px-4 py-3">Book</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Dates</th>
                    <th class="px-4 py-3">Fine</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.id" class="border-b border-slate-50 dark:border-white/5">
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ row.issue_no || `#${row.id}` }}</p>
                        <p
                            class="text-[11px] font-semibold uppercase"
                            :class="{
                                'text-amber-600': row.status === 'open',
                                'text-rose-600': row.status === 'overdue',
                                'text-emerald-600': row.status === 'returned',
                            }"
                        >{{ row.status }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ row.book }}</p>
                        <p class="text-xs text-slate-500">{{ row.author || row.category || '—' }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ row.student }}</p>
                        <p class="text-xs text-slate-500">{{ row.student_uid }}</p>
                    </td>
                    <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                        <p>Issued {{ formatDate(row.issued_on) }}</p>
                        <p>Due {{ formatDate(row.due_on) }}</p>
                        <p v-if="row.returned_on">Returned {{ formatDate(row.returned_on) }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <span v-if="row.open">{{ formatMoney(row.suggested_fine || 0, true) }}*</span>
                        <span v-else>{{ formatMoney(row.fine, true) }}</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <button v-if="row.open" type="button" class="btn btn-secondary" @click="openReturn(row)">Return</button>
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td colspan="6" class="px-4 py-10 text-center text-slate-400">No records for this filter.</td>
                </tr>
            </tbody>
        </table>
        <p class="px-4 py-3 text-xs text-slate-500">* Suggested fine for open issues ({{ formatMoney(fine_per_day, true) }}/day). Editable on return.</p>
    </div>

    <div v-if="returning" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="returning = null">
        <form class="card w-full max-w-md space-y-3 p-5" @submit.prevent="submitReturn">
            <h3 class="font-semibold">Return book</h3>
            <p class="text-sm text-slate-600 dark:text-slate-300">{{ returning.book }} · {{ returning.student }}</p>
            <div>
                <label class="label">Returned on</label>
                <input v-model="returnForm.returned_on" type="date" class="input" required />
            </div>
            <div>
                <label class="label">Fine</label>
                <input v-model="returnForm.fine" type="number" min="0" step="0.01" class="input" />
                <p class="mt-1 text-xs text-slate-500">Suggested: {{ formatMoney(returning.suggested_fine || 0, true) }}</p>
            </div>
            <div>
                <label class="label">Note</label>
                <input v-model="returnForm.note" class="input" />
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" class="btn btn-secondary" @click="returning = null">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="returnForm.processing">Confirm return</button>
            </div>
        </form>
    </div>
</template>
