<script setup>
import { computed, ref, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { useAdminLang } from '../../../Utils/adminLang';

const STYLES = {
    plan1: { title: 'Student seat plan 1', cols: 5, rows: 6 },
    plan2: { title: 'Seat arrangement 2', cols: 4, rows: 8 },
    small: { title: 'Small seat plan', cols: 8, rows: 12 },
    'plan1-bn': { title: 'Seat plan (Bangla)', cols: 5, rows: 6 },
    'plan2-bn': { title: 'Seat plan 2 (Bangla)', cols: 4, rows: 8 },
    'small-bn': { title: 'Small seat plan (Bangla)', cols: 8, rows: 12 },
    token: { title: 'Seat token', cols: 5, rows: 6 },
};

const props = defineProps({ lookups: { type: Object, required: true } });
const page = usePage();
const { t } = useAdminLang();

function queryStyle() {
    return new URLSearchParams(String(page.url).split('?')[1] || '').get('style') || 'plan1';
}

const isToken = computed(() => queryStyle() === 'token');
const pageTitle = computed(() => (isToken.value ? 'Seat token' : 'Seat plan'));
const layout = ref(STYLES[queryStyle()] && queryStyle() !== 'token' ? queryStyle() : 'plan1');
const layouts = [
    { id: 'plan1', label: 'Student seat plan 1' },
    { id: 'plan2', label: 'Seat arrangement 2' },
    { id: 'small', label: 'Small seat plan' },
    { id: 'plan1-bn', label: 'Seat plan (Bangla)' },
    { id: 'plan2-bn', label: 'Seat plan 2 (Bangla)' },
    { id: 'small-bn', label: 'Small seat plan (Bangla)' },
];

const examId = ref('');
const classIds = ref([]);
const rooms = ref([]);
const roomDraft = ref('');
const cols = ref(5);
const rows = ref(6);

watch(layout, (value) => {
    const preset = STYLES[value] || STYLES.plan1;
    cols.value = preset.cols;
    rows.value = preset.rows;
}, { immediate: true });

const capacity = computed(() => Math.max(1, Number(cols.value) || 1) * Math.max(1, Number(rows.value) || 1));

const knownRooms = computed(() => props.lookups.rooms || []);

function toggleClass(id) {
    const n = Number(id);
    if (classIds.value.includes(n)) {
        classIds.value = classIds.value.filter((x) => x !== n);
    } else {
        classIds.value = [...classIds.value, n];
    }
}

function toggleKnownRoom(name) {
    if (rooms.value.includes(name)) {
        rooms.value = rooms.value.filter((r) => r !== name);
    } else {
        rooms.value = [...rooms.value, name];
    }
}

function addRoom() {
    const name = roomDraft.value.trim();
    if (!name) return;
    if (!rooms.value.includes(name)) {
        rooms.value = [...rooms.value, name];
    }
    roomDraft.value = '';
}

function removeRoom(name) {
    rooms.value = rooms.value.filter((r) => r !== name);
}

const printHref = computed(() => {
    if (!examId.value || !rooms.value.length) return '';
    const q = new URLSearchParams();
    if (classIds.value.length) q.set('class_ids', classIds.value.join(','));
    q.set('rooms', rooms.value.join(','));
    q.set('cols', String(Math.min(10, Math.max(2, Number(cols.value) || 5))));
    q.set('rows', String(Math.min(14, Math.max(2, Number(rows.value) || 6))));
    q.set('style', isToken.value ? 'plan1' : layout.value);
    if (isToken.value) q.set('token', '1');
    return `/print/seat-plan/${examId.value}?${q.toString()}`;
});
</script>

<template>
    <Head :title="t(pageTitle)" />
    <PageHeader
        :title="pageTitle"
        :subtitle="isToken
            ? 'Print a card for each seat. The card shows name, roll, class and place.'
            : 'Select multiple classes and rooms — each room prints as its own A4 chart.'"
    />

    <form class="card mx-auto max-w-2xl space-y-5 p-5" @submit.prevent>
        <div v-if="!isToken">
            <label class="label">{{ t('Layout') }}</label>
            <select v-model="layout" class="input">
                <option v-for="item in layouts" :key="item.id" :value="item.id">{{ t(item.label) }}</option>
            </select>
        </div>

        <div>
            <label class="label">Exam</label>
            <select v-model="examId" class="input">
                <option value="">Select</option>
                <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
            </select>
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between gap-2">
                <label class="label mb-0">Classes</label>
                <button
                    type="button"
                    class="text-xs font-medium text-brand-700 hover:underline"
                    @click="classIds = lookups.classes.map((c) => c.id)"
                >Select all</button>
            </div>
            <div class="grid max-h-48 grid-cols-2 gap-2 overflow-y-auto rounded-lg border border-slate-200 p-3 sm:grid-cols-3 dark:border-white/10">
                <label
                    v-for="c in lookups.classes"
                    :key="c.id"
                    class="flex cursor-pointer items-center gap-2 text-sm"
                >
                    <input
                        type="checkbox"
                        class="size-4 accent-brand-600"
                        :checked="classIds.includes(c.id)"
                        @change="toggleClass(c.id)"
                    >
                    {{ c.label }}
                </label>
            </div>
            <p class="mt-1 text-xs text-slate-500">Leave empty to use the exam’s default class (or all session students).</p>
        </div>

        <div>
            <label class="label">Rooms</label>
            <div v-if="knownRooms.length" class="mb-3 grid max-h-40 grid-cols-2 gap-2 overflow-y-auto rounded-lg border border-slate-200 p-3 sm:grid-cols-3 dark:border-white/10">
                <label
                    v-for="r in knownRooms"
                    :key="r"
                    class="flex cursor-pointer items-center gap-2 text-sm"
                >
                    <input
                        type="checkbox"
                        class="size-4 accent-brand-600"
                        :checked="rooms.includes(r)"
                        @change="toggleKnownRoom(r)"
                    >
                    {{ r }}
                </label>
            </div>
            <div class="flex gap-2">
                <input
                    v-model="roomDraft"
                    class="input"
                    placeholder="Add room name (e.g. Hall-A)"
                    @keydown.enter.prevent="addRoom"
                >
                <button type="button" class="btn btn-secondary shrink-0" @click="addRoom">Add</button>
            </div>
            <div v-if="rooms.length" class="mt-3 flex flex-wrap gap-2">
                <span
                    v-for="(r, i) in rooms"
                    :key="r"
                    class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-sm dark:bg-white/10"
                >
                    <span class="text-xs text-slate-500">{{ i + 1 }}.</span>
                    {{ r }}
                    <button type="button" class="text-slate-400 hover:text-rose-600" @click="removeRoom(r)">×</button>
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Room order = fill order. Students go room 1, then 2, and so on.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label">Columns</label>
                <input v-model.number="cols" type="number" min="2" max="10" class="input">
            </div>
            <div>
                <label class="label">Rows</label>
                <input v-model.number="rows" type="number" min="2" max="14" class="input">
            </div>
        </div>
        <p class="text-xs text-slate-500">
            <strong>{{ capacity }}</strong> seats per room ·
            <strong>{{ rooms.length || 0 }}</strong> room(s) selected ·
            total capacity <strong>{{ capacity * (rooms.length || 0) }}</strong>
        </p>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <a
                v-if="printHref"
                :href="printHref"
                target="_blank"
                class="btn btn-primary"
            >{{ t(isToken ? 'Generate seat token' : 'Generate seat plan') }}</a>
            <button
                v-if="!printHref"
                type="button"
                class="btn btn-primary opacity-50"
                disabled
            >{{ t(isToken ? 'Generate seat token' : 'Generate seat plan') }}</button>
            <p v-if="!examId" class="text-sm text-amber-700">Select an exam first.</p>
            <p v-else-if="!rooms.length" class="text-sm text-amber-700">Add at least one room.</p>
        </div>
    </form>
</template>
