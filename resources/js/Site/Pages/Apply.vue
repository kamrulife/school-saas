<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/apply.css?raw';

defineProps({
    title: String,
    classes: { type: Array, required: true },
    genders: { type: Array, required: true },
    bloodGroups: { type: Array, required: true },
    admissionFee: { type: Number, default: 0 },
    feeRequired: { type: Boolean, default: false },
    paymentGateways: { type: Array, default: () => [] },
});

const form = useForm({
    name: '',
    name_bn: '',
    gender: 'male',
    date_of_birth: '',
    blood_group: '',
    religion: '',
    birth_certificate_no: '',
    photo: null,
    father_photo: null,
    mother_photo: null,
    father_name: '',
    father_phone: '',
    mother_name: '',
    mother_phone: '',
    email: '',
    present_address: '',
    previous_school: '',
    previous_class: '',
    school_class_id: '',
});

const genderLabel = { male: 'ছেলে', female: 'মেয়ে', other: 'অন্যান্য' };
const photoPreview = ref('');
const fatherPhotoPreview = ref('');
const motherPhotoPreview = ref('');

function selectPhoto(event, field = 'photo') {
    const file = event.target.files?.[0] ?? null;
    form[field] = file;

    const preview = field === 'father_photo'
        ? fatherPhotoPreview
        : field === 'mother_photo' ? motherPhotoPreview : photoPreview;

    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = file ? URL.createObjectURL(file) : '';
}

onBeforeUnmount(() => {
    [photoPreview, fatherPhotoPreview, motherPhotoPreview].forEach((preview) => {
        if (preview.value) URL.revokeObjectURL(preview.value);
    });
});

