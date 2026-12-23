<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import PlatformLayout from '../../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });
defineProps({ packages: Array });

const form = useForm({
    name: '', slug: '', description: '', price: 0, billing_period: 'yearly',
    max_students: null, max_branches: null, features: [], is_active: true, sort_order: 0,
});

const editing = ref(null);

function startEdit(p) {
    editing.value = p.id;
    form.name = p.name; form.slug = p.slug; form.description = p.description || '';
    form.price = p.price; form.billing_period = p.billing_period;
    form.max_students = p.max_students; form.max_branches = p.max_branches;
    form.features = p.features || []; form.is_active = !!p.is_active; form.sort_order = p.sort_order;
}

function save() {
    if (editing.value) {
        form.put(`/platform/packages/${editing.value}`, { onSuccess: () => { editing.value = null; form.reset(); } });
    } else {
        form.post('/platform/packages', { onSuccess: () => form.reset() });
    }
}
</script>

<template>
    <Head title="Packages" />
    <h1 class="text-2xl font-black">Packages</h1>
    <div class="mt-6 overflow-x-auto rounded-2xl bg-white shadow-sm dark:bg-slate-900">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Name</th><th>Price</th><th>Period</th><th>Active</th><th></th></tr></thead>
            <tbody>
                <tr v-for="p in packages" :key="p.id" class="border-b border-slate-100 dark:border-white/5">
                    <td class="px-4 py-3 font-semibold">{{ p.name }}</td>
                    <td>৳{{ Number(p.price).toLocaleString() }}</td>
                    <td>{{ p.billing_period }}</td>
                    <td>{{ p.is_active ? 'Yes' : 'No' }}</td>
                    <td class="space-x-2 px-4 py-3 text-right">
                        <button class="text-emerald-700" @click="startEdit(p)">Edit</button>
                        <button class="text-rose-600" @click="router.delete(`/platform/packages/${p.id}`)">Delete</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <form class="mt-8 grid max-w-xl gap-3 rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" @submit.prevent="save">
        <h2 class="font-bold">{{ editing ? 'Edit package' : 'New package' }}</h2>
        <input v-model="form.name" required placeholder="Name" class="rounded-xl border px-3 py-2 dark:border-white/10 dark:bg-slate-800" />
        <input v-model="form.slug" placeholder="Slug" class="rounded-xl border px-3 py-2 dark:border-white/10 dark:bg-slate-800" />
        <textarea v-model="form.description" placeholder="Description" class="rounded-xl border px-3 py-2 dark:border-white/10 dark:bg-slate-800" />
        <input v-model="form.price" type="number" step="0.01" class="rounded-xl border px-3 py-2 dark:border-white/10 dark:bg-slate-800" />
        <select v-model="form.billing_period" class="rounded-xl border px-3 py-2 dark:border-white/10 dark:bg-slate-800">
            <option value="monthly">monthly</option>
            <option value="yearly">yearly</option>
            <option value="lifetime">lifetime</option>
        </select>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" /> Active</label>
        <button class="rounded-xl bg-emerald-600 py-2.5 font-semibold text-white">{{ editing ? 'Update' : 'Create' }}</button>
    </form>
</template>
