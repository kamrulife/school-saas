<script setup>
import { Head, router } from '@inertiajs/vue3';
import PlatformLayout from '../../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });
defineProps({ schools: Object, filters: Object });

function setStatus(id, status) {
    router.post(`/platform/schools/${id}/status`, { status });
}
</script>

<template>
    <Head title="Schools" />
    <h1 class="text-2xl font-black">Schools</h1>
    <div class="mt-6 overflow-x-auto rounded-2xl bg-white shadow-sm dark:bg-slate-900">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b text-xs uppercase text-slate-500">
                <tr><th class="px-4 py-3">Name</th><th>Slug</th><th>Package</th><th>Domain</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <tr v-for="s in schools.data" :key="s.id" class="border-b border-slate-100 dark:border-white/5">
                    <td class="px-4 py-3 font-semibold">{{ s.name }}</td>
                    <td>{{ s.slug }}</td>
                    <td>{{ s.package?.name || '—' }}</td>
                    <td>{{ s.custom_domain || '—' }}</td>
                    <td class="capitalize">{{ s.status }}</td>
                    <td class="space-x-2 px-4 py-3 text-right">
                        <button class="text-emerald-700" @click="setStatus(s.id, 'active')">Activate</button>
                        <button class="text-amber-600" @click="setStatus(s.id, 'suspended')">Suspend</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
