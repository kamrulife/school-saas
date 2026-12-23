<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    roles: { type: Array, required: true },
    groups: { type: Object, required: true },
    all_keys: { type: Array, required: true },
});

const form = useForm({ name: '', slug: '', permissions: [] });
const editing = ref(null);
const edit = useForm({ name: '', slug: '', permissions: [] });

const groupEntries = computed(() => Object.entries(props.groups || {}));

function startEdit(role) {
    editing.value = role.id;
    edit.defaults({
        name: role.name,
        slug: role.slug,
        permissions: [...(role.permissions ?? [])],
    });
    edit.reset();
}

function toggleAll(targetForm, checked) {
    targetForm.permissions = checked ? [...props.all_keys] : [];
}

function toggleGroup(targetForm, keys, checked) {
    const set = new Set(targetForm.permissions);
    keys.forEach((k) => (checked ? set.add(k) : set.delete(k)));
    targetForm.permissions = [...set];
}

function groupChecked(targetForm, keys) {
    return keys.every((k) => targetForm.permissions.includes(k));
}
</script>

<template>
    <Head title="Roles" />
    <PageHeader
        title="Roles & permissions"
        subtitle="Choose which modules each role can open. System roles (Admin, Teacher, Accountant, Staff) control built-in accounts. Custom roles can be assigned on Staff."
    />

    <form
        class="card mb-5 space-y-4 p-5"
        @submit.prevent="form.post('/roles', { preserveScroll: true, onSuccess: () => form.reset() })"
    >
        <h3 class="font-semibold">Create custom role</h3>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label class="label">Name</label>
                <input v-model="form.name" type="text" class="input" required placeholder="Librarian" />
            </div>
            <div>
                <label class="label">Slug</label>
                <input v-model="form.slug" type="text" class="input" required placeholder="librarian" />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <p class="label mb-0">Permissions</p>
            <button type="button" class="btn btn-ghost text-xs" @click="toggleAll(form, true)">Select all</button>
            <button type="button" class="btn btn-ghost text-xs" @click="toggleAll(form, false)">Clear</button>
        </div>
        <div class="space-y-4">
            <div v-for="[group, items] in groupEntries" :key="group" class="rounded-xl border border-slate-200 p-3 dark:border-white/10">
                <label class="mb-2 flex items-center gap-2 text-sm font-semibold">
                    <input
                        type="checkbox"
                        class="size-4 accent-brand-600"
                        :checked="groupChecked(form, Object.keys(items))"
                        @change="toggleGroup(form, Object.keys(items), $event.target.checked)"
                    />
                    {{ group }}
                </label>
                <div class="flex flex-wrap gap-x-4 gap-y-2">
                    <label v-for="(label, key) in items" :key="key" class="inline-flex items-center gap-1.5 text-sm">
                        <input v-model="form.permissions" type="checkbox" :value="key" class="size-4 accent-brand-600" />
                        {{ label }}
                    </label>
                </div>
            </div>
        </div>
        <div class="flex justify-end">
            <button class="btn btn-primary" :disabled="form.processing">Add role</button>
        </div>
    </form>

    <ul class="grid gap-3">
        <li v-for="role in roles" :key="role.id" class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">
                        {{ role.name }}
                        <span
                            v-if="role.is_system"
                            class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-600 dark:bg-white/10 dark:text-slate-300"
                        >System</span>
                    </p>
                    <p class="text-xs text-slate-400">{{ role.slug }} · {{ (role.permissions || []).length }} permissions</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-ghost" @click="startEdit(role)">Edit</button>
                    <button
                        v-if="!role.is_system"
                        type="button"
                        class="btn btn-ghost text-rose-600"
                        @click="router.delete(`/roles/${role.id}`)"
                    >Delete</button>
                </div>
            </div>

            <form
                v-if="editing === role.id"
                class="mt-4 space-y-4"
                @submit.prevent="edit.put(`/roles/${role.id}`, { preserveScroll: true, onSuccess: () => (editing = null) })"
            >
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label">Name</label>
                        <input v-model="edit.name" type="text" class="input" required />
                    </div>
                    <div v-if="!role.is_system">
                        <label class="label">Slug</label>
                        <input v-model="edit.slug" type="text" class="input" required />
                    </div>
                </div>
                <p v-if="role.slug === 'admin'" class="text-xs text-slate-500">Admin always has every permission.</p>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" class="btn btn-ghost text-xs" @click="toggleAll(edit, true)">Select all</button>
                    <button type="button" class="btn btn-ghost text-xs" @click="toggleAll(edit, false)">Clear</button>
                </div>
                <div class="space-y-3">
                    <div v-for="[group, items] in groupEntries" :key="`e-${group}`" class="rounded-xl border border-slate-200 p-3 dark:border-white/10">
                        <label class="mb-2 flex items-center gap-2 text-sm font-semibold">
                            <input
                                type="checkbox"
                                class="size-4 accent-brand-600"
                                :checked="groupChecked(edit, Object.keys(items))"
                                @change="toggleGroup(edit, Object.keys(items), $event.target.checked)"
                            />
                            {{ group }}
                        </label>
                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                            <label v-for="(label, key) in items" :key="key" class="inline-flex items-center gap-1.5 text-sm">
                                <input v-model="edit.permissions" type="checkbox" :value="key" class="size-4 accent-brand-600" />
                                {{ label }}
                            </label>
                        </div>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button class="btn btn-primary" :disabled="edit.processing">Save</button>
                    <button type="button" class="btn btn-secondary" @click="editing = null">Cancel</button>
                </div>
            </form>
            <p v-else class="mt-2 text-sm text-slate-500">
                {{ (role.permissions || []).length ? `${role.permissions.length} modules enabled` : 'No modules' }}
            </p>
        </li>
        <li v-if="!roles.length" class="text-sm text-slate-400">No roles yet.</li>
    </ul>
</template>
