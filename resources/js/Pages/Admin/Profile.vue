<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Camera, LoaderCircle, LogOut, QrCode, RefreshCw, Save, Smartphone, Trash2 } from 'lucide-vue-next';
import { useLogout } from '../../Utils/useLogout';
import FormField from '../../Components/FormField.vue';
import PageHeader from '../../Components/PageHeader.vue';
import PasswordInput from '../../Components/PasswordInput.vue';
import { formatDate } from '../../Utils/format';
import { useNetworkStore } from '../../Stores/network';
import { useToastStore } from '../../Stores/toast';

const props = defineProps({
    profile: { type: Object, required: true },
    app_login_url: { type: String, default: '/app' },
});

const page = usePage();
const network = useNetworkStore();
const toast = useToastStore();
const logout = useLogout();

const qr = ref(null);
const qrLoading = ref(false);

const profileForm = useForm({ name: props.profile.name, email: props.profile.email });
const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });

function guard() {
    if (network.online) return true;
    toast.info('This action needs an internet connection.');
    return false;
}

function xsrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function loadQr() {
    if (!guard()) return;
    qrLoading.value = true;
    try {
        const res = await fetch('/mobile/qr', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            credentials: 'same-origin',
        });
        if (!res.ok) throw new Error('Failed');
        qr.value = await res.json();
        toast.success('Staff app QR ready — scan within 15 minutes.');
    } catch {
        toast.warning('Could not generate QR. Try again.');
    } finally {
        qrLoading.value = false;
    }
}

function saveProfile() {
    if (!guard()) return;
    profileForm.patch('/profile', { preserveScroll: true });
}

function savePassword() {
    if (!guard()) return;
    passwordForm.put('/profile/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('password', 'password_confirmation'),
    });
}

/* ------------------------------ profile photo ------------------------------ */
const MAX_MB = 5;
const ALLOWED = ['image/png', 'image/jpeg', 'image/webp'];

const fileInput = ref(null);
const avatarForm = useForm({ avatar: null });
const removing = ref(false);
const localPreview = ref(null);

const avatarUrl = computed(() => localPreview.value ?? props.profile.avatar_url);
const initials = computed(() => page.props.auth.user?.initials);

function pickPhoto(event) {
    const file = event.target.files?.[0];
    event.target.value = ''; // allow re-selecting the same file
    if (!file || !guard()) return;

    if (!ALLOWED.includes(file.type)) return void avatarForm.setError('avatar', 'Please choose a PNG, JPG or WebP image.');
    if (file.size > MAX_MB * 1024 * 1024) return void avatarForm.setError('avatar', `The photo may not be larger than ${MAX_MB} MB.`);

    avatarForm.clearErrors();
    avatarForm.avatar = file;
    localPreview.value = URL.createObjectURL(file); // instant preview while uploading

    // Uploaded right away; the server converts it to a square WebP (about 200 KB max).
    avatarForm.post('/profile/avatar', {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            URL.revokeObjectURL(localPreview.value);
            localPreview.value = null;
            avatarForm.reset('avatar');
        },
    });
}

function removePhoto() {
    if (!guard()) return;
    router.delete('/profile/avatar', {
        preserveScroll: true,
        onStart: () => (removing.value = true),
        onFinish: () => (removing.value = false),
    });
}
</script>

