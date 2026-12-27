<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, LoaderCircle, Save } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import ImageUpload from '../../../Components/ImageUpload.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { titleCase } from '../../../Utils/format';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    student: { type: Object, default: null },
    defaults: { type: Object, default: () => ({}) },
    options: { type: Object, required: true },
    genders: { type: Array, required: true },
    bloodGroups: { type: Array, required: true },
    statuses: { type: Array, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();

const editing = computed(() => !!props.student);

const text = [
    'name', 'name_bn', 'gender', 'date_of_birth', 'blood_group', 'religion', 'birth_certificate_no', 'phone', 'email',
    'present_address', 'village', 'post_office', 'upazila', 'district', 'permanent_address', 'medical_notes',
    'father_name', 'father_nid', 'father_phone', 'father_occupation',
    'mother_name', 'mother_nid', 'mother_phone', 'mother_occupation',
    'guardian_name', 'guardian_relation', 'guardian_phone',
    'emergency_name', 'emergency_relation', 'emergency_phone',
    'previous_school', 'previous_class', 'previous_year', 'previous_result', 'previous_tc_no', 'previous_notes',
    'academic_session_id', 'school_class_id', 'section_id', 'shift_id', 'group_id', 'roll_no', 'admitted_on', 'card_expires_on', 'zk_user_id',
];

const initial = Object.fromEntries(text.map((k) => [k, props.student?.[k] ?? props.defaults[k] ?? '']));

const form = useForm({
    ...initial,
    gender: props.student?.gender ?? 'male',
    status: props.student?.status ?? 'active',
    photo: null,
    remove_photo: false,
    father_photo: null,
    remove_father_photo: false,
    mother_photo: null,
    remove_mother_photo: false,
});

const sections = computed(() => props.options.sections.filter((s) => s.school_class_id === Number(form.school_class_id)));

const loadingRoll = ref(false);
let rollRequestSeq = 0;

async function fetchNextRoll() {
    if (props.student) return;
    if (!form.school_class_id) {
        form.roll_no = '';
        return;
    }

    const seq = ++rollRequestSeq;
    loadingRoll.value = true;
    try {
        const params = new URLSearchParams({
            class_id: String(form.school_class_id),
        });
        if (form.academic_session_id) params.set('session_id', String(form.academic_session_id));
        if (form.section_id) params.set('section_id', String(form.section_id));
        const res = await fetch(`/students/next-roll?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) return;
        const data = await res.json();
        if (seq === rollRequestSeq && data.next_roll !== null && data.next_roll !== undefined) {
            form.roll_no = data.next_roll;
        }
    } catch {
        // Ignore network errors; backend will auto-assign on submit if left blank.
    } finally {
        if (seq === rollRequestSeq) loadingRoll.value = false;
    }
}

// A section belongs to one class: clear it if the class changes.
watch(
    () => form.school_class_id,
    () => {
        if (form.section_id && !sections.value.some((s) => s.id === Number(form.section_id))) form.section_id = '';
    },
);

watch(
    [() => form.academic_session_id, () => form.school_class_id, () => form.section_id],
    () => {
        fetchNextRoll();
    },
    { immediate: true },
);

function submit() {
    if (!network.online) return toast.info('Saving a student needs an internet connection.');

    const options = {
        forceFormData: true, // photo upload
        preserveScroll: true,
        onError: () => document.querySelector('[role="alert"]')?.scrollIntoView({ behavior: 'smooth', block: 'center' }),
    };

    // PHP cannot read a multipart PUT body, so an update must be POST + _method=PUT.
    if (editing.value) form.transform((data) => ({ ...data, _method: 'put' })).post(`/students/${props.student.id}`, options);
    else form.post('/students', options);
}

const field = (key) => form.errors[key];
const cls = (key) => ({ 'input-error': form.errors[key] });
</script>

<template>
    <Head :title="editing ? 'Edit student' : 'Add student'" />

    <PageHeader :title="editing ? 'Edit student' : 'Add student'" :subtitle="editing ? `${student.name} · ID ${student.student_uid}` : 'Fields marked * are required.'">
        <template #actions>
            <Link :href="editing ? `/students/${student.id}` : '/students'" class="btn btn-secondary"><ArrowLeft class="size-[18px]" /> Back</Link>
        </template>
    </PageHeader>

    <form class="mx-auto grid max-w-4xl gap-4 sm:gap-5" novalidate @submit.prevent="submit">
        <!-- Personal -->
        <section class="card p-5 sm:p-6">
            <h2 class="mb-4 font-semibold text-slate-900 dark:text-white">Personal information</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                <ImageUpload id="photo" v-model="form.photo" v-model:removed="form.remove_photo" class="sm:col-span-2" label="Photo" square hint="PNG, JPG or WebP. Saved as a square WebP (about 200 KB max)." :current-url="student?.photo_url" :error="field('photo')" />

                <FormField label="Full name *" for="name" :error="field('name')"><input id="name" v-model="form.name" type="text" maxlength="120" class="input" :class="cls('name')" /></FormField>
                <FormField label="Name in Bangla" for="name_bn" :error="field('name_bn')"><input id="name_bn" v-model="form.name_bn" type="text" maxlength="120" class="input" :class="cls('name_bn')" /></FormField>

                <FormField label="Gender *" for="gender" :error="field('gender')">
                    <select id="gender" v-model="form.gender" class="input" :class="cls('gender')"><option v-for="g in genders" :key="g" :value="g">{{ titleCase(g) }}</option></select>
                </FormField>
                <FormField label="Date of birth *" for="dob" :error="field('date_of_birth')"><input id="dob" v-model="form.date_of_birth" type="date" class="input" :class="cls('date_of_birth')" /></FormField>

                <FormField label="Blood group" for="blood" :error="field('blood_group')">
                    <select id="blood" v-model="form.blood_group" class="input" :class="cls('blood_group')"><option value="">Unknown</option><option v-for="b in bloodGroups" :key="b" :value="b">{{ b }}</option></select>
                </FormField>
                <FormField label="Religion" for="religion" :error="field('religion')"><input id="religion" v-model="form.religion" type="text" maxlength="30" class="input" /></FormField>

                <FormField label="Birth registration no." for="bc" :error="field('birth_certificate_no')"><input id="bc" v-model="form.birth_certificate_no" type="text" maxlength="30" class="input" /></FormField>
                <FormField label="Student phone" for="phone" :error="field('phone')"><input id="phone" v-model="form.phone" type="tel" class="input" :class="cls('phone')" /></FormField>

                <FormField class="sm:col-span-2" label="Email" for="email" :error="field('email')"><input id="email" v-model="form.email" type="email" class="input" :class="cls('email')" /></FormField>
                <FormField class="sm:col-span-2" label="Present address" for="present" :error="field('present_address')"><input id="present" v-model="form.present_address" type="text" maxlength="255" class="input" /></FormField>
                <FormField label="Village" for="village" :error="field('village')"><input id="village" v-model="form.village" type="text" maxlength="80" class="input" /></FormField>
                <FormField label="Post office" for="post" :error="field('post_office')"><input id="post" v-model="form.post_office" type="text" maxlength="80" class="input" /></FormField>
                <FormField label="Upazila" for="upazila" :error="field('upazila')"><input id="upazila" v-model="form.upazila" type="text" maxlength="80" class="input" /></FormField>
                <FormField label="District" for="district" :error="field('district')"><input id="district" v-model="form.district" type="text" maxlength="80" class="input" /></FormField>
                <FormField class="sm:col-span-2" label="Permanent address" for="permanent" :error="field('permanent_address')"><input id="permanent" v-model="form.permanent_address" type="text" maxlength="255" class="input" /></FormField>
                <FormField class="sm:col-span-2" label="Medical notes / allergies" for="medical" :error="field('medical_notes')"><textarea id="medical" v-model="form.medical_notes" rows="2" maxlength="2000" class="input resize-none" /></FormField>
            </div>
        </section>

        <!-- Academic -->
        <section class="card p-5 sm:p-6">
            <h2 class="mb-4 font-semibold text-slate-900 dark:text-white">Academic placement</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                <FormField label="Session *" for="session" :error="field('academic_session_id')">
                    <select id="session" v-model="form.academic_session_id" class="input" :class="cls('academic_session_id')">
                        <option value="" disabled>Select session</option>
                        <option v-for="s in options.sessions" :key="s.id" :value="s.id">{{ s.name }}{{ s.is_current ? ' (current)' : '' }}</option>
                    </select>
                </FormField>
                <FormField label="Class *" for="class" :error="field('school_class_id')">
                    <select id="class" v-model="form.school_class_id" class="input" :class="cls('school_class_id')">
                        <option value="" disabled>Select class</option>
                        <option v-for="c in options.classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </FormField>
                <FormField label="Section" for="section" :error="field('section_id')">
                    <select id="section" v-model="form.section_id" class="input" :class="cls('section_id')" :disabled="!form.school_class_id">
                        <option value="">None</option>
                        <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </FormField>
                <FormField label="Shift" for="shift" :error="field('shift_id')">
                    <select id="shift" v-model="form.shift_id" class="input"><option value="">None</option><option v-for="s in options.shifts" :key="s.id" :value="s.id">{{ s.name }}</option></select>
                </FormField>
                <FormField label="Group" for="group" :error="field('group_id')">
                    <select id="group" v-model="form.group_id" class="input"><option value="">None</option><option v-for="g in options.groups || []" :key="g.id" :value="g.id">{{ g.name }}</option></select>
                </FormField>
                <FormField label="Roll no." for="roll" :error="field('roll_no')" :hint="loadingRoll ? 'Fetching next roll…' : (!student ? 'Auto-filled from highest roll + 1 (editable).' : '')">
                    <div class="relative">
                        <input id="roll" v-model="form.roll_no" type="number" min="1" class="input" :class="cls('roll_no')" :placeholder="loadingRoll ? 'Loading…' : ''" />
                        <span v-if="loadingRoll" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-xs text-slate-400">...</span>
                    </div>
                </FormField>
                <FormField label="ZKTeco PIN" for="zk_user_id" :error="field('zk_user_id')" hint="Device user ID — same PIN as on the biometric machine.">
                    <input id="zk_user_id" v-model="form.zk_user_id" class="input" :class="cls('zk_user_id')" placeholder="e.g. 1001" />
                </FormField>
                <FormField label="Admission date" for="admitted" :error="field('admitted_on')"><input id="admitted" v-model="form.admitted_on" type="date" class="input" /></FormField>
                <FormField label="Card expires" for="card_exp" :error="field('card_expires_on')"><input id="card_exp" v-model="form.card_expires_on" type="date" class="input" /></FormField>
                <FormField label="Status" for="status" :error="field('status')">
                    <select id="status" v-model="form.status" class="input"><option v-for="s in statuses" :key="s" :value="s">{{ titleCase(s) }}</option></select>
                </FormField>
            </div>
        </section>

        <!-- Parents -->
        <section class="card p-5 sm:p-6">
            <h2 class="mb-4 font-semibold text-slate-900 dark:text-white">Parents &amp; guardian</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                <ImageUpload
                    id="father_photo"
                    v-model="form.father_photo"
                    v-model:removed="form.remove_father_photo"
                    label="Father's photo (optional)"
                    square
                    hint="PNG, JPG or WebP. Optional."
                    :current-url="student?.father_photo_url"
                    :error="field('father_photo')"
                />
                <ImageUpload
                    id="mother_photo"
                    v-model="form.mother_photo"
                    v-model:removed="form.remove_mother_photo"
                    label="Mother's photo (optional)"
                    square
                    hint="PNG, JPG or WebP. Optional."
                    :current-url="student?.mother_photo_url"
                    :error="field('mother_photo')"
                />

                <FormField label="Father's name" for="fname" :error="field('father_name')"><input id="fname" v-model="form.father_name" type="text" maxlength="120" class="input" /></FormField>
                <FormField label="Father's NID" for="fnid" :error="field('father_nid')" hint="10, 13 or 17 digits"><input id="fnid" v-model="form.father_nid" type="text" inputmode="numeric" class="input" :class="cls('father_nid')" /></FormField>
                <FormField label="Father's phone" for="fphone" :error="field('father_phone')"><input id="fphone" v-model="form.father_phone" type="tel" class="input" :class="cls('father_phone')" /></FormField>
                <FormField label="Father's occupation" for="focc" :error="field('father_occupation')"><input id="focc" v-model="form.father_occupation" type="text" maxlength="80" class="input" /></FormField>

                <FormField label="Mother's name" for="mname" :error="field('mother_name')"><input id="mname" v-model="form.mother_name" type="text" maxlength="120" class="input" /></FormField>
                <FormField label="Mother's NID" for="mnid" :error="field('mother_nid')" hint="10, 13 or 17 digits"><input id="mnid" v-model="form.mother_nid" type="text" inputmode="numeric" class="input" :class="cls('mother_nid')" /></FormField>
                <FormField label="Mother's phone" for="mphone" :error="field('mother_phone')"><input id="mphone" v-model="form.mother_phone" type="tel" class="input" :class="cls('mother_phone')" /></FormField>
                <FormField label="Mother's occupation" for="mocc" :error="field('mother_occupation')"><input id="mocc" v-model="form.mother_occupation" type="text" maxlength="80" class="input" /></FormField>

                <FormField label="Guardian's name" for="gname" :error="field('guardian_name')" hint="If different from the parents"><input id="gname" v-model="form.guardian_name" type="text" maxlength="120" class="input" /></FormField>
                <FormField label="Relation" for="grel" :error="field('guardian_relation')"><input id="grel" v-model="form.guardian_relation" type="text" maxlength="50" class="input" /></FormField>
                <FormField label="Guardian's phone" for="gphone" :error="field('guardian_phone')"><input id="gphone" v-model="form.guardian_phone" type="tel" class="input" :class="cls('guardian_phone')" /></FormField>
            </div>
        </section>

        <!-- Emergency -->
        <section class="card p-5 sm:p-6">
            <h2 class="mb-4 font-semibold text-slate-900 dark:text-white">Emergency contact</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                <FormField label="Name" for="ename" :error="field('emergency_name')"><input id="ename" v-model="form.emergency_name" type="text" maxlength="120" class="input" /></FormField>
                <FormField label="Relation" for="erel" :error="field('emergency_relation')"><input id="erel" v-model="form.emergency_relation" type="text" maxlength="50" class="input" /></FormField>
                <FormField label="Phone *" for="ephone" :error="field('emergency_phone')"><input id="ephone" v-model="form.emergency_phone" type="tel" class="input" :class="cls('emergency_phone')" /></FormField>
            </div>
        </section>

        <!-- Previous school -->
        <section class="card p-5 sm:p-6">
            <h2 class="mb-4 font-semibold text-slate-900 dark:text-white">Previous school</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4">
                <FormField class="sm:col-span-2" label="School name" for="pschool" :error="field('previous_school')"><input id="pschool" v-model="form.previous_school" type="text" maxlength="160" class="input" /></FormField>
                <FormField label="Last class" for="pclass" :error="field('previous_class')"><input id="pclass" v-model="form.previous_class" type="text" maxlength="50" class="input" /></FormField>
                <FormField label="Year" for="pyear" :error="field('previous_year')"><input id="pyear" v-model="form.previous_year" type="text" maxlength="10" class="input" /></FormField>
                <FormField label="Result / GPA" for="presult" :error="field('previous_result')"><input id="presult" v-model="form.previous_result" type="text" maxlength="50" class="input" /></FormField>
                <FormField label="Transfer certificate no." for="ptc" :error="field('previous_tc_no')"><input id="ptc" v-model="form.previous_tc_no" type="text" maxlength="50" class="input" /></FormField>
                <FormField class="sm:col-span-2" label="Notes" for="pnotes" :error="field('previous_notes')"><textarea id="pnotes" v-model="form.previous_notes" rows="2" maxlength="2000" class="input resize-none" /></FormField>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
            <Link :href="editing ? `/students/${student.id}` : '/students'" class="btn btn-secondary">Cancel</Link>
            <button type="submit" class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" />
                {{ form.processing ? 'Saving…' : editing ? 'Save changes' : 'Add student' }}
            </button>
        </div>
    </form>
</template>
