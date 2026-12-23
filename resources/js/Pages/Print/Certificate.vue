<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    kind: { type: String, required: true },
    school: { type: Object, required: true },
    student: { type: Object, default: null },
    students: { type: Array, default: null },
});

function val(value) {
    const v = String(value ?? '').trim();
    return !v || v === '—' ? '' : v;
}

const pages = computed(() => {
    if (Array.isArray(props.students) && props.students.length) return props.students;
    return props.student ? [props.student] : [];
});

const isTransfer = computed(() => props.kind === 'tc');
const isPassCertificate = computed(() => props.kind === 'certificate');
const isTestimonial = computed(() => props.kind === 'character' || isPassCertificate.value);
const titleBn = computed(() => {
    if (isTransfer.value) return 'Transfer Certificate';
    if (isPassCertificate.value) return 'Certificate';
    return val(props.school.title_bn) || 'প্রশংসা পত্র';
});

const websiteHost = computed(() => {
    let w = val(props.school.website);
    if (!w) return '';
    w = w.replace(/^https?:\/\//i, '').replace(/^www\./i, '').replace(/\/+$/, '');
    return w;
});

function genderWord(student, map) {
    const g = String(student?.gender || '').toLowerCase();
    if (g === 'female' || g === 'f' || g === 'girl') return map.f;
    if (g === 'male' || g === 'm' || g === 'boy') return map.m;
    return map.n;
}

function childOf(student) {
    return genderWord(student, { f: 'Daughter of', m: 'Son of', n: 'Son/daughter of' });
}

function hisHer(student) {
    return genderWord(student, { f: 'Her', m: 'His', n: 'His/Her' });
}

function heShe(student) {
    return genderWord(student, { f: 'she', m: 'he', n: 'he/she' });
}

function himHer(student) {
    return genderWord(student, { f: 'her', m: 'him', n: 'him/her' });
}

function HeShe(student) {
    return genderWord(student, { f: 'She', m: 'He', n: 'He/She' });
}

function blank(value, placeholder = '………………') {
    return val(value) || placeholder;
}

const principalTitle = computed(() => {
    const t = val(props.school.principal_title);
    if (!t || t === 'অধ্যক্ষ') return 'Principal';
    return t;
});

const verifierLabel = computed(() => {
    const t = val(props.school.verifier_label);
    if (!t || t === 'যাচাইকারীর স্বাক্ষর') return "Verifier's Signature";
    return t;
});

function gpaLabel(student) {
    const gpa = val(student?.gpa);
    return gpa ? `GPA ${gpa}` : 'GPA ……';
}

function resultLabel(student) {
    const r = val(student?.result_status).toLowerCase();
    if (!r || r === 'passed') return 'Passed';
    if (r === 'failed') return 'Failed';
    return val(student?.result_status);
}

const backgroundUrl = computed(() =>
    val(props.school.background) || '/images/certificates/proshongsa-bg-landscape.png',
);

const certStyle = computed(() => ({
    '--cert-bg': `url('${backgroundUrl.value}')`,
}));
</script>

<template>
    <Head :title="titleBn">
        <link
            rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=Noto+Serif+Bengali:wght@600;700;800&display=swap"
        >
    </Head>

    <p v-if="!pages.length" class="empty">No students found for this exam.</p>

    <article
        v-for="student in pages"
        :key="student.id || student.serial || student.student_uid"
        class="cert"
        :class="kind"
        :style="certStyle"
    >
        <div class="cert-inner">
            <img
                v-if="school.logo"
                :src="school.logo"
                alt=""
                class="watermark"
                aria-hidden="true"
            >
            <div v-if="student.qr" class="qr-box" v-html="student.qr" />
            <div v-if="student.barcode" class="barcode-box" v-html="student.barcode" />
            <div class="photo-box">
                <img v-if="student.photo_url" :src="student.photo_url" alt="" class="photo">
                <span v-else class="photo-placeholder">{{ student.initial || 'S' }}</span>
            </div>

            <header class="cert-head">
                <div class="school-row">
                    <img v-if="school.logo" :src="school.logo" alt="" class="school-logo">
                    <div class="school-text">
                        <h1 class="school">{{ school.full_name }}</h1>
                        <p class="addr">{{ school.address_line }}</p>
                        <p v-if="school.email || school.website" class="contact-line">
                            <template v-if="school.email">E-mail: {{ school.email }}</template>
                            <template v-if="school.email && school.website"> । </template>
                            <template v-if="school.website">Website: www.{{ websiteHost }}</template>
                        </p>
                    </div>
                </div>

                <div class="badge-wrap">
                    <div class="badge">{{ titleBn }}</div>
                </div>
            </header>

            <div class="meta">
                <div class="meta-item">
                    <span>SL No.</span>
                    <span class="dots short">{{ val(student.serial) }}</span>
                </div>
                <div class="meta-item date">
                    <span>Date:</span>
                    <span class="dots short">{{ val(student.issue_date) }}</span>
                </div>
            </div>

            <div class="cert-main">
                <div v-if="isTestimonial" class="body eng">
                    <div class="line">
                        <span class="lbl">This is to certify that</span>
                        <span class="fill grow">{{ blank(student.name) }}</span>
                        <span class="lbl">,</span>
                        <span class="lbl">{{ childOf(student) }}</span>
                        <span class="fill grow">{{ blank(student.father_name) }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">and</span>
                        <span class="fill grow">{{ blank(student.mother_name) }}</span>
                        <span class="lbl">Village/ town.</span>
                        <span class="fill grow">{{ blank(student.village) }}</span>
                        <span class="lbl">Dist.</span>
                        <span class="fill grow">{{ blank(student.district) }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">passed the</span>
                        <span class="fill grow">{{ blank(student.exam_name, 'S.S.C. Examination') }}</span>
                        <span class="lbl">in</span>
                        <span class="fill year">{{ blank(student.year || student.exam_year) }}</span>
                        <span class="lbl">from this school under the</span>
                        <span class="fill grow">{{ blank(school.board_en, 'Education Board') }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">bearing Roll No.</span>
                        <span class="fill year">{{ blank(student.exam_roll) }}</span>
                        <span class="lbl">and Registration No.</span>
                        <span class="fill grow">{{ blank(student.registration_no || student.student_uid) }}</span>
                        <span class="lbl">/</span>
                        <span class="fill year">{{ blank(student.reg_year || student.year) }}</span>
                        <span class="lbl">and obtained Grade Point Average</span>
                        <span class="fill year">{{ blank(student.gpa) }}</span>
                    </div>
                    <div class="line">
                        <span class="fill year">({{ blank(student.letter_grade, '...') }})</span>
                        <span class="lbl">in</span>
                        <span class="fill year">({{ gpaLabel(student) }})</span>
                        <span class="fill grow">{{ resultLabel(student) }}</span>
                        <span class="lbl">. {{ hisHer(student) }} date of birth is</span>
                        <span class="fill grow">{{ blank(student.date_of_birth) }}</span>
                    </div>
                    <p class="line conduct">
                        To the best of my knowledge {{ heShe(student) }} did not take part in any activites subversive of the state or of
                        discipline. {{ hisHer(student) }} conduct and character are good.
                    </p>
                    <p class="line wish-en">
                        I wish {{ himHer(student) }} every success in life.
                    </p>
                </div>

                <div v-else class="body eng">
                    <div class="line">
                        <span class="lbl">This is to certify that</span>
                        <span class="fill grow">{{ blank(student.name) }}</span>
                        <span class="lbl">,</span>
                        <span class="lbl">{{ childOf(student) }}</span>
                        <span class="fill grow">{{ blank(student.father_name) }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">and</span>
                        <span class="fill grow">{{ blank(student.mother_name) }}</span>
                        <span class="lbl">was a student of this institution.</span>
                    </div>
                    <div class="line">
                        <span class="lbl">Class</span>
                        <span class="fill grow">{{ blank(student.class_label) }}</span>
                        <span class="lbl">Session</span>
                        <span class="fill grow">{{ blank(student.session_name) }}</span>
                        <span class="lbl">ID</span>
                        <span class="fill grow">{{ blank(student.student_uid) }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">{{ hisHer(student) }} date of birth is</span>
                        <span class="fill grow">{{ blank(student.date_of_birth) }}</span>
                        <span class="lbl">.</span>
                    </div>
                    <p class="line conduct">
                        {{ HeShe(student) }} is hereby granted permission to transfer from this institution.
                        To the best of my knowledge {{ heShe(student) }} did not take part in any activities
                        subversive of the state or of discipline. {{ hisHer(student) }} conduct and character are good.
                    </p>
                    <p class="line wish-en">
                        I wish {{ himHer(student) }} every success in life.
                    </p>
                </div>
            </div>

            <footer class="cert-foot">
                <div class="sign left">
                    <img v-if="school.verifier_signature" :src="school.verifier_signature" alt="" class="sign-img">
                    <div v-else class="sign-space" />
                    <div class="line" />
                    <p>{{ verifierLabel }}</p>
                </div>
                <div class="sign right">
                    <img v-if="school.signature" :src="school.signature" alt="" class="sign-img">
                    <div v-else class="sign-space" />
                    <p class="role">{{ principalTitle }}</p>
                </div>
            </footer>
        </div>
    </article>
</template>

<style>
@font-face {
    font-family: "Certificate Corsiva";
    src: url("/fonts/certificate/corsiva.woff2") format("woff2");
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}

@font-face {
    font-family: "Piano Script";
    src: url("/fonts/certificate/piano-script.woff2") format("woff2");
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}

.cert {
    --cream: #f7f2e2;
    --gov: #008000;
    --school-red: #e31c23;
    --ink: #111;
    --blue: #1e66c8;
    --magenta: #c2185b;
    box-sizing: border-box;
    width: 297mm;
    height: 210mm;
    margin: 0 auto;
    overflow: hidden;
    background-color: var(--cream);
    background-image: var(--cert-bg);
    background-repeat: no-repeat;
    background-position: center;
    background-size: 100% 100%;
    color: var(--ink);
    font-family: "Noto Sans Bengali", SolaimanLipi, Kalpurush, sans-serif;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

.cert-inner {
    position: relative;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    width: 100%;
    height: 100%;
    padding: 18mm 20mm 18mm;
}

.watermark {
    position: absolute;
    top: 52%;
    left: 50%;
    z-index: 0;
    width: 110mm;
    height: 110mm;
    margin: 0;
    object-fit: contain;
    opacity: 0.14;
    pointer-events: none;
    transform: translate(-50%, -50%);
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

.cert-head,
.meta,
.cert-main {
    position: relative;
    z-index: 1;
}

.qr-box {
    position: absolute;
    top: 22mm;
    left: 26mm;
    z-index: 3;
    width: 28mm;
    height: 28mm;
    padding: 0.8mm;
    background: #fff;
    border: 0.2mm solid #bbb;
    box-sizing: border-box;
}

.qr-box :deep(svg) {
    display: block;
    width: 100%;
    height: 100%;
}

.barcode-box {
    position: absolute;
    top: 24mm;
    right: 26mm;
    z-index: 3;
    width: 52mm;
    height: 11mm;
    padding: 0.6mm 1.2mm;
    background: #fff;
    border: 0.2mm solid #bbb;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
}

.barcode-box :deep(svg) {
    display: block;
    width: 100%;
    height: 8mm;
}

.photo-box {
    position: absolute;
    top: 38mm;
    right: 26mm;
    z-index: 3;
    width: 28mm;
    height: 34mm;
    overflow: hidden;
    background: #fff;
    border: 0.35mm solid #333;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
}

.photo-box .photo {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center top;
}

.photo-box .photo-placeholder {
    font-size: 14px;
    font-weight: 700;
    color: #888;
}

.cert-head {
    flex: 0 0 auto;
    margin-top: 9mm;
    text-align: center;
}

.cert-main {
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    justify-content: center;
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 0 4mm;
}

.school-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4mm;
    width: 100%;
    max-width: 180mm;
    margin: 0 auto;
}

.school-logo {
    flex: 0 0 auto;
    display: block;
    width: 22mm;
    height: 22mm;
    object-fit: contain;
}

.school-text {
    flex: 0 1 auto;
    min-width: 0;
    text-align: left;
}

.school {
    margin: 0;
    font-family: "Noto Serif Bengali", "Noto Sans Bengali", serif;
    font-size: 36px;
    font-weight: 800;
    line-height: 1.15;
    color: var(--school-red);
}

.addr {
    margin: 1mm 0 0;
    font-size: 13px;
    font-weight: 700;
    color: #111;
}

.contact-line {
    margin: 0.8mm 0 0;
    font-family: "Times New Roman", Times, serif;
    font-size: 12.5px;
    font-weight: 700;
    color: #111;
    line-height: 1.3;
}

.badge-wrap {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 3mm;
    margin-top: 14mm;
}

.badge {
    min-width: 48mm;
    padding: 1.4mm 8mm 1.8mm;
    border: 0.35mm solid #f5e6c8;
    border-radius: 999px;
    background: linear-gradient(180deg, #a56b2d 0%, #6e4014 100%);
    box-shadow:
        0 0 0 0.3mm #b71c1c,
        inset 0 0 0 0.25mm rgba(255, 255, 255, 0.22);
    color: #fff;
    font-size: 18px;
    font-weight: 800;
    line-height: 1.15;
}

.meta {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    gap: 16mm;
    width: 100%;
    margin: 1.5mm 0 0;
    padding: 0 4mm;
    font-size: 13.5px;
    font-weight: 600;
}

.meta-item {
    display: flex;
    align-items: baseline;
    gap: 1.5mm;
    flex: 0 0 auto;
}

.meta-item.date {
    justify-content: flex-end;
}

.body {
    width: 100%;
    margin: 0;
    font-size: 13.5px;
    font-weight: 500;
    color: #111;
}

.body.eng {
    width: 100%;
    font-family: "Times New Roman", Times, serif;
    font-size: 15px;
    line-height: 2.05;
    text-align: left;
    word-spacing: normal;
    letter-spacing: normal;
}

.body.eng .line {
    display: flex;
    flex-wrap: nowrap;
    align-items: baseline;
    gap: 1.2mm;
    width: 100%;
    margin: 0 0 1.2mm;
}

.body.eng .line.conduct,
.body.eng .line.wish-en {
    display: block;
    margin-top: 2.5mm;
    line-height: 1.7;
    text-align: justify;
}

.body.eng .line.wish-en {
    margin-top: 2mm;
    text-align: left;
}

.body.eng .lbl {
    flex: 0 0 auto;
    white-space: nowrap;
}

.body.eng .fill {
    flex: 0 0 auto;
    display: inline-flex;
    align-items: flex-end;
    justify-content: center;
    box-sizing: border-box;
    min-width: 16mm;
    min-height: 1.15em;
    margin: 0;
    padding: 0 1.2mm 0.35mm;
    border-bottom: 0.35mm dotted #222;
    font-family: "Times New Roman", Times, serif;
    font-size: 15px;
    font-style: normal;
    font-weight: 700;
    line-height: 1.15;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.body.eng .fill.grow {
    flex: 1 1 0;
    min-width: 18mm;
}

.body.eng .fill.year {
    flex: 0 0 22mm;
    width: 22mm;
    min-width: 22mm;
}

.row {
    display: flex;
    flex-wrap: nowrap;
    align-items: baseline;
    gap: 1.5mm;
    width: 100%;
    margin: 0 0 2.4mm;
    line-height: 1.35;
    white-space: nowrap;
}

.row > span:not(.dots) {
    flex: 0 0 auto;
}

.gap {
    margin-left: 2mm;
}

.dots {
    display: inline-flex;
    align-items: flex-end;
    box-sizing: border-box;
    min-height: 1.2em;
    padding: 0 1mm 0.4mm;
    border-bottom: 0.35mm dotted #222;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.dots.grow {
    flex: 1 1 auto;
    min-width: 20mm;
}

.dots.short {
    flex: 0 0 28mm;
    width: 28mm;
    min-width: 28mm;
    max-width: 28mm;
}

.dots.year {
    flex: 1 1 36mm;
    min-width: 28mm;
    max-width: 48mm;
}

.dots.gpa {
    flex: 1 1 26mm;
    min-width: 22mm;
    max-width: 40mm;
}

.dots.session {
    flex: 1 1 40mm;
    min-width: 30mm;
    max-width: 55mm;
}

.wish {
    margin-top: 1mm;
    justify-content: flex-start;
}

.cert-foot {
    flex: 0 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 12mm;
    width: 100%;
    max-width: none;
    margin: 0 0 2mm;
    padding: 3mm 4mm 0;
    position: relative;
    z-index: 2;
}

.sign {
    min-width: 48mm;
    text-align: center;
}

.sign.left {
    color: var(--blue);
    font-size: 13px;
    font-weight: 700;
}

.sign.left .line {
    width: 44mm;
    margin: 0 auto 2mm;
    border-top: 0.4mm solid var(--blue);
}

.sign p {
    margin: 0;
}

.sign.right .sign-space {
    height: 9mm;
}

.sign-img {
    display: block;
    max-width: 40mm;
    max-height: 11mm;
    margin: 0 auto 1mm;
    object-fit: contain;
}

.sign.right .principal-name {
    margin: 0 0 0.4mm;
    font-size: 13px;
    font-weight: 700;
    color: #111;
}

.sign.right .role {
    display: inline-block;
    margin: 0 auto;
    padding-top: 1.2mm;
    border-top: 0.4mm solid #111;
    font-size: 14px;
    font-weight: 700;
    color: #111;
    min-width: 28mm;
}

.sign.right .school-foot {
    margin-top: 0.5mm;
    font-size: 13px;
    font-weight: 700;
    color: var(--magenta);
    line-height: 1.2;
}

.sign.right .addr-foot {
    margin-top: 0.4mm;
    font-size: 12px;
    font-weight: 700;
    color: var(--blue);
}

.empty {
    padding: 2rem;
    text-align: center;
    color: #64748b;
    font-family: "Noto Sans Bengali", sans-serif;
}

@media screen {
    .cert {
        margin: 8mm auto;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.18);
    }
}

@media print {
    @page {
        size: A4 landscape;
        margin: 0;
    }

    .empty {
        display: none;
    }

    .cert {
        width: 297mm;
        height: 210mm;
        margin: 0;
        box-shadow: none;
        page-break-after: always;
        break-after: page;
    }

    .cert:last-child {
        page-break-after: auto;
        break-after: auto;
    }
}
</style>
