<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, LoaderCircle } from 'lucide-vue-next';
import FormField from '../../Components/FormField.vue';
import { useNetworkStore } from '../../Stores/network';

const page = usePage();
const network = useNetworkStore();
const backHref = page.url.includes('from=portal') ? '/student-login' : '/admin';

const form = useForm({ email: '' });
const status = computed(() => page.props.flash?.status);

function submit() {
    form.post('/forgot-password', { preserveScroll: true });
}
</script>

<template>
    <Head title="Forgot password" />

    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-white">Forgot password</h1>
        <p class="mt-1 text-sm text-slate-500">Enter your email to receive a reset link.</p>
    </div>

    <div v-if="status" class="space-y-4">
        <div class="flex items-start gap-2 rounded-xl bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200" role="status">
            <CheckCircle2 class="mt-0.5 size-4 shrink-0" /> {{ status }}
        </div>
        <button type="button" class="btn btn-secondary w-full" :disabled="form.processing || !network.online" @click="submit">
            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
            Resend link
        </button>
    </div>

    <form v-else class="space-y-4" novalidate @submit.prevent="submit">
        <FormField label="Email address" for="email" :error="form.errors.email">
            <input
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                required
                autofocus
                class="input"
                :class="{ 'input-error': form.errors.email }"
            />
        </FormField>

        <button type="submit" class="btn btn-primary w-full" :disabled="form.processing || !network.online">
            <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
            {{ form.processing ? 'Sending…' : 'Send reset link' }}
        </button>
    </form>

    <Link :href="backHref" class="mt-5 flex items-center justify-center gap-1.5 text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300">
        <ArrowLeft class="size-4" /> Back to sign in
    </Link>
</template>
