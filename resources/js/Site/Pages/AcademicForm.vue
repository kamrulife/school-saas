<script setup>
import { computed, onBeforeUnmount, onMounted, reactive } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import css from '../css/apply.css?raw';
import Theme4Academic from './Theme4Academic.vue';

const props = defineProps({
    title: String,
    subtitle: String,
    action: String,
    fields: { type: Array, default: () => [] },
    values: { type: Object, default: () => ({}) },
    error: String,
    admit: { type: Object, default: null },
    certificate: { type: Object, default: null },
});

const page = usePage();
const isT4 = computed(() => page.props.web?.design === '4');
const form = reactive({ ...props.values });
let styleEl;

onMounted(() => {
    if (isT4.value) return;
    styleEl = document.createElement('style');
    styleEl.setAttribute('data-academic-form', '');
    styleEl.textContent = css;
    document.head.appendChild(styleEl);
});
onBeforeUnmount(() => styleEl?.remove());

function submit() {
    router.get(props.action, form, { preserveScroll: true, replace: true });
}

function printCard() {
    window.print();
}

const colClass = computed(() => {
    const n = props.fields?.length || 2;
    if (n >= 3) return 'col-md-4 mb-sm';
    return 'col-md-6 mb-sm';
});

/** School2 uses English field labels on these lookup forms. */
function fieldLabel(field) {
    if (!isT4.value) return field.label;
    const map = { exam: 'Exam', uid: 'Register No', kind: 'Certificate' };
    return map[field.key] || field.label;
}
</script>

