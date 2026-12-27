<script setup>
import { nextTick, onMounted } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { KeyRound, LoaderCircle, Lock, Save, UserRound } from 'lucide-vue-next';
import FormField from '../../Components/FormField.vue';
import ImageUpload from '../../Components/ImageUpload.vue';
import PasswordInput from '../../Components/PasswordInput.vue';
import PortalShell from '../../Components/PortalShell.vue';
import { titleCase } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    profile: { type: Object, default: null },
    options: { type: Object, default: () => ({ genders: ['male', 'female', 'other'], blood_groups: [] }) },
});

const p = props.profile ?? {};

const profileForm = useForm({
    name: p.name ?? '',
    name_bn: p.name_bn ?? '',
    photo: null,
    remove_photo: false,
    father_photo: null,
    remove_father_photo: false,
    mother_photo: null,
    remove_mother_photo: false,
    gender: p.gender ?? 'male',
    date_of_birth: p.date_of_birth ?? '',
    blood_group: p.blood_group ?? '',
    religion: p.religion ?? '',
    birth_certificate_no: p.birth_certificate_no ?? '',
    phone: p.phone ?? '',
    email: p.email ?? '',
    present_address: p.present_address ?? '',
    village: p.village ?? '',
    post_office: p.post_office ?? '',
    upazila: p.upazila ?? '',
    district: p.district ?? '',
    permanent_address: p.permanent_address ?? '',
    medical_notes: p.medical_notes ?? '',

    father_name: p.father_name ?? '',
    father_nid: p.father_nid ?? '',
    father_phone: p.father_phone ?? '',
    father_occupation: p.father_occupation ?? '',
    mother_name: p.mother_name ?? '',
    mother_nid: p.mother_nid ?? '',
    mother_phone: p.mother_phone ?? '',
    mother_occupation: p.mother_occupation ?? '',
    guardian_name: p.guardian_name ?? '',
    guardian_relation: p.guardian_relation ?? '',
    guardian_phone: p.guardian_phone ?? '',

    emergency_name: p.emergency_name ?? '',
    emergency_relation: p.emergency_relation ?? '',
    emergency_phone: p.emergency_phone ?? '',

    previous_school: p.previous_school ?? '',
    previous_class: p.previous_class ?? '',
    previous_year: p.previous_year ?? '',
    previous_result: p.previous_result ?? '',
    previous_tc_no: p.previous_tc_no ?? '',
    previous_notes: p.previous_notes ?? '',
});

const field = (k) => profileForm.errors[k];
const cls = (k) => (field(k) ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : '');

