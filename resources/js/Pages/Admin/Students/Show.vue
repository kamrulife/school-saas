<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Droplet, ExternalLink, Eye, FileText, LoaderCircle, Paperclip, Pencil, Trash2, Upload } from 'lucide-vue-next';
import DefaultAvatar from '../../../Components/DefaultAvatar.vue';
import InfoList from '../../../Components/InfoList.vue';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { formatDate, titleCase } from '../../../Utils/format';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    student: { type: Object, required: true },
    documentTypes: { type: Array, required: true },
    leaveTypes: { type: Array, default: () => ['casual', 'sick', 'emergency', 'other'] },
    canManage: { type: Boolean, default: false },
});

const network = useNetworkStore();
const toast = useToastStore();

const s = computed(() => props.student);

const statusTone = { active: 'success', inactive: 'pending', transferred: 'queued', passed_out: 'active' };

const age = computed(() => {
    if (!s.value.date_of_birth) return null;
    const dob = new Date(s.value.date_of_birth);
    const now = new Date();
    let years = now.getFullYear() - dob.getFullYear();
    if (now < new Date(now.getFullYear(), dob.getMonth(), dob.getDate())) years--;
    return `${years} years`;
});

const placement = computed(() => [
    { label: 'Session', value: s.value.session_name },
    { label: 'Class', value: s.value.class_name },
    { label: 'Section', value: s.value.section_name },
    { label: 'Shift', value: s.value.shift_name },
    { label: 'Roll no.', value: s.value.roll_no },
    { label: 'Admitted on', value: s.value.admitted_on && formatDate(s.value.admitted_on) },
]);

const personal = computed(() => [
    { label: 'Gender', value: titleCase(s.value.gender) },
    { label: 'Date of birth', value: `${formatDate(s.value.date_of_birth)}${age.value ? ` (${age.value})` : ''}` },
    { label: 'Blood group', value: s.value.blood_group },
    { label: 'Religion', value: s.value.religion },
    { label: 'Birth registration no.', value: s.value.birth_certificate_no },
    { label: 'Phone', value: s.value.phone },
    { label: 'Email', value: s.value.email },
    { label: 'Present address', value: s.value.present_address, wide: true },
    { label: 'Village', value: s.value.village },
    { label: 'Post office', value: s.value.post_office },
    { label: 'Upazila', value: s.value.upazila },
    { label: 'District', value: s.value.district },
    { label: 'Permanent address', value: s.value.permanent_address, wide: true },
    { label: 'Medical notes', value: s.value.medical_notes, wide: true },
]);

const parents = computed(() => [
    { label: "Father's name", value: s.value.father_name },
    { label: "Father's NID", value: s.value.father_nid },
    { label: "Father's phone", value: s.value.father_phone },
    { label: "Father's occupation", value: s.value.father_occupation },
    { label: "Mother's name", value: s.value.mother_name },
    { label: "Mother's NID", value: s.value.mother_nid },
    { label: "Mother's phone", value: s.value.mother_phone },
    { label: "Mother's occupation", value: s.value.mother_occupation },
    { label: 'Guardian', value: s.value.guardian_name && `${s.value.guardian_name}${s.value.guardian_relation ? ` (${s.value.guardian_relation})` : ''}` },
    { label: "Guardian's phone", value: s.value.guardian_phone },
]);

const emergency = computed(() => [
    { label: 'Name', value: s.value.emergency_name },
    { label: 'Relation', value: s.value.emergency_relation },
    { label: 'Phone', value: s.value.emergency_phone },
]);

const previous = computed(() => [
    { label: 'School', value: s.value.previous_school, wide: true },
    { label: 'Last class', value: s.value.previous_class },
    { label: 'Year', value: s.value.previous_year },
    { label: 'Result / GPA', value: s.value.previous_result },
    { label: 'Transfer certificate no.', value: s.value.previous_tc_no },
    { label: 'Notes', value: s.value.previous_notes, wide: true },
]);

/* ------------------------------- documents ------------------------------- */
const fileInput = ref(null);
const leaveFileInput = ref(null);
const docForm = useForm({ type: 'birth_certificate', title: '', file: null });
const portalForm = useForm({ kind: 'student', name: '', email: '', password: '', password_confirmation: '' });
const leaveForm = useForm({
    student_id: props.student.id,
    type: 'casual',
    from_date: '',
    to_date: '',
    reason: '',
    details: '',
    attachment: null,
});
const decideForm = useForm({ status: '', admin_note: '' });
const selectedLeave = ref(null);
const leaveTone = { pending: 'pending', approved: 'success', rejected: 'failed' };

