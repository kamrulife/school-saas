<script setup>
import { computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, Pencil, Trash2, X } from 'lucide-vue-next';
import InfoList from '../../../Components/InfoList.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { titleCase } from '../../../Utils/format';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    application: { type: Object, required: true },
    options: { type: Object, required: true },
    defaults: { type: Object, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();
const a = computed(() => props.application);

const approve = useForm({
    academic_session_id: props.defaults.academic_session_id ?? '',
    section_id: '',
    shift_id: '',
    roll_no: '',
});
const reject = useForm({ remarks: '' });
const list = useForm({ list_status: props.application.list_status ?? 'none' });
const fee = useForm({ amount: props.application.fee_amount || '', method: 'cash', paid_on: new Date().toISOString().slice(0, 10) });
const cancel = useForm({});

const sections = computed(() => props.options.sections.filter((s) => s.parent === a.value.school_class_id));

const facts = computed(() => [
    { label: 'Reference', value: a.value.ref_no },
    { label: 'Exam roll', value: a.value.exam_roll },
    { label: 'List', value: a.value.list_status },
    { label: 'Admission fee', value: `${a.value.fee_paid} / ${a.value.fee_amount}` },
    { label: 'Payment status', value: a.value.completed ? 'Paid / complete' : 'Awaiting payment' },
    { label: 'Gateway', value: a.value.payment_gateway },
    { label: 'Transaction reference', value: a.value.payment_reference },
    { label: 'Class', value: a.value.class_name },
    { label: 'Gender', value: titleCase(a.value.gender) },
    { label: 'Date of birth', value: a.value.date_of_birth },
    { label: 'Blood group', value: a.value.blood_group },
    { label: 'Religion', value: a.value.religion },
    { label: "Father", value: `${a.value.father_name} · ${a.value.father_phone}` },
    { label: 'Mother', value: a.value.mother_name },
    { label: 'Email', value: a.value.email },
    { label: 'Address', value: a.value.present_address, wide: true },
    { label: 'Previous school', value: a.value.previous_school },
    { label: 'Previous class', value: a.value.previous_class },
]);

function guard() {
    if (network.online) return true;
    toast.info('This action needs an internet connection.');
    return false;
}

function destroy() {
    if (!guard()) return;
    if (a.value.status === 'approved' || a.value.student_id) return;
    if (!confirm(`Delete application "${a.value.name}" (${a.value.ref_no})?`)) return;
    router.delete(`/admissions/${a.value.id}`, {
        data: { redirect: a.value.temp_user_id ? 'temp' : 'index' },
    });
}
</script>

<template>
    <Head :title="a.name" />
    <PageHeader title="Admission application" :subtitle="a.ref_no">
        <template #actions>
            <a v-if="a.completed" :href="`/apply/status/${a.public_token}/print`" target="_blank" class="btn btn-secondary">Print form</a>
            <a v-if="a.completed" :href="`/apply/status/${a.public_token}/pdf`" class="btn btn-secondary">Download PDF</a>
            <Link href="/admissions" class="btn btn-secondary"><ArrowLeft class="size-[18px]" /> Applications</Link>
            <Link
                v-if="a.status !== 'approved' && !a.student_id"
                :href="`/admissions/${a.id}/edit`"
                class="btn btn-secondary"
            >
                <Pencil class="size-[18px]" /> Edit
            </Link>
            <button
                v-if="a.status !== 'approved' && !a.student_id"
                type="button"
                class="btn btn-ghost text-rose-600"
                @click="destroy"
            >
                <Trash2 class="size-[18px]" /> Delete
            </button>
            <Link v-if="a.student_id" :href="`/students/${a.student_id}`" class="btn btn-primary">Open student</Link>
        </template>
    </PageHeader>

    <div class="mx-auto grid max-w-3xl gap-4">
        <section class="card flex items-center gap-4 p-5">
            <img v-if="a.photo_url" :src="a.photo_url" :alt="a.name" class="size-20 rounded-2xl object-cover" />
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ a.name }}</h2>
                    <StatusBadge :status="a.status === 'approved' ? 'success' : a.status === 'rejected' ? 'failed' : 'pending'" :label="titleCase(a.status)" />
                </div>
                <p class="text-sm text-slate-500">{{ a.class_name }}</p>
            </div>
        </section>
        <section class="card p-5"><InfoList :items="facts" /></section>
        <section v-if="a.father_photo_url || a.mother_photo_url" class="card grid gap-4 p-5 sm:grid-cols-2">
            <div v-if="a.father_photo_url">
                <p class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-200">Father's photo</p>
                <img :src="a.father_photo_url" alt="Father" class="size-28 rounded-xl object-cover" />
            </div>
            <div v-if="a.mother_photo_url">
                <p class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-200">Mother's photo</p>
                <img :src="a.mother_photo_url" alt="Mother" class="size-28 rounded-xl object-cover" />
            </div>
        </section>

        <section v-if="a.status === 'pending' && a.completed" class="card grid gap-5 p-5 sm:grid-cols-2">
            <form class="space-y-3" @submit.prevent="guard() && list.post(`/admissions/${a.id}/list`)">
                <h3 class="font-semibold text-slate-900 dark:text-white">Selection list</h3>
                <select v-model="list.list_status" class="input">
                    <option value="none">Not listed</option>
                    <option value="selected">Selected</option>
                    <option value="waiting">Waiting</option>
                </select>
                <button type="submit" class="btn btn-secondary" :disabled="list.processing">Update list</button>
            </form>
            <form class="space-y-3" @submit.prevent="guard() && fee.post(`/admissions/${a.id}/pay`)">
                <h3 class="font-semibold text-slate-900 dark:text-white">Admission fee</h3>
                <input v-model="fee.amount" type="number" step="0.01" class="input" placeholder="Amount" />
                <select v-model="fee.method" class="input">
                    <option value="cash">Cash</option>
                    <option value="bkash">bKash</option>
                    <option value="nagad">Nagad</option>
                    <option value="ssl">SSL</option>
                    <option value="qr">QR</option>
                    <option value="bank">Bank</option>
                    <option value="other">Other</option>
                </select>
                <input v-model="fee.paid_on" type="date" class="input" />
                <button type="submit" class="btn btn-secondary" :disabled="fee.processing">Record payment</button>
            </form>
        </section>

        <section v-if="a.status === 'pending'" class="card grid gap-5 p-5 sm:grid-cols-2">
            <form v-if="a.completed" class="space-y-3" @submit.prevent="guard() && approve.post(`/admissions/${a.id}/approve`)">
                <h3 class="font-semibold text-slate-900 dark:text-white">Admit as student</h3>
                <div>
                    <label class="label">Session</label>
                    <select v-model="approve.academic_session_id" class="input">
                        <option v-for="s in options.sessions" :key="s.id" :value="s.id">{{ s.label }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Section</label>
                    <select v-model="approve.section_id" class="input">
                        <option value="">None</option>
                        <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Shift</label>
                    <select v-model="approve.shift_id" class="input">
                        <option value="">None</option>
                        <option v-for="s in options.shifts" :key="s.id" :value="s.id">{{ s.label }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Roll no.</label>
                    <input v-model="approve.roll_no" type="number" min="1" class="input" placeholder="Auto (next serial)" />
                    <p class="mt-1 text-xs text-slate-500">Leave blank to assign the next roll for this class/section.</p>
                </div>
                <button type="submit" class="btn btn-primary" :disabled="approve.processing"><Check class="size-4" /> Approve</button>
            </form>
            <form class="space-y-3" @submit.prevent="guard() && reject.post(`/admissions/${a.id}/reject`)">
                <h3 class="font-semibold text-slate-900 dark:text-white">Reject</h3>
                <div>
                    <label class="label">Remarks</label>
                    <textarea v-model="reject.remarks" rows="4" class="input" />
                </div>
                <button type="submit" class="btn btn-ghost text-rose-600" :disabled="reject.processing"><X class="size-4" /> Reject</button>
                <button type="button" class="btn btn-ghost text-rose-600" :disabled="cancel.processing" @click="guard() && cancel.post(`/admissions/${a.id}/cancel`)">Cancel admission</button>
            </form>
        </section>
    </div>
</template>
