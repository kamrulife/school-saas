<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2 } from 'lucide-vue-next';

defineProps({
    refNo: { type: String, required: true },
    name: { type: String, required: true },
    class_name: { type: String, default: '' },
    exam_roll: { type: String, default: null },
    temp_login: { type: Object, default: null },
});
</script>

<template>
    <Head title="Application received" />
    <div class="text-center">
        <CheckCircle2 class="mx-auto mb-3 size-12 text-emerald-500" />
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Application received</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-300">Thank you, {{ name }}. Keep this reference number.</p>
        <p class="mt-4 font-mono text-2xl font-bold tracking-wide text-brand-600 dark:text-brand-300">{{ refNo }}</p>
        <p v-if="exam_roll" class="mt-2 text-sm text-slate-500">Exam roll {{ exam_roll }}</p>
        <p v-if="class_name" class="mt-2 text-sm text-slate-500">Applied for {{ class_name }}</p>
        <div v-if="temp_login" class="mx-auto mt-5 max-w-sm rounded-xl bg-slate-100 p-4 text-left text-sm dark:bg-white/5">
            <p class="font-semibold">Temporary login</p>
            <p>Email: {{ temp_login.email }}</p>
            <p>Password: {{ temp_login.password }}</p>
            <Link href="/student-login" class="mt-2 inline-block font-semibold text-brand-600">Open student login</Link>
        </div>
        <Link href="/" class="btn btn-secondary mt-6">Home</Link>
    </div>
</template>
