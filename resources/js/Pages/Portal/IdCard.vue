<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Download, FileBadge, IdCard } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    admit_exams: { type: Array, default: () => [] },
});

const examId = ref(props.admit_exams[0]?.id ? String(props.admit_exams[0].id) : '');

const qs = computed(() => (props.selected ? `?student_id=${props.selected}` : ''));
const fileUrl = computed(() => `/portal/student-file.pdf${qs.value}`);
const admitUrl = computed(() => {
    if (!examId.value) return '';
    return `/portal/admit-card/${examId.value}${qs.value}`;
});

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const selectedExam = computed(() => props.admit_exams.find((e) => String(e.id) === String(examId.value)));
</script>

<template>
    <Head title="রেজিস্ট্রেশন কার্ড" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="rc">
            <header class="rc-head">
                <h1>রেজিস্ট্রেশন কার্ড</h1>
                <p>{{ classLabel || 'শ্রেণী' }} · শিক্ষার্থী ফাইল ও এডমিট কার্ড</p>
            </header>

            <!-- ID card preview -->
            <article class="rc-card">
                <div class="rc-card-banner">রেজিস্ট্রেশন কার্ড</div>
                <div class="rc-card-body">
                    <div class="rc-photo">
                        <img v-if="student.photo_url" :src="student.photo_url" :alt="student.name">
                        <span v-else>{{ (student.name || '?').slice(0, 1) }}</span>
                    </div>
                    <div class="rc-info">
                        <h2>{{ student.name_bn || student.name }}</h2>
                        <p v-if="student.name_bn && student.name_bn !== student.name" class="rc-en">{{ student.name }}</p>
                        <dl class="rc-meta">
                            <div>
                                <dt>আইডি</dt>
                                <dd>{{ student.student_uid || '—' }}</dd>
                            </div>
                            <div>
                                <dt>ক্লাস</dt>
                                <dd>{{ classLabel || '—' }}</dd>
                            </div>
                            <div>
                                <dt>রোল</dt>
                                <dd>{{ student.roll_no || '—' }}</dd>
                            </div>
                            <div>
                                <dt>সেশন</dt>
                                <dd>{{ student.session_name || '—' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </article>

            <!-- Details table -->
            <section class="rc-box">
                <div class="rc-box-title">শিক্ষার্থীর তথ্য</div>
                <div class="rc-table-wrap">
                    <table class="rc-table">
                        <tbody>
                            <tr>
                                <th>নাম</th>
                                <td>{{ student.name || '—' }}</td>
                                <th>আইডি</th>
                                <td>{{ student.student_uid || '—' }}</td>
                            </tr>
                            <tr>
                                <th>ক্লাস</th>
                                <td>{{ classLabel || '—' }}</td>
                                <th>রোল</th>
                                <td>{{ student.roll_no || '—' }}</td>
                            </tr>
                            <tr>
                                <th>সেশন</th>
                                <td>{{ student.session_name || '—' }}</td>
                                <th>শিফট</th>
                                <td>{{ student.shift_name || '—' }}</td>
                            </tr>
                            <tr>
                                <th>পিতা</th>
                                <td>{{ student.father_name || '—' }}</td>
                                <th>মাতা</th>
                                <td>{{ student.mother_name || '—' }}</td>
                            </tr>
                            <tr>
                                <th>মোবাইল</th>
                                <td>{{ student.phone || '—' }}</td>
                                <th>রক্তের গ্রুপ</th>
                                <td>{{ student.blood_group || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Downloads -->
            <section id="admit" class="rc-box">
                <div class="rc-box-title">
                    <Download class="size-4" />
                    ডাউনলোডসমূহ
                </div>
                <div class="rc-downloads">
                    <a :href="fileUrl" class="rc-dl">
                        <span class="rc-dl-icon"><IdCard class="size-5" /></span>
                        <span class="rc-dl-text">
                            <strong>রেজিস্ট্রেশন কার্ড</strong>
                            <small>অফিসিয়াল শিক্ষার্থী ফাইল (PDF)</small>
                        </span>
                        <span class="rc-dl-btn">ডাউনলোড</span>
                    </a>

                    <div class="rc-dl-admit">
                        <a
                            v-if="admit_exams.length && examId"
                            :href="admitUrl"
                            target="_blank"
                            rel="noopener"
                            class="rc-dl"
                        >
                            <span class="rc-dl-icon is-admit"><FileBadge class="size-5" /></span>
                            <span class="rc-dl-text">
                                <strong>এডমিট কার্ড</strong>
                                <small>{{ selectedExam?.name || 'পরীক্ষার প্রবেশপত্র' }}</small>
                            </span>
                            <span class="rc-dl-btn">খুলুন</span>
                        </a>
                        <div v-else class="rc-dl is-disabled">
                            <span class="rc-dl-icon is-admit"><FileBadge class="size-5" /></span>
                            <span class="rc-dl-text">
                                <strong>এডমিট কার্ড</strong>
                                <small>এখন কোনো পরীক্ষা নেই</small>
                            </span>
                            <span class="rc-dl-btn is-muted">অপেক্ষায়</span>
                        </div>

                        <label v-if="admit_exams.length > 1" class="rc-exam">
                            <span>পরীক্ষা নির্বাচন</span>
                            <select v-model="examId">
                                <option v-for="e in admit_exams" :key="e.id" :value="String(e.id)">{{ e.name }}</option>
                            </select>
                        </label>
                    </div>
                </div>
            </section>
        </div>
    </PortalShell>
</template>

<style scoped>
.rc {
    --rc-navy: #0b3d6e;
    --rc-line: #d7dee7;
    --rc-muted: #6b7785;
}

.rc-head {
    margin-bottom: 1rem;
    text-align: center;
}
.rc-head h1 {
    margin: 0;
    color: var(--rc-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.rc-head p {
    margin: 0.35rem 0 0;
    color: var(--rc-muted);
    font-size: 0.9rem;
}

.rc-card {
    margin-bottom: 0.85rem;
    overflow: hidden;
    border: 1px solid var(--rc-line);
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .rc-card {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.rc-card-banner {
    padding: 0.65rem 1rem;
    background: linear-gradient(90deg, #0b3d6e 0%, #124a78 55%, #0e5a8a 100%);
    color: #fff;
    font-size: 0.85rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-align: center;
}
.rc-card-body {
    display: grid;
    grid-template-columns: 110px 1fr;
    gap: 1rem;
    padding: 1rem 1.1rem 1.15rem;
}
@media (max-width: 520px) {
    .rc-card-body {
        grid-template-columns: 1fr;
        justify-items: center;
        text-align: center;
    }
}
.rc-photo {
    display: flex;
    width: 110px;
    height: 130px;
    overflow: hidden;
    border: 2px solid #cfd8e3;
    border-radius: 6px;
    background: #e8eef5;
    align-items: center;
    justify-content: center;
    color: #64748b;
    font-size: 2rem;
    font-weight: 800;
}
.rc-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
}
.rc-info {
    min-width: 0;
}
.rc-info h2 {
    margin: 0;
    color: var(--rc-navy);
    font-size: 1.2rem;
    font-weight: 800;
}
:global(.dark) .rc-info h2 {
    color: #f8fafc;
}
.rc-en {
    margin: 0.15rem 0 0;
    color: var(--rc-muted);
    font-size: 0.82rem;
}
.rc-meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.55rem 0.85rem;
    margin: 0.85rem 0 0;
}
@media (max-width: 520px) {
    .rc-meta {
        width: 100%;
        text-align: left;
    }
}
.rc-meta div {
    padding: 0.45rem 0.55rem;
    border: 1px solid var(--rc-line);
    border-radius: 4px;
    background: #f4f8fb;
}
:global(.dark) .rc-meta div {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.rc-meta dt {
    color: var(--rc-muted);
    font-size: 0.68rem;
    font-weight: 600;
}
.rc-meta dd {
    margin: 0.1rem 0 0;
    color: #0f172a;
    font-size: 0.88rem;
    font-weight: 700;
}
:global(.dark) .rc-meta dd {
    color: #e2e8f0;
}

.rc-box {
    margin-bottom: 0.85rem;
    overflow: hidden;
    border: 1px solid var(--rc-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .rc-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.rc-box-title {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.7rem 0.9rem;
    background: var(--rc-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.rc-table-wrap {
    overflow-x: auto;
}
.rc-table {
    width: 100%;
    min-width: 520px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.rc-table th,
.rc-table td {
    border: 1px solid #cfd8e3;
    padding: 0.6rem 0.75rem;
    vertical-align: middle;
}
:global(.dark) .rc-table th,
:global(.dark) .rc-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.rc-table th {
    width: 18%;
    background: #e8eef5;
    color: var(--rc-navy);
    font-weight: 700;
    text-align: left;
    white-space: nowrap;
}
:global(.dark) .rc-table th {
    background: rgb(255 255 255 / 0.06);
    color: #93c5fd;
}
.rc-table td {
    color: #1e293b;
    background: #fff;
    font-weight: 600;
}
:global(.dark) .rc-table td {
    background: transparent;
    color: #e2e8f0;
}
.rc-table tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .rc-table tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}

.rc-downloads {
    display: grid;
    gap: 0.75rem;
    padding: 0.9rem;
}
.rc-dl-admit {
    display: grid;
    gap: 0.55rem;
}
.rc-dl {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.75rem;
    padding: 0.85rem 0.9rem;
    border: 1px solid var(--rc-line);
    border-radius: 6px;
    background: #f4f8fb;
    text-decoration: none;
    transition: border-color 0.15s ease, background 0.15s ease;
}
.rc-dl:hover {
    border-color: #0b3d6e;
    background: #eef5fb;
}
:global(.dark) .rc-dl {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
:global(.dark) .rc-dl:hover {
    background: rgb(255 255 255 / 0.06);
}
.rc-dl.is-disabled {
    opacity: 0.72;
    cursor: not-allowed;
}
.rc-dl-icon {
    display: inline-flex;
    width: 2.5rem;
    height: 2.5rem;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    background: #0b3d6e;
    color: #fff;
}
.rc-dl-icon.is-admit {
    background: #0e7490;
}
.rc-dl-text {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
    gap: 0.1rem;
}
.rc-dl-text strong {
    color: #0f172a;
    font-size: 0.92rem;
    font-weight: 800;
}
:global(.dark) .rc-dl-text strong {
    color: #f8fafc;
}
.rc-dl-text small {
    color: var(--rc-muted);
    font-size: 0.75rem;
}
.rc-dl-btn {
    display: inline-flex;
    min-height: 2rem;
    align-items: center;
    padding: 0.3rem 0.85rem;
    border-radius: 4px;
    background: #0b3d6e;
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
}
.rc-dl-btn.is-muted {
    background: #94a3b8;
}
.rc-exam {
    display: grid;
    gap: 0.3rem;
}
.rc-exam span {
    color: var(--rc-muted);
    font-size: 0.75rem;
    font-weight: 600;
}
.rc-exam select {
    height: 2.35rem;
    padding: 0 0.7rem;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    color: #1e293b;
    font-size: 0.85rem;
    font-weight: 600;
}
:global(.dark) .rc-exam select {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.12);
    color: #e2e8f0;
}

@media (max-width: 640px) {
    .rc-head h1 {
        font-size: 1.25rem;
    }
    .rc-table {
        font-size: 0.8rem;
    }
}
</style>