function saveProfile() {
    const url = props.selected ? `/portal/profile?student_id=${props.selected}` : '/portal/profile';
    profileForm.post(url, {
        preserveScroll: true,
        forceFormData: true,
    });
}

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
        <div v-if="student && profile" class="space-y-5">
            <form class="space-y-5" novalidate @submit.prevent="saveProfile">
                <!-- Header Summary -->
                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <div class="flex flex-wrap items-center justify-between gap-4 bg-slate-50 px-5 py-4 dark:bg-white/5">
                        <div class="flex items-center gap-4">
                            <img v-if="profile.photo_url" :src="profile.photo_url" class="size-16 rounded-2xl object-cover object-top" alt="" />
                            <div v-else class="flex size-16 items-center justify-center rounded-2xl bg-sky-600 text-xl font-bold text-white">
                                {{ (profile.name || '?').slice(0, 1) }}
                            </div>
                            <div>
                                <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ profile.name }}</h2>
                                <p class="text-sm text-slate-500">{{ student.student_uid }}</p>
                            </div>
                        </div>
                        <button type="submit" class="btn-primary inline-flex items-center gap-2" :disabled="profileForm.processing">
                            <LoaderCircle v-if="profileForm.processing" class="size-4 animate-spin" />
                            <Save v-else class="size-4" />
                            প্রোফাইল সেভ করুন
                        </button>
                    </div>
                </div>

                <!-- 1. Personal information -->
                <section class="overflow-hidden rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <div class="mb-4 flex items-center gap-2 border-b border-slate-100 pb-3 dark:border-white/10">
                        <UserRound class="size-4 text-sky-600" />
                        <h2 class="font-semibold text-slate-900 dark:text-white">Personal information</h2>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <ImageUpload
                            id="photo"
                            v-model="profileForm.photo"
                            v-model:removed="profileForm.remove_photo"
                            class="sm:col-span-2"
                            label="Photo"
                            square
                            hint="PNG, JPG or WebP. Saved as a square WebP (about 200 KB max)."
                            :current-url="profile.photo_url"
                            :error="field('photo')"
                        />
                        <FormField label="Full name *" for="name" :error="field('name')">
                            <input id="name" v-model="profileForm.name" type="text" maxlength="120" class="input" :class="cls('name')" required />
                        </FormField>
                        <FormField label="Name in Bangla" for="name_bn" :error="field('name_bn')">
                            <input id="name_bn" v-model="profileForm.name_bn" type="text" maxlength="120" class="input" :class="cls('name_bn')" />
                        </FormField>
                        <FormField label="Gender *" for="gender" :error="field('gender')">
                            <select id="gender" v-model="profileForm.gender" class="input" :class="cls('gender')" required>
                                <option v-for="g in options.genders" :key="g" :value="g">{{ titleCase(g) }}</option>
                            </select>
                        </FormField>
                        <FormField label="Date of birth *" for="dob" :error="field('date_of_birth')">
                            <input id="dob" v-model="profileForm.date_of_birth" type="date" class="input" :class="cls('date_of_birth')" required />
                        </FormField>
                        <FormField label="Blood group" for="blood_group" :error="field('blood_group')">
                            <select id="blood_group" v-model="profileForm.blood_group" class="input" :class="cls('blood_group')">
                                <option value="">Select</option>
                                <option v-for="bg in options.blood_groups" :key="bg" :value="bg">{{ bg }}</option>
                            </select>
                        </FormField>
                        <FormField label="Religion" for="religion" :error="field('religion')">
                            <input id="religion" v-model="profileForm.religion" type="text" maxlength="30" class="input" :class="cls('religion')" />
                        </FormField>
                        <FormField label="Birth registration no." for="birth_certificate_no" :error="field('birth_certificate_no')">
                            <input id="birth_certificate_no" v-model="profileForm.birth_certificate_no" type="text" maxlength="30" class="input" :class="cls('birth_certificate_no')" />
                        </FormField>
                        <FormField label="Student phone" for="phone" :error="field('phone')">
                            <input id="phone" v-model="profileForm.phone" type="text" maxlength="20" class="input" :class="cls('phone')" />
                        </FormField>
                        <FormField label="Email" for="email" :error="field('email')">
                            <input id="email" v-model="profileForm.email" type="email" maxlength="255" class="input" :class="cls('email')" />
                        </FormField>
                        <FormField class="sm:col-span-2" label="Present address" for="present_address" :error="field('present_address')">
                            <input id="present_address" v-model="profileForm.present_address" type="text" maxlength="255" class="input" :class="cls('present_address')" />
                        </FormField>
                        <FormField label="Village" for="village" :error="field('village')">
                            <input id="village" v-model="profileForm.village" type="text" maxlength="80" class="input" :class="cls('village')" />
                        </FormField>
                        <FormField label="Post office" for="post_office" :error="field('post_office')">
                            <input id="post_office" v-model="profileForm.post_office" type="text" maxlength="80" class="input" :class="cls('post_office')" />
                        </FormField>
                        <FormField label="Upazila" for="upazila" :error="field('upazila')">
                            <input id="upazila" v-model="profileForm.upazila" type="text" maxlength="80" class="input" :class="cls('upazila')" />
                        </FormField>
                        <FormField label="District" for="district" :error="field('district')">
                            <input id="district" v-model="profileForm.district" type="text" maxlength="80" class="input" :class="cls('district')" />
                        </FormField>
                        <FormField class="sm:col-span-2" label="Permanent address" for="permanent_address" :error="field('permanent_address')">
                            <input id="permanent_address" v-model="profileForm.permanent_address" type="text" maxlength="255" class="input" :class="cls('permanent_address')" />
                        </FormField>
                        <FormField class="sm:col-span-2" label="Medical notes / allergies" for="medical_notes" :error="field('medical_notes')">
                            <textarea id="medical_notes" v-model="profileForm.medical_notes" rows="2" maxlength="2000" class="input" :class="cls('medical_notes')" />
                        </FormField>
                    </div>
                </section>

                <!-- 2. Academic placement (Office-Only / Blank-Locked) -->
                <section class="overflow-hidden rounded-2xl bg-slate-50/80 p-5 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900/60 dark:ring-white/10">
                    <div class="mb-4 flex items-center justify-between border-b border-slate-200/80 pb-3 dark:border-white/10">
                        <div class="flex items-center gap-2">
                            <Lock class="size-4 text-slate-400" />
                            <h2 class="font-semibold text-slate-700 dark:text-slate-200">Academic placement</h2>
                        </div>
                        <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-white/10 dark:text-slate-300">অফিস কর্তৃক নিয়ন্ত্রিত</span>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField label="Session" for="locked_session">
                            <input id="locked_session" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Class" for="locked_class">
                            <input id="locked_class" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Section" for="locked_section">
                            <input id="locked_section" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Shift" for="locked_shift">
                            <input id="locked_shift" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Group" for="locked_group">
                            <input id="locked_group" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Roll no." for="locked_roll">
                            <input id="locked_roll" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="ZKTeco PIN" for="locked_zk">
                            <input id="locked_zk" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Admission date" for="locked_admitted">
                            <input id="locked_admitted" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Card expires" for="locked_expires">
                            <input id="locked_expires" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                        <FormField label="Status" for="locked_status">
                            <input id="locked_status" type="text" value="" disabled readonly class="input cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-white/5" />
                        </FormField>
                    </div>
                </section>

                <!-- 3. Parents & guardian -->
                <section class="overflow-hidden rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <h2 class="mb-4 border-b border-slate-100 pb-3 font-semibold text-slate-900 dark:border-white/10 dark:text-white">Parents &amp; guardian</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <ImageUpload
                            id="father_photo"
                            v-model="profileForm.father_photo"
                            v-model:removed="profileForm.remove_father_photo"
                            label="Father's photo"
                            square
                            hint="PNG, JPG or WebP. Saved as a square WebP (about 200 KB max)."
                            :current-url="profile.father_photo_url"
                            :error="field('father_photo')"
                        />
                        <ImageUpload
                            id="mother_photo"
                            v-model="profileForm.mother_photo"
                            v-model:removed="profileForm.remove_mother_photo"
                            label="Mother's photo"
                            square
                            hint="PNG, JPG or WebP. Saved as a square WebP (about 200 KB max)."
                            :current-url="profile.mother_photo_url"
                            :error="field('mother_photo')"
                        />
                        <FormField label="Father's name" for="father_name" :error="field('father_name')">
                            <input id="father_name" v-model="profileForm.father_name" type="text" maxlength="120" class="input" :class="cls('father_name')" />
                        </FormField>
                        <FormField label="Father's NID" for="father_nid" :error="field('father_nid')">
                            <input id="father_nid" v-model="profileForm.father_nid" type="text" maxlength="17" class="input" :class="cls('father_nid')" />
                        </FormField>
                        <FormField label="Father's phone" for="father_phone" :error="field('father_phone')">
                            <input id="father_phone" v-model="profileForm.father_phone" type="text" maxlength="20" class="input" :class="cls('father_phone')" />
                        </FormField>
                        <FormField label="Father's occupation" for="father_occupation" :error="field('father_occupation')">
                            <input id="father_occupation" v-model="profileForm.father_occupation" type="text" maxlength="80" class="input" :class="cls('father_occupation')" />
                        </FormField>
                        <FormField label="Mother's name" for="mother_name" :error="field('mother_name')">
                            <input id="mother_name" v-model="profileForm.mother_name" type="text" maxlength="120" class="input" :class="cls('mother_name')" />
                        </FormField>
                        <FormField label="Mother's NID" for="mother_nid" :error="field('mother_nid')">
                            <input id="mother_nid" v-model="profileForm.mother_nid" type="text" maxlength="17" class="input" :class="cls('mother_nid')" />
                        </FormField>
                        <FormField label="Mother's phone" for="mother_phone" :error="field('mother_phone')">
                            <input id="mother_phone" v-model="profileForm.mother_phone" type="text" maxlength="20" class="input" :class="cls('mother_phone')" />
                        </FormField>
                        <FormField label="Mother's occupation" for="mother_occupation" :error="field('mother_occupation')">
                            <input id="mother_occupation" v-model="profileForm.mother_occupation" type="text" maxlength="80" class="input" :class="cls('mother_occupation')" />
                        </FormField>
                        <FormField label="Guardian's name" for="guardian_name" :error="field('guardian_name')">
                            <input id="guardian_name" v-model="profileForm.guardian_name" type="text" maxlength="120" class="input" :class="cls('guardian_name')" />
                        </FormField>
                        <FormField label="Relation" for="guardian_relation" :error="field('guardian_relation')">
                            <input id="guardian_relation" v-model="profileForm.guardian_relation" type="text" maxlength="50" class="input" :class="cls('guardian_relation')" />
                        </FormField>
                        <FormField class="sm:col-span-2" label="Guardian's phone" for="guardian_phone" :error="field('guardian_phone')">
                            <input id="guardian_phone" v-model="profileForm.guardian_phone" type="text" maxlength="20" class="input" :class="cls('guardian_phone')" />
                        </FormField>
                    </div>
                </section>

                <!-- 4. Emergency contact -->
                <section class="overflow-hidden rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <h2 class="mb-4 border-b border-slate-100 pb-3 font-semibold text-slate-900 dark:border-white/10 dark:text-white">Emergency contact</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <FormField label="Name" for="emergency_name" :error="field('emergency_name')">
                            <input id="emergency_name" v-model="profileForm.emergency_name" type="text" maxlength="120" class="input" :class="cls('emergency_name')" />
                        </FormField>
                        <FormField label="Relation" for="emergency_relation" :error="field('emergency_relation')">
                            <input id="emergency_relation" v-model="profileForm.emergency_relation" type="text" maxlength="50" class="input" :class="cls('emergency_relation')" />
                        </FormField>
                        <FormField label="Phone *" for="emergency_phone" :error="field('emergency_phone')">
                            <input id="emergency_phone" v-model="profileForm.emergency_phone" type="text" maxlength="20" class="input" :class="cls('emergency_phone')" required />
                        </FormField>
                    </div>
                </section>

                <!-- 5. Previous school -->
                <section class="overflow-hidden rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <h2 class="mb-4 border-b border-slate-100 pb-3 font-semibold text-slate-900 dark:border-white/10 dark:text-white">Previous school</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField class="sm:col-span-2" label="School name" for="previous_school" :error="field('previous_school')">
                            <input id="previous_school" v-model="profileForm.previous_school" type="text" maxlength="160" class="input" :class="cls('previous_school')" />
                        </FormField>
                        <FormField label="Last class" for="previous_class" :error="field('previous_class')">
                            <input id="previous_class" v-model="profileForm.previous_class" type="text" maxlength="50" class="input" :class="cls('previous_class')" />
                        </FormField>
                        <FormField label="Year" for="previous_year" :error="field('previous_year')">
                            <input id="previous_year" v-model="profileForm.previous_year" type="text" maxlength="10" class="input" :class="cls('previous_year')" />
                        </FormField>
                        <FormField label="Result / GPA" for="previous_result" :error="field('previous_result')">
                            <input id="previous_result" v-model="profileForm.previous_result" type="text" maxlength="50" class="input" :class="cls('previous_result')" />
                        </FormField>
                        <FormField label="Transfer certificate no." for="previous_tc_no" :error="field('previous_tc_no')">
                            <input id="previous_tc_no" v-model="profileForm.previous_tc_no" type="text" maxlength="50" class="input" :class="cls('previous_tc_no')" />
                        </FormField>
                        <FormField class="sm:col-span-2" label="Notes" for="previous_notes" :error="field('previous_notes')">
                            <textarea id="previous_notes" v-model="profileForm.previous_notes" rows="2" maxlength="2000" class="input" :class="cls('previous_notes')" />
                        </FormField>
                    </div>
                </section>

                <div class="flex justify-end">
                    <button type="submit" class="btn-primary inline-flex items-center gap-2" :disabled="profileForm.processing">
                        <LoaderCircle v-if="profileForm.processing" class="size-4 animate-spin" />
                        <Save v-else class="size-4" />
                        প্রোফাইল সেভ করুন
                    </button>
                </div>
            </form>

            <!-- Password Change -->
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
                    <div class="mt-4 flex justify-end">
                        <button type="submit" class="btn-primary inline-flex items-center gap-2" :disabled="passwordForm.processing">
                            <LoaderCircle v-if="passwordForm.processing" class="size-4 animate-spin" />
                            পাসওয়ার্ড আপডেট করুন
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </PortalShell>
</template>
