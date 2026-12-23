<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    transcript: { type: Object, required: true },
});
</script>

<template>
    <Head>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700&display=swap">
    </Head>

    <article class="at-outer">
        <div class="at">
            <img v-if="transcript.watermark" class="at-watermark" :src="transcript.watermark" alt="">
            <header class="at-top">
                <img v-if="transcript.logo" class="at-logo" :src="transcript.logo" alt="">
                <div v-else class="at-logo at-logo--empty" />
                <div class="at-brand">
                    <h1>{{ transcript.school_name }}</h1>
                    <p class="at-country">{{ transcript.country }}</p>
                    <p v-if="transcript.codes" class="at-codes">{{ transcript.codes }}</p>
                    <p class="at-exam">{{ transcript.exam_name }}<template v-if="transcript.session"> - {{ transcript.session }}</template></p>
                    <p class="at-doc">ACADEMIC TRANSCRIPT</p>
                </div>
                <table v-if="transcript.scale?.length" class="at-scale">
                    <thead>
                        <tr>
                            <th>Letter<br>Grade</th>
                            <th>Class<br>Interval</th>
                            <th>Grade<br>Point</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in transcript.scale" :key="row.grade">
                            <td>{{ row.grade }}</td>
                            <td>{{ row.interval }}</td>
                            <td>{{ row.point }}</td>
                        </tr>
                    </tbody>
                </table>
            </header>

            <div class="at-meta">
                <p class="at-serial">Serial No. : <strong>{{ transcript.serial }}</strong></p>
            </div>

            <div class="at-id-row">
                <table class="at-id">
                    <tbody>
                        <tr>
                            <th>Name of Student</th>
                            <td class="at-colon">:</td>
                            <td class="at-value" colspan="4">{{ transcript.student.name }}</td>
                        </tr>
                        <tr>
                            <th>Father's Name</th>
                            <td class="at-colon">:</td>
                            <td class="at-value" colspan="4">{{ transcript.student.father }}</td>
                        </tr>
                        <tr>
                            <th>Mother's Name</th>
                            <td class="at-colon">:</td>
                            <td class="at-value" colspan="4">{{ transcript.student.mother }}</td>
                        </tr>
                        <tr>
                            <th>Name of Institution</th>
                            <td class="at-colon">:</td>
                            <td class="at-value" colspan="4">{{ transcript.student.institution }}</td>
                        </tr>
                        <tr>
                            <th>Class</th>
                            <td class="at-colon">:</td>
                            <td class="at-value">{{ transcript.student.class_name }}</td>
                            <th>Type</th>
                            <td class="at-colon">:</td>
                            <td class="at-value">{{ transcript.student.type }}</td>
                        </tr>
                        <tr>
                            <th>Roll No.</th>
                            <td class="at-colon">:</td>
                            <td class="at-value">{{ transcript.student.roll_no }}</td>
                            <th>Student ID</th>
                            <td class="at-colon">:</td>
                            <td class="at-value">{{ transcript.student.student_id }}</td>
                        </tr>
                        <tr>
                            <th>Group</th>
                            <td class="at-colon">:</td>
                            <td class="at-value">{{ transcript.student.group }}</td>
                            <th>Date Of Birth</th>
                            <td class="at-colon">:</td>
                            <td class="at-value">{{ transcript.student.dob }}</td>
                        </tr>
                    </tbody>
                </table>
                <div v-if="transcript.qr" class="at-qr" v-html="transcript.qr" />
            </div>

            <table class="at-marks">
                <thead>
                    <tr>
                        <th class="at-sl">Sl.<br>No.</th>
                        <th>Name of Subjects</th>
                        <th>Letter<br>Grade</th>
                        <th>Grade<br>Point</th>
                        <th class="at-gpa-head">GPA<br><small>(Without additional subject)</small></th>
                        <th class="at-gpa-head">GPA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, index) in transcript.rows" :key="row.no || index">
                        <td>{{ row.no }}</td>
                        <td class="at-subject">{{ row.subject }}</td>
                        <td class="at-grade">{{ row.grade }}</td>
                        <td>{{ row.point }}</td>
                        <td v-if="index === 0" class="at-gpa" :rowspan="transcript.rows.length">{{ transcript.gpa_without }}</td>
                        <td v-if="index === 0" class="at-gpa" :rowspan="transcript.rows.length">{{ transcript.gpa }}</td>
                    </tr>
                    <tr class="at-extra-label">
                        <td colspan="6">Additional Subject :</td>
                    </tr>
                    <tr>
                        <td>{{ transcript.additional.no }}</td>
                        <td class="at-subject">{{ transcript.additional.subject }}</td>
                        <td class="at-grade">{{ transcript.additional.grade }}</td>
                        <td>{{ transcript.additional.point }}</td>
                        <td class="at-above">
                            <span>GP Above 2</span>
                            <strong>{{ transcript.additional.above }}</strong>
                        </td>
                        <td />
                    </tr>
                </tbody>
            </table>

            <footer class="at-foot">
                <div class="at-foot-left">
                    <div v-if="transcript.barcode" class="at-barcode" v-html="transcript.barcode" />
                    <p>Date of Publication of Result : <strong>{{ transcript.published_on }}</strong></p>
                </div>
                <div class="at-sign">
                    <img v-if="transcript.signature" class="at-sign-img" :src="transcript.signature" alt="">
                    <span v-else class="at-sign-line" />
                    <span>Principal</span>
                </div>
            </footer>
            <p class="at-note">Note : Benefit of an additional subject is given when its grade point is above 2.00.</p>
        </div>
    </article>
