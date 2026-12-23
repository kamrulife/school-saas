<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import FormField from '../../Components/FormField.vue';
import PasswordInput from '../../Components/PasswordInput.vue';
import { useNetworkStore } from '../../Stores/network';

const props = defineProps({
    email: { type: String, default: '' },
    token: { type: String, required: true },
});

const network = useNetworkStore();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/reset-password', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Reset password" />

    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-white">Reset password</h1>
        <p class="mt-1 text-sm text-slate-500">Choose a new password for your account.</p>
    </div>

    <form class="space-y-4" novalidate @submit.prevent="submit">
        <FormField label="Email address" for="email" :error="form.errors.email">
            <input
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="username"
                required
                class="input"
                :class="{ 'input-error': form.errors.email }"
            />
        </FormField>

        <FormField label="New password" for="password" :error="form.errors.password">
            <PasswordInput id="password" v-model="form.password" autocomplete="new-password" :invalid="!!form.errors.password" required />
        </FormField>

        <FormField label="Confirm password" for="password_confirmation" :error="form.errors.password_confirmation">
            <PasswordInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                autocomplete="new-password"
                :invalid="!!form.errors.password_confirmation"
                required
            />
        </FormField>

        <button type="submit" class="btn btn-primary w-full" :disabled="form.processing || !network.online">
            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
            {{ form.processing ? 'Resetting…' : 'Reset password' }}
        </button>
    </form>
</template>
