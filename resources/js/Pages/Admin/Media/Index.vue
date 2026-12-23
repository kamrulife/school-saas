<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Images, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    files: { type: Array, required: true },
    filters: { type: Object, required: true },
    meta: { type: Object, required: true },
    disks: { type: Array, required: true },
});

const disk = ref(props.filters.disk ?? '');
const q = ref(props.filters.q ?? '');
const selected = ref({});
const confirmId = ref('');

const flash = computed(() => usePage().props.flash?.success || '');

const selectedList = computed(() =>
    props.files.filter((f) => selected.value[f.id]).map((f) => ({ disk: f.disk, path: f.path })),
);

const allOnPageSelected = computed(() =>
    props.files.length > 0 && props.files.every((f) => selected.value[f.id]),
);

watch([disk, q], () => {
    router.get('/media', {
        disk: disk.value || undefined,
        q: q.value || undefined,
    }, { preserveState: true, replace: true });
});

function toggleAll() {
    if (allOnPageSelected.value) {
        selected.value = {};
        return;
    }
    const next = { ...selected.value };
    props.files.forEach((f) => { next[f.id] = true; });
    selected.value = next;
}

function formatSize(bytes) {
    if (!bytes) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function formatDate(iso) {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString();
    } catch {
        return iso;
    }
}

function goPage(page) {
    router.get('/media', {
        disk: disk.value || undefined,
        q: q.value || undefined,
        page,
    }, { preserveState: true, replace: true });
}

const delForm = useForm({ disk: '', path: '' });
const bulkForm = useForm({ files: [] });

function askDelete(file) {
    confirmId.value = file.id;
}

function cancelDelete() {
    confirmId.value = '';
}

function confirmDelete(file) {
    delForm.disk = file.disk;
    delForm.path = file.path;
    delForm.delete('/media', {
        preserveScroll: true,
        onSuccess: () => {
            confirmId.value = '';
            const next = { ...selected.value };
            delete next[file.id];
            selected.value = next;
        },
    });
}

function deleteSelected() {
    if (!selectedList.value.length) return;
    if (!window.confirm(`Delete ${selectedList.value.length} selected image(s)?`)) return;
    bulkForm.files = selectedList.value;
    bulkForm.post('/media/bulk-delete', {
        preserveScroll: true,
        onSuccess: () => { selected.value = {}; },
    });
}
</script>

<template>
    <Head title="Media" />
    <PageHeader title="Media" subtitle="All uploaded images across the school system. Delete unused files anytime.">
        <template #actions>
            <button
                v-if="selectedList.length"
                type="button"
                class="btn btn-danger"
                :disabled="bulkForm.processing"
                @click="deleteSelected"
            >
                <Trash2 class="size-4" />
                Delete selected ({{ selectedList.length }})
            </button>
        </template>
    </PageHeader>

    <p v-if="flash" class="mb-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800 dark:border-emerald-900/40 dark:bg-emerald-950/40 dark:text-emerald-200">
        {{ flash }}
    </p>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <select v-model="disk" class="input w-auto min-w-[160px]">
            <option value="">All folders</option>
            <option v-for="d in disks" :key="d.key" :value="d.key">{{ d.label }}</option>
        </select>
        <input v-model="q" type="search" class="input max-w-xs" placeholder="Search file name…">
        <button type="button" class="btn btn-secondary" @click="toggleAll">
            {{ allOnPageSelected ? 'Clear page' : 'Select page' }}
        </button>
        <span class="text-sm text-slate-500">
            {{ meta.from }}–{{ meta.to }} of {{ meta.total }}
        </span>
    </div>

    <div v-if="files.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
        <article
            v-for="file in files"
            :key="file.id"
            class="group relative overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900"
        >
            <label class="absolute top-2 left-2 z-10">
                <input v-model="selected[file.id]" type="checkbox" class="size-4 rounded border-slate-300">
            </label>
            <a :href="file.url" target="_blank" rel="noopener" class="block aspect-square bg-slate-100 dark:bg-slate-800">
                <img :src="file.url" :alt="file.name" class="h-full w-full object-contain p-2" loading="lazy">
            </a>
            <div class="space-y-1 border-t border-slate-100 p-2.5 dark:border-white/5">
                <p class="truncate text-xs font-semibold" :title="file.path">{{ file.name }}</p>
                <p class="truncate text-[11px] text-slate-500">{{ file.disk }} / {{ file.folder }}</p>
                <p class="text-[11px] text-slate-400">{{ formatSize(file.size) }} · {{ formatDate(file.modified_at) }}</p>
                <div class="flex gap-1 pt-1">
                    <button
                        v-if="confirmId !== file.id"
                        type="button"
                        class="btn btn-ghost !px-2 !py-1 text-xs text-rose-600"
                        @click="askDelete(file)"
                    >
                        <Trash2 class="size-3.5" />
                        Delete
                    </button>
                    <template v-else>
                        <button type="button" class="btn btn-danger !px-2 !py-1 text-xs" :disabled="delForm.processing" @click="confirmDelete(file)">Confirm</button>
                        <button type="button" class="btn btn-secondary !px-2 !py-1 text-xs" @click="cancelDelete">Cancel</button>
                    </template>
                </div>
            </div>
        </article>
    </div>

    <div v-else class="card flex flex-col items-center gap-3 px-6 py-16 text-center text-slate-500">
        <Images class="size-10 opacity-40" />
        <p>No uploaded images found{{ disk || q ? ' for this filter' : '' }}.</p>
    </div>

    <div v-if="meta.last_page > 1" class="mt-4 flex flex-wrap items-center justify-center gap-2">
        <button type="button" class="btn btn-secondary" :disabled="meta.from <= 1" @click="goPage(filters.page - 1)">Prev</button>
        <span class="text-sm text-slate-500">Page {{ filters.page }} / {{ meta.last_page }}</span>
        <button type="button" class="btn btn-secondary" :disabled="filters.page >= meta.last_page" @click="goPage(filters.page + 1)">Next</button>
    </div>
</template>
