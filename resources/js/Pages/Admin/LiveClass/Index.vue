<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2, Video } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate } from '../../../Utils/format';

const props = defineProps({
    filters: { type: Object, required: true },
    classes: { type: Array, default: () => [] },
    lookups: { type: Object, required: true },
    zoom_configured: { type: Boolean, default: false },
    timezone: { type: String, default: 'Asia/Dhaka' },
});

const classId = ref(props.filters.class_id ?? '');
watch(classId, () => router.get('/live-class', { class_id: classId.value || undefined }, { preserveState: true, replace: true }));

const form = useForm({
    title: '',
    school_class_id: props.filters.class_id || '',
    section_id: '',
    subject_id: '',
    date: new Date().toISOString().slice(0, 10),
    starts_at: '10:00',
    ends_at: '10:40',
    provider: props.zoom_configured ? 'zoom' : 'manual',
    join_url: '',
    meeting_password: '',
    remarks: '',
});

const sections = computed(() => props.lookups.sections.filter((s) => !form.school_class_id || s.parent === Number(form.school_class_id)));
const subjects = computed(() => props.lookups.subjects.filter((s) => !form.school_class_id || !s.parent || s.parent === Number(form.school_class_id)));

watch(
    () => form.school_class_id,
    () => {
        form.section_id = '';
        form.subject_id = '';
    },
);

function submit() {
    form.post('/live-class', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'join_url', 'meeting_password', 'remarks', 'subject_id');
        },
    });
}

function remove(id) {
    if (!confirm('Delete this live class?')) return;
    router.delete(`/live-class/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Live class" />
    <PageHeader title="Live class (Zoom)" :subtitle="`Create Zoom meetings for classes. Timezone: ${timezone}.`">
        <template #actions>
            <Link href="/settings/zoom" class="btn btn-secondary">Zoom API</Link>
        </template>
    </PageHeader>

    <div
        class="mb-5 rounded-xl px-4 py-3 text-sm"
        :class="zoom_configured ? 'bg-emerald-500/10 text-emerald-800 dark:text-emerald-200' : 'bg-amber-500/10 text-amber-800 dark:text-amber-200'"
    >
        <p v-if="zoom_configured" class="font-semibold">Zoom API connected — choose “Create with Zoom API” to generate a meeting automatically.</p>
        <p v-else class="font-semibold">
            Zoom API not configured.
            <Link href="/settings/zoom" class="underline">Add credentials</Link>
            or paste a manual join link.
        </p>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
        <form class="card space-y-3 p-5" @submit.prevent="submit">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white"><Plus class="size-4" /> New live class</h2>

            <div>
                <label class="label">Title</label>
                <input v-model="form.title" type="text" class="input" placeholder="e.g. Math revision class" required />
                <p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Class</label>
                    <select v-model="form.school_class_id" class="input" required>
                        <option value="">Select class</option>
                        <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                    </select>
                    <p v-if="form.errors.school_class_id" class="field-error">{{ form.errors.school_class_id }}</p>
                </div>
                <div>
                    <label class="label">Section (optional)</label>
                    <select v-model="form.section_id" class="input">
                        <option value="">All sections</option>
                        <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="label">Subject (optional)</label>
                <select v-model="form.subject_id" class="input">
                    <option value="">—</option>
                    <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="label">Date</label>
                    <input v-model="form.date" type="date" class="input" required />
                </div>
                <div>
                    <label class="label">Start</label>
                    <input v-model="form.starts_at" type="time" class="input" required />
                </div>
                <div>
                    <label class="label">End</label>
                    <input v-model="form.ends_at" type="time" class="input" required />
                </div>
            </div>

            <div>
                <label class="label">Meeting source</label>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        class="btn"
                        :class="form.provider === 'zoom' ? 'btn-primary' : 'btn-secondary'"
                        :disabled="!zoom_configured"
                        @click="form.provider = 'zoom'"
                    >
                        Create with Zoom API
                    </button>
                    <button type="button" class="btn" :class="form.provider === 'manual' ? 'btn-primary' : 'btn-secondary'" @click="form.provider = 'manual'">
                        Manual join link
                    </button>
                </div>
                <p v-if="form.errors.provider" class="field-error">{{ form.errors.provider }}</p>
            </div>

            <div v-if="form.provider === 'manual'">
                <label class="label">Join URL</label>
                <input v-model="form.join_url" type="url" class="input" placeholder="https://zoom.us/j/…" required />
                <p v-if="form.errors.join_url" class="field-error">{{ form.errors.join_url }}</p>
            </div>

            <div>
                <label class="label">Meeting password (optional)</label>
                <input v-model="form.meeting_password" type="text" class="input" maxlength="20" placeholder="Optional" />
            </div>

            <div>
                <label class="label">Remarks</label>
                <textarea v-model="form.remarks" class="input min-h-20" rows="2" placeholder="Notes for students…" />
            </div>

            <div class="flex justify-end">
                <button class="btn btn-primary" :disabled="form.processing"><Video class="size-4" /> Save live class</button>
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-white/5">
                <h2 class="font-semibold text-slate-900 dark:text-white">Scheduled classes</h2>
                <select v-model="classId" class="input w-auto">
                    <option value="">All classes</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase dark:bg-white/5">
                        <tr>
                            <th class="px-3 py-2.5">Class</th>
                            <th class="px-3 py-2.5">When</th>
                            <th class="px-3 py-2.5">Links</th>
                            <th class="px-3 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="c in classes" :key="c.id" class="border-t border-slate-100 dark:border-white/5">
                            <td class="px-3 py-3 align-top">
                                <p class="font-semibold text-slate-900 dark:text-white">{{ c.title }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ c.class_name }}{{ c.section_name ? ` · ${c.section_name}` : '' }}
                                    <span v-if="c.subject"> · {{ c.subject }}</span>
                                </p>
                                <p v-if="c.meeting_id" class="mt-0.5 font-mono text-[11px] text-slate-400">ID {{ c.meeting_id }}</p>
                            </td>
                            <td class="px-3 py-3 align-top whitespace-nowrap">
                                <p class="font-medium">{{ formatDate(c.date) }}</p>
                                <p class="text-xs text-slate-500">{{ c.starts_at }}–{{ c.ends_at }}</p>
                                <p class="text-[11px] text-slate-400">{{ c.provider === 'zoom' ? 'Zoom API' : 'Manual' }}</p>
                            </td>
                            <td class="px-3 py-3 align-top">
                                <div class="flex flex-col gap-1">
                                    <a :href="c.join_url" target="_blank" rel="noopener" class="text-xs font-semibold text-brand-600 hover:underline">Student join</a>
                                    <a v-if="c.start_url" :href="c.start_url" target="_blank" rel="noopener" class="text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-300">Host start</a>
                                    <span v-if="c.meeting_password" class="text-[11px] text-slate-500">Pass: {{ c.meeting_password }}</span>
                                </div>
                            </td>
                            <td class="px-3 py-3 align-top">
                                <button type="button" class="btn-ghost text-rose-600" title="Delete" @click="remove(c.id)">
                                    <Trash2 class="size-4" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="!classes.length">
                            <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-400">No live classes yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