</template>

<style>
.at-outer {
    box-sizing: border-box;
    width: 210mm;
    height: 297mm;
    margin: 0 auto;
    background-color: #1c4f8a;
    background-image: radial-gradient(circle at 5px 5px, #d7ebfa 1.15px, transparent 1.35px);
    background-size: 10px 10px;
    padding: 8px;
    color: #161616;
    font-family: "Times New Roman", "Noto Sans Bengali", Times, serif;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.at {
    position: relative;
    box-sizing: border-box;
    height: 100%;
    min-height: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    background: #fffdf6;
    border: 2px solid #1c4f8a;
    box-shadow: inset 0 0 0 1px #7eadd8;
    padding: 7mm 7mm 5mm;
}

.at-watermark {
    position: absolute;
    left: 50%;
    top: 46%;
    width: 115mm;
    height: 115mm;
    object-fit: contain;
    transform: translate(-50%, -50%);
    opacity: 0.38;
    pointer-events: none;
    z-index: 0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.at > *:not(.at-watermark) {
    position: relative;
    z-index: 1;
}

.at-top {
    display: grid;
    grid-template-columns: 74px minmax(0, 1fr) 168px;
    gap: 10px;
    align-items: start;
}

.at-logo {
    width: 74px;
    height: 74px;
    object-fit: cover;
    border-radius: 50%;
    background: #fff;
}

.at-logo--empty {
    border: 1px solid #c5d4e4;
}

.at-brand {
    text-align: center;
    padding-top: 2px;
}

.at-brand h1 {
    margin: 0;
    font-size: 16px;
    line-height: 1.25;
    font-weight: 700;
    letter-spacing: 0.3px;
    text-transform: uppercase;
}

.at-country {
    margin: 2px 0 0;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.6px;
}

.at-codes {
    margin: 2px 0 0;
    font-size: 11px;
    font-family: "Noto Sans Bengali", "Times New Roman", serif;
}

.at-exam {
    margin: 6px 0 0;
    font-size: 13px;
    font-weight: 700;
    font-family: "Noto Sans Bengali", "Times New Roman", serif;
}

.at-doc {
    margin: 4px 0 0;
    color: #1a4f9c;
    font-size: 15px;
    font-weight: 700;
    letter-spacing: 0.4px;
    text-decoration: underline;
    text-underline-offset: 2px;
}

.at-scale {
    width: 168px;
    border-collapse: collapse;
    font-size: 10px;
    line-height: 1.15;
    background: #fff;
}

.at-scale th,
.at-scale td {
    border: 1px solid #222;
    padding: 2px 3px;
    text-align: center;
    font-weight: 700;
}

.at-meta {
    margin: 8px 0 6px;
}

.at-serial {
    margin: 0;
    font-size: 13px;
}

.at-barcode {
    width: 58mm;
    height: 14mm;
    margin: 0 0 3mm;
    padding: 1mm 1.5mm;
    background: #fff;
    border: 0.2mm solid #bbb;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
}

.at-barcode :deep(svg) {
    display: block;
    width: 100%;
    height: 11mm;
}

.at-id-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 32mm;
    gap: 10px;
    align-items: end;
    margin: 0 0 8px;
}

.at-qr {
    width: 32mm;
    height: 32mm;
    padding: 1mm;
    background: #fff;
    border: 0.2mm solid #bbb;
    box-sizing: border-box;
    justify-self: end;
}

.at-qr :deep(svg) {
    display: block;
    width: 100%;
    height: 100%;
}

.at-id {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
    font-size: 13.5px;
}

.at-id th,
.at-id td {
    border: none;
    padding: 1px 0;
    text-align: left;
    font-weight: 400;
    background: transparent;
    vertical-align: baseline;
}

.at-id th {
    width: 158px;
    font-weight: 400;
}

.at-id tr th:nth-of-type(2) {
    width: 118px;
    padding-left: 16px;
}

.at-colon {
    width: 14px;
    text-align: center !important;
}

.at-value {
    font-style: italic;
    font-weight: 700 !important;
    font-family: "Noto Sans Bengali", "Times New Roman", serif;
}

.at-marks {
    width: 100%;
    height: 100%;
    flex: 1 1 auto;
    border-collapse: collapse;
    font-size: 13px;
    background: #fff;
}

.at-marks th,
.at-marks td {
    border: 1px solid #222;
    padding: 4px 6px;
    text-align: center;
    vertical-align: middle;
}

.at-marks thead th {
    font-weight: 700;
    line-height: 1.15;
    background: #fff;
}

.at-gpa-head small {
    display: block;
    font-size: 10px;
    font-weight: 600;
}

.at-sl {
    width: 42px;
}

.at-subject {
    text-align: left !important;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.2px;
}

.at-grade {
    font-weight: 700;
    width: 78px;
}

.at-gpa {
    font-size: 22px;
    font-weight: 700;
    width: 92px;
}

.at-extra-label td {
    text-align: left !important;
    font-weight: 700;
    padding-left: 8px !important;
}

.at-above span,
.at-above strong {
    display: block;
}

.at-above span {
    font-size: 11px;
    font-weight: 700;
}

.at-above strong {
    font-size: 16px;
}

.at-foot {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    margin-top: 6mm;
    font-size: 13px;
}

.at-foot-left {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    min-width: 0;
}

.at-foot-left p {
    margin: 0;
}

.at-sign {
    min-width: 170px;
    text-align: center;
}

.at-sign-img {
    display: block;
    max-width: 42mm;
    max-height: 16mm;
    margin: 0 auto 1mm;
    object-fit: contain;
}

.at-sign-line {
    display: block;
    width: 38mm;
    height: 12mm;
    margin: 0 auto 1mm;
    border-bottom: 1px solid #222;
}

.at-sign span {
    display: block;
    margin-top: 2px;
    font-size: 13px;
}

.at-note {
    margin: 8px 0 2px;
    font-size: 11px;
}

@media print {
    .at-outer {
        margin: 0;
        box-shadow: none;
    }
}
</style>
