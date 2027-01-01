<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ChevronDown, Eye, EyeOff, LogIn, Pencil, CheckCircle2, Ban, Sparkles } from 'lucide-vue-next';
import PlatformLayout from '../../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });

const props = defineProps({
    schools: Object,
    packages: { type: Array, default: () => [] },
    filters: Object,
    showDemoLogin: { type: Boolean, default: true },
});

const selectedIds = ref([]);
const actionMenuOpen = ref(false);
const actionMenuRef = ref(null);
const editingSchool = ref(null);

const editForm = useForm({
    name: '',
    slug: '',
    custom_domain: '',
    package_id: '',
    status: 'active',
});

const schoolRows = computed(() => props.schools?.data ?? []);

const allSelected = computed({
    get: () => schoolRows.value.length > 0 && schoolRows.value.every((s) => selectedIds.value.includes(s.id)),
    set: (checked) => {
        selectedIds.value = checked ? schoolRows.value.map((s) => s.id) : [];
    },
});

const singleSelectedSchool = computed(() => {
    if (selectedIds.value.length !== 1) return null;
    return schoolRows.value.find((s) => s.id === selectedIds.value[0]) || null;
});

function toggleSelection(id) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((item) => item !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function closeMenuOnOutsideClick(event) {
    if (actionMenuRef.value && !actionMenuRef.value.contains(event.target)) {
        actionMenuOpen.value = false;
    }
}

onMounted(() => document.addEventListener('click', closeMenuOnOutsideClick));
onBeforeUnmount(() => document.removeEventListener('click', closeMenuOnOutsideClick));

function impersonateSelected() {
    if (!singleSelectedSchool.value) return;
    actionMenuOpen.value = false;
    router.post(`/platform/schools/${singleSelectedSchool.value.id}/impersonate`);
}

function openEditModal() {
    if (!singleSelectedSchool.value) return;
    const school = singleSelectedSchool.value;
    editingSchool.value = school;
    editForm.name = school.name || '';
    editForm.slug = school.slug || '';
    editForm.custom_domain = school.custom_domain || '';
    editForm.package_id = school.package_id ?? '';
    editForm.status = school.status || 'active';
    editForm.clearErrors();
    actionMenuOpen.value = false;
}

function closeEditModal() {
    editingSchool.value = null;
}

function submitEdit() {
    if (!editingSchool.value) return;
    editForm.put(`/platform/schools/${editingSchool.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingSchool.value = null;
        },
    });
}

function bulkUpdateStatus(status) {
    if (selectedIds.value.length === 0) return;
    actionMenuOpen.value = false;
    router.post(
        '/platform/schools/bulk-status',
        { ids: selectedIds.value, status },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
            },
        },
    );
}

function bulkMarkAsDemo() {
    if (selectedIds.value.length === 0) return;
    actionMenuOpen.value = false;
    router.post(
        '/platform/schools/bulk-demo',
        { ids: selectedIds.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
            },
        },
    );
}

function statusBadgeClass(status) {
    if (status === 'active') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
    if (status === 'trial') return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300';
    return 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';
}
</script>

<template>
    <Head title="Schools" />

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black">Schools</h1>
            <p v-if="selectedIds.length > 0" class="mt-0.5 text-xs text-slate-500">
                {{ selectedIds.length }} school(s) selected
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                role="switch"
                :aria-checked="showDemoLogin"
                class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                @click="router.post('/platform/schools/toggle-demo-login', {}, { preserveScroll: true })"
            >
                <span>Demo Login</span>
                <span
                    class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors duration-200"
                    :class="showDemoLogin ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                >
                    <span
                        class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200"
                        :class="showDemoLogin ? 'translate-x-4' : 'translate-x-0.5'"
                    />
                </span>
                <span
                    class="text-xs font-bold uppercase"
                    :class="showDemoLogin ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-slate-500'"
                >
                    {{ showDemoLogin ? 'ON' : 'OFF' }}
                </span>
            </button>

            <div ref="actionMenuRef" class="relative">
            <button
                type="button"
                :disabled="selectedIds.length === 0"
                class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-100"
                @click="actionMenuOpen = !actionMenuOpen"
            >
                <span>Actions</span>
                <span v-if="selectedIds.length > 0" class="rounded-full bg-white/20 px-1.5 py-0.5 text-xs dark:bg-slate-900/15">
                    {{ selectedIds.length }}
                </span>
                <ChevronDown class="h-4 w-4" />
            </button>

            <div
                v-if="actionMenuOpen"
                class="absolute right-0 z-30 mt-2 w-48 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-900"
            >
                <button
                    type="button"
                    :disabled="!singleSelectedSchool"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-800"
                    @click="impersonateSelected"
                >
                    <LogIn class="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                    <span>Login</span>
                </button>
                <button
                    type="button"
                    :disabled="!singleSelectedSchool"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:text-slate-200 dark:hover:bg-slate-800"
                    @click="openEditModal"
                >
                    <Pencil class="h-4 w-4 text-sky-600 dark:text-sky-400" />
                    <span>Edit</span>
                </button>
                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                <button
                    type="button"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950/40"
                    @click="bulkUpdateStatus('active')"
                >
                    <CheckCircle2 class="h-4 w-4" />
                    <span>Activate</span>
                </button>
                <button
                    type="button"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-amber-700 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-950/40"
                    @click="bulkUpdateStatus('suspended')"
                >
                    <Ban class="h-4 w-4" />
                    <span>Suspend</span>
                </button>
                <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                <button
                    type="button"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-indigo-700 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-950/40"
                    @click="bulkMarkAsDemo"
                >
                    <Sparkles class="h-4 w-4" />
                    <span>Demo</span>
                </button>
            </div>
        </div>
        </div>
    </div>

    <!-- Desktop Table -->
    <div class="mt-6 hidden overflow-x-auto rounded-2xl bg-white shadow-sm md:block dark:bg-slate-900">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase text-slate-500 dark:border-white/10">
                <tr>
                    <th class="px-4 py-3">
                        <label class="inline-flex cursor-pointer items-center gap-2.5">
                            <input
                                v-model="allSelected"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500 dark:border-slate-600 dark:bg-slate-800"
                            />
                            <span>Name</span>
                        </label>
                    </th>
                    <th class="px-3 py-3">Slug</th>
                    <th class="px-3 py-3">Package</th>
                    <th class="px-3 py-3">Domain</th>
                    <th class="px-3 py-3">Students</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="s in schoolRows"
                    :key="s.id"
                    class="border-b border-slate-100 transition hover:bg-slate-50/70 dark:border-white/5 dark:hover:bg-white/[0.02]"
                >
                    <td class="px-4 py-3 font-semibold">
                        <label class="inline-flex cursor-pointer items-center gap-2.5">
                            <input
                                type="checkbox"
                                :checked="selectedIds.includes(s.id)"
                                class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500 dark:border-slate-600 dark:bg-slate-800"
                                @change="toggleSelection(s.id)"
                            />
                            <span>{{ s.name }}</span>
                            <span
                                v-if="s.is_demo"
                                class="inline-flex items-center rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                            >
                                Demo
                            </span>
                        </label>
                    </td>
                    <td class="px-3 py-3 text-slate-600 dark:text-slate-300">{{ s.slug }}</td>
                    <td class="px-3 py-3 text-slate-600 dark:text-slate-300">{{ s.package?.name || '—' }}</td>
                    <td class="px-3 py-3 text-slate-600 dark:text-slate-300">{{ s.custom_domain || '—' }}</td>
                    <td class="px-3 py-3 font-semibold tabular-nums">{{ s.students_count ?? 0 }}</td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusBadgeClass(s.status)">
                            {{ s.status }}
                        </span>
                    </td>
                </tr>
                <tr v-if="schoolRows.length === 0">
                    <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500">No schools found.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card List -->
    <div class="mt-5 space-y-3 md:hidden">
        <div class="flex items-center justify-between rounded-xl bg-white px-3.5 py-2.5 shadow-sm dark:bg-slate-900">
            <label class="inline-flex cursor-pointer items-center gap-2.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <input
                    v-model="allSelected"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500 dark:border-slate-600 dark:bg-slate-800"
                />
                <span>Select All</span>
            </label>
            <span class="text-xs text-slate-400">{{ schoolRows.length }} schools</span>
        </div>

        <div
            v-for="s in schoolRows"
            :key="s.id"
            class="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900"
        >
            <div class="flex items-start justify-between gap-2">
                <label class="flex min-w-0 cursor-pointer items-start gap-2.5">
                    <input
                        type="checkbox"
                        :checked="selectedIds.includes(s.id)"
                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-slate-900 focus:ring-slate-500 dark:border-slate-600 dark:bg-slate-800"
                        @change="toggleSelection(s.id)"
                    />
                    <span class="truncate font-semibold text-slate-900 dark:text-white">{{ s.name }}</span>
                    <span
                        v-if="s.is_demo"
                        class="inline-flex shrink-0 items-center rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                    >
                        Demo
                    </span>
                </label>
                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusBadgeClass(s.status)">
                    {{ s.status }}
                </span>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs dark:border-white/5">
                <div class="min-w-0">
                    <div class="text-slate-400">Slug</div>
                    <div class="truncate font-medium text-slate-700 dark:text-slate-200">{{ s.slug }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-slate-400">Students</div>
                    <div class="font-semibold tabular-nums text-slate-900 dark:text-white">{{ s.students_count ?? 0 }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-slate-400">Package</div>
                    <div class="truncate font-medium text-slate-700 dark:text-slate-200">{{ s.package?.name || '—' }}</div>
                </div>
                <div class="min-w-0">
                    <div class="text-slate-400">Domain</div>
                    <div class="truncate font-medium text-slate-700 dark:text-slate-200">{{ s.custom_domain || '—' }}</div>
                </div>
            </div>
        </div>

        <div v-if="schoolRows.length === 0" class="rounded-2xl bg-white p-6 text-center text-sm text-slate-500 shadow-sm dark:bg-slate-900">
            No schools found.
        </div>
    </div>

    <!-- Edit School Modal -->
    <div v-if="editingSchool" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-slate-900">
            <h2 class="text-lg font-bold">Edit School</h2>
            <form class="mt-4 space-y-4" @submit.prevent="submitEdit">
                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-500">Name</label>
                    <input
                        v-model="editForm.name"
                        type="text"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                    />
                    <p v-if="editForm.errors.name" class="mt-1 text-xs text-rose-600">{{ editForm.errors.name }}</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-500">Slug</label>
                    <input
                        v-model="editForm.slug"
                        type="text"
                        required
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                    />
                    <p v-if="editForm.errors.slug" class="mt-1 text-xs text-rose-600">{{ editForm.errors.slug }}</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase text-slate-500">Custom Domain</label>
                    <input
                        v-model="editForm.custom_domain"
                        type="text"
                        placeholder="example.com"
                        class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                    />
                    <p v-if="editForm.errors.custom_domain" class="mt-1 text-xs text-rose-600">{{ editForm.errors.custom_domain }}</p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500">Package</label>
                        <select
                            v-model="editForm.package_id"
                            class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                        >
                            <option value="">None</option>
                            <option v-for="pkg in packages" :key="pkg.id" :value="pkg.id">{{ pkg.name }}</option>
                        </select>
                        <p v-if="editForm.errors.package_id" class="mt-1 text-xs text-rose-600">{{ editForm.errors.package_id }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-500">Status</label>
                        <select
                            v-model="editForm.status"
                            class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"
                        >
                            <option value="active">Active</option>
                            <option value="trial">Trial</option>
                            <option value="suspended">Suspended</option>
                        </select>
                        <p v-if="editForm.errors.status" class="mt-1 text-xs text-rose-600">{{ editForm.errors.status }}</p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        @click="closeEditModal"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        :disabled="editForm.processing"
                        class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-50 dark:bg-white dark:text-slate-900"
                    >
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
