<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Calculator, GraduationCap, LoaderCircle, Pencil, Plus, Save, ShieldCheck, Trash2, UserRound, Users } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import PasswordInput from '../../../Components/PasswordInput.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import { formatDate } from '../../../Utils/format';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    users: { type: Array, required: true },
    roles: { type: Array, required: true },
    branches: { type: Array, default: () => [] },
    custom_roles: { type: Array, default: () => [] },
    counts: { type: Object, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();

const roleOptions = [
    { value: 'admin', label: 'Admin', hint: 'Full access, including settings and accounts.', icon: ShieldCheck, badge: 'bg-brand-500/10 text-brand-700 ring-brand-500/20 dark:text-brand-300' },
    { value: 'teacher', label: 'Teacher', hint: 'Can view students.', icon: GraduationCap, badge: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300' },
    { value: 'accountant', label: 'Accountant', hint: 'Can view students; fees and accounts.', icon: Calculator, badge: 'bg-amber-500/10 text-amber-700 ring-amber-500/20 dark:text-amber-300' },
    { value: 'staff', label: 'Staff', hint: 'Basic panel access only.', icon: UserRound, badge: 'bg-slate-500/10 text-slate-600 ring-slate-500/20 dark:text-slate-300' },
];

const roleMeta = (role) => roleOptions.find((o) => o.value === role) ?? roleOptions[3];

const summary = computed(() => roleOptions.map((o) => `${props.counts[o.value] ?? 0} ${o.label.toLowerCase()}`).join(' · '));

const showForm = ref(false);
const editing = ref(null); // the user being edited, or null when creating

const form = useForm({ name: '', email: '', role: 'staff', custom_role_id: '', branch_id: '', password: '', password_confirmation: '' });

const title = computed(() => (editing.value ? 'Edit account' : 'Add account'));

function guard() {
    if (network.online) return true;
    toast.info('Managing accounts needs an internet connection.');
    return false;
}

function openNew() {
    if (!guard()) return;
    editing.value = null;
    form.reset();
    form.clearErrors();
    showForm.value = true;
}

function openEdit(user) {
    if (!guard()) return;
    editing.value = user;
    form.clearErrors();
    form.defaults({
        name: user.name,
        email: user.email,
        role: user.role,
        custom_role_id: user.custom_role_id || '',
        branch_id: user.branch_id || '',
        password: '',
        password_confirmation: '',
    });
    form.reset();
    showForm.value = true;
}

function closeForm() {
    showForm.value = false;
}

function submit() {
    if (!guard()) return;

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            closeForm();
            form.reset();
        },
        onError: () => form.reset('password', 'password_confirmation'),
    };

    if (editing.value) form.put(`/staff/${editing.value.id}`, options);
    else form.post('/staff', options);
}

function remove(user) {
    if (!guard()) return;
    const message = `Delete ${user.name}'s account?\n\nTheir entries will be deleted too. This cannot be undone.`;
    if (window.confirm(message)) router.delete(`/staff/${user.id}`, { preserveScroll: true });
}

const initials = (name) =>
    name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p[0].toUpperCase())
        .join('');
</script>

