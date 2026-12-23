<script setup>
import { usePage } from '@inertiajs/vue3';

defineProps({
    exam: { type: Object, required: true },
    rows: { type: Array, required: true },
});
const site = usePage().props.site;
</script>

<template>
    <div class="mx-auto max-w-3xl">
        <h1 class="text-center text-xl font-bold">{{ site.site_name }}</h1>
        <p class="text-center text-sm text-slate-500">Merit list · {{ exam.name }}<template v-if="exam.session_name"> · {{ exam.session_name }}</template></p>
        <table class="mt-4 w-full text-left text-sm">
            <thead class="border-b text-xs uppercase">
                <tr>
                    <th class="py-2">Rank</th>
                    <th>Student</th>
                    <th>Roll</th>
                    <th>Total</th>
                    <th>GPA</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.student_id" class="border-t">
                    <td class="py-2">{{ row.rank ?? '—' }}</td>
                    <td>{{ row.name }}</td>
                    <td>{{ row.roll_no ?? '—' }}</td>
                    <td>{{ row.has_marks ? `${row.total} / ${row.full}` : '—' }}</td>
                    <td>{{ row.has_marks ? row.gpa : '—' }}</td>
                    <td>{{ row.has_marks ? (row.passed ? 'Passed' : 'Failed') : 'No marks' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