function submit() {
    form.post('/apply', { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="apply-panel">
            <h1 class="apply-heading">অনলাইন আবেদন</h1>
            <p class="apply-sub">নিচের ফর্মটি সঠিকভাবে পূরণ করুন। জমা দেওয়ার পর একটি রেফারেন্স নম্বর পাবেন।</p>
            <div v-if="feeRequired" class="apply-fee-notice">
                <strong>আবেদন ফি: ৳{{ Number(admissionFee).toFixed(2) }}</strong>
                <span v-if="paymentGateways.length">ফর্ম জমা দেওয়ার পর অনলাইনে ফি পরিশোধ করলে আবেদন সম্পূর্ণ হবে।</span>
                <span v-else class="is-error">পেমেন্ট গেটওয়ে বর্তমানে পাওয়া যাচ্ছে না।</span>
            </div>
            <p v-if="form.errors.payment" class="apply-global-error">{{ form.errors.payment }}</p>

            <form class="apply-form" novalidate @submit.prevent="submit">
                <section class="apply-section">
                    <h2 class="apply-section-title"><i class="fa fa-user" aria-hidden="true"></i> শিক্ষার্থীর তথ্য</h2>
                    <div class="apply-grid">
                        <label class="apply-field apply-field--wide">
                            <span>পূর্ণ নাম (ইংরেজি) <em>*</em></span>
                            <input v-model="form.name" type="text" required :class="{ 'is-error': form.errors.name }">
                            <small v-if="form.errors.name">{{ form.errors.name }}</small>
                        </label>
                        <label class="apply-field">
                            <span>নাম (বাংলা)</span>
                            <input v-model="form.name_bn" type="text">
                        </label>
                        <label class="apply-field">
                            <span>যে শ্রেণীতে ভর্তি হতে চান <em>*</em></span>
                            <select v-model="form.school_class_id" required :class="{ 'is-error': form.errors.school_class_id }">
                                <option value="" disabled>শ্রেণী নির্বাচন করুন</option>
                                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>
                            <small v-if="form.errors.school_class_id">{{ form.errors.school_class_id }}</small>
                        </label>
                        <label class="apply-field">
                            <span>লিঙ্গ <em>*</em></span>
                            <select v-model="form.gender">
                                <option v-for="g in genders" :key="g" :value="g">{{ genderLabel[g] || g }}</option>
                            </select>
                        </label>
                        <label class="apply-field">
                            <span>জন্ম তারিখ <em>*</em></span>
                            <input v-model="form.date_of_birth" type="date" required :class="{ 'is-error': form.errors.date_of_birth }">
                            <small v-if="form.errors.date_of_birth">{{ form.errors.date_of_birth }}</small>
                        </label>
                        <label class="apply-field">
                            <span>ধর্ম</span>
                            <input v-model="form.religion" type="text">
                        </label>
                        <label class="apply-field">
                            <span>রক্তের গ্রুপ</span>
                            <select v-model="form.blood_group" :class="{ 'is-error': form.errors.blood_group }">
                                <option value="">নির্বাচন করুন</option>
                                <option v-for="g in bloodGroups" :key="g" :value="g">{{ g }}</option>
                            </select>
                            <small v-if="form.errors.blood_group">{{ form.errors.blood_group }}</small>
                        </label>
                        <label class="apply-field apply-field--wide">
                            <span>জন্ম নিবন্ধন নম্বর</span>
                            <input v-model="form.birth_certificate_no" type="text">
                        </label>
                    </div>
                </section>

                <section class="apply-section">
                    <h2 class="apply-section-title"><i class="fa fa-camera" aria-hidden="true"></i> ছবি আপলোড</h2>
                    <div class="apply-grid">
                        <div class="apply-photos apply-field--wide">
                            <label class="apply-photo-card">
                                <span>শিক্ষার্থীর ছবি</span>
                                <input type="file" accept="image/png,image/jpeg,image/webp" :class="{ 'is-error': form.errors.photo }" @change="selectPhoto($event, 'photo')">
                                <span class="apply-photo-card-box">
                                    <img v-if="photoPreview" :src="photoPreview" alt="শিক্ষার্থীর ছবি">
                                    <template v-else>
                                        <i class="fa fa-user" aria-hidden="true"></i>
                                        <em>ছবি বাছাই করুন</em>
                                    </template>
                                </span>
                                <small v-if="form.errors.photo" class="apply-photo-error">{{ form.errors.photo }}</small>
                                <small v-else class="apply-hint">PNG / JPG / WebP</small>
                            </label>
                            <label class="apply-photo-card">
                                <span>পিতার ছবি <small>(ঐচ্ছিক)</small></span>
                                <input type="file" accept="image/png,image/jpeg,image/webp" :class="{ 'is-error': form.errors.father_photo }" @change="selectPhoto($event, 'father_photo')">
                                <span class="apply-photo-card-box">
                                    <img v-if="fatherPhotoPreview" :src="fatherPhotoPreview" alt="পিতার ছবি">
                                    <template v-else>
                                        <i class="fa fa-male" aria-hidden="true"></i>
                                        <em>ঐচ্ছিক — ছবি বাছাই করুন</em>
                                    </template>
                                </span>
                                <small v-if="form.errors.father_photo" class="apply-photo-error">{{ form.errors.father_photo }}</small>
                            </label>
                            <label class="apply-photo-card">
                                <span>মাতার ছবি <small>(ঐচ্ছিক)</small></span>
                                <input type="file" accept="image/png,image/jpeg,image/webp" :class="{ 'is-error': form.errors.mother_photo }" @change="selectPhoto($event, 'mother_photo')">
                                <span class="apply-photo-card-box">
                                    <img v-if="motherPhotoPreview" :src="motherPhotoPreview" alt="মাতার ছবি">
                                    <template v-else>
                                        <i class="fa fa-female" aria-hidden="true"></i>
                                        <em>ঐচ্ছিক — ছবি বাছাই করুন</em>
                                    </template>
                                </span>
                                <small v-if="form.errors.mother_photo" class="apply-photo-error">{{ form.errors.mother_photo }}</small>
                            </label>
                        </div>
                    </div>
                </section>

                <section class="apply-section">
                    <h2 class="apply-section-title"><i class="fa fa-users" aria-hidden="true"></i> অভিভাবকের তথ্য</h2>
                    <div class="apply-grid">
                        <label class="apply-field">
                            <span>পিতার নাম <em>*</em></span>
                            <input v-model="form.father_name" type="text" required :class="{ 'is-error': form.errors.father_name }">
                            <small v-if="form.errors.father_name">{{ form.errors.father_name }}</small>
                        </label>
                        <label class="apply-field">
                            <span>পিতার মোবাইল <em>*</em></span>
                            <input v-model="form.father_phone" type="tel" required :class="{ 'is-error': form.errors.father_phone }">
                            <small v-if="form.errors.father_phone">{{ form.errors.father_phone }}</small>
                        </label>
                        <label class="apply-field">
                            <span>মাতার নাম</span>
                            <input v-model="form.mother_name" type="text">
                        </label>
                        <label class="apply-field">
                            <span>মাতার মোবাইল</span>
                            <input v-model="form.mother_phone" type="tel" :class="{ 'is-error': form.errors.mother_phone }">
                            <small v-if="form.errors.mother_phone">{{ form.errors.mother_phone }}</small>
                        </label>
                        <label class="apply-field">
                            <span>ইমেইল</span>
                            <input v-model="form.email" type="email" :class="{ 'is-error': form.errors.email }">
                            <small v-if="form.errors.email">{{ form.errors.email }}</small>
                        </label>
                        <label class="apply-field apply-field--wide">
                            <span>বর্তমান ঠিকানা</span>
                            <input v-model="form.present_address" type="text">
                        </label>
                    </div>
                </section>

                <section class="apply-section">
                    <h2 class="apply-section-title"><i class="fa fa-graduation-cap" aria-hidden="true"></i> পূর্ববর্তী শিক্ষা</h2>
                    <div class="apply-grid">
                        <label class="apply-field">
                            <span>পূর্ববর্তী বিদ্যালয়</span>
                            <input v-model="form.previous_school" type="text">
                        </label>
                        <label class="apply-field">
                            <span>পূর্ববর্তী শ্রেণী</span>
                            <input v-model="form.previous_class" type="text">
                        </label>
                    </div>
                </section>

                <div class="apply-actions">
                    <p class="apply-note"><em>*</em> চিহ্নিত ঘরগুলো আবশ্যক</p>
                    <button type="submit" class="apply-submit" :disabled="form.processing || (feeRequired && !paymentGateways.length)">
                        <i class="fa" :class="form.processing ? 'fa-spinner fa-spin' : 'fa-paper-plane'" aria-hidden="true"></i>
                        {{ form.processing ? 'জমা হচ্ছে...' : 'আবেদন জমা দিন' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
