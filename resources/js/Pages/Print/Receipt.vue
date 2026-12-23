<script setup>
import { usePage } from '@inertiajs/vue3';
import { formatMoney, titleCase } from '../../Utils/format';

defineProps({
    invoice: { type: Object, required: true },
    student: { type: Object, required: true },
    payment: { type: Object, required: true },
});
const site = usePage().props.site;
</script>

<template>
    <article class="mx-auto max-w-xl rounded-2xl border border-slate-200 p-6">
        <h1 class="text-center text-xl font-bold">{{ site.site_name }}</h1>
        <p class="text-center text-sm text-slate-500">Money receipt / টাকার রসিদ</p>
        <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
            <dt class="text-slate-500">Receipt / রসিদ</dt><dd class="font-semibold">{{ payment.receipt_no }}</dd>
            <dt class="text-slate-500">Invoice / চালান</dt><dd>{{ invoice.invoice_no }}</dd>
            <dt class="text-slate-500">Student / শিক্ষার্থী</dt><dd>{{ student.name }} ({{ student.student_uid }})</dd>
            <dt class="text-slate-500">Class / শ্রেণি</dt><dd>{{ student.class_name }}{{ student.section_name ? ` - ${student.section_name}` : '' }}</dd>
            <dt class="text-slate-500">Particulars / বিবরণ</dt><dd>{{ invoice.title }}</dd>
            <dt class="text-slate-500">Paid / জমা</dt><dd class="font-bold">{{ formatMoney(payment.amount, true) }}</dd>
            <dt class="text-slate-500">Method / পদ্ধতি</dt><dd>{{ titleCase(payment.method) }}{{ payment.reference ? ` · ${payment.reference}` : '' }}</dd>
            <dt class="text-slate-500">Date / তারিখ</dt><dd>{{ payment.paid_on }}</dd>
            <dt class="text-slate-500">Still due / বাকি</dt><dd>{{ formatMoney(invoice.due, true) }}</dd>
        </dl>
    </article>
</template>
