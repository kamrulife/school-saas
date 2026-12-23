<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, Paperclip } from 'lucide-vue-next';
import Modal from '../../Components/Modal.vue';
import PortalShell from '../../Components/PortalShell.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { formatDate, titleCase } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    leaves: { type: Array, default: () => [] },
    leaveTypes: { type: Array, default: () => ['casual', 'sick', 'emergency', 'other'] },
});

const typeLabels = {
    casual: 'সাধারণ',
    sick: 'অসুস্থতা',
    emergency: 'জরুরি',
    other: 'অন্যান্য',
};

const leave = useForm({
    student_id: props.selected,
    type: 'casual',
    from_date: '',
    to_date: '',
    reason: '',
    details: '',
    attachment: null,
});

const selectedLeave = ref(null);
const fileInput = ref(null);

const detailRows = computed(() => {
    const row = selectedLeave.value;
    if (!row) return [];
    return [
        { label: 'ছুটির ধরন', value: typeLabels[row.type] || titleCase(row.type) },
        { label: 'থেকে', value: formatDate(row.from_date) },
        { label: 'পর্যন্ত', value: formatDate(row.to_date) },
        { label: 'দিন', value: row.days },
        { label: 'আবেদনের তারিখ', value: formatDate(row.applied_on) },
        { label: 'কারণ', value: row.reason, wide: true },
        { label: 'বিস্তারিত', value: row.details, wide: true },
        { label: 'অবস্থা', value: titleCase(row.status) },
        { label: 'অফিস নোট', value: row.admin_note, wide: true },
    ].filter((r) => r.value !== null && r.value !== undefined && r.value !== '');
});

function submit() {
    leave.student_id = props.selected;
    leave.post('/portal/leaves', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            leave.reset('from_date', 'to_date', 'reason', 'details', 'attachment');
            leave.type = 'casual';
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}
</script>

<template>
    <Head title="আবেদন" />
    <PortalShell title="ছুটির আবেদন" subtitle="সমস্ত বিবরণ দিয়ে অনলাইন লিভ অ্যাপ্লিকেশন" :children="children" :selected="selected" :student="student" :application="application">
        <form v-if="student" class="mb-4 grid gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 sm:grid-cols-2 dark:bg-slate-900 dark:ring-white/10" @submit.prevent="submit">
            <div>
                <label class="label">ছুটির ধরন</label>
                <select v-model="leave.type" class="input" required>
                    <option v-for="t in leaveTypes" :key="t" :value="t">{{ typeLabels[t] || titleCase(t) }}</option>
                </select>
            </div>
            <div class="hidden sm:block" />
            <div>
                <label class="label">থেকে</label>
                <input v-model="leave.from_date" type="date" class="input" required />
            </div>
            <div>
                <label class="label">পর্যন্ত</label>
                <input v-model="leave.to_date" type="date" class="input" required />
            </div>
            <div class="sm:col-span-2">
                <label class="label">সংক্ষিপ্ত কারণ</label>
                <input v-model="leave.reason" type="text" class="input" required maxlength="255" placeholder="যেমন: জ্বর / পারিবারিক কাজ" />
                <p v-if="leave.errors.reason" class="field-error">{{ leave.errors.reason }}</p>
            </div>
            <div class="sm:col-span-2">
                <label class="label">বিস্তারিত বিবরণ</label>
                <textarea v-model="leave.details" class="input min-h-28" rows="4" maxlength="2000" placeholder="ছুটির সম্পূর্ণ বিবরণ এখানে লিখুন…" />
                <p v-if="leave.errors.details" class="field-error">{{ leave.errors.details }}</p>
            </div>
            <div class="sm:col-span-2">
                <label class="label">সংযুক্তি (ঐচ্ছিক — PDF/ছবি, সর্বোচ্চ ৫ MB)</label>
                <input ref="fileInput" type="file" accept=".pdf,image/png,image/jpeg,image/webp" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-500/10 file:px-3 file:py-1.5 file:text-sm file:font-semibold" @change="leave.attachment = $event.target.files[0] ?? null" />
                <p v-if="leave.errors.attachment" class="field-error">{{ leave.errors.attachment }}</p>
            </div>
            <div class="sm:col-span-2">
                <button class="btn btn-primary" :disabled="leave.processing">আবেদন জমা দিন</button>
            </div>
        </form>

        <ul v-if="student" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
            <li v-for="l in leaves" :key="l.id" class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3 text-sm last:border-0 dark:border-white/5">
                <div class="min-w-0">
                    <p class="font-medium text-slate-900 dark:text-white">{{ typeLabels[l.type] || titleCase(l.type) }} · {{ l.reason }}</p>
                    <p class="text-slate-500">{{ formatDate(l.from_date) }} – {{ formatDate(l.to_date) }} · {{ l.days }} দিন</p>
                </div>
                <div class="flex items-center gap-2">
                    <StatusBadge :status="l.status === 'approved' ? 'success' : l.status === 'rejected' ? 'failed' : 'pending'" :label="titleCase(l.status)" />
                    <button type="button" class="btn btn-ghost" @click="selectedLeave = l"><Eye class="size-4" /> বিস্তারিত</button>
                </div>
            </li>
            <li v-if="!leaves.length" class="px-5 py-8 text-center text-sm text-slate-400">কোনো আবেদন নেই।</li>
        </ul>
    </PortalShell>

    <Modal :show="!!selectedLeave" title="ছুটির বিস্তারিত" @close="selectedLeave = null">
        <div class="space-y-4">
            <dl class="grid gap-3 sm:grid-cols-2">
                <div v-for="item in detailRows" :key="item.label" :class="item.wide ? 'sm:col-span-2' : ''">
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
                <Paperclip class="size-4" /> সংযুক্তি খুলুন
            </a>
        </div>
    </Modal>
</template>
