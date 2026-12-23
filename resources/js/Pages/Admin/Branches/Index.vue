<script setup>
import { reactive, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { useAdminLang } from '../../../Utils/adminLang';

const props = defineProps({
    branches: { type: Array, required: true },
    accounts: { type: Array, default: () => [] },
});

const { t } = useAdminLang();
const pick = reactive({});

function accountsFor(branchId) {
    return props.accounts.filter((account) => account.branch_id === branchId);
}

function assign(userId, branchId) {
    if (!userId) return;
    router.post('/branches/assign', { user_id: userId, branch_id: branchId || null }, {
        preserveScroll: true,
        onSuccess: () => {
            pick[branchId] = '';
        },
    });
}

const form = useForm({
    name: '',
    code: '',
    address: '',
    phone: '',
    email: '',
    is_active: true,
    is_default: false,
    sort_order: 0,
});

const editing = ref(null);
const edit = useForm({
    name: '',
    code: '',
    address: '',
    phone: '',
    email: '',
    is_active: true,
    is_default: false,
    sort_order: 0,
});

function startEdit(branch) {
    editing.value = branch.id;
    edit.defaults({
        name: branch.name,
        code: branch.code,
        address: branch.address || '',
        phone: branch.phone || '',
        email: branch.email || '',
        is_active: !!branch.is_active,
        is_default: !!branch.is_default,
        sort_order: branch.sort_order ?? 0,
    });
    edit.reset();
}
</script>

<template>
    <Head title="Branches" />
    <PageHeader
        title="Branches"
        subtitle="Manage campuses. Staff and students are filtered by the active branch in the top bar."
    />

    <form
        class="card mb-5 grid gap-3 p-5 sm:grid-cols-2"
        @submit.prevent="form.post('/branches', { preserveScroll: true, onSuccess: () => form.reset() })"
    >
        <h3 class="font-semibold sm:col-span-2">Add branch</h3>
        <div>
            <label class="label">Name</label>
            <input v-model="form.name" type="text" class="input" required placeholder="Girls Campus" />
        </div>
        <div>
            <label class="label">Code</label>
            <input v-model="form.code" type="text" class="input" required placeholder="GIRLS" />
        </div>
        <div class="sm:col-span-2">
            <label class="label">Address</label>
            <input v-model="form.address" type="text" class="input" placeholder="Optional" />
        </div>
        <div>
            <label class="label">Phone</label>
            <input v-model="form.phone" type="text" class="input" />
        </div>
        <div>
            <label class="label">Email</label>
            <input v-model="form.email" type="email" class="input" />
        </div>
        <label class="inline-flex items-center gap-2 text-sm">
            <input v-model="form.is_active" type="checkbox" class="size-4 accent-brand-600" /> Active
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
            <input v-model="form.is_default" type="checkbox" class="size-4 accent-brand-600" /> Default branch
        </label>
        <div class="flex justify-end sm:col-span-2">
            <button class="btn btn-primary" :disabled="form.processing">Add branch</button>
        </div>
    </form>

    <ul class="grid gap-3">
        <li v-for="branch in branches" :key="branch.id" class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">
                        {{ branch.name }}
                        <span class="ml-2 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-600 dark:bg-white/10 dark:text-slate-300">{{ branch.code }}</span>
                        <span
                            v-if="branch.is_default"
                            class="ml-1 rounded-full bg-brand-500/10 px-2 py-0.5 text-[10px] font-semibold uppercase text-brand-700 dark:text-brand-300"
                        >Default</span>
                        <span
                            v-if="!branch.is_active"
                            class="ml-1 rounded-full bg-rose-500/10 px-2 py-0.5 text-[10px] font-semibold uppercase text-rose-700"
                        >Inactive</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ branch.students_count }} students · {{ branch.staff_count }} staff
                        <span v-if="branch.address"> · {{ branch.address }}</span>
                    </p>
                    <div class="mt-3">
                        <p class="text-xs font-semibold text-slate-600">{{ t('Assigned accounts') }}</p>
                        <ul v-if="accountsFor(branch.id).length" class="mt-1 space-y-1">
                            <li v-for="account in accountsFor(branch.id)" :key="account.id" class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate">{{ account.name }} <span class="text-xs text-slate-400">{{ account.role }}</span></span>
                                <button type="button" class="text-xs font-semibold text-[#006A4E]" @click="assign(account.id, null)">{{ t('All campuses') }}</button>
                            </li>
                        </ul>
                        <p v-else class="mt-1 text-xs text-slate-400">{{ t('All campuses') }}</p>
                        <form class="mt-2 flex gap-2" @submit.prevent="assign(pick[branch.id], branch.id)">
                            <select v-model="pick[branch.id]" class="input h-9 text-sm">
                                <option value="">{{ t('Select account') }}</option>
                                <option v-for="account in accounts" :key="account.id" :value="account.id">{{ account.name }} ({{ account.role }})</option>
                            </select>
                            <button type="submit" class="btn btn-primary h-9 shrink-0 px-3">{{ t('Assign') }}</button>
                        </form>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-ghost" @click="startEdit(branch)">Edit</button>
                    <button
                        v-if="!branch.is_default"
                        type="button"
                        class="btn btn-ghost text-rose-600"
                        @click="router.delete(`/branches/${branch.id}`)"
                    >Delete</button>
                </div>
            </div>

            <form
                v-if="editing === branch.id"
                class="mt-4 grid gap-3 sm:grid-cols-2"
                @submit.prevent="edit.put(`/branches/${branch.id}`, { preserveScroll: true, onSuccess: () => (editing = null) })"
            >
                <div>
                    <label class="label">Name</label>
                    <input v-model="edit.name" type="text" class="input" required />
                </div>
                <div>
                    <label class="label">Code</label>
                    <input v-model="edit.code" type="text" class="input" required />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Address</label>
                    <input v-model="edit.address" type="text" class="input" />
                </div>
                <div>
                    <label class="label">Phone</label>
                    <input v-model="edit.phone" type="text" class="input" />
                </div>
                <div>
                    <label class="label">Email</label>
                    <input v-model="edit.email" type="email" class="input" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="edit.is_active" type="checkbox" class="size-4 accent-brand-600" /> Active
                </label>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input v-model="edit.is_default" type="checkbox" class="size-4 accent-brand-600" /> Default branch
                </label>
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <button type="button" class="btn btn-ghost" @click="editing = null">Cancel</button>
                    <button class="btn btn-primary" :disabled="edit.processing">Save</button>
                </div>
            </form>
        </li>
    </ul>
</template>
