<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Building2, CheckCircle2, LoaderCircle } from 'lucide-vue-next';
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
    selected_user_id: null,
});

const status = computed(() => page.props.flash?.status);
const loginAccounts = computed(() => page.props.flash?.login_accounts || []);

function submit() {
    form.post('/login', {
        onFinish: () => {
            if (!loginAccounts.value.length) {
                form.reset('password');
            }
        },
    });
}

function selectAccount(accountId) {
    form.selected_user_id = accountId;
    submit();
}
</script>

<template>
    <Head title="Sign in — My School" />

    <div class="mb-6">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-white">My School</h1>
        <p class="text-sm text-slate-500">Sign in with your email, phone, or ID</p>
    </div>

    <div
        v-if="status"
        class="mb-4 flex items-start gap-2 rounded-xl bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800 dark:bg-emerald-500/10 dark:text-emerald-200"
        role="status"
    >
        <CheckCircle2 class="mt-0.5 size-4 shrink-0" /> {{ status }}
    </div>

    <div
        v-if="form.errors.account_selection && loginAccounts.length"
        class="mb-4 space-y-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-500/30 dark:bg-amber-500/10"
    >
        <p class="font-medium text-amber-900 dark:text-amber-200">{{ form.errors.account_selection }}</p>
        <div class="space-y-1.5">
            <button
                v-for="acc in loginAccounts"
                :key="acc.id"
                type="button"
                class="flex w-full items-center justify-between rounded-lg border border-amber-200 bg-white px-3 py-2 text-left transition hover:bg-amber-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700"
                @click="selectAccount(acc.id)"
            >
                <div>
                    <div class="font-medium text-slate-900 dark:text-white">{{ acc.name }}</div>
                    <div class="flex items-center gap-1.5 text-xs text-slate-500">
                        <Building2 class="size-3" />
                        <span>{{ acc.school_name }}</span>
                        <span>·</span>
                        <span class="capitalize">{{ acc.role.replace('_', ' ') }}</span>
                    </div>
                </div>
                <span class="text-xs font-medium text-slate-700 dark:text-slate-200">Continue →</span>
            </button>
        </div>
    </div>

    <form class="space-y-4" novalidate @submit.prevent="submit">
        <FormField label="Email, phone, or user ID" for="email" :error="form.errors.email">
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
                @input="form.selected_user_id = null"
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
</template>
