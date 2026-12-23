<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Send } from 'lucide-vue-next';
import FormField from '../../Components/FormField.vue';
import { titleCase } from '../../Utils/format';

const props = defineProps({
    classes: { type: Array, required: true },
    genders: { type: Array, required: true },
    bloodGroups: { type: Array, required: true },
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

function submit() {
    form.post('/apply', { forceFormData: true });
}
</script>

<template>
    <Head title="Admission application" />

    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Admission application</h1>
    <p class="mt-1.5 mb-6 text-sm text-slate-500 dark:text-slate-400">Fill in the form. You will get a reference number to track the application.</p>

    <form class="grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="submit">
        <FormField label="Full name" for="name" :error="form.errors.name" class="sm:col-span-2">
            <input id="name" v-model="form.name" type="text" required class="input" :class="{ 'input-error': form.errors.name }" />
        </FormField>
        <FormField label="Name (Bangla)" for="name_bn">
            <input id="name_bn" v-model="form.name_bn" type="text" class="input" />
        </FormField>
        <FormField label="Applying for class" for="school_class_id" :error="form.errors.school_class_id">
            <select id="school_class_id" v-model="form.school_class_id" required class="input" :class="{ 'input-error': form.errors.school_class_id }">
                <option value="" disabled>Select class</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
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
        <FormField label="Photo" :error="form.errors.photo" hint="PNG, JPG or WebP. Saved as WebP." class="sm:col-span-2">
            <input type="file" accept="image/png,image/jpeg,image/webp" class="input" @change="form.photo = $event.target.files[0] ?? null" />
        </FormField>
        <FormField label="Father's name" :error="form.errors.father_name">
            <input v-model="form.father_name" type="text" required class="input" />
        </FormField>
        <FormField label="Father's phone" :error="form.errors.father_phone">
            <input v-model="form.father_phone" type="tel" required class="input" />
        </FormField>
        <FormField label="Mother's name">
            <input v-model="form.mother_name" type="text" class="input" />
        </FormField>
        <FormField label="Mother's phone">
            <input v-model="form.mother_phone" type="tel" class="input" />
        </FormField>
        <FormField label="Email">
            <input v-model="form.email" type="email" class="input" />
        </FormField>
        <FormField label="Present address" class="sm:col-span-2">
            <input v-model="form.present_address" type="text" class="input" />
        </FormField>
        <FormField label="Previous school">
            <input v-model="form.previous_school" type="text" class="input" />
        </FormField>
        <FormField label="Previous class">
            <input v-model="form.previous_class" type="text" class="input" />
        </FormField>
        <div class="flex justify-end sm:col-span-2">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Send v-else class="size-[18px]" /> Submit application
            </button>
        </div>
    </form>
</template>
