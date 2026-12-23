<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import FormField from '../../../Components/FormField.vue';
import ImageUpload from '../../../Components/ImageUpload.vue';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    template: { type: Object, default: null },
    kind: { type: String, required: true },
    kinds: { type: Object, required: true },
    placeholders: { type: Array, required: true },
});

const defaultBodies = {
    testimonial: `<div style="text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:14px">{print_date}</div>
<div style="text-align:center">{logo}</div>
<div style="text-align:center"><b><span style="font-size:26px;font-family:'Times New Roman',Times,serif">{institute_name}</span></b></div>
<div style="text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:13px">{institute_email} | {institute_mobile_no}</div>
<div style="text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:13px">{institute_address}</div>
<table style="width:100%;border:none;margin:10px 0 6px"><tr>
<td style="width:32%;text-align:left;font-family:Arial,Helvetica,sans-serif;font-size:13px"><b>Registration No</b>: {register_no}</td>
<td style="width:36%;text-align:center">{student_photo}</td>
<td style="width:32%;text-align:right;font-family:Arial,Helvetica,sans-serif;font-size:13px"><b>Admission On</b>: {admission_date}</td>
</tr></table>
<div style="text-align:center;margin:6px 0 10px"><span style="font-size:22px;font-family:'Times New Roman',Times,serif"><b>{title}</b></span></div>
<div class="script-line">This Is To Certify That <b>{name}</b>, son/daughter of <b>{father_name}</b> &amp; <b>{mother_name}</b>, of <b>{institute_name}</b>, bearing Roll <b>{roll}</b>, class <b>{class}</b>, has been a regular student in the year <b>{year}</b>. Date of birth as recorded is <b>{birthday}</b>. Obtained GPA <b>{result_status}</b> in the scale of 5.00.</div>
<div style="display:flex;justify-content:space-between;margin-top:18px;font-family:Arial,Helvetica,sans-serif;font-size:13px"><span>Date of Publication of Result: {print_date}</span><span>{signature}<br>Principal signature</span></div>`,
    certificate: `<div style="text-align:center">{logo}</div>
<div style="text-align:center"><b><span style="font-size:26px;font-family:'Times New Roman',Times,serif">{institute_name}</span></b></div>
<div style="text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:13px">{institute_address}</div>
<div style="text-align:center;margin:12px 0"><span style="font-size:22px;font-family:'Times New Roman',Times,serif"><b>Certificate</b></span></div>
<div class="script-line">This is to certify that <b>{name}</b>, son/daughter of <b>{father_name}</b>, is a regular student of this institution. His/her conduct and character have been found satisfactory.</div>
<div style="display:flex;justify-content:space-between;margin-top:28px">{print_date}<span>{signature}</span></div>`,
    transfer: `<div style="text-align:center">{logo}</div>
<div style="text-align:center"><b>{institute_name}</b></div>
<div style="text-align:center">{institute_address}</div>
<div style="text-align:center;margin:12px 0"><b>Transfer Certificate</b></div>
<p style="font-family:Arial,sans-serif;line-height:1.6">This is to certify that <b>{name}</b>, son/daughter of {father_name}, ID {register_no}, was a student of {class}, section {section}, session {session}. He/she is released from this institution on request.</p>
<div style="display:flex;justify-content:space-between;margin-top:28px">{print_date}<span>{signature}</span></div>`,
    id_card: `<div style="display:flex;align-items:center;gap:8px">{logo}<div><div style="font-family:Arial,sans-serif;font-size:14px;font-weight:bold">{institute_name}</div><div style="font-family:Arial,sans-serif;font-size:10px">{institute_address}</div></div></div>
<hr>
<div style="display:flex;gap:8px;margin-top:6px">
<div>{student_photo}</div>
<div style="font-family:Arial,sans-serif;font-size:12px;line-height:1.45">
Name: <b>{name}</b><br>
Class: {class} {section}<br>
Roll: {roll}<br>
ID: {register_no}
</div>
<div>{qr_code}</div>
</div>
<div style="text-align:right;margin-top:8px">{signature}</div>`,
    admit_card: `<div style="text-align:center">{logo}</div>
<div style="text-align:center;font-family:Arial,sans-serif;font-size:22px;font-weight:bold">{institute_name}</div>
<div style="text-align:center;font-family:Arial,sans-serif;font-size:13px">{institute_address}</div>
<div style="text-align:center;margin:8px 0;font-family:Arial,sans-serif;font-size:20px"><b>ADMIT CARD</b></div>
<div style="text-align:center;font-family:Arial,sans-serif">{exam_name}</div>
<table style="width:100%;margin-top:12px;font-family:Arial,sans-serif;font-size:14px">
<tr>
<td style="width:110px;vertical-align:top">{student_photo}</td>
<td>
Name: <b>{name}</b><br>
Father: {father_name}<br>
Class: {class} {section} &nbsp; Roll: {roll}<br>
Reg. No: {register_no}<br>
Date of Birth: {birthday}
</td>
<td style="width:90px;vertical-align:top">{qr_code}</td>
</tr>
</table>
<div style="margin-top:12px">{subject_list_table}</div>
<div style="display:flex;justify-content:space-between;margin-top:24px;font-family:Arial,sans-serif;font-size:13px">
<span>Date: {print_date}</span>
<span style="text-align:center">{signature}<br>Controller of Examinations</span>
</div>`,
};

