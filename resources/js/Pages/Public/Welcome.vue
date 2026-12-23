<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { GraduationCap, Shield } from 'lucide-vue-next';
</script>

<template>
    <Head title="Welcome" />

    <h1 class="text-center text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Welcome</h1>
    <p class="mt-1.5 mb-6 text-center text-sm text-slate-500 dark:text-slate-400">Choose how you want to sign in.</p>

    <div class="grid gap-3 sm:grid-cols-2">
        <Link href="/admin" class="card flex flex-col items-start gap-2 p-5 transition hover:ring-2 hover:ring-brand-500/40">
            <span class="inline-flex size-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-600 dark:text-brand-300"><Shield class="size-5" /></span>
            <span class="font-semibold text-slate-900 dark:text-white">Admin / Staff</span>
            <span class="text-sm text-slate-500">Teachers, accounts and office</span>
        </Link>
        <Link href="/student-login" class="card flex flex-col items-start gap-2 p-5 transition hover:ring-2 hover:ring-brand-500/40">
            <span class="inline-flex size-11 items-center justify-center rounded-xl bg-brand-500/10 text-brand-600 dark:text-brand-300"><GraduationCap class="size-5" /></span>
            <span class="font-semibold text-slate-900 dark:text-white">Student / Parent</span>
            <span class="text-sm text-slate-500">Results, fees, homework and notices</span>
        </Link>
    </div>

    <p class="mt-6 text-center text-sm text-slate-500">
        New admission?
        <Link href="/apply" class="font-semibold text-brand-600 dark:text-brand-300">Apply online</Link>
        ·
        <Link href="/results/public" class="font-semibold text-brand-600 dark:text-brand-300">Public results</Link>
        ·
        <Link href="/visit" class="font-semibold text-brand-600 dark:text-brand-300">Visitor register</Link>
    </p>
</template>
