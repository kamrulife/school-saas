<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    kind: { type: String, required: true },
    kinds: { type: Object, required: true },
    templates: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const templateId = ref(props.templates.find((t) => t.is_default)?.id ?? props.templates[0]?.id ?? '');
const selected = computed(() => props.templates.find((t) => String(t.id) === String(templateId.value)));
const studentId = ref('');
const classId = ref('');
const sectionId = ref('');
const examId = ref('');

watch(
    () => props.kind,
    () => {
        templateId.value = props.templates.find((t) => t.is_default)?.id ?? props.templates[0]?.id ?? '';
    },
);

const sections = computed(() => props.lookups.sections.filter((s) => !classId.value || s.parent === Number(classId.value)));
const needsExam = computed(() => props.kind === 'admit_card');

const href = computed(() => {
    const q = new URLSearchParams();
    if (templateId.value) q.set('template_id', templateId.value);
    if (studentId.value) q.set('student_id', studentId.value);
    else {
        if (classId.value) q.set('class_id', classId.value);
        if (sectionId.value) q.set('section_id', sectionId.value);
    }
    if (examId.value) q.set('exam_id', examId.value);
    return `/documents/print?${q.toString()}`;
});

function changeKind(kind) {
    router.get('/documents/generate', { kind }, { preserveState: false });
}
</script>

<template>
    <Head title="Generate documents" />
    <PageHeader title="Generate documents" subtitle="school1 format: HTML tags, background paper, photo, logo, signature and exam subject table.">
        <template #actions>
            <Link href="/documents" class="btn btn-secondary">Templates</Link>
            <Link :href="`/documents/create?kind=${kind}`" class="btn btn-secondary">New template</Link>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <button
            v-for="(label, key) in kinds"
            :key="key"
            type="button"
            class="btn"
            :class="kind === key ? 'btn-primary' : 'btn-secondary'"
            @click="changeKind(key)"
        >{{ label }}</button>
    </div>

    <form class="card mx-auto max-w-xl space-y-4 p-5">
        <div>
            <label class="label">Template</label>
            <select v-model="templateId" class="input">
                <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}{{ t.is_default ? ' (default)' : '' }}{{ t.has_background ? ' · background' : '' }}</option>
            </select>
            <img v-if="selected?.background_url" :src="selected.background_url" alt="" class="mt-3 w-full rounded-xl border border-slate-200 object-cover aspect-[297/210]" />
            <p v-else-if="templateId" class="mt-2 text-xs text-amber-700">No background on this template. Upload one from Document templates.</p>
            <p v-if="!templates.length" class="mt-2 text-sm text-rose-600">No template for this type. Create one first.</p>
        </div>
        <div v-if="needsExam">
            <label class="label">Exam</label>
            <select v-model="examId" class="input">
                <option value="">Select exam</option>
                <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
            </select>
        </div>
        <div>
            <label class="label">One student</label>
            <select v-model="studentId" class="input">
                <option value="">A whole class…</option>
                <option v-for="s in lookups.students" :key="s.id" :value="s.id">{{ s.label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Class</label>
            <select v-model="classId" class="input" :disabled="!!studentId">
                <option value="">All classes</option>
                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Section</label>
            <select v-model="sectionId" class="input" :disabled="!!studentId">
                <option value="">All sections</option>
                <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
            </select>
        </div>
        <a v-if="templateId && (!needsExam || examId)" :href="href" target="_blank" class="btn btn-primary">Generate &amp; print</a>
    </form>
</template>
