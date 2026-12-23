<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { titleCase } from '../../../Utils/format';

const props = defineProps({
    application: { type: Object, required: true },
    classes: { type: Array, required: true },
    genders: { type: Array, required: true },
    bloodGroups: { type: Array, required: true },
});

const a = props.application;

const form = useForm({
    name: a.name || '',
    name_bn: a.name_bn || '',
    gender: a.gender || 'male',
    date_of_birth: a.date_of_birth || '',
    blood_group: a.blood_group || '',
    religion: a.religion || '',
    birth_certificate_no: a.birth_certificate_no || '',
    photo: null,
    father_photo: null,
    mother_photo: null,
    father_name: a.father_name || '',
    father_phone: a.father_phone || '',
    mother_name: a.mother_name || '',
    mother_phone: a.mother_phone || '',
    email: a.email || '',
    present_address: a.present_address || '',
    previous_school: a.previous_school || '',
    previous_class: a.previous_class || '',
    school_class_id: a.school_class_id || '',
    exam_roll: a.exam_roll || '',
    temp_email: a.temp_email || '',
    temp_password: '',
});

function submit() {
    form.transform((data) => ({ ...data, _method: 'put' })).post(`/admissions/${a.id}`, {
        forceFormData: true,
    });
}
</script>

<template>
    <Head :title="`Edit · ${a.name}`" />
    <PageHeader title="Edit temporary admission" :subtitle="a.ref_no">
        <template #actions>
            <Link :href="`/admissions/${a.id}`" class="btn btn-secondary"><ArrowLeft class="size-[18px]" /> Details</Link>
            <Link href="/admissions/temp" class="btn btn-secondary">Temporary list</Link>
        </template>
    </PageHeader>

    <form class="card mx-auto grid max-w-4xl gap-4 p-5 sm:grid-cols-2 sm:p-6" novalidate @submit.prevent="submit">
        <FormField label="Full name" for="name" :error="form.errors.name" class="sm:col-span-2">
            <input id="name" v-model="form.name" type="text" required class="input" :class="{ 'input-error': form.errors.name }" />
        </FormField>
        <FormField label="Name (Bangla)" for="name_bn">
            <input id="name_bn" v-model="form.name_bn" type="text" class="input" />
        </FormField>
        <FormField label="Applying for class" for="school_class_id" :error="form.errors.school_class_id">
            <select id="school_class_id" v-model="form.school_class_id" required class="input">
                <option value="" disabled>Select class</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
        </FormField>
        <FormField label="Exam roll" for="exam_roll">
            <input id="exam_roll" v-model="form.exam_roll" type="text" class="input" />
        </FormField>
        <FormField label="Gender" for="gender">
            <select id="gender" v-model="form.gender" class="input">
                <option v-for="g in genders" :key="g" :value="g">{{ titleCase(g) }}</option>
            </select>
        </FormField>
        <FormField label="Date of birth" for="dob" :error="form.errors.date_of_birth">
            <input id="dob" v-model="form.date_of_birth" type="date" required class="input" />
        </FormField>
        <FormField label="Blood group">
            <select v-model="form.blood_group" class="input">
                <option value="">Optional</option>
                <option v-for="g in bloodGroups" :key="g" :value="g">{{ g }}</option>
            </select>
        </FormField>
        <FormField label="Religion">
            <input v-model="form.religion" type="text" class="input" />
        </FormField>
        <FormField label="Birth registration no.">
            <input v-model="form.birth_certificate_no" type="text" class="input" />
        </FormField>
        <FormField label="Student photo" :error="form.errors.photo" hint="Leave blank to keep the current photo." class="sm:col-span-2">
            <div class="flex flex-wrap items-center gap-3">
                <img v-if="a.photo_url" :src="a.photo_url" alt="" class="size-14 rounded-xl object-cover" />
                <input type="file" accept="image/png,image/jpeg,image/webp" class="input" @change="form.photo = $event.target.files[0] ?? null" />
            </div>
        </FormField>
        <FormField label="Father's name" :error="form.errors.father_name">
            <input v-model="form.father_name" type="text" required class="input" />
        </FormField>
        <FormField label="Father's phone" :error="form.errors.father_phone">
            <input v-model="form.father_phone" type="text" required class="input" />
        </FormField>
        <FormField label="Father's photo" :error="form.errors.father_photo">
            <div class="flex flex-wrap items-center gap-3">
                <img v-if="a.father_photo_url" :src="a.father_photo_url" alt="" class="size-12 rounded-lg object-cover" />
                <input type="file" accept="image/png,image/jpeg,image/webp" class="input" @change="form.father_photo = $event.target.files[0] ?? null" />
            </div>
        </FormField>
        <FormField label="Mother's name">
            <input v-model="form.mother_name" type="text" class="input" />
        </FormField>
        <FormField label="Mother's phone">
            <input v-model="form.mother_phone" type="text" class="input" />
        </FormField>
        <FormField label="Mother's photo" :error="form.errors.mother_photo">
            <div class="flex flex-wrap items-center gap-3">
                <img v-if="a.mother_photo_url" :src="a.mother_photo_url" alt="" class="size-12 rounded-lg object-cover" />
                <input type="file" accept="image/png,image/jpeg,image/webp" class="input" @change="form.mother_photo = $event.target.files[0] ?? null" />
            </div>
        </FormField>
        <FormField label="Email">
            <input v-model="form.email" type="email" class="input" />
        </FormField>
        <FormField label="Present address" class="sm:col-span-2">
            <textarea v-model="form.present_address" rows="2" class="input" />
        </FormField>
        <FormField label="Previous school">
            <input v-model="form.previous_school" type="text" class="input" />
        </FormField>
        <FormField label="Previous class">
            <input v-model="form.previous_class" type="text" class="input" />
        </FormField>

        <div class="sm:col-span-2 rounded-xl border border-slate-200 p-4 dark:border-white/10">
            <h3 class="mb-3 font-semibold text-slate-900 dark:text-white">Temporary login</h3>
            <div class="grid gap-3 sm:grid-cols-2">
                <FormField label="Login email" :error="form.errors.temp_email">
                    <input v-model="form.temp_email" type="email" class="input" />
                </FormField>
                <FormField label="New password" hint="Leave blank to keep the current password." :error="form.errors.temp_password">
                    <input v-model="form.temp_password" type="text" class="input" autocomplete="new-password" placeholder="Optional reset" />
                </FormField>
            </div>
        </div>

        <div class="flex justify-end gap-2 sm:col-span-2">
            <Link :href="`/admissions/${a.id}`" class="btn btn-secondary">Cancel</Link>
            <button type="submit" class="btn btn-primary" :disabled="form.processing"><Save class="size-[18px]" /> Save changes</button>
        </div>
    </form>
</template>