function kindDefaults(kind) {
    if (kind === 'id_card') {
        return { page_layout: 'custom', layout_width: 86, layout_height: 54, photo_size: 70, top_space: 8, bottom_space: 8, right_space: 8, left_space: 8 };
    }
    if (kind === 'admit_card') {
        return { page_layout: 'custom', layout_width: 210, layout_height: 148, photo_size: 100, top_space: 16, bottom_space: 16, right_space: 16, left_space: 16 };
    }
    return { page_layout: 'landscape', layout_width: 297, layout_height: 210, photo_size: 70, top_space: 80, bottom_space: 72, right_space: 80, left_space: 80 };
}

const seeded = kindDefaults(props.template?.kind ?? props.kind);

const form = useForm({
    kind: props.template?.kind ?? props.kind,
    name: props.template?.name ?? '',
    title: props.template?.title ?? props.kinds[props.kind] ?? '',
    body: props.template?.body ?? defaultBodies[props.kind] ?? '',
    accent: props.template?.accent ?? '#1e3a5f',
    footer: props.template?.footer ?? 'Principal',
    sign_left: props.template?.sign_left ?? 'Controller of examinations',
    wish_text: props.template?.wish_text ?? 'I wish him/her all the success in life.',
    school_address: props.template?.school_address ?? '',
    page_layout: props.template?.page_layout ?? seeded.page_layout,
    layout_width: props.template?.layout_width ?? seeded.layout_width,
    layout_height: props.template?.layout_height ?? seeded.layout_height,
    photo_style: props.template?.photo_style ?? 1,
    photo_size: props.template?.photo_size ?? seeded.photo_size,
    top_space: props.template?.top_space ?? seeded.top_space,
    bottom_space: props.template?.bottom_space ?? seeded.bottom_space,
    right_space: props.template?.right_space ?? seeded.right_space,
    left_space: props.template?.left_space ?? seeded.left_space,
    qr_field: props.template?.qr_field ?? 'register_no',
    show_photo: props.template?.show_photo ?? true,
    show_qr: props.template?.show_qr ?? true,
    is_default: props.template?.is_default ?? false,
    background: null,
    logo: null,
    signature: null,
    remove_background: false,
    remove_logo: false,
    remove_signature: false,
});

const isCard = computed(() => ['id_card', 'admit_card'].includes(form.kind));

function applyKindDefaults() {
    const next = kindDefaults(form.kind);
    form.page_layout = next.page_layout;
    form.layout_width = next.layout_width;
    form.layout_height = next.layout_height;
    form.photo_size = next.photo_size;
    form.top_space = next.top_space;
    form.bottom_space = next.bottom_space;
    form.right_space = next.right_space;
    form.left_space = next.left_space;
    if (!props.template) {
        form.body = defaultBodies[form.kind] ?? form.body;
        form.title = props.kinds[form.kind] ?? form.title;
    }
}

function insert(token) {
    form.body = `${form.body || ''}{${token}}`;
}

function payload(data) {
    const out = { ...data };
    if (!out.background) delete out.background;
    if (!out.logo) delete out.logo;
    if (!out.signature) delete out.signature;
    return out;
}

function submit() {
    const options = { forceFormData: true, preserveScroll: true };
    if (props.template) {
        form.transform((data) => ({ ...payload(data), _method: 'put' })).post(`/documents/${props.template.id}`, options);
    } else {
        form.transform(payload).post('/documents', options);
    }
}
</script>

