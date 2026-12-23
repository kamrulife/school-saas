<script setup>
import { Head } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate } from '../../Utils/format';

defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    classTests: { type: Array, default: () => [] },
});

function resultLabel(row) {
    if (!row.has_mark) return 'এখনও দেওয়া হয়নি';
    if (row.is_absent) return 'অনুপস্থিত';
    return Number(row.marks) >= Number(row.pass_marks) ? 'পাস' : 'ফেল';
}
</script>

<template>
    <Head title="ক্লাস টেস্ট" />
    <PortalShell title="ক্লাস টেস্ট" subtitle="আপনার ক্লাস টেস্টের নম্বর" :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
            <table v-if="classTests.length" class="w-full text-left text-sm">
                <thead class="border-b text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">টেস্ট</th>
                        <th class="px-4 py-3">বিষয়</th>
                        <th class="px-4 py-3">তারিখ</th>
                        <th class="px-4 py-3">নম্বর</th>
                        <th class="px-4 py-3">ফলাফল</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    <tr v-for="row in classTests" :key="row.id">
                        <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                        <td class="px-4 py-3">{{ row.subject || '—' }}</td>
                        <td class="px-4 py-3">{{ formatDate(row.test_on) }}</td>
                        <td class="px-4 py-3">{{ row.is_absent ? '—' : (row.has_mark ? row.marks : '—') }} / {{ row.full_marks }}</td>
                        <td class="px-4 py-3">{{ resultLabel(row) }}</td>
                    </tr>
                </tbody>
            </table>
            <p v-else class="p-8 text-center text-sm text-slate-400">কোনো ক্লাস টেস্ট নেই।</p>
        </div>
    </PortalShell>
</template>
