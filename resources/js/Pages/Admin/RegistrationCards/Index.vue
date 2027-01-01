<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Settings2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { useAdminLang } from '../../../Utils/adminLang';

const props = defineProps({
    filters: { type: Object, required: true },
    students: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const { t } = useAdminLang();
const sessionId = ref(props.filters.session_id ? Number(props.filters.session_id) : '');
const classId = ref(props.filters.class_id ? Number(props.filters.class_id) : '');
const sectionId = ref(props.filters.section_id ? Number(props.filters.section_id) : '');
const selected = ref([]);

watch(() => [props.filters.session_id, props.filters.class_id, props.filters.section_id, props.students], () => {
    sessionId.value = props.filters.session_id ? Number(props.filters.session_id) : '';
    classId.value = props.filters.class_id ? Number(props.filters.class_id) : '';
    sectionId.value = props.filters.section_id ? Number(props.filters.section_id) : '';
    selected.value = [];
});

const sections = computed(() => (props.lookups.sections || []).filter((s) => !classId.value || s.parent === classId.value));
const allSelected = computed(() => props.students.length > 0 && selected.value.length === props.students.length);
const ready = computed(() => Boolean(sessionId.value && classId.value));

function load() {
    router.get('/registration-cards', {
        session_id: sessionId.value || undefined,
        class_id: classId.value || undefined,
        section_id: sectionId.value || undefined,
    }, { preserveState: true, replace: true });
}

function onClass() {
    sectionId.value = '';
    load();
}

function toggleAll(event) {
    selected.value = event.target.checked ? props.students.map((s) => s.id) : [];
}

function printHref(ids) {
    const params = new URLSearchParams();
    if (sessionId.value) params.set('session_id', String(sessionId.value));
    if (classId.value) params.set('class_id', String(classId.value));
    if (sectionId.value) params.set('section_id', String(sectionId.value));
    if (ids?.length) params.set('ids', ids.join(','));
    return `/print/registration-cards?${params.toString()}`;
}
</script>

<template>
    <Head title="Registration Card" />
    <PageHeader title="Registration Card" subtitle="Print a board registration card for the class.">
        <template #actions>
            <Link href="/settings/admit-card" class="btn btn-secondary">
                <Settings2 class="size-4" />
                {{ t('Settings') }}
            </Link>
            <a v-if="ready && students.length" :href="printHref()" target="_blank" class="btn btn-secondary">{{ t('Print whole class') }}</a>
            <a v-if="ready && selected.length" :href="printHref(selected)" target="_blank" class="btn btn-primary">{{ t('Print selected') }} ({{ selected.length }})</a>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <select v-model="sessionId" class="input w-auto" @change="load">
            <option value="">{{ t('Select session') }}</option>
            <option v-for="s in lookups.sessions" :key="s.id" :value="s.id">{{ s.label }}</option>
        </select>
        <select v-model="classId" class="input w-auto" @change="onClass">
            <option value="">{{ t('Class') }}</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
        <select v-model="sectionId" class="input w-auto" :disabled="!classId" @change="load">
            <option value="">{{ t('All sections') }}</option>
            <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short || s.label }}</option>
        </select>
    </div>

    <div v-if="students.length" class="card overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="w-12 px-4 py-3">
                        <input type="checkbox" :checked="allSelected" @change="toggleAll">
                    </th>
                    <th class="px-4 py-3">{{ t('Roll') }}</th>
                    <th class="px-4 py-3">{{ t('Student') }}</th>
                    <th class="px-4 py-3">{{ t('ID') }}</th>
                    <th class="px-4 py-3">{{ t('Section') }}</th>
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
    <p v-else-if="ready" class="text-sm text-slate-500">{{ t('No active students in this class.') }}</p>
    <p v-else class="text-sm text-slate-500">{{ t('Pick a session and class to load students.') }}</p>
</template>
