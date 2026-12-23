<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, Paperclip } from 'lucide-vue-next';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { formatDate, titleCase } from '../../../Utils/format';

const props = defineProps({
    rows: { type: Array, required: true },
    lookups: { type: Object, required: true },
    types: { type: Array, default: () => ['casual', 'sick', 'emergency', 'other'] },
});

const form = useForm({
    student_id: '',
    type: 'casual',
    from_date: '',
    to_date: '',
    reason: '',
    details: '',
    attachment: null,
});

const decideForm = useForm({ status: '', admin_note: '' });
const selected = ref(null);
const tone = { pending: 'pending', approved: 'success', rejected: 'failed' };

const typeLabel = (type) => titleCase((type || 'casual').replaceAll('_', ' '));

const detailRows = computed(() => {
    const row = selected.value;
    if (!row) return [];
    return [
        { label: 'Student', value: row.student },
        { label: 'Student ID', value: row.student_uid },
        { label: 'Class', value: [row.class_name, row.section_name].filter(Boolean).join(' - ') },
        { label: 'Leave type', value: typeLabel(row.type) },
        { label: 'From', value: formatDate(row.from_date) },
        { label: 'To', value: formatDate(row.to_date) },
        { label: 'Days', value: row.days },
        { label: 'Applied on', value: formatDate(row.applied_on) },
        { label: 'Reason', value: row.reason, wide: true },
        { label: 'Details', value: row.details, wide: true },
        { label: 'Status', value: titleCase(row.status) },
        { label: 'Reviewed by', value: row.reviewed_by },
        { label: 'Admin note', value: row.admin_note, wide: true },
    ].filter((r) => r.value !== null && r.value !== undefined && r.value !== '');
});

function openDetails(row) {
    selected.value = row;
    decideForm.admin_note = row.admin_note || '';
}

function closeDetails() {
    selected.value = null;
    decideForm.reset();
}

function decide(status) {
    if (!selected.value) return;
    decideForm.status = status;
    decideForm.post(`/leaves/students/${selected.value.id}/decide`, {
        preserveScroll: true,
        onSuccess: () => closeDetails(),
    });
}

function submit() {
    form.post('/leaves/students', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            form.type = 'casual';
        },
    });
}
</script>

<template>
    <Head title="Student leave" />
    <PageHeader title="Student leave" subtitle="Applications from the portal and the office. Open any row for full details." />

    <form class="card mb-5 grid gap-3 p-5 sm:grid-cols-2" @submit.prevent="submit">
        <div>
            <label class="label">Student</label>
            <select v-model="form.student_id" class="input" required>
                <option value="">Select</option>
                <option v-for="s in lookups.students" :key="s.id" :value="s.id">{{ s.label }}</option>
            </select>
            <p v-if="form.errors.student_id" class="field-error">{{ form.errors.student_id }}</p>
        </div>
        <div>
            <label class="label">Leave type</label>
            <select v-model="form.type" class="input" required>
                <option v-for="t in types" :key="t" :value="t">{{ typeLabel(t) }}</option>
            </select>
        </div>
        <div>
            <label class="label">From</label>
            <input v-model="form.from_date" type="date" class="input" required />
        </div>
        <div>
            <label class="label">To</label>
            <input v-model="form.to_date" type="date" class="input" required />
        </div>
        <div class="sm:col-span-2">
            <label class="label">Reason (short)</label>
            <input v-model="form.reason" type="text" class="input" maxlength="255" required placeholder="e.g. Fever / Family emergency" />
            <p v-if="form.errors.reason" class="field-error">{{ form.errors.reason }}</p>
        </div>
        <div class="sm:col-span-2">
            <label class="label">Full details</label>
            <textarea v-model="form.details" class="input min-h-24" rows="3" maxlength="2000" placeholder="Write the full leave details here…" />
            <p v-if="form.errors.details" class="field-error">{{ form.errors.details }}</p>
        </div>
        <div class="sm:col-span-2">
            <label class="label">Attachment (optional, PDF/JPG/PNG, up to 5 MB)</label>
            <input type="file" accept=".pdf,image/png,image/jpeg,image/webp" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-500/10 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700" @change="form.attachment = $event.target.files[0] ?? null" />
            <p v-if="form.errors.attachment" class="field-error">{{ form.errors.attachment }}</p>
        </div>
        <div class="flex justify-end sm:col-span-2">
            <button class="btn btn-primary" :disabled="form.processing">Submit leave</button>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase dark:bg-white/[0.03] dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Student</th>
                        <th class="px-4 py-3 font-semibold">Type</th>
                        <th class="px-4 py-3 font-semibold">Dates</th>
                        <th class="px-4 py-3 font-semibold">Reason</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    <tr v-for="row in rows" :key="row.id" class="hover:bg-slate-50/80 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900 dark:text-white">{{ row.student }}</p>
                            <p class="text-xs text-slate-500">
                                <template v-if="row.student_uid">ID {{ row.student_uid }}</template>
                                <template v-if="row.class_name"> · {{ row.class_name }}<template v-if="row.section_name">-{{ row.section_name }}</template></template>
                            </p>
                        </td>
                        <td class="px-4 py-3">{{ typeLabel(row.type) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ formatDate(row.from_date) }} – {{ formatDate(row.to_date) }}
                            <span class="block text-xs text-slate-500">{{ row.days }} day{{ row.days === 1 ? '' : 's' }}</span>
                        </td>
                        <td class="max-w-[14rem] px-4 py-3">
                            <p class="truncate">{{ row.reason }}</p>
                            <p v-if="row.has_attachment" class="mt-0.5 inline-flex items-center gap-1 text-xs text-brand-600 dark:text-brand-300"><Paperclip class="size-3" /> File</p>
                        </td>
                        <td class="px-4 py-3">
                            <StatusBadge :status="tone[row.status] ?? row.status" :label="titleCase(row.status)" />
                        </td>
                        <td class="px-4 py-3">
                            <button type="button" class="btn btn-ghost" @click="openDetails(row)"><Eye class="size-4" /> Details</button>
                        </td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">No leave applications.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Modal :show="!!selected" title="Leave details" description="Full application record" @close="closeDetails">
        <div class="space-y-4">
            <dl class="grid gap-3 sm:grid-cols-2">
                <div v-for="item in detailRows" :key="item.label" :class="item.wide ? 'sm:col-span-2' : ''">
                    <dt class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{{ item.label }}</dt>
                    <dd class="mt-0.5 whitespace-pre-wrap text-sm text-slate-800 dark:text-slate-100">{{ item.value }}</dd>
                </div>
            </dl>

            <a
                v-if="selected?.has_attachment"
                :href="selected.attachment_url"
                target="_blank"
                rel="noopener"
                class="btn btn-secondary inline-flex"
            >
                <Paperclip class="size-4" /> Open attachment
            </a>

            <div v-if="selected?.student_id" class="text-sm">
                <Link :href="`/students/${selected.student_id}`" class="font-semibold text-brand-600 dark:text-brand-300">Open student profile →</Link>
            </div>

            <template v-if="selected?.status === 'pending'">
                <div>
                    <label class="label">Admin note (optional)</label>
                    <textarea v-model="decideForm.admin_note" class="input min-h-20" rows="2" maxlength="500" placeholder="Note for the student / office record" />
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" class="btn btn-ghost text-rose-600" :disabled="decideForm.processing" @click="decide('rejected')">Reject</button>
                    <button type="button" class="btn btn-primary" :disabled="decideForm.processing" @click="decide('approved')">Approve</button>
                </div>
            </template>
        </div>
    </Modal>
</template>
