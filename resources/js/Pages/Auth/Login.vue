<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, LoaderCircle } from 'lucide-vue-next';
import FormField from '../../Components/FormField.vue';
import PasswordInput from '../../Components/PasswordInput.vue';
import { useNetworkStore } from '../../Stores/network';

const page = usePage();
const network = useNetworkStore();
const isDemo = import.meta.env.DEV;

const form = useForm({
    email: isDemo ? 'admin@example.com' : '',
    password: isDemo ? 'password' : '',
    remember: true,
});

const status = computed(() => page.props.flash?.status);

function submit() {
    form.post('/admin', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign in" />

    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-white">Sign in</h1>
        <p class="mt-1 text-sm text-slate-500">Admin, super admin, teachers and staff</p>
    </div>

    <div
        v-if="status"
        class="mb-4 flex items-start gap-2 rounded-xl bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200"
        role="status"
    >
        <CheckCircle2 class="mt-0.5 size-4 shrink-0" /> {{ status }}
    </div>

    <form class="space-y-4" novalidate @submit.prevent="submit">
        <FormField label="Email or user ID" for="email" :error="form.errors.email">
            <input
                id="email"
                v-model="form.email"
                type="text"
                autocomplete="username"
                autocapitalize="none"
                spellcheck="false"
                required
                autofocus
                class="input"
                :class="{ 'input-error': form.errors.email }"
            />
        </FormField>

        <FormField label="Password" for="password" :error="form.errors.password">
            <PasswordInput id="password" v-model="form.password" :invalid="!!form.errors.password" required />
        </FormField>

        <div class="flex items-center justify-between gap-3 text-sm">
            <label class="flex cursor-pointer items-center gap-2 text-slate-600 dark:text-slate-300">
                <input v-model="form.remember" type="checkbox" class="size-4 rounded border-slate-300 accent-slate-800" />
                Remember me
            </label>
            <Link href="/forgot-password" class="font-medium text-slate-700 hover:underline dark:text-slate-200">Forgot password?</Link>
        </div>

        <button type="submit" class="btn btn-primary w-full" :disabled="form.processing || !network.online">
            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
            {{ form.processing ? 'Signing in…' : 'Sign in' }}
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Staff app (QR login)?
        <Link href="/app" class="font-medium text-slate-800 hover:underline dark:text-slate-200">Open app login</Link>
    </p>
    <p class="mt-2 text-center text-sm text-slate-500">
        Student or parent?
        <Link href="/student-login" class="font-medium text-slate-800 hover:underline dark:text-slate-200">Portal login</Link>
    </p>
</template>