<template>
    <Head :title="title" />

    <Theme4Academic v-if="isT4" :title="title" :error="error">
        <form class="printIn t4-academic-form" @submit.prevent="submit">
            <div class="row">
                <div v-for="field in fields" :key="field.key" :class="colClass">
                    <div class="form-group t4-form-group">
                        <label class="control-label">
                            {{ fieldLabel(field) }} <span class="required">*</span>
                        </label>
                        <select
                            v-if="field.type === 'select'"
                            v-model="form[field.key]"
                            class="form-control"
                            required
                        >
                            <option value="" disabled>Select</option>
                            <option
                                v-for="option in field.options"
                                :key="option.value"
                                :value="option.value"
                            >{{ option.label }}</option>
                        </select>
                        <input
                            v-else
                            v-model="form[field.key]"
                            type="text"
                            class="form-control"
                            :placeholder="field.placeholder || ''"
                            required
                            autocomplete="off"
                        >
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-1">
                <i class="las la-plus-circle" aria-hidden="true"></i> Submit
            </button>
        </form>

        <template #result>
            <div v-if="admit" class="t4-academic-result">
                <button type="button" class="btn btn-1" @click="printCard">
                    <i class="las la-print" aria-hidden="true"></i> Print
                </button>
                <article class="academic-card">
                    <header class="academic-head">
                        <img v-if="admit.student.photo_url" :src="admit.student.photo_url" alt="">
                        <div>
                            <h2>প্রবেশ পত্র</h2>
                            <p>{{ admit.exam }}<template v-if="admit.session"> · {{ admit.session }}</template></p>
                        </div>
                    </header>
                    <dl class="academic-facts">
                        <div><dt>নাম</dt><dd>{{ admit.student.name }}</dd></div>
                        <div><dt>রেজিস্টার নম্বর</dt><dd>{{ admit.student.uid }}</dd></div>
                        <div><dt>পিতা</dt><dd>{{ admit.student.father }}</dd></div>
                        <div><dt>শ্রেণি</dt><dd>{{ admit.student.class_name }}<template v-if="admit.student.section_name"> ({{ admit.student.section_name }})</template></dd></div>
                        <div><dt>রোল</dt><dd>{{ admit.student.roll_no || '—' }}</dd></div>
                        <div><dt>তারিখ</dt><dd>{{ admit.starts_on || '—' }}<template v-if="admit.ends_on"> – {{ admit.ends_on }}</template></dd></div>
                    </dl>
                    <table v-if="admit.routines?.length" class="table table-bordered">
                        <thead><tr><th>বিষয়</th><th>তারিখ</th><th>সময়</th></tr></thead>
                        <tbody>
                            <tr v-for="(row, i) in admit.routines" :key="i">
                                <td>{{ row.subject }}</td>
                                <td>{{ row.date }}</td>
                                <td>{{ row.time }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="t4-academic-sub">এই পরীক্ষার রুটিন এখনো যোগ হয়নি।</p>
                </article>
            </div>

            <div v-if="certificate" class="t4-academic-result">
                <button type="button" class="btn btn-1" @click="printCard">
                    <i class="las la-print" aria-hidden="true"></i> Print
                </button>
                <article class="academic-card academic-certificate">
                    <p class="academic-school">{{ certificate.school }}</p>
                    <h2>{{ certificate.title }}</h2>
                    <img v-if="certificate.student.photo_url" :src="certificate.student.photo_url" alt="">
                    <p>{{ certificate.body }}</p>
                    <dl class="academic-facts">
                        <div><dt>রেজিস্টার নম্বর</dt><dd>{{ certificate.student.uid }}</dd></div>
                        <div><dt>শ্রেণি</dt><dd>{{ certificate.student.class_name }}</dd></div>
                        <div><dt>সেশন</dt><dd>{{ certificate.student.session || '—' }}</dd></div>
                    </dl>
                </article>
            </div>
        </template>
    </Theme4Academic>

    <div v-else class="content container">
        <div class="apply-panel">
            <h1 class="apply-heading">{{ title }}</h1>
            <p class="apply-sub">{{ subtitle }}</p>

            <form class="apply-form" @submit.prevent="submit">
                <section class="apply-section">
                    <h2 class="apply-section-title">তথ্য দিন</h2>
                    <div class="apply-grid">
                        <label v-for="field in fields" :key="field.key" class="apply-field">
                            <span>{{ field.label }} <em>*</em></span>
                            <select v-if="field.type === 'select'" v-model="form[field.key]" required>
                                <option value="" disabled>নির্বাচন করুন</option>
                                <option v-for="option in field.options" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                            <input v-else v-model="form[field.key]" type="text" :placeholder="field.placeholder || ''" required autocomplete="off">
                        </label>
                    </div>
                </section>
                <div class="apply-actions">
                    <p class="apply-note"><em>*</em> চিহ্নিত ঘরগুলো আবশ্যক</p>
                    <button type="submit" class="apply-submit">দেখুন</button>
                </div>
            </form>

            <p v-if="error" class="apply-global-error">{{ error }}</p>

            <article v-if="admit" class="academic-card">
                <header class="academic-head">
                    <img v-if="admit.student.photo_url" :src="admit.student.photo_url" alt="">
                    <div>
                        <h2>প্রবেশ পত্র</h2>
                        <p>{{ admit.exam }}<template v-if="admit.session"> · {{ admit.session }}</template></p>
                    </div>
                </header>
                <dl class="academic-facts">
                    <div><dt>নাম</dt><dd>{{ admit.student.name }}</dd></div>
                    <div><dt>রেজিস্টার নম্বর</dt><dd>{{ admit.student.uid }}</dd></div>
                    <div><dt>পিতা</dt><dd>{{ admit.student.father }}</dd></div>
                    <div><dt>শ্রেণি</dt><dd>{{ admit.student.class_name }}<template v-if="admit.student.section_name"> ({{ admit.student.section_name }})</template></dd></div>
                    <div><dt>রোল</dt><dd>{{ admit.student.roll_no || '—' }}</dd></div>
                    <div><dt>তারিখ</dt><dd>{{ admit.starts_on || '—' }}<template v-if="admit.ends_on"> – {{ admit.ends_on }}</template></dd></div>
                </dl>
                <table v-if="admit.routines?.length">
                    <thead><tr><th>বিষয়</th><th>তারিখ</th><th>সময়</th></tr></thead>
                    <tbody>
                        <tr v-for="(row, i) in admit.routines" :key="i">
                            <td>{{ row.subject }}</td>
                            <td>{{ row.date }}</td>
                            <td>{{ row.time }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="apply-note">এই পরীক্ষার রুটিন এখনো যোগ হয়নি।</p>
                <div class="apply-actions"><button type="button" class="apply-submit" @click="printCard">প্রিন্ট</button></div>
            </article>

            <article v-if="certificate" class="academic-card academic-certificate">
                <p class="academic-school">{{ certificate.school }}</p>
                <h2>{{ certificate.title }}</h2>
                <img v-if="certificate.student.photo_url" :src="certificate.student.photo_url" alt="">
                <p>{{ certificate.body }}</p>
                <dl class="academic-facts">
                    <div><dt>রেজিস্টার নম্বর</dt><dd>{{ certificate.student.uid }}</dd></div>
                    <div><dt>শ্রেণি</dt><dd>{{ certificate.student.class_name }}</dd></div>
                    <div><dt>সেশন</dt><dd>{{ certificate.student.session || '—' }}</dd></div>
                </dl>
                <div class="apply-actions"><button type="button" class="apply-submit" @click="printCard">প্রিন্ট</button></div>
            </article>
        </div>
    </div>
</template>
