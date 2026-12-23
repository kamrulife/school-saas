<script setup>
import { onMounted } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PrintLayout from '../../../Layouts/PrintLayout.vue';
import { useAdminLang } from '../../../Utils/adminLang';
import { formatMoney } from '../../../Utils/format';

defineOptions({ layout: PrintLayout });

defineProps({
    month: { type: String, required: true },
    month_label: { type: String, required: true },
    rows: { type: Array, required: true },
    totals: { type: Object, required: true },
});

const page = usePage();
const { t } = useAdminLang();
const school = page.props.site?.school_name_bn || page.props.site?.site_name || '';

function printSheet() {
    window.print();
}

onMounted(() => {
    if (new URLSearchParams(window.location.search).get('print') === '1') {
        setTimeout(printSheet, 400);
    }
});
</script>

<template>
    <Head :title="t('Salary sheet')" />
    <div class="sheet mx-auto max-w-5xl">
        <div class="no-print mb-4 flex justify-end gap-2">
            <Link href="/payroll" class="btn btn-secondary">{{ t('Payroll') }}</Link>
            <Link :href="`/payroll/slips?month=${month}`" class="btn btn-secondary">{{ t('Pay slips') }}</Link>
            <button type="button" class="btn btn-primary" @click="printSheet">{{ t('Print') }}</button>
        </div>

        <header class="mb-4 text-center">
            <h1 class="text-xl font-bold">{{ school }}</h1>
            <p v-if="page.props.site?.school_meta" class="text-sm">{{ page.props.site.school_meta }}</p>
            <h2 class="mt-2 text-lg font-semibold">{{ t('Salary sheet') }} — {{ month_label }}</h2>
            <p class="text-xs">{{ t('Staff sign here when they receive the salary.') }}</p>
        </header>

        <table class="w-full border-collapse text-sm">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ t('Employee') }}</th>
                    <th>{{ t('Designation') }}</th>
                    <th>{{ t('Basic') }}</th>
                    <th>{{ t('Allowances') }}</th>
                    <th>{{ t('Deductions') }}</th>
                    <th>{{ t('This month') }}</th>
                    <th>{{ t('Previous due') }}</th>
                    <th>{{ t('Payable') }}</th>
                    <th>{{ t('Status') }}</th>
                    <th class="sign">{{ t('Received signature') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, index) in rows" :key="row.id">
                    <td>{{ index + 1 }}</td>
                    <td>{{ row.employee }}</td>
                    <td>{{ row.designation }}</td>
                    <td class="num">{{ formatMoney(row.basic, true) }}</td>
                    <td class="num">{{ formatMoney(row.allowances, true) }}</td>
                    <td class="num">{{ formatMoney(row.deductions, true) }}</td>
                    <td class="num">{{ formatMoney(row.net, true) }}</td>
                    <td class="num">{{ formatMoney(row.previous_due, true) }}</td>
                    <td class="num">{{ formatMoney(row.payable, true) }}</td>
                    <td>{{ row.status === 'paid' ? t('Paid') : t('Due') }}</td>
                    <td class="sign"><span class="sign-line"></span></td>
                </tr>
                <tr v-if="!rows.length">
                    <td colspan="11" class="py-6 text-center">{{ t('Generate month') }}</td>
                </tr>
            </tbody>
            <tfoot v-if="rows.length">
                <tr>
                    <td colspan="6">{{ t('Net') }}</td>
                    <td class="num">{{ formatMoney(totals.net, true) }}</td>
                    <td class="num">{{ formatMoney(totals.previous_due, true) }}</td>
                    <td class="num">{{ formatMoney(totals.payable, true) }}</td>
                    <td />
                    <td />
                </tr>
            </tfoot>
        </table>

        <div class="mt-16 grid grid-cols-3 gap-6 text-center text-sm">
            <p class="border-t border-slate-400 pt-2">প্রস্তুতকারী</p>
            <p class="border-t border-slate-400 pt-2">হিসাবরক্ষক</p>
            <p class="border-t border-slate-400 pt-2">অধ্যক্ষ</p>
        </div>
    </div>
</template>

<style>
.sheet table th,
.sheet table td {
    border: 1px solid #111;
    padding: 6px 8px;
    text-align: left;
}
.sheet table .num {
    text-align: right;
    white-space: nowrap;
}
.sheet table th.sign,
.sheet table td.sign {
    width: 38mm;
    min-width: 38mm;
    text-align: center;
    vertical-align: bottom;
}
.sign-line {
    display: block;
    height: 14mm;
    border-bottom: 1px solid #111;
}
.sheet {
    page: salary-sheet;
}
@page salary-sheet {
    size: A4 landscape;
    margin: 8mm;
}
@media print {
    .bd-admin aside,
    .bd-admin header,
    .bd-admin nav,
    .no-print {
        display: none !important;
    }
    .bd-admin,
    .bd-admin main,
    body {
        background: #fff !important;
        color: #000 !important;
    }
    .sheet {
        max-width: none;
    }
}
</style>
