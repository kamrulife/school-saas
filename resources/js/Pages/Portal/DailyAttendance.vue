<script setup>
import { Head } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { formatDate, titleCase } from '../../Utils/format';

defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    rows: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="দৈনিক হাজিরা" />
    <PortalShell title="দৈনিক হাজিরা" subtitle="বায়োমেট্রিক ডিভাইস থেকে ইন/আউট" :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase dark:bg-white/5">
                    <tr>
                        <th class="px-4 py-3">তারিখ</th>
                        <th class="px-4 py-3">ইন</th>
                        <th class="px-4 py-3">আউট</th>
                        <th class="px-4 py-3">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in rows" :key="r.date" class="border-t border-slate-100 dark:border-white/5">
                        <td class="px-4 py-3 font-medium">{{ formatDate(r.date) }}</td>
                        <td class="px-4 py-3">{{ r.clock_in || '—' }}</td>
                        <td class="px-4 py-3">{{ r.clock_out || '—' }}</td>
                        <td class="px-4 py-3"><StatusBadge :status="r.status === 'present' || r.status === 'late' ? 'success' : 'pending'" :label="titleCase(r.status || '—')" /></td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!rows.length" class="px-5 py-10 text-center text-sm text-slate-400">ডিভাইস হাজিরার ডেটা নেই।</p>
        </div>
    </PortalShell>
</template>