const typeLabel = (type) => titleCase(type.replaceAll('_', ' '));
const size = (bytes) => (bytes >= 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`);

const leaveDetailRows = computed(() => {
    const row = selectedLeave.value;
    if (!row) return [];
    return [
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

function guard() {
    if (network.online) return true;
    toast.info('This action needs an internet connection.');
    return false;
}

function uploadDocument() {
    if (!guard()) return;
    docForm.post(`/students/${s.value.id}/documents`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            docForm.reset('title', 'file');
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

function removeDocument(doc) {
    if (!guard()) return;
    if (window.confirm(`Remove "${doc.title}"?`)) router.delete(`/students/${s.value.id}/documents/${doc.id}`, { preserveScroll: true });
}

function removeStudent() {
    if (!guard()) return;
    if (window.confirm(`Delete ${s.value.name}?\n\nThe profile, photo and documents will be removed. This cannot be undone.`)) router.delete(`/students/${s.value.id}`);
}

function submitLeave() {
    if (!guard()) return;
    leaveForm.student_id = s.value.id;
    leaveForm.post('/leaves/students', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            leaveForm.reset('from_date', 'to_date', 'reason', 'details', 'attachment');
            leaveForm.type = 'casual';
            if (leaveFileInput.value) leaveFileInput.value.value = '';
        },
    });
}

function openLeave(row) {
    selectedLeave.value = row;
    decideForm.admin_note = row.admin_note || '';
}

function decideLeave(status) {
    if (!selectedLeave.value) return;
    decideForm.status = status;
    decideForm.post(`/leaves/students/${selectedLeave.value.id}/decide`, {
        preserveScroll: true,
        onSuccess: () => {
            selectedLeave.value = null;
            decideForm.reset();
        },
    });
}
</script>

<template>
    <Head :title="s.name" />

    <PageHeader title="Student profile" subtitle="Complete record of the student.">
        <template #actions>
            <Link href="/students" class="btn btn-secondary"><ArrowLeft class="size-[18px]" /> Students</Link>
            <a :href="`/print/students/${s.id}/file`" target="_blank" class="btn btn-secondary"><FileText class="size-[18px]" /> Student file</a>
            <a :href="`/print/students/${s.id}/file.pdf`" class="btn btn-secondary">Download PDF</a>
            <template v-if="canManage">
                <a :href="`/print/id-cards?student_id=${s.id}`" target="_blank" class="btn btn-secondary">ID card</a>
                <a :href="`/print/certificates/${s.id}?kind=character`" target="_blank" class="btn btn-secondary">Testimonial</a>
                <Link :href="`/students/${s.id}/edit`" class="btn btn-primary"><Pencil class="size-[18px]" /> Edit</Link>
                <button type="button" class="btn btn-ghost text-rose-600 dark:text-rose-400" @click="removeStudent"><Trash2 class="size-[18px]" /> Delete</button>
            </template>
        </template>
    </PageHeader>

    <div class="mx-auto grid max-w-4xl gap-4 sm:gap-5">
        <!-- Summary -->
        <section class="card flex flex-col items-center gap-5 p-5 text-center sm:flex-row sm:p-6 sm:text-left">
            <DefaultAvatar :src="s.photo_url" :alt="s.name" size="lg" class="ring-4 ring-slate-100 dark:ring-white/10" />

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-start">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ s.name }}</h2>
                    <StatusBadge :status="statusTone[s.status] ?? s.status" :label="titleCase(s.status.replaceAll('_', ' '))" />
                </div>
                <p v-if="s.name_bn" class="text-slate-600 dark:text-slate-300">{{ s.name_bn }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    ID {{ s.student_uid }} · {{ s.class_name }}<template v-if="s.section_name"> - {{ s.section_name }}</template><template v-if="s.roll_no"> · Roll {{ s.roll_no }}</template>
                </p>
                <p v-if="s.blood_group" class="mt-2 inline-flex items-center gap-1 rounded-full bg-rose-500/10 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:text-rose-300"><Droplet class="size-3.5" /> {{ s.blood_group }}</p>
            </div>
        </section>

        <section class="card p-5 sm:p-6"><h3 class="mb-4 font-semibold text-slate-900 dark:text-white">Academic placement</h3><InfoList :items="placement" /></section>
        <section class="card p-5 sm:p-6"><h3 class="mb-4 font-semibold text-slate-900 dark:text-white">Personal information</h3><InfoList :items="personal" /></section>
        <section class="card p-5 sm:p-6"><h3 class="mb-4 font-semibold text-slate-900 dark:text-white">Parents &amp; guardian</h3><InfoList :items="parents" /></section>
        <section class="card p-5 sm:p-6"><h3 class="mb-4 font-semibold text-slate-900 dark:text-white">Emergency contact</h3><InfoList :items="emergency" /></section>
        <section class="card p-5 sm:p-6"><h3 class="mb-4 font-semibold text-slate-900 dark:text-white">Previous school</h3><InfoList :items="previous" /></section>

        <!-- Leave -->
        <section class="card p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900 dark:text-white">Leave applications</h3>
            <p class="mb-4 text-sm text-slate-500 dark:text-slate-400">Record full leave details for this student, or review applications from the portal.</p>

            <ul v-if="s.leaves?.length" class="mb-5 divide-y divide-slate-100 rounded-xl border border-slate-100 dark:divide-white/5 dark:border-white/5">
                <li v-for="row in s.leaves" :key="row.id" class="flex flex-wrap items-center gap-3 px-3.5 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ typeLabel(row.type) }} · {{ row.reason }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ formatDate(row.from_date) }} – {{ formatDate(row.to_date) }} · {{ row.days }} day{{ row.days === 1 ? '' : 's' }}
                            <template v-if="row.has_attachment"> · <Paperclip class="inline size-3" /> File</template>
                        </p>
                    </div>
                    <StatusBadge :status="leaveTone[row.status] ?? row.status" :label="titleCase(row.status)" />
                    <button type="button" class="btn-icon size-9" aria-label="Details" @click="openLeave(row)"><Eye class="size-[18px]" /></button>
                </li>
            </ul>
            <p v-else class="mb-5 text-sm text-slate-400">No leave applications yet.</p>

            <form v-if="canManage" class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2 dark:bg-white/[0.03]" @submit.prevent="submitLeave">
                <div>
                    <label class="label">Leave type</label>
                    <select v-model="leaveForm.type" class="input" required>
                        <option v-for="t in leaveTypes" :key="t" :value="t">{{ typeLabel(t) }}</option>
                    </select>
                </div>
                <div class="hidden sm:block" />
                <div>
                    <label class="label">From</label>
                    <input v-model="leaveForm.from_date" type="date" class="input" required />
                </div>
                <div>
                    <label class="label">To</label>
                    <input v-model="leaveForm.to_date" type="date" class="input" required />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Reason (short)</label>
                    <input v-model="leaveForm.reason" type="text" class="input" maxlength="255" required placeholder="e.g. Fever / Family emergency" />
                    <p v-if="leaveForm.errors.reason" class="field-error">{{ leaveForm.errors.reason }}</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Full details</label>
                    <textarea v-model="leaveForm.details" class="input min-h-24" rows="3" maxlength="2000" placeholder="Write all leave details here…" />
                    <p v-if="leaveForm.errors.details" class="field-error">{{ leaveForm.errors.details }}</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Attachment (optional)</label>
                    <input ref="leaveFileInput" type="file" accept=".pdf,image/png,image/jpeg,image/webp" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-500/10 file:px-3 file:py-1.5 file:text-sm file:font-semibold" @change="leaveForm.attachment = $event.target.files[0] ?? null" />
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="btn btn-primary" :disabled="leaveForm.processing">Save leave</button>
                </div>
            </form>
        </section>

        <!-- Documents -->
        <section class="card p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900 dark:text-white">Documents</h3>
            <p class="mb-4 text-sm text-slate-500 dark:text-slate-400">Birth certificate, previous mark sheets and other files. Only signed-in staff can open them.</p>

            <ul v-if="s.documents.length" class="mb-5 divide-y divide-slate-100 rounded-xl border border-slate-100 dark:divide-white/5 dark:border-white/5">
                <li v-for="doc in s.documents" :key="doc.id" class="flex items-center gap-3 px-3.5 py-3">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-500/10 text-brand-600 dark:text-brand-300"><FileText class="size-[18px]" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ doc.title }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ typeLabel(doc.type) }} · {{ size(doc.size) }} · {{ formatDate(doc.created_at) }}</p>
                    </div>
                    <a :href="`/students/${s.id}/documents/${doc.id}`" target="_blank" rel="noopener" class="btn-icon size-9" aria-label="Open"><ExternalLink class="size-[18px]" /></a>
                    <button v-if="canManage" type="button" class="btn-icon size-9 hover:text-rose-600" aria-label="Remove" @click="removeDocument(doc)"><Trash2 class="size-[18px]" /></button>
                </li>
            </ul>
            <p v-else class="mb-5 text-sm text-slate-400">No documents uploaded yet.</p>

            <form v-if="canManage" class="grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2 dark:bg-white/[0.03]" novalidate @submit.prevent="uploadDocument">
                <div>
                    <label for="doc_type" class="label">Type</label>
                    <select id="doc_type" v-model="docForm.type" class="input">
                        <option v-for="t in documentTypes" :key="t" :value="t">{{ typeLabel(t) }}</option>
                    </select>
                    <p v-if="docForm.errors.type" class="field-error" role="alert">{{ docForm.errors.type }}</p>
                </div>
                <div>
                    <label for="doc_title" class="label">Title (optional)</label>
                    <input id="doc_title" v-model="docForm.title" type="text" maxlength="120" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <label for="doc_file" class="label">File (PDF, PNG, JPG or WebP, up to 5 MB)</label>
                    <input id="doc_file" ref="fileInput" type="file" accept=".pdf,image/png,image/jpeg,image/webp" class="input file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-500/10 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700 dark:file:text-brand-200" @change="docForm.file = $event.target.files[0] ?? null" />
                    <p v-if="docForm.errors.file" class="field-error" role="alert">{{ docForm.errors.file }}</p>
                </div>
                <div class="flex justify-end sm:col-span-2">
                    <button type="submit" class="btn btn-primary" :disabled="docForm.processing || !docForm.file">
                        <LoaderCircle v-if="docForm.processing" class="size-[18px] animate-spin" /><Upload v-else class="size-[18px]" /> Upload
                    </button>
                </div>
            </form>
        </section>

        <section v-if="canManage" class="card p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900 dark:text-white">Portal logins</h3>
            <p class="mb-4 text-sm text-slate-500">Student and parent can sign in at the same login page and see homework, results and fees.</p>
            <p class="mb-3 text-sm">
                Student login: {{ s.has_student_login ? 'Created' : 'Not created' }} · Parent login: {{ s.has_parent_login ? 'Created' : 'Not created' }}
                · <Link :href="`/student-logins?ids[]=${s.id}`" class="font-semibold text-brand-600 dark:text-brand-300">See user ID &amp; password</Link>
            </p>
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="guard() && portalForm.post(`/students/${s.id}/portal`, { preserveScroll: true, onSuccess: () => portalForm.reset('email', 'password', 'password_confirmation') })">
                <div>
                    <label class="label">Kind</label>
                    <select v-model="portalForm.kind" class="input">
                        <option value="student">Student</option>
                        <option value="parent">Parent</option>
                    </select>
                </div>
                <div>
                    <label class="label">Name (optional)</label>
                    <input v-model="portalForm.name" type="text" class="input" />
                </div>
                <div>
                    <label class="label">Email</label>
                    <input v-model="portalForm.email" type="email" class="input" />
                    <p v-if="portalForm.errors.email" class="field-error">{{ portalForm.errors.email }}</p>
                </div>
                <div>
                    <label class="label">Password</label>
                    <input v-model="portalForm.password" type="password" class="input" />
                </div>
                <div>
                    <label class="label">Confirm password</label>
                    <input v-model="portalForm.password_confirmation" type="password" class="input" />
                </div>
                <div class="flex items-end"><button class="btn btn-primary" :disabled="portalForm.processing">Create login</button></div>
            </form>
        </section>
    </div>

    <Modal :show="!!selectedLeave" title="Leave details" description="Full application record" @close="selectedLeave = null">
        <div class="space-y-4">
            <dl class="grid gap-3 sm:grid-cols-2">
                <div v-for="item in leaveDetailRows" :key="item.label" :class="item.wide ? 'sm:col-span-2' : ''">
                    <dt class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{{ item.label }}</dt>
                    <dd class="mt-0.5 whitespace-pre-wrap text-sm text-slate-800 dark:text-slate-100">{{ item.value }}</dd>
                </div>
            </dl>
            <a
                v-if="selectedLeave?.has_attachment"
                :href="selectedLeave.attachment_url"
                target="_blank"
                rel="noopener"
                class="btn btn-secondary inline-flex"
            >
                <Paperclip class="size-4" /> Open attachment
            </a>
            <template v-if="canManage && selectedLeave?.status === 'pending'">
                <div>
                    <label class="label">Admin note (optional)</label>
                    <textarea v-model="decideForm.admin_note" class="input min-h-20" rows="2" maxlength="500" />
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" class="btn btn-ghost text-rose-600" :disabled="decideForm.processing" @click="decideLeave('rejected')">Reject</button>
                    <button type="button" class="btn btn-primary" :disabled="decideForm.processing" @click="decideLeave('approved')">Approve</button>
                </div>
            </template>
        </div>
    </Modal>
</template>
