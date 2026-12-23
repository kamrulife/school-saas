<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({ lookups: { type: Object, required: true } });
const form = useForm({ school_class_id: '', section_id: '', card_expires_on: '' });
const sections = computed(() => props.lookups.sections.filter((s) => !form.school_class_id || s.parent === Number(form.school_class_id)));
</script>

<template>
    <Head title="Card validity" />
    <PageHeader title="Card validity" subtitle="Set the expiry date for every student in a class.">
        <template #actions>
            <Link href="/cards" class="btn btn-secondary">Card list</Link>
        </template>
    </PageHeader>

    <form class="card mx-auto max-w-xl space-y-4 p-5" @submit.prevent="form.post('/cards/validity')">
        <div>
            <label class="label">Class</label>
            <select v-model="form.school_class_id" class="input">
                <option value="">Select</option>
                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Section</label>
            <select v-model="form.section_id" class="input">
                <option value="">Whole class</option>
                <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
            </select>
        </div>
        <div>
            <label class="label">Expires on</label>
            <input v-model="form.card_expires_on" type="date" class="input" />
        </div>
        <div class="flex justify-end"><button class="btn btn-primary" :disabled="form.processing">Update cards</button></div>
    </form>
</template>
