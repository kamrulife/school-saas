<script setup>
import { formatMoney } from '../Utils/format';
import { reportDate, reportDateTime } from '../Utils/reportDate';
import { useAdminLang } from '../Utils/adminLang';

const props = defineProps({
    report: { type: Object, required: true },
});

const { lang, t } = useAdminLang();

function money(value) {
    return formatMoney(value, true);
}

function when(value) {
    return reportDate(value, lang.value);
}

function whenTime(value) {
    return reportDateTime(value, lang.value);
}

function count(row, key) {
    return row[key] || 0;
}

function personName(row) {
    if (lang.value === 'bn' && row.name_bn) return row.name_bn;
    return row.name || row.name_bn || '—';
}

function personMeta(row) {
    const parts = [];
    if (row.roll) parts.push(`${t('Roll')} ${row.roll}`);
    if (row.class_name) parts.push(row.class_name);
    if (parts.length) return parts.join(' · ');
    return row.extra || '—';
}

const statusKey = { present: 'Present', absent: 'Absent', late: 'Late', leave: 'Leave' };
</script>

<template>
    <div class="report-body space-y-4">
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article class="card p-4">
                <p class="text-xs text-slate-500">{{ t('Total income') }}</p>
                <p class="mt-1 text-xl font-bold text-[#006A4E]">{{ money(report.summary.income) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ t('Fee') }} {{ money(report.summary.fee_income) }} · {{ t('Other income') }} {{ money(report.summary.other_income) }}</p>
            </article>
            <article class="card p-4">
                <p class="text-xs text-slate-500">{{ t('Total expense') }}</p>
                <p class="mt-1 text-xl font-bold text-[#F42A41]">{{ money(report.summary.expense) }}</p>
            </article>
            <article class="card p-4">
                <p class="text-xs text-slate-500">{{ report.summary.profit >= 0 ? t('Profit') : t('Loss') }}</p>
                <p class="mt-1 text-xl font-bold" :class="report.summary.profit >= 0 ? 'text-[#006A4E]' : 'text-[#F42A41]'">{{ money(Math.abs(report.summary.profit)) }}</p>
            </article>
            <article class="card p-4">
                <p class="text-xs text-slate-500">{{ t('Current position') }}</p>
                <p class="mt-1 text-sm">{{ t('Outstanding fees') }} {{ money(report.summary.outstanding_fees) }}</p>
                <p class="text-sm">{{ t('Purchase due') }} {{ money(report.summary.purchase_due) }}</p>
                <p class="text-sm">{{ t('Stock value') }} {{ money(report.summary.stock_value) }}</p>
                <p class="text-sm">{{ t('Fund balance') }} {{ money(report.summary.fund_balance) }}</p>
            </article>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <article class="card p-4">
                <h2 class="font-semibold">{{ t('Student attendance') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ t('Attendance rate') }} {{ report.attendance.students.rate }}%</p>
                <p class="mt-2 text-sm">{{ t('Present') }} {{ report.attendance.students.present }} · {{ t('Absent') }} {{ report.attendance.students.absent }} · {{ t('Late') }} {{ report.attendance.students.late }} · {{ t('Leave') }} {{ report.attendance.students.leave }}</p>
            </article>
            <article class="card p-4">
                <h2 class="font-semibold">{{ t('Staff attendance') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ t('Attendance rate') }} {{ report.attendance.staff.rate }}%</p>
                <p class="mt-2 text-sm">{{ t('Present') }} {{ report.attendance.staff.present }} · {{ t('Absent') }} {{ report.attendance.staff.absent }} · {{ t('Late') }} {{ report.attendance.staff.late }} · {{ t('Leave') }} {{ report.attendance.staff.leave }}</p>
            </article>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t(report.attendance.mode === 'day' ? 'Student exceptions' : 'Student absences') }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                            <tr v-if="report.attendance.mode === 'day'">
                                <th class="px-4 py-2">{{ t('Name') }}</th>
                                <th class="px-4 py-2">{{ t('Roll / class') }}</th>
                                <th class="px-4 py-2">{{ t('Status') }}</th>
                            </tr>
                            <tr v-else>
                                <th class="px-4 py-2">{{ t('Name') }}</th>
                                <th class="px-4 py-2">{{ t('Roll / class') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Present') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Absent') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Late') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, index) in report.attendance.student_rows" :key="index" class="border-t border-slate-100 dark:border-white/10">
                                <td class="px-4 py-2">{{ personName(row) }}</td>
                                <td class="px-4 py-2">{{ personMeta(row) }}</td>
                                <td v-if="report.attendance.mode === 'day'" class="px-4 py-2">{{ t(statusKey[row.status] || row.status) }}</td>
                                <template v-else>
                                    <td class="px-4 py-2 text-right">{{ row.present }}</td>
                                    <td class="px-4 py-2 text-right">{{ row.absent }}</td>
                                    <td class="px-4 py-2 text-right">{{ row.late }}</td>
                                </template>
                            </tr>
                            <tr v-if="!report.attendance.student_rows.length">
                                <td class="px-4 py-3 text-slate-500" :colspan="report.attendance.mode === 'day' ? 3 : 5">{{ t(report.attendance.mode === 'day' ? 'Everyone is present, or attendance was not taken.' : 'No absence or late.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t(report.attendance.mode === 'day' ? 'Staff exceptions' : 'Staff absences') }}</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                            <tr v-if="report.attendance.mode === 'day'">
                                <th class="px-4 py-2">{{ t('Name') }}</th>
                                <th class="px-4 py-2">{{ t('Designation') }}</th>
                                <th class="px-4 py-2">{{ t('Status') }}</th>
                            </tr>
                            <tr v-else>
                                <th class="px-4 py-2">{{ t('Name') }}</th>
                                <th class="px-4 py-2">{{ t('Designation') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Present') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Absent') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Late') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, index) in report.attendance.staff_rows" :key="index" class="border-t border-slate-100 dark:border-white/10">
                                <td class="px-4 py-2">{{ personName(row) }}</td>
                                <td class="px-4 py-2">{{ row.extra || '—' }}</td>
                                <td v-if="report.attendance.mode === 'day'" class="px-4 py-2">{{ t(statusKey[row.status] || row.status) }}</td>
                                <template v-else>
                                    <td class="px-4 py-2 text-right">{{ row.present }}</td>
                                    <td class="px-4 py-2 text-right">{{ row.absent }}</td>
                                    <td class="px-4 py-2 text-right">{{ row.late }}</td>
                                </template>
                            </tr>
                            <tr v-if="!report.attendance.staff_rows.length">
                                <td class="px-4 py-3 text-slate-500" :colspan="report.attendance.mode === 'day' ? 3 : 5">{{ t(report.attendance.mode === 'day' ? 'Everyone is present, or attendance was not taken.' : 'No absence or late.') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <section v-if="report.attendance.days.length" class="card overflow-hidden">
            <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Daily attendance') }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-2">{{ t('Date') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Students present') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Students absent') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Staff present') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Staff absent') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in report.attendance.days" :key="row.date" class="border-t border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ when(row.date) }}</td>
                            <td class="px-4 py-2 text-right">{{ count(row, 'student_present') + count(row, 'student_late') }}</td>
                            <td class="px-4 py-2 text-right">{{ count(row, 'student_absent') }}</td>
                            <td class="px-4 py-2 text-right">{{ count(row, 'staff_present') + count(row, 'staff_late') }}</td>
                            <td class="px-4 py-2 text-right">{{ count(row, 'staff_absent') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Income') }}</h2>
                <table class="w-full text-sm">
                    <tbody>
                        <tr v-for="line in report.income_lines" :key="line.label" class="border-b border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ t(line.label) }}</td>
                            <td class="px-4 py-2 text-right font-medium">{{ money(line.amount) }}</td>
                        </tr>
                        <tr v-if="!report.income_lines.length"><td class="px-4 py-3 text-slate-500" colspan="2">{{ t('No income in this period.') }}</td></tr>
                    </tbody>
                </table>
            </section>
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Expense') }}</h2>
                <table class="w-full text-sm">
                    <tbody>
                        <tr v-for="line in report.expense_lines" :key="line.label" class="border-b border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ t(line.label) }}</td>
                            <td class="px-4 py-2 text-right font-medium">{{ money(line.amount) }}</td>
                        </tr>
                        <tr v-if="!report.expense_lines.length"><td class="px-4 py-3 text-slate-500" colspan="2">{{ t('No expense in this period.') }}</td></tr>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Ledger') }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-2">{{ t('Date') }}</th>
                            <th class="px-4 py-2">{{ t('Type') }}</th>
                            <th class="px-4 py-2">{{ t('Head') }}</th>
                            <th class="px-4 py-2">{{ t('Details') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, index) in report.transactions" :key="index" class="border-t border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ when(row.date) }}</td>
                            <td class="px-4 py-2">{{ t(row.type === 'income' ? 'Income' : 'Expense') }}</td>
                            <td class="px-4 py-2">{{ t(row.category) }}</td>
                            <td class="px-4 py-2">{{ row.note || '—' }}</td>
                            <td class="px-4 py-2 text-right">{{ money(row.amount) }}</td>
                        </tr>
                        <tr v-if="!report.transactions.length"><td class="px-4 py-3 text-slate-500" colspan="5">{{ t('No transaction in this period.') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">
                {{ t('Inventory purchases') }}
                <span class="ml-2 text-xs font-normal text-slate-500">{{ report.purchase_totals.count }}{{ lang === 'bn' ? 'টি' : '' }} · {{ t('Total') }} {{ money(report.purchase_totals.total) }} · {{ t('Paid') }} {{ money(report.purchase_totals.paid) }} · {{ t('Due') }} {{ money(report.purchase_totals.due) }}</span>
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-2">{{ t('Date') }}</th>
                            <th class="px-4 py-2">{{ t('Bill') }}</th>
                            <th class="px-4 py-2">{{ t('Supplier') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Total') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Paid') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Due') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in report.purchases" :key="row.bill_no" class="border-t border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ when(row.date) }}</td>
                            <td class="px-4 py-2">{{ row.bill_no }}</td>
                            <td class="px-4 py-2">{{ row.supplier || '—' }}</td>
                            <td class="px-4 py-2 text-right">{{ money(row.total) }}</td>
                            <td class="px-4 py-2 text-right">{{ money(row.paid) }}</td>
                            <td class="px-4 py-2 text-right">{{ money(row.due) }}</td>
                        </tr>
                        <tr v-if="!report.purchases.length"><td class="px-4 py-3 text-slate-500" colspan="6">{{ t('No purchase in this period.') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Inventory expenses') }} · {{ money(report.inventory_expense_total) }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-2">{{ t('Date') }}</th>
                            <th class="px-4 py-2">{{ t('Number') }}</th>
                            <th class="px-4 py-2">{{ t('Details') }}</th>
                            <th class="px-4 py-2">{{ t('Head') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in report.inventory_expenses" :key="row.no" class="border-t border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ when(row.date) }}</td>
                            <td class="px-4 py-2">{{ row.no }}</td>
                            <td class="px-4 py-2">{{ row.title }}</td>
                            <td class="px-4 py-2">{{ t(row.category) }}</td>
                            <td class="px-4 py-2 text-right">{{ money(row.amount) }}</td>
                        </tr>
                        <tr v-if="!report.inventory_expenses.length"><td class="px-4 py-3 text-slate-500" colspan="5">{{ t('No inventory expense in this period.') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Distribution') }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-2">{{ t('Date') }}</th>
                            <th class="px-4 py-2">{{ t('Issue') }}</th>
                            <th class="px-4 py-2">{{ t('Warehouse') }}</th>
                            <th class="px-4 py-2">{{ t('Recipient') }}</th>
                            <th class="px-4 py-2">{{ t('Item') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in report.distributions" :key="row.issue_no" class="border-t border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ when(row.date) }}</td>
                            <td class="px-4 py-2">{{ row.issue_no }}</td>
                            <td class="px-4 py-2">{{ row.warehouse || '—' }}</td>
                            <td class="px-4 py-2">{{ row.recipient }}</td>
                            <td class="px-4 py-2">{{ row.items || '—' }}</td>
                        </tr>
                        <tr v-if="!report.distributions.length"><td class="px-4 py-3 text-slate-500" colspan="5">{{ t('No distribution in this period.') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Current stock') }} · {{ money(report.summary.stock_value) }}</h2>
                <div class="max-h-80 overflow-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                            <tr>
                                <th class="px-4 py-2">{{ t('Item') }}</th>
                                <th class="px-4 py-2">{{ t('Warehouse') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Quantity') }}</th>
                                <th class="px-4 py-2 text-right">{{ t('Value') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, index) in report.stocks" :key="index" class="border-t border-slate-100 dark:border-white/10">
                                <td class="px-4 py-2">{{ row.item }}</td>
                                <td class="px-4 py-2">{{ row.warehouse }}</td>
                                <td class="px-4 py-2 text-right">{{ row.qty }} {{ row.unit }}</td>
                                <td class="px-4 py-2 text-right">{{ money(row.value) }}</td>
                            </tr>
                            <tr v-if="!report.stocks.length"><td class="px-4 py-3 text-slate-500" colspan="4">{{ t('No stock.') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Funds') }} · {{ money(report.summary.fund_balance) }}</h2>
                <table class="w-full text-sm">
                    <tbody>
                        <tr v-for="fund in report.funds" :key="fund.name" class="border-b border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2">{{ fund.name }}<span v-if="!fund.active" class="ml-1 text-xs text-slate-400">{{ t('Closed') }}</span></td>
                            <td class="px-4 py-2 text-right font-medium">{{ money(fund.balance) }}</td>
                        </tr>
                        <tr v-if="!report.funds.length"><td class="px-4 py-3 text-slate-500" colspan="2">{{ t('No fund.') }}</td></tr>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="card overflow-hidden">
            <h2 class="border-b border-slate-200 px-4 py-3 font-semibold dark:border-white/10">{{ t('Activity log') }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-2">{{ t('Time') }}</th>
                            <th class="px-4 py-2">{{ t('By') }}</th>
                            <th class="px-4 py-2">{{ t('Type') }}</th>
                            <th class="px-4 py-2">{{ t('Details') }}</th>
                            <th class="px-4 py-2 text-right">{{ t('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, index) in report.activities" :key="index" class="border-t border-slate-100 dark:border-white/10">
                            <td class="px-4 py-2 whitespace-nowrap">{{ whenTime(row.at) }}</td>
                            <td class="px-4 py-2">{{ row.user || '—' }}</td>
                            <td class="px-4 py-2">{{ t(row.type) }}</td>
                            <td class="px-4 py-2">{{ row.description }}</td>
                            <td class="px-4 py-2 text-right">{{ row.amount == null ? '—' : money(row.amount) }}</td>
                        </tr>
                        <tr v-if="!report.activities.length"><td class="px-4 py-3 text-slate-500" colspan="5">{{ t('No activity in this period.') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