<template>
    <Head title="Staff" />

    <PageHeader title="Staff" :subtitle="summary">
        <template #actions>
            <button type="button" class="btn btn-primary" @click="openNew"><Plus class="size-[18px]" /> Add account</button>
        </template>
    </PageHeader>

    <div class="card overflow-hidden">
        <EmptyState v-if="users.length === 0" :icon="Users" title="No accounts yet" description="Add your first staff member." />

        <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="user in users" :key="user.id" class="flex items-center gap-3 px-4 py-3.5 sm:gap-4 sm:px-5">
                <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.name" class="size-11 shrink-0 rounded-full object-cover" />
                <span v-else class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-brand-500 to-violet-600 text-sm font-bold text-white">{{ initials(user.name) }}</span>

                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="truncate font-semibold text-slate-900 dark:text-white">{{ user.name }}</span>
                        <span v-if="user.is_you" class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">You</span>
                    </p>
                    <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ user.email }}</p>
                    <p class="text-xs text-slate-400">
                        Added {{ formatDate(user.created_at) }}
                        <span v-if="user.branch"> · {{ user.branch }}</span>
                        <span v-else> · All branches</span>
                        <span v-if="user.custom_role"> · Pack: {{ user.custom_role }}</span>
                    </p>
                </div>

                <span
                    class="inline-flex items-center gap-1.5 rounded-full px-2 py-1 text-xs font-semibold ring-1 sm:px-2.5"
                    :class="roleMeta(user.role).badge"
                >
                    <component :is="roleMeta(user.role).icon" class="size-3.5" />
                    {{ roleMeta(user.role).label }}
                </span>

                <div class="flex gap-1">
                    <button type="button" class="btn-icon size-9" :aria-label="`Edit ${user.name}`" @click="openEdit(user)"><Pencil class="size-[18px]" /></button>
                    <button v-if="!user.is_you" type="button" class="btn-icon size-9 hover:text-rose-600" :aria-label="`Delete ${user.name}`" @click="remove(user)"><Trash2 class="size-[18px]" /></button>
                </div>
            </li>
        </ul>
    </div>

    <Modal :show="showForm" :title="title" :description="editing ? 'Leave the password empty to keep the current one.' : 'They can sign in right away with this email and password.'" @close="closeForm">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <div class="grid grid-cols-2 gap-3">
                <FormField label="Full name" for="staff_name" :error="form.errors.name">
                    <input id="staff_name" v-model="form.name" type="text" maxlength="255" autocomplete="off" class="input" :class="{ 'input-error': form.errors.name }" />
                </FormField>

                <FormField label="Email" for="staff_email" :error="form.errors.email">
                    <input id="staff_email" v-model="form.email" type="email" autocomplete="off" class="input" :class="{ 'input-error': form.errors.email }" />
                </FormField>
            </div>

            <FormField label="Role" :error="form.errors.role">
                <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Role">
                    <button
                        v-for="option in roleOptions"
                        :key="option.value"
                        type="button"
                        role="radio"
                        :aria-checked="form.role === option.value"
                        class="flex cursor-pointer flex-col items-start gap-1 rounded-xl border p-3 text-left transition active:scale-[0.98]"
                        :class="form.role === option.value ? 'border-brand-500 bg-brand-500/10' : 'border-slate-200 hover:bg-slate-50 dark:border-white/10 dark:hover:bg-white/5'"
                        @click="form.role = option.value; if (option.value === 'admin') form.custom_role_id = ''"
                    >
                        <span class="flex items-center gap-1.5 text-sm font-semibold text-slate-900 dark:text-white"><component :is="option.icon" class="size-4" /> {{ option.label }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ option.hint }}</span>
                    </button>
                </div>
            </FormField>

            <div class="grid grid-cols-2 gap-3">
                <FormField v-if="form.role !== 'admin' && custom_roles.length" label="Permission pack (optional)" for="staff_custom_role" :error="form.errors.custom_role_id">
                    <select id="staff_custom_role" v-model="form.custom_role_id" class="input">
                        <option value="">Use {{ form.role }} defaults from Roles page</option>
                        <option v-for="r in custom_roles" :key="r.id" :value="r.id">{{ r.name }}</option>
                    </select>
                </FormField>

                <FormField label="Branch" for="staff_branch" :error="form.errors.branch_id" :class="form.role !== 'admin' && custom_roles.length ? '' : 'col-span-2'" hint="Assign this admin or user to one branch. Leave empty to allow every campus.">
                    <select id="staff_branch" v-model="form.branch_id" class="input">
                        <option value="">All branches</option>
                        <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }} ({{ b.code }})</option>
                    </select>
                </FormField>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <FormField :label="editing ? 'New password' : 'Password'" for="staff_password" :error="form.errors.password">
                    <PasswordInput id="staff_password" v-model="form.password" :icon="false" autocomplete="new-password" :invalid="!!form.errors.password" />
                </FormField>
                <FormField label="Confirm password" for="staff_password_confirmation">
                    <PasswordInput id="staff_password_confirmation" v-model="form.password_confirmation" :icon="false" autocomplete="new-password" />
                </FormField>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-2 sm:flex sm:justify-end">
                <button type="button" class="btn btn-secondary" @click="closeForm">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" />
                    {{ form.processing ? 'Saving…' : editing ? 'Save changes' : 'Create account' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
