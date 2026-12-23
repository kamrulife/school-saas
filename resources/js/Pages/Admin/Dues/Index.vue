<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatMoney } from '../../../Utils/format';

const props = defineProps({
    rows: { type: Array, required: true },
    lookups: { type: Object, required: true },
    filters: { type: Object, required: true },
    total: { type: Number, required: true },
});

const classId = ref(props.filters.class_id ?? '');
const selected = ref(props.rows.map((r) => r.id));
const allRef = ref(null);
const form = useForm({ invoice_ids: [] });

const allSelected = computed(() => props.rows.length > 0 && props.rows.every((row) => selected.value.includes(row.id)));
const someSelected = computed(() => props.rows.some((row) => selected.value.includes(row.id)) && !allSelected.value);

watch(someSelected, (partial) => {
    if (allRef.value) allRef.value.indeterminate = partial;
});

watch(
    () => props.rows.map((row) => row.id).join(','),
    () => {
        selected.value = props.rows.map((row) => row.id);
    },
);

function apply() {
    router.get('/dues', { class_id: classId.value || undefined }, { preserveState: true, replace: true });
}

function toggleAll(event) {
    selected.value = event.target.checked ? props.rows.map((row) => row.id) : [];
}

function send() {
    form.invoice_ids = selected.value;
    form.post('/dues/sms', { preserveScroll: true });
}
</script>

<template>
    <Head title="Due list" />
    <PageHeader title="Due list" :subtitle="`${rows.length} unpaid invoices · ${formatMoney(total, true)} outstanding`">
        <template #actions>
            <Link href="/fees" class="btn btn-secondary">Fees</Link>
            <button type="button" class="btn btn-primary" :disabled="!selected.length || form.processing" @click="send">Due SMS</button>
        </template>
    </PageHeader>

    <div class="mb-4">
        <select v-model="classId" class="input w-auto" @change="apply">
            <option value="">All classes</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="w-12 px-4 py-3">
                        <input
                            ref="allRef"
                            type="checkbox"
                            class="size-4 accent-white"
                            :checked="allSelected"
                            :disabled="!rows.length"
                            aria-label="Select all"
                            @change="toggleAll"
                        />
                    </th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Invoice</th>
                    <th class="px-4 py-3">Due</th>
                    <th class="px-4 py-3">Phone</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.id">
                    <td class="px-4 py-3"><input v-model="selected" type="checkbox" :value="row.id" class="size-4 accent-brand-600" /></td>
                    <td class="px-4 py-3 font-medium">{{ row.student_name }} <span class="text-xs text-slate-400">{{ row.student_uid }}</span></td>
                    <td class="px-4 py-3">{{ row.invoice_no }} · {{ row.title }}</td>
                    <td class="px-4 py-3">{{ formatMoney(row.due, true) }}</td>
                    <td class="px-4 py-3">{{ row.phone || '—' }}</td>
                </tr>
                <tr v-if="!rows.length"><td colspan="5" class="px-4 py-8 text-center text-slate-400">No outstanding invoices.</td></tr>
            </tbody>
        </table>
    </div>
</template>
