<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Settings2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    filters: { type: Object, required: true },
    students: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const examId = ref(props.filters.exam_id ? Number(props.filters.exam_id) : '');
const classId = ref(props.filters.class_id ? Number(props.filters.class_id) : '');
const selected = ref([]);

watch(() => [props.filters.exam_id, props.filters.class_id, props.students], () => {
    examId.value = props.filters.exam_id ? Number(props.filters.exam_id) : '';
    classId.value = props.filters.class_id ? Number(props.filters.class_id) : '';
    selected.value = [];
});

const allSelected = computed(() => props.students.length > 0 && selected.value.length === props.students.length);

function load(extra = {}) {
    router.get('/admit-cards', {
        exam_id: examId.value || undefined,
        class_id: extra.keepClass ? (classId.value || undefined) : undefined,
    }, { preserveState: true, replace: true });
}

function onExam() {
    classId.value = '';
    load();
}

function onClass() {
    load({ keepClass: true });
}

function toggleAll(event) {
    selected.value = event.target.checked ? props.students.map((s) => s.id) : [];
}

function printHref(ids) {
    const params = new URLSearchParams();
    if (classId.value) params.set('class_id', String(classId.value));
    if (ids?.length) params.set('ids', ids.join(','));
    const qs = params.toString();
    return `/print/admit-cards/${examId.value}${qs ? `?${qs}` : ''}`;
}
</script>

<template>
    <Head title="Admit cards" />
    <PageHeader title="Admit cards" subtitle="Print the whole class, or select students one by one.">
        <template #actions>
            <Link href="/settings/admit-card" class="btn btn-secondary">
                <Settings2 class="size-4" />
                Settings
            </Link>
            <a v-if="examId && students.length" :href="printHref()" target="_blank" class="btn btn-secondary">Print whole class</a>
            <a v-if="examId && selected.length" :href="printHref(selected)" target="_blank" class="btn btn-primary">Print selected ({{ selected.length }})</a>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <select v-model="examId" class="input w-auto" @change="onExam">
            <option value="">Select exam</option>
            <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
        </select>
        <select v-model="classId" class="input w-auto" :disabled="!examId" @change="onClass">
            <option value="">Class</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
    </div>

    <div v-if="students.length" class="card overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="w-12 px-4 py-3">
                        <input type="checkbox" :checked="allSelected" @change="toggleAll">
                    </th>
                    <th class="px-4 py-3">Roll</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Section</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="s in students" :key="s.id">
                    <td class="px-4 py-3">
                        <input v-model="selected" type="checkbox" :value="s.id">
                    </td>
                    <td class="px-4 py-3">{{ s.roll_no ?? '—' }}</td>
                    <td class="px-4 py-3 font-semibold">{{ s.name }}</td>
                    <td class="px-4 py-3">{{ s.student_uid }}</td>
                    <td class="px-4 py-3">{{ s.section_name || '—' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-else-if="examId" class="text-sm text-slate-500">No active students in this class.</p>
    <p v-else class="text-sm text-slate-500">Pick an exam to load students.</p>
</template>
