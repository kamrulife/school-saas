<script setup>
import { nextTick, onMounted } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { KeyRound, LoaderCircle } from 'lucide-vue-next';
import FormField from '../../Components/FormField.vue';
import PasswordInput from '../../Components/PasswordInput.vue';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate, titleCase } from '../../Utils/format';

defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
});

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function savePassword() {
    passwordForm.put('/profile/password', {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
        onError: () => passwordForm.reset('password', 'password_confirmation'),
    });
}

onMounted(async () => {
    if (window.location.hash !== '#password') return;
    await nextTick();
    document.getElementById('password')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
</script>

<template>
    <Head title="প্রোফাইল" />
    <PortalShell
        title="প্রোফাইল"
        subtitle="শিক্ষার্থীর ব্যক্তিগত তথ্য ও পাসওয়ার্ড"
        :children="children"
        :selected="selected"
        :student="student"
        :application="application"
    >
        <div v-if="student" class="space-y-4">
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 bg-slate-50 px-5 py-5 dark:border-white/5 dark:bg-white/5">
                    <img v-if="student.photo_url" :src="student.photo_url" class="size-20 rounded-2xl object-cover object-top" alt="" />
                    <div v-else class="flex size-20 items-center justify-center rounded-2xl bg-sky-600 text-2xl font-bold text-white">{{ student.name.slice(0, 1) }}</div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ student.name }}</h2>
                        <p class="text-sm text-slate-500">{{ student.student_uid }} · {{ student.class_name }}{{ student.section_name ? `-${student.section_name}` : '' }}</p>
                    </div>
                </div>
                <dl class="grid gap-4 p-5 sm:grid-cols-2">
                    <div><dt class="text-xs text-slate-500">রোল</dt><dd class="font-semibold">{{ student.roll_no || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">সেশন</dt><dd class="font-semibold">{{ student.session_name || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">শিফট</dt><dd class="font-semibold">{{ student.shift_name || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">গ্রুপ</dt><dd class="font-semibold">{{ student.group_name || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">লিঙ্গ</dt><dd class="font-semibold">{{ student.gender ? titleCase(student.gender) : '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">জন্ম তারিখ</dt><dd class="font-semibold">{{ formatDate(student.date_of_birth) || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">রক্তের গ্রুপ</dt><dd class="font-semibold">{{ student.blood_group || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">মোবাইল</dt><dd class="font-semibold">{{ student.phone || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">পিতা</dt><dd class="font-semibold">{{ student.father_name || '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">মাতা</dt><dd class="font-semibold">{{ student.mother_name || '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">ঠিকানা</dt><dd class="font-semibold">{{ student.present_address || '—' }}</dd></div>
                </dl>
            </div>

            <form
                id="password"
                class="scroll-mt-24 overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10"
                novalidate
                @submit.prevent="savePassword"
            >
                <div class="flex items-center gap-2 border-b border-slate-100 bg-[#0b3d6e] px-5 py-3.5 text-white dark:border-white/10">
                    <KeyRound class="size-4 opacity-90" />
                    <h2 class="text-sm font-bold">পাসওয়ার্ড পরিবর্তন</h2>
                </div>
                <div class="p-5">
                    <p class="mb-4 text-sm text-slate-500">নিরাপত্তার জন্য শক্তিশালী পাসওয়ার্ড ব্যবহার করুন।</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField
                            class="sm:col-span-2"
                            label="বর্তমান পাসওয়ার্ড"
                            for="current_password"
                            :error="passwordForm.errors.current_password"
                        >
                            <PasswordInput
                                id="current_password"
                                v-model="passwordForm.current_password"
                                :icon="false"
                                :invalid="!!passwordForm.errors.current_password"
                            />
                        </FormField>
                        <FormField label="নতুন পাসওয়ার্ড" for="new_password" :error="passwordForm.errors.password">
                            <PasswordInput
                                id="new_password"
                                v-model="passwordForm.password"
                                :icon="false"
                                autocomplete="new-password"
                                :invalid="!!passwordForm.errors.password"
                            />
                        </FormField>
                        <FormField
                            label="পাসওয়ার্ড নিশ্চিত করুন"
                            for="confirm_password"
                            :error="passwordForm.errors.password_confirmation"
                        >
                            <PasswordInput
                                id="confirm_password"
                                v-model="passwordForm.password_confirmation"
                                :icon="false"
                                autocomplete="new-password"
                            />
                        </FormField>
                    </div>
                    <div class="mt-5 flex justify-end">
                        <button
                            type="submit"
                            class="btn btn-primary"
                            :disabled="passwordForm.processing || !passwordForm.current_password || !passwordForm.password"
                        >
                            <LoaderCircle v-if="passwordForm.processing" class="size-[18px] animate-spin" />
                            পাসওয়ার্ড আপডেট
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </PortalShell>
</template>