<template>
    <Head title="Profile" />

    <PageHeader title="Profile" subtitle="Manage your photo, account details and password." />

    <div class="mx-auto grid max-w-3xl gap-4 sm:gap-5">
        <!-- Staff Android / PWA QR login (top — easy to find) -->
        <section class="card overflow-hidden p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                    <Smartphone class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="font-semibold text-slate-900 dark:text-white">Staff app QR login</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Open the staff app or <span class="font-medium text-slate-700 dark:text-slate-200">{{ app_login_url }}</span>, then scan this code.
                        Or go to <a href="/app-qr" class="font-medium text-brand-600 hover:underline dark:text-brand-300">App QR login</a>.
                    </p>
                </div>
            </div>

            <div class="mt-5 flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                <div class="flex size-52 items-center justify-center rounded-3xl bg-white p-3 shadow-sm ring-1 ring-slate-200 dark:bg-slate-900 dark:ring-white/10">
                    <div v-if="qr?.qr_svg" class="size-full" v-html="qr.qr_svg" />
                    <QrCode v-else class="size-16 text-slate-300 dark:text-slate-600" />
                </div>
                <div class="min-w-0 flex-1 space-y-3 text-sm">
                    <p v-if="qr?.expires_at" class="text-slate-500">Expires {{ formatDate(qr.expires_at) }} · one-time use</p>
                    <p v-else class="text-slate-500">Generate a fresh QR whenever you need to sign in on a phone.</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary" :disabled="qrLoading" @click="loadQr">
                            <LoaderCircle v-if="qrLoading" class="size-4 animate-spin" />
                            <RefreshCw v-else class="size-4" />
                            {{ qr ? 'Refresh QR' : 'Show QR code' }}
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Profile photo -->
        <section class="card p-5 sm:p-6">
            <h2 class="font-semibold text-slate-900 dark:text-white">Profile photo</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Shown in the top bar. PNG, JPG or WebP, up to {{ MAX_MB }} MB.</p>

            <div class="flex items-center gap-5">
                <div class="relative shrink-0">
                    <img v-if="avatarUrl" :src="avatarUrl" alt="Your profile photo" class="size-24 rounded-full object-cover ring-4 ring-slate-100 dark:ring-white/10" />
                    <span v-else class="inline-flex size-24 items-center justify-center rounded-full bg-linear-to-br from-brand-500 to-violet-600 text-3xl font-bold text-white ring-4 ring-slate-100 dark:ring-white/10">{{ initials }}</span>

                    <span v-if="avatarForm.processing" class="absolute inset-0 flex items-center justify-center rounded-full bg-black/45 text-white"><LoaderCircle class="size-7 animate-spin" /></span>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap gap-2">
                        <label for="avatar" class="btn btn-secondary cursor-pointer px-4 py-2 text-sm" :class="{ 'pointer-events-none opacity-60': avatarForm.processing }">
                            <Camera class="size-[18px]" /> {{ profile.avatar_url ? 'Change photo' : 'Upload photo' }}
                        </label>
                        <button v-if="profile.avatar_url && !avatarForm.processing" type="button" class="btn btn-ghost px-4 py-2 text-sm text-rose-600 dark:text-rose-400" :disabled="removing" @click="removePhoto">
                            <LoaderCircle v-if="removing" class="size-[18px] animate-spin" /><Trash2 v-else class="size-[18px]" /> Remove
                        </button>
                    </div>
                    <input id="avatar" ref="fileInput" type="file" class="sr-only" accept="image/png,image/jpeg,image/webp" @change="pickPhoto" />
                    <p v-if="avatarForm.errors.avatar" class="field-error" role="alert">{{ avatarForm.errors.avatar }}</p>
                </div>
            </div>
        </section>

        <!-- Profile info -->
        <form class="card p-5 sm:p-6" novalidate @submit.prevent="saveProfile">
            <h2 class="font-semibold text-slate-900 dark:text-white">Personal information</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Member since {{ formatDate(profile.member_since) }}</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField label="Name" for="name" :error="profileForm.errors.name">
                    <input id="name" v-model="profileForm.name" type="text" autocomplete="name" class="input" :class="{ 'input-error': profileForm.errors.name }" />
                </FormField>
                <FormField label="Email" for="email" :error="profileForm.errors.email">
                    <input id="email" v-model="profileForm.email" type="email" autocomplete="email" class="input" :class="{ 'input-error': profileForm.errors.email }" />
                </FormField>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="btn btn-primary" :disabled="profileForm.processing || !profileForm.isDirty">
                    <LoaderCircle v-if="profileForm.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> Save changes
                </button>
            </div>
        </form>

        <!-- Password -->
        <form class="card p-5 sm:p-6" novalidate @submit.prevent="savePassword">
            <h2 class="font-semibold text-slate-900 dark:text-white">Change password</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Use a long, unique password.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <FormField class="sm:col-span-2" label="Current password" for="current_password" :error="passwordForm.errors.current_password">
                    <PasswordInput id="current_password" v-model="passwordForm.current_password" :icon="false" :invalid="!!passwordForm.errors.current_password" />
                </FormField>
                <FormField label="New password" for="new_password" :error="passwordForm.errors.password">
                    <PasswordInput id="new_password" v-model="passwordForm.password" :icon="false" autocomplete="new-password" :invalid="!!passwordForm.errors.password" />
                </FormField>
                <FormField label="Confirm password" for="confirm_password" :error="passwordForm.errors.password_confirmation">
                    <PasswordInput id="confirm_password" v-model="passwordForm.password_confirmation" :icon="false" autocomplete="new-password" />
                </FormField>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="btn btn-primary" :disabled="passwordForm.processing || !passwordForm.current_password || !passwordForm.password">
                    <LoaderCircle v-if="passwordForm.processing" class="size-[18px] animate-spin" /> Update password
                </button>
            </div>
        </form>

        <button type="button" class="btn w-full border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20" @click="logout">
            <LogOut class="size-[18px]" /> Sign out
        </button>
    </div>
</template>