<template>
    <Head :title="template ? 'Edit template' : 'New template'" />
    <PageHeader :title="template ? `Edit ${template.name}` : 'New document template'" subtitle="school1-style: HTML content, tags, background, logo, signature, A4 or custom mm, photo size and print spacing.">
        <template #actions>
            <Link href="/documents" class="btn btn-secondary">All templates</Link>
        </template>
    </PageHeader>

    <form class="card mx-auto max-w-4xl space-y-4 p-5" @submit.prevent="submit">
        <div class="grid gap-4 sm:grid-cols-3">
            <ImageUpload
                id="background"
                v-model="form.background"
                v-model:removed="form.remove_background"
                landscape
                label="Background"
                hint="Print paper. Fills the page 100%."
                :max-mb="8"
                :current-url="template?.background_url"
                :error="form.errors.background"
            />
            <ImageUpload
                id="logo"
                v-model="form.logo"
                v-model:removed="form.remove_logo"
                square
                label="Logo"
                hint="Insert with {logo}"
                :max-mb="4"
                :current-url="template?.logo_url"
                :error="form.errors.logo"
            />
            <ImageUpload
                id="signature"
                v-model="form.signature"
                v-model:removed="form.remove_signature"
                square
                label="Signature"
                hint="Insert with {signature}"
                :max-mb="4"
                :current-url="template?.signature_url"
                :error="form.errors.signature"
            />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <FormField label="Type" :error="form.errors.kind">
                <select v-model="form.kind" class="input" @change="applyKindDefaults">
                    <option v-for="(label, key) in kinds" :key="key" :value="key">{{ label }}</option>
                </select>
            </FormField>
            <FormField label="Template name" :error="form.errors.name">
                <input v-model="form.name" type="text" class="input" placeholder="e.g. Gold testimonial 2026" />
            </FormField>
            <FormField label="Printed title" :error="form.errors.title">
                <input v-model="form.title" type="text" class="input" />
            </FormField>
            <FormField label="School address on certificate" :error="form.errors.school_address">
                <input v-model="form.school_address" type="text" class="input" />
            </FormField>
            <FormField label="Page layout" :error="form.errors.page_layout">
                <select v-model="form.page_layout" class="input">
                    <option value="portrait">A4 (Portrait)</option>
                    <option value="landscape">A4 (Landscape)</option>
                    <option value="custom">Custom (mm)</option>
                </select>
            </FormField>
            <FormField label="QR code text" :error="form.errors.qr_field">
                <select v-model="form.qr_field" class="input">
                    <option value="name">Name</option>
                    <option value="birthday">Birthday</option>
                    <option value="register_no">Register no</option>
                    <option value="roll">Roll</option>
                </select>
            </FormField>
            <FormField v-if="form.page_layout === 'custom' || isCard" label="Layout width (mm)" :error="form.errors.layout_width">
                <input v-model.number="form.layout_width" type="number" min="40" max="420" class="input" />
            </FormField>
            <FormField v-if="form.page_layout === 'custom' || isCard" label="Layout height (mm)" :error="form.errors.layout_height">
                <input v-model.number="form.layout_height" type="number" min="40" max="420" class="input" />
            </FormField>
            <FormField label="User photo style" :error="form.errors.photo_style">
                <select v-model.number="form.photo_style" class="input">
                    <option :value="1">Square</option>
                    <option :value="2">Round</option>
                </select>
            </FormField>
            <FormField label="Photo size (px)" :error="form.errors.photo_size">
                <input v-model.number="form.photo_size" type="number" min="20" max="400" class="input" />
            </FormField>
        </div>

        <div>
            <p class="label mb-2">Layout spacing (px)</p>
            <div class="grid gap-3 sm:grid-cols-4">
                <FormField label="Top" :error="form.errors.top_space">
                    <input v-model.number="form.top_space" type="number" min="0" max="200" class="input" />
                </FormField>
                <FormField label="Bottom" :error="form.errors.bottom_space">
                    <input v-model.number="form.bottom_space" type="number" min="0" max="200" class="input" />
                </FormField>
                <FormField label="Left" :error="form.errors.left_space">
                    <input v-model.number="form.left_space" type="number" min="0" max="200" class="input" />
                </FormField>
                <FormField label="Right" :error="form.errors.right_space">
                    <input v-model.number="form.right_space" type="number" min="0" max="200" class="input" />
                </FormField>
            </div>
        </div>

        <FormField label="Certificate / card content (HTML)" :error="form.errors.body" hint="school1 format. Tags are replaced when you generate. Photo, logo, signature and QR stay as HTML.">
            <textarea v-model="form.body" rows="12" class="input font-mono text-sm" />
        </FormField>

        <div>
            <p class="label mb-2">Insert tag</p>
            <div class="flex flex-wrap gap-1.5">
                <button v-for="p in placeholders" :key="p" type="button" class="rounded-full border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300" @click="insert(p)">{ {{ p }} }</button>
            </div>
        </div>

        <div class="flex flex-wrap gap-4 text-sm">
            <label class="inline-flex items-center gap-2"><input v-model="form.show_photo" type="checkbox" class="size-4 accent-brand-600" /> Show photo</label>
            <label class="inline-flex items-center gap-2"><input v-model="form.show_qr" type="checkbox" class="size-4 accent-brand-600" /> Show QR</label>
            <label class="inline-flex items-center gap-2"><input v-model="form.is_default" type="checkbox" class="size-4 accent-brand-600" /> Default for this type</label>
        </div>

        <div class="flex justify-end"><button class="btn btn-primary" :disabled="form.processing">Save template</button></div>
    </form>
</template>
