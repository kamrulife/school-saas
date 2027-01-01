<script setup>
import { computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Building2, CheckCircle2, GraduationCap, LoaderCircle, ShieldCheck } from 'lucide-vue-next';
import FormField from '../../Components/FormField.vue';
import PasswordInput from '../../Components/PasswordInput.vue';
import { useNetworkStore } from '../../Stores/network';

const props = defineProps({
    demoMetadata: { type: Object, default: () => ({}) },
    showDemoLogin: { type: Boolean, default: true },
});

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
const demoMetadata = computed(() => page.props.demoMetadata || null);
const hasDemoSchool = computed(() => Boolean(demoMetadata.value?.school?.id));
const hasDemoStudent = computed(() => Boolean(demoMetadata.value?.student?.id));

function loginAsDemoAdmin() {
    if (!hasDemoSchool.value) return;
    router.post('/login/demo-admin');
}

function loginAsDemoStudent() {
    if (!hasDemoSchool.value || !hasDemoStudent.value) return;
    router.post('/login/demo-student');
}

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

        <div v-if="showDemoLogin" class="border-t border-slate-200 pt-4 dark:border-slate-800">
            <div class="grid grid-cols-2 gap-3">
                <button
                    type="button"
                    class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm dark:border-indigo-900/60 dark:bg-indigo-950/40 dark:text-indigo-300 dark:hover:bg-indigo-950/70"
                    :disabled="!hasDemoSchool || form.processing || !network.online"
                    @click="loginAsDemoAdmin"
                >
                    <ShieldCheck class="size-4 shrink-0" />
                    <span class="truncate">Demo Admin</span>
                </button>
                <button
                    type="button"
                    class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-950/70"
                    :disabled="!hasDemoSchool || !hasDemoStudent || form.processing || !network.online"
                    @click="loginAsDemoStudent"
                >
                    <GraduationCap class="size-4 shrink-0" />
                    <span class="truncate">Demo Student</span>
                </button>
            </div>
        </div>
    </form>
</template>
