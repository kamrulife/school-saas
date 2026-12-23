<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import FormField from '../../Components/FormField.vue';

const form = useForm({ name: '', phone: '', purpose: '', to_meet: '' });
const flash = usePage().props.flash;
</script>

<template>
    <Head title="Visitor" />
    <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Visitor register</h1>
    <p class="mt-1.5 mb-6 text-sm text-slate-500">Sign in when you arrive at the school office.</p>
    <p v-if="flash.success" class="mb-4 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700">{{ flash.success }}</p>

    <form class="grid gap-4" @submit.prevent="form.post('/visit')">
        <FormField label="Your name" :error="form.errors.name">
            <input v-model="form.name" type="text" class="input" />
        </FormField>
        <FormField label="Phone">
            <input v-model="form.phone" type="tel" class="input" />
        </FormField>
        <FormField label="Purpose" :error="form.errors.purpose">
            <input v-model="form.purpose" type="text" class="input" />
        </FormField>
        <FormField label="Person to meet">
            <input v-model="form.to_meet" type="text" class="input" />
        </FormField>
        <button class="btn btn-primary" :disabled="form.processing">Record visit</button>
    </form>
</template>
