<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import AcademicTranscript from '../../Components/AcademicTranscript.vue';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/public-result.css?raw';
import Theme4Academic from './Theme4Academic.vue';

const props = defineProps({
    title: String,
    exams: { type: Array, required: true },
    exam_id: { type: [Number, String, null], default: null },
    uid: { type: String, default: '' },
    sheet: { type: Object, default: null },
});

const page = usePage();
const isT4 = computed(() => page.props.web?.design === '4');
const examId = ref(props.exam_id ?? '');
const studentUid = ref(props.uid ?? '');

watch(() => props.exam_id, (v) => { examId.value = v ?? ''; });
watch(() => props.uid, (v) => { studentUid.value = v ?? ''; });

function search() {
    router.get(
        '/results/public',
        { exam_id: examId.value || undefined, uid: studentUid.value.trim() || undefined },
        { preserveScroll: true, replace: true },
    );
}

function reset() {
    router.get('/results/public', { exam_id: examId.value || undefined }, { preserveScroll: true, replace: true });
}

function printSheet() {
    window.print();
}
</script>

<template>
    <Head :title="title || 'পাবলিক ফলাফল'" />
    <PageStyle v-if="!isT4" :css="css" />

    <Theme4Academic
        v-if="isT4"
        :title="title || 'পরীক্ষার রেজাল্ট'"
        :error="uid && !sheet ? 'এই আইডির জন্য প্রকাশিত কোনো ফলাফল পাওয়া যায়নি।' : ''"
    >
        <form class="printIn t4-academic-form" @submit.prevent="search">
            <div class="row">
                <div class="col-md-6 mb-sm">
                    <div class="form-group t4-form-group">
                        <label class="control-label">Exam <span class="required">*</span></label>
                        <select v-model="examId" class="form-control" required>
                            <option disabled value="">Select</option>
                            <option v-for="e in exams" :key="e.id" :value="e.id">{{ e.name }}</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6 mb-sm">
                    <div class="form-group t4-form-group">
                        <label class="control-label">Register No <span class="required">*</span></label>
                        <input
                            v-model="studentUid"
                            type="text"
                            class="form-control"
                            autocomplete="off"
                            placeholder="স্টুডেন্ট আইডি"
                            required
                        >
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-1">
                <i class="las la-plus-circle" aria-hidden="true"></i> Submit
            </button>
        </form>

        <template #result>
            <div v-if="sheet?.transcript" class="t4-academic-result">
                <button type="button" class="btn btn-1" @click="printSheet">
                    <i class="las la-print" aria-hidden="true"></i> Print
                </button>
                <div class="pr-sheet">
                    <AcademicTranscript :transcript="sheet.transcript" />
                </div>
            </div>
        </template>
    </Theme4Academic>

    <div v-else class="content container">
        <div class="apply-panel">
            <h1 class="apply-heading">পরীক্ষার রেজাল্ট</h1>
            <p class="apply-sub">পরীক্ষা ও রেজিস্টার নম্বর দিয়ে ফলাফল দেখুন।</p>

            <form class="apply-form" @submit.prevent="search">
                <section class="apply-section">
                    <h2 class="apply-section-title">ফলাফল খুঁজুন</h2>
                    <div class="apply-grid">
                        <label class="apply-field">
                            <span>পরীক্ষা <em>*</em></span>
                            <select v-model="examId" required>
                                <option disabled value="">পরীক্ষা নির্বাচন করুন</option>
                                <option v-for="e in exams" :key="e.id" :value="e.id">{{ e.name }}</option>
                            </select>
                        </label>
                        <label class="apply-field">
                            <span>রেজিস্টার নম্বর <em>*</em></span>
                            <input v-model="studentUid" type="text" autocomplete="off" placeholder="স্টুডেন্ট আইডি" required>
                        </label>
                    </div>
                </section>
                <div class="apply-actions">
                    <p class="apply-note"><em>*</em> চিহ্নিত ঘরগুলো আবশ্যক</p>
                    <span>
                        <button type="button" class="apply-submit apply-submit--ghost" @click="reset">রিসেট</button>
                        <button type="submit" class="apply-submit">ফলাফল দেখুন</button>
                    </span>
                </div>
            </form>

            <p v-if="uid && !sheet" class="apply-global-error">এই আইডির জন্য প্রকাশিত কোনো ফলাফল পাওয়া যায়নি।</p>

            <section v-if="sheet?.transcript" class="pr-sheet">
                <AcademicTranscript :transcript="sheet.transcript" />
                <div class="apply-actions">
                    <span></span>
                    <button type="button" class="apply-submit" @click="printSheet">প্রিন্ট</button>
                </div>
            </section>

            <p v-else-if="!uid" class="pr-hint">পরীক্ষা ও স্টুডেন্ট আইডি দিয়ে ফলাফল খুঁজুন।</p>
        </div>
    </div>
</template>
