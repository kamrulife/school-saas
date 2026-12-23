<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    filters: { type: Object, required: true },
    periods: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const classId = ref(props.filters.class_id ?? '');
const sectionId = ref(props.filters.section_id ?? '');
const days = [
    { v: 6, label: 'Saturday' },
    { v: 0, label: 'Sunday' },
    { v: 1, label: 'Monday' },
    { v: 2, label: 'Tuesday' },
    { v: 3, label: 'Wednesday' },
    { v: 4, label: 'Thursday' },
    { v: 5, label: 'Friday' },
];

watch([classId, sectionId], () => router.get('/timetable', { class_id: classId.value || undefined, section_id: sectionId.value || undefined }, { preserveState: true, replace: true }));

const sections = computed(() => props.lookups.sections.filter((s) => !classId.value || s.parent === Number(classId.value)));
const byDay = computed(() => days.map((d) => ({ ...d, items: props.periods.filter((p) => Number(p.day) === d.v) })));
</script>

<template>
    <Head title="Timetable" />
    <PageHeader title="Weekly timetable" subtitle="Live class links open in a new tab.">
        <template #actions>
            <Link href="/r/routines" class="btn btn-primary">Edit periods</Link>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <select v-model="classId" class="input w-auto">
            <option value="">Class</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
        <select v-model="sectionId" class="input w-auto">
            <option value="">Section</option>
            <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
        </select>
    </div>

    <div class="grid gap-3 md:grid-cols-2">
        <section v-for="day in byDay" :key="day.v" class="card p-4">
            <h3 class="mb-3 font-semibold">{{ day.label }}</h3>
            <ul class="space-y-2 text-sm">
                <li v-for="p in day.items" :key="p.id" class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-white/5">
                    <p class="font-medium">{{ p.starts_at }}–{{ p.ends_at }} · {{ p.subject }}</p>
                    <p class="text-xs text-slate-500">{{ [p.teacher, p.room, p.section].filter(Boolean).join(' · ') }}</p>
                    <a v-if="p.meeting_url" :href="p.meeting_url" target="_blank" rel="noopener" class="text-xs font-semibold text-brand-600">Join live class</a>
                </li>
                <li v-if="!day.items.length" class="text-slate-400">No periods</li>
            </ul>
        </section>
    </div>
</template>
