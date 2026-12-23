<script setup>
import { computed, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Download, Printer } from 'lucide-vue-next';

const props = defineProps({
    school: { type: Object, required: true },
    exam: { type: Object, required: true },
    class_id: { type: [Number, String], required: true },
    matrix: { type: Object, required: true },
    generated_at: { type: String, required: true },
    pdf_url: { type: String, required: true },
});

const subjects = computed(() => props.matrix.subjects || []);
const rows = computed(() => props.matrix.rows || []);
const stats = computed(() => props.matrix.stats || {});

function cell(row, subjectId) {
    return row.subjects?.[subjectId] ?? null;
}

function markLabel(c) {
    if (!c) return '—';
    if (c.is_absent) return 'Ab';
    if (c.marks === null || c.marks === undefined) return '—';
    return c.marks;
}

function printPage() {
    window.print();
}

onMounted(() => {
    if (new URLSearchParams(window.location.search).get('print') === '1') {
        setTimeout(printPage, 350);
    }
});
</script>

<template>
    <Head :title="`Result sheet · ${matrix.class_name || ''} · ${exam.name}`" />

    <div class="rs-wrap">
        <div class="rs-toolbar no-print">
            <Link :href="`/results/sheet?exam_id=${exam.id}&class_id=${class_id}`" class="btn btn-secondary">Back</Link>
            <a :href="pdf_url" class="btn btn-secondary">
                <Download class="size-4" />
                Download PDF
            </a>
            <button type="button" class="btn btn-primary" @click="printPage">
                <Printer class="size-4" />
                Print
            </button>
        </div>

        <article class="rs-sheet">
            <header class="rs-head">
                <div class="rs-brand">
                    <img v-if="school.logo" :src="school.logo" alt="" class="rs-logo">
                    <div>
                        <h1>{{ school.name }}</h1>
                        <p v-if="school.address" class="rs-muted">{{ school.address }}</p>
                        <p v-if="school.meta" class="rs-muted">{{ school.meta }}</p>
                    </div>
                </div>
                <div class="rs-badge">
                    <span>RESULT SHEET</span>
                    <strong>{{ matrix.class_name || '—' }}</strong>
                </div>
            </header>

            <div class="rs-meta">
                <div><span>Examination</span><strong>{{ exam.name }}</strong></div>
                <div v-if="exam.session_name"><span>Session</span><strong>{{ exam.session_name }}</strong></div>
                <div><span>Full marks / Pass</span><strong>{{ exam.full_marks }} / {{ exam.pass_marks }}</strong></div>
                <div><span>Generated</span><strong>{{ generated_at }}</strong></div>
            </div>

            <div class="rs-stats">
                <span>Students: <b>{{ stats.total }}</b></span>
                <span>Appeared: <b>{{ stats.appeared }}</b></span>
                <span class="ok">Passed: <b>{{ stats.passed }}</b></span>
                <span class="bad">Failed: <b>{{ stats.failed }}</b></span>
            </div>

            <table class="rs-table">
                <thead>
                    <tr>
                        <th class="c">SL</th>
                        <th class="c">Roll</th>
                        <th class="l">Student name</th>
                        <th v-for="sub in subjects" :key="sub.id" class="c sub">
                            <span :title="sub.name">{{ sub.code || sub.name }}</span>
                        </th>
                        <th class="c">Total</th>
                        <th class="c">GPA</th>
                        <th class="c">Rank</th>
                        <th class="c">Result</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(row, i) in rows" :key="row.student_id" :class="{ fail: row.has_marks && !row.passed, empty: !row.has_marks }">
                        <td class="c">{{ i + 1 }}</td>
                        <td class="c">{{ row.roll_no ?? '—' }}</td>
                        <td class="l name">
                            {{ row.name }}
                            <small v-if="row.section_name">{{ row.section_name }}</small>
                        </td>
                        <td
                            v-for="sub in subjects"
                            :key="`${row.student_id}-${sub.id}`"
                            class="c"
                            :class="{ warn: cell(row, sub.id)?.is_absent || (cell(row, sub.id)?.marks != null && !cell(row, sub.id)?.passed) }"
                        >
                            {{ markLabel(cell(row, sub.id)) }}
                        </td>
                        <td class="c strong">{{ row.has_marks ? row.total : '—' }}</td>
                        <td class="c strong">{{ row.has_marks ? row.gpa : '—' }}</td>
                        <td class="c">{{ row.rank ?? '—' }}</td>
                        <td class="c result">
                            <template v-if="row.has_marks">{{ row.passed ? 'Passed' : 'Failed' }}</template>
                            <template v-else>—</template>
                        </td>
                    </tr>
                    <tr v-if="!rows.length">
                        <td :colspan="6 + subjects.length" class="c empty-row">No students in this class.</td>
                    </tr>
                </tbody>
            </table>

            <footer class="rs-foot">
                <div><span></span><em>Prepared by</em></div>
                <div><span></span><em>Checked by</em></div>
                <div><span></span><em>Controller of Examinations</em></div>
                <div><span></span><em>Principal / Headmaster</em></div>
            </footer>

            <p class="rs-note">Ab = Absent · Subject columns show obtained marks · Rank is among passed students only.</p>
        </article>
    </div>
