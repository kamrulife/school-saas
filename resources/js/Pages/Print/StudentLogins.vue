<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    kind: { type: String, required: true },
    rows: { type: Array, required: true },
    loginUrl: { type: String, required: true },
});
const site = usePage().props.site;
const slips = computed(() => props.rows.filter((r) => r[props.kind]));
</script>

<template>
    <div class="mx-auto max-w-4xl bg-white">
        <h1 class="text-center text-xl font-bold">{{ site.site_name }}</h1>
        <p class="text-center text-sm text-slate-500">{{ kind === 'parent' ? 'Parent' : 'Student' }} portal login · {{ loginUrl }}</p>

        <p v-if="!slips.length" class="mt-10 text-center text-slate-500">No logins to print. Create logins first.</p>

        <div class="slips mt-4">
            <div v-for="row in slips" :key="row.id" class="slip">
                <p class="slip-school">{{ site.site_name }}</p>
                <p class="slip-name">{{ row.name }}</p>
                <p class="slip-meta">ID {{ row.uid }} · {{ row.class_name ?? '—' }}{{ row.section_name ? ` - ${row.section_name}` : '' }} · Roll {{ row.roll_no ?? '—' }}</p>
                <table>
                    <tbody>
                        <tr><th>User ID</th><td>{{ row[kind].username }}</td></tr>
                        <tr><th>Password</th><td>{{ row[kind].password ?? '(changed by user)' }}</td></tr>
                    </tbody>
                </table>
                <p class="slip-url">Login: {{ loginUrl }}</p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.slips {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}
.slip {
    border: 1px dashed #64748b;
    border-radius: 8px;
    padding: 10px 12px;
    break-inside: avoid;
    page-break-inside: avoid;
}
.slip-school {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: #475569;
}
.slip-name {
    margin-top: 2px;
    font-size: 15px;
    font-weight: 700;
}
.slip-meta,
.slip-url {
    font-size: 11px;
    color: #64748b;
}
.slip table {
    width: 100%;
    margin: 6px 0;
    font-size: 13px;
}
.slip th {
    width: 38%;
    padding: 2px 0;
    text-align: left;
    font-weight: 500;
    color: #475569;
}
.slip td {
    font-family: ui-monospace, monospace;
    font-size: 15px;
    font-weight: 700;
}
@media print {
    .slips {
        padding: 10mm;
    }
}
</style>
