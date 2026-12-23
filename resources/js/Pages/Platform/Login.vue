<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue';

defineOptions({ layout: GuestLayout });

const form = useForm({ email: '', password: '', remember: false });
</script>

<template>
    <Head title="Platform login" />
    <form class="space-y-4" @submit.prevent="form.post('/platform/login')">
        <h1 class="text-xl font-black text-slate-900 dark:text-white">Platform Super Admin</h1>
        <div>
            <label class="text-xs font-semibold text-slate-500 uppercase">Email or username</label>
            <input v-model="form.email" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 dark:border-white/10 dark:bg-slate-800" />
            <p v-if="form.errors.email" class="mt-1 text-sm text-rose-600">{{ form.errors.email }}</p>
        </div>
        <div>
            <label class="text-xs font-semibold text-slate-500 uppercase">Password</label>
            <input v-model="form.password" type="password" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 dark:border-white/10 dark:bg-slate-800" />
        </div>
        <button class="w-full rounded-xl bg-emerald-600 py-2.5 font-semibold text-white" :disabled="form.processing">Sign in</button>
    </form>
</template>