</template>

<style scoped>
.rs-wrap {
    max-width: 320mm;
    margin: 0 auto;
    padding: 12px 8px 28px;
}

.rs-toolbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 8px;
    margin-bottom: 12px;
}

.rs-sheet {
    background: #fff;
    color: #0f172a;
    border: 1px solid #d8dee8;
    border-radius: 10px;
    padding: 18px 20px 16px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
}

.rs-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding-bottom: 12px;
    border-bottom: 2px solid #0f2744;
}

.rs-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.rs-logo {
    width: 56px;
    height: 56px;
    object-fit: contain;
    flex-shrink: 0;
}

.rs-brand h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 800;
    line-height: 1.25;
    letter-spacing: 0.01em;
    color: #0b1f38;
}

.rs-muted {
    margin: 2px 0 0;
    font-size: 12px;
    color: #64748b;
}

.rs-badge {
    flex-shrink: 0;
    text-align: right;
    padding: 8px 12px;
    border: 1px solid #c7d2e0;
    border-radius: 8px;
    background: linear-gradient(180deg, #f8fafc, #eef2f7);
}

.rs-badge span {
    display: block;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.12em;
    color: #64748b;
}

.rs-badge strong {
    display: block;
    margin-top: 2px;
    font-size: 16px;
    color: #0b1f38;
}

.rs-meta {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    margin: 12px 0 8px;
}

.rs-meta div {
    border: 1px solid #e2e8f0;
    border-radius: 7px;
    padding: 7px 10px;
    background: #f8fafc;
}

.rs-meta span {
    display: block;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
}

.rs-meta strong {
    display: block;
    margin-top: 2px;
    font-size: 13px;
    font-weight: 700;
}

.rs-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    margin: 0 0 10px;
    font-size: 12px;
    color: #334155;
}

.rs-stats .ok b { color: #047857; }
.rs-stats .bad b { color: #be123c; }

.rs-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
    font-size: 11.5px;
}

.rs-table th,
.rs-table td {
    border: 1px solid #cbd5e1;
    padding: 5px 4px;
    vertical-align: middle;
}

.rs-table thead th {
    background: #0f2744;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.rs-table th.sub span {
    display: inline-block;
    max-width: 64px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.rs-table .c { text-align: center; }
.rs-table .l { text-align: left; padding-left: 8px; }
.rs-table .strong { font-weight: 700; }
.rs-table .name {
    font-weight: 600;
    white-space: nowrap;
}
.rs-table .name small {
    display: block;
    font-weight: 500;
    color: #64748b;
    font-size: 10px;
}

.rs-table tbody tr:nth-child(even) { background: #f8fafc; }
.rs-table tbody tr.fail { background: #fff1f2; }
.rs-table tbody tr.empty { color: #94a3b8; }
.rs-table td.warn { color: #be123c; font-weight: 600; }
.rs-table .result { font-weight: 700; font-size: 10.5px; }
.rs-table .empty-row { padding: 18px; color: #64748b; }

.rs-foot {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 18px;
    margin-top: 36px;
    text-align: center;
    font-size: 12px;
    color: #334155;
}

.rs-foot span {
    display: block;
    border-top: 1px solid #64748b;
    margin: 0 8px 6px;
    height: 0;
}

.rs-foot em {
    font-style: normal;
    font-weight: 600;
}

.rs-note {
    margin: 14px 0 0;
    font-size: 10px;
    color: #64748b;
}

@media print {
    @page {
        size: A4 landscape;
        margin: 8mm;
    }

    .rs-wrap {
        max-width: none;
        margin: 0;
        padding: 0;
    }

    .rs-sheet {
        border: 0;
        border-radius: 0;
        box-shadow: none;
        padding: 0;
    }

    .rs-table {
        font-size: 10px;
    }

    .rs-table thead th {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .rs-table tbody tr.fail,
    .rs-table tbody tr:nth-child(even),
    .rs-meta div,
    .rs-badge {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
