<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarCheck,
    FileSpreadsheet,
    Megaphone,
    Wallet,
} from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate, formatMoney } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    notices: { type: Array, default: () => [] },
    student: { type: Object, default: null },
    attendance: { type: Array, default: () => [] },
    homework: { type: Array, default: () => [] },
    diaries: { type: Array, default: () => [] },
    routine: { type: Array, default: () => [] },
    results: { type: Array, default: () => [] },
    class_tests: { type: Array, default: () => [] },
    invoices: { type: Array, default: () => [] },
    leaves: { type: Array, default: () => [] },
    application: { type: Object, default: null },
    subjects: { type: Array, default: () => [] },
    teachers: { type: Array, default: () => [] },
    todayRoutine: { type: Array, default: () => [] },
    stats: { type: Object, default: null },
    paymentGateways: { type: Array, default: () => [] },
});

const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return 'শুভ সকাল';
    if (h < 17) return 'শুভ দুপুর';
    return 'শুভ সন্ধ্যা';
});

const dayNames = {
    0: 'রবিবার',
    1: 'সোমবার',
    2: 'মঙ্গলবার',
    3: 'বুধবার',
    4: 'বৃহস্পতিবার',
    5: 'শুক্রবার',
    6: 'শনিবার',
};

const statusBn = {
    present: 'উপস্থিত',
    absent: 'অনুপস্থিত',
    late: 'বিলম্ব',
    leave: 'ছুটি',
};

const todayLabel = computed(() =>
    new Date().toLocaleDateString('bn-BD', { day: 'numeric', month: 'long', year: 'numeric' }),
);

const todayDayName = computed(() => dayNames[new Date().getDay()] || 'আজ');

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' · ');
});

const qs = computed(() => (props.selected ? `?student_id=${props.selected}` : ''));

const homeworkRows = computed(() => (props.homework || []).slice(0, 6));
const classTestRows = computed(() => (props.class_tests || []).slice(0, 6));

function classTestResult(row) {
    if (!row.has_mark) return 'এখনও দেওয়া হয়নি';
    if (row.is_absent) return 'অনুপস্থিত';
    return Number(row.marks) >= Number(row.pass_marks) ? 'পাস' : 'ফেল';
}
const diaryRows = computed(() => (props.diaries || []).slice(0, 5));
const noticeRows = computed(() => (props.notices || []).slice(0, 5));
const attendanceRows = computed(() => (props.attendance || []).slice(0, 10));

function attClass(status) {
    if (status === 'present') return 'is-ok';
    if (status === 'absent') return 'is-bad';
    if (status === 'late') return 'is-warn';
    return 'is-mute';
}
</script>

<template>
    <Head title="ড্যাশবোর্ড" />

    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <section v-if="application" class="dash-box mb-3">
            <div class="dash-box-title">ভর্তি আবেদন</div>
            <div class="dash-pad">
                <p class="dash-strong">{{ application.name }}</p>
                <p class="dash-muted">{{ application.ref_no }} · {{ application.class_name }}</p>
            </div>
        </section>

        <div v-if="student" class="dash">
            <header class="dash-head">
                <div class="dash-id">
                    <span class="dash-photo">
                        <img v-if="student.photo_url" :src="student.photo_url" :alt="student.name">
                        <span v-else>{{ student.name.slice(0, 1) }}</span>
                    </span>
                    <div class="min-w-0">
                        <p class="dash-greet">{{ greeting }}</p>
                        <h1>{{ student.name }}</h1>
                        <p>
                            {{ classLabel || 'শ্রেণী' }}
                            <span v-if="student.roll_no"> · রোল {{ student.roll_no }}</span>
                            <span v-if="student.student_uid"> · {{ student.student_uid }}</span>
                        </p>
                    </div>
                </div>
                <div class="dash-head-meta">
                    <span>{{ todayDayName }} · {{ todayLabel }}</span>
                    <a :href="`/portal/student-file.pdf${qs}`" class="dash-btn">রেজিস্ট্রেশন কার্ড</a>
                </div>
            </header>

            <div class="dash-summary">
                <Link :href="`/portal/attendance${qs}`" class="dash-stat">
                    <span class="dash-stat-icon"><CalendarCheck class="size-4" /></span>
                    <strong>{{ stats?.attendance_label ?? '—' }}</strong>
                    <em>উপস্থিতি</em>
                </Link>
                <Link :href="`/portal/results${qs}`" class="dash-stat">
                    <span class="dash-stat-icon"><FileSpreadsheet class="size-4" /></span>
                    <strong>{{ stats?.gpa != null ? stats.gpa : '—' }}</strong>
                    <em>জিপিএ</em>
                </Link>
                <Link :href="`/portal/assignments${qs}`" class="dash-stat">
                    <span class="dash-stat-icon"><BookOpen class="size-4" /></span>
                    <strong>{{ stats?.assignments ?? 0 }}</strong>
                    <em>অ্যাসাইনমেন্ট</em>
                </Link>
                <Link :href="`/portal/notices${qs}`" class="dash-stat">
                    <span class="dash-stat-icon"><Megaphone class="size-4" /></span>
                    <strong>{{ stats?.unread_notices ?? 0 }}</strong>
                    <em>নোটিশ</em>
                </Link>
                <Link :href="`/portal/accounts${qs}`" class="dash-stat is-due">
                    <span class="dash-stat-icon"><Wallet class="size-4" /></span>
                    <strong>{{ formatMoney(stats?.balance ?? 0, true) }}</strong>
                    <em>অ্যাকাউন্ট বাকি</em>
                </Link>
            </div>

            <div class="dash-grid">
                <section class="dash-box">
                    <div class="dash-box-title">
                        <span>ক্লাস টেস্ট</span>
                        <Link :href="`/portal/class-tests${qs}`" class="dash-more">সব</Link>
                    </div>
                    <div class="dash-table-wrap">
                        <table v-if="classTestRows.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th>টেস্ট</th>
                                    <th class="c-sub">বিষয়</th>
                                    <th class="c-date">তারিখ</th>
                                    <th class="c-status">নম্বর</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, i) in classTestRows" :key="row.id">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-name"><strong>{{ row.name }}</strong></td>
                                    <td class="c-sub">{{ row.subject || '—' }}</td>
                                    <td class="c-date">{{ formatDate(row.test_on) || '—' }}</td>
                                    <td class="c-status">
                                        <span class="dash-pill" :class="row.has_mark && !row.is_absent && Number(row.marks) >= Number(row.pass_marks) ? 'is-ok' : (row.has_mark ? 'is-bad' : 'is-mute')">
                                            {{ row.is_absent ? 'অনুপস্থিত' : (row.has_mark ? `${row.marks}/${row.full_marks}` : '—') }}
                                            · {{ classTestResult(row) }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">কোনো ক্লাস টেস্ট নেই।</p>
                    </div>
                </section>

                <section class="dash-box">
                    <div class="dash-box-title">
                        <span>অ্যাসাইনমেন্ট</span>
                        <Link :href="`/portal/assignments${qs}`" class="dash-more">সব</Link>
                    </div>
                    <div class="dash-table-wrap">
                        <table v-if="homeworkRows.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th>শিরোনাম</th>
                                    <th class="c-sub">বিষয়</th>
                                    <th class="c-date">জমা</th>
                                    <th class="c-status">স্ট্যাটাস</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(h, i) in homeworkRows" :key="h.id">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-name">
                                        <strong>{{ h.title }}</strong>
                                        <small v-if="h.teacher">{{ h.teacher }}</small>
                                    </td>
                                    <td class="c-sub">{{ h.subject || 'সাধারণ' }}</td>
                                    <td class="c-date">{{ formatDate(h.due_on) || '—' }}</td>
                                    <td class="c-status">
                                        <span
                                            class="dash-pill"
                                            :class="{
                                                'is-bad': h.due_state === 'overdue',
                                                'is-warn': h.due_state === 'soon',
                                                'is-ok': h.due_state === 'ok',
                                            }"
                                        >{{ h.due_label || '—' }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">কোনো অ্যাসাইনমেন্ট নেই।</p>
                    </div>
                </section>

                <section class="dash-box">
                    <div class="dash-box-title">
                        <span>আজকের রুটিন · {{ todayDayName }}</span>
                        <Link :href="`/portal/routine${qs}`" class="dash-more">সব</Link>
                    </div>
                    <div class="dash-table-wrap">
                        <table v-if="todayRoutine.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th class="c-time">সময়</th>
                                    <th>বিষয়</th>
                                    <th>শিক্ষক</th>
                                    <th class="c-room">রুম</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(p, i) in todayRoutine" :key="`${p.starts_at}-${i}`">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-time">{{ p.starts_at }} – {{ p.ends_at }}</td>
                                    <td class="c-sub"><strong>{{ p.subject || '—' }}</strong></td>
                                    <td>
                                        <span class="dash-person">
                                            <span class="dash-avatar sm">
                                                <img v-if="p.teacher_photo" :src="p.teacher_photo" alt="">
                                                <span v-else>{{ (p.teacher || '?').slice(0, 1) }}</span>
                                            </span>
                                            {{ p.teacher || '—' }}
                                        </span>
                                    </td>
                                    <td class="c-room">{{ p.room || '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">আজকের জন্য কোনো ক্লাস নেই।</p>
                    </div>
                </section>

                <section class="dash-box">
                    <div class="dash-box-title">
                        <span>দৈনিক পড়ালেখা</span>
                        <Link :href="`/portal/diary${qs}`" class="dash-more">সব</Link>
                    </div>
                    <div class="dash-table-wrap">
                        <table v-if="diaryRows.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th>শিরোনাম</th>
                                    <th class="c-date">তারিখ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(d, i) in diaryRows" :key="d.id">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-name">
                                        <strong>{{ d.title }}</strong>
                                        <small v-if="d.body">{{ d.body }}</small>
                                    </td>
                                    <td class="c-date">{{ formatDate(d.entry_date) || '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">কোনো ডায়েরি এন্ট্রি নেই।</p>
                    </div>
                </section>

                <section class="dash-box">
                    <div class="dash-box-title">
                        <span>সাম্প্রতিক উপস্থিতি</span>
                        <Link :href="`/portal/attendance${qs}`" class="dash-more">সব</Link>
                    </div>
                    <div class="dash-table-wrap">
                        <table v-if="attendanceRows.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th class="c-date">তারিখ</th>
                                    <th class="c-status">স্ট্যাটাস</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(a, i) in attendanceRows" :key="a.date">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-date">{{ formatDate(a.date) || '—' }}</td>
                                    <td class="c-status">
                                        <span class="dash-pill" :class="attClass(a.status)">{{ statusBn[a.status] || a.status }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">অ্যাটেনডেন্স ডেটা নেই।</p>
                    </div>
                </section>
            </div>

            <div class="dash-grid dash-grid-wide">
                <section class="dash-box">
                    <div class="dash-box-title">
                        <span>সাম্প্রতিক নোটিশ</span>
                        <Link :href="`/portal/notices${qs}`" class="dash-more">সব</Link>
                    </div>
                    <div class="dash-table-wrap">
                        <table v-if="noticeRows.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th>নোটিশ</th>
                                    <th class="c-cat">ক্যাটাগরি</th>
                                    <th class="c-date">তারিখ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(n, i) in noticeRows" :key="n.id">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-name">
                                        <Link :href="`/portal/notices/${n.id}${qs}`" class="dash-link">{{ n.title }}</Link>
                                    </td>
                                    <td class="c-cat"><span class="dash-pill soft">{{ n.category || 'সাধারণ' }}</span></td>
                                    <td class="c-date">{{ n.display_date || '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">কোনো নোটিশ নেই।</p>
                    </div>
                </section>

                <section class="dash-box">
                    <div class="dash-box-title">শিক্ষার্থীর তথ্য</div>
                    <div class="dash-info">
                        <span class="dash-photo lg">
                            <img v-if="student.photo_url" :src="student.photo_url" :alt="student.name">
                            <span v-else>{{ student.name.slice(0, 1) }}</span>
                        </span>
                        <dl>
                            <div><dt>নাম</dt><dd>{{ student.name }}</dd></div>
                            <div><dt>স্টুডেন্ট আইডি</dt><dd>{{ student.student_uid || '—' }}</dd></div>
                            <div><dt>ক্লাস</dt><dd>{{ student.class_name || '—' }}</dd></div>
                            <div><dt>শাখা</dt><dd>{{ student.section_name || '—' }}</dd></div>
                            <div><dt>রোল</dt><dd>{{ student.roll_no || '—' }}</dd></div>
                            <div><dt>সেশন</dt><dd>{{ student.session_name || '—' }}</dd></div>
                            <div><dt>গ্রুপ</dt><dd>{{ student.group_name || '—' }}</dd></div>
                            <div><dt>শিফট</dt><dd>{{ student.shift_name || '—' }}</dd></div>
                            <div class="span-2"><dt>মোবাইল</dt><dd>{{ student.phone || '—' }}</dd></div>
                        </dl>
                    </div>
                </section>
            </div>

            <div class="dash-grid dash-grid-wide">
                <section class="dash-box">
                    <div class="dash-box-title">আপনার বিষয়সমূহ</div>
                    <div class="dash-table-wrap">
                        <table v-if="subjects.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th>বিষয়ের নাম</th>
                                    <th class="c-code">কোড</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(s, i) in subjects" :key="s.id">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-name"><strong>{{ s.name }}</strong></td>
                                    <td class="c-code">{{ s.code || '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">বিষয় তালিকা পাওয়া যায়নি।</p>
                    </div>
                </section>

                <section class="dash-box">
                    <div class="dash-box-title">শ্রেণী শিক্ষকগণ</div>
                    <div class="dash-table-wrap">
                        <table v-if="teachers.length" class="dash-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">ক্রমিক</th>
                                    <th>নাম</th>
                                    <th class="c-sub">পদবি</th>
                                    <th class="c-phone">মোবাইল</th>
                                    <th class="c-img">ছবি</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(t, i) in teachers" :key="i">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-name"><strong>{{ t.name }}</strong></td>
                                    <td class="c-sub">{{ t.designation || t.subject || '—' }}</td>
                                    <td class="c-phone">
                                        <a v-if="t.phone" :href="`tel:${t.phone}`" class="dash-link">{{ t.phone }}</a>
                                        <span v-else>—</span>
                                    </td>
                                    <td class="c-img">
                                        <span class="dash-avatar">
                                            <img v-if="t.photo" :src="t.photo" :alt="t.name">
                                            <span v-else>{{ (t.name || '?').slice(0, 1) }}</span>
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-else class="dash-empty">শ্রেণী শিক্ষকের তথ্য এখনও যুক্ত হয়নি।</p>
                    </div>
                </section>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.dash {
    --navy: #0b3d6e;
    --line: #d7dee7;
    --muted: #6b7785;
}

.dash-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.85rem 1rem;
    margin-bottom: 0.9rem;
    padding: 0.9rem 1rem;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: linear-gradient(180deg, #f4f8fb 0%, #fff 100%);
}
:global(.dark) .dash-head {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.dash-id {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    min-width: 0;
}
.dash-greet {
    margin: 0;
    color: var(--muted);
    font-size: 0.78rem;
    font-weight: 600;
}
.dash-head h1 {
    margin: 0.1rem 0 0;
    color: var(--navy);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.2;
}
:global(.dark) .dash-head h1 { color: #e2e8f0; }
.dash-head p {
    margin: 0.2rem 0 0;
    color: var(--muted);
    font-size: 0.86rem;
}
.dash-head-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.55rem;
}
.dash-head-meta > span {
    color: var(--muted);
    font-size: 0.8rem;
    font-weight: 600;
}
.dash-btn {
    display: inline-flex;
    align-items: center;
    min-height: 2rem;
    padding: 0.3rem 0.8rem;
    border-radius: 4px;
    background: var(--navy);
    color: #fff;
    font-size: 0.78rem;
    font-weight: 700;
}
.dash-btn:hover { background: #124a78; }

.dash-photo,
.dash-avatar {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 1px solid #cfd8e3;
    background: #eef4f9;
    color: var(--navy);
    font-weight: 800;
}
.dash-photo {
    width: 3.6rem;
    height: 3.6rem;
    border-radius: 6px;
    font-size: 1.25rem;
}
.dash-photo.lg {
    width: 5.5rem;
    height: 5.5rem;
    font-size: 1.75rem;
}
.dash-avatar {
    width: 2rem;
    height: 2rem;
    border-radius: 4px;
    font-size: 0.7rem;
}
.dash-avatar.sm {
    width: 1.55rem;
    height: 1.55rem;
}
.dash-photo img,
.dash-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
}

.dash-summary {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem;
    margin-bottom: 0.9rem;
}
@media (min-width: 640px) {
    .dash-summary { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (min-width: 1024px) {
    .dash-summary { grid-template-columns: repeat(5, minmax(0, 1fr)); }
}
.dash-stat {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.2rem;
    padding: 0.8rem 0.75rem;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: #f4f8fb;
    text-decoration: none;
    transition: border-color 0.15s, background 0.15s;
}
:global(.dark) .dash-stat {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.dash-stat:hover {
    border-color: #9db4c9;
    background: #fff;
}
.dash-stat-icon {
    display: inline-flex;
    width: 1.85rem;
    height: 1.85rem;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.15rem;
    border: 1px solid #cfd8e3;
    border-radius: 4px;
    background: #fff;
    color: var(--navy);
}
:global(.dark) .dash-stat-icon {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.12);
    color: #93c5fd;
}
.dash-stat strong {
    color: var(--navy);
    font-size: 1.15rem;
    font-weight: 800;
    line-height: 1.2;
    font-variant-numeric: tabular-nums;
}
:global(.dark) .dash-stat strong { color: #e2e8f0; }
.dash-stat.is-due strong { color: #c0392b; }
.dash-stat em {
    font-style: normal;
    color: var(--muted);
    font-size: 0.72rem;
    font-weight: 600;
}

.dash-grid {
    display: grid;
    gap: 0.85rem;
    margin-bottom: 0.85rem;
}
@media (min-width: 1024px) {
    .dash-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dash-grid-wide { grid-template-columns: 1.2fr 1fr; }
}

.dash-box {
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.06);
}
:global(.dark) .dash-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.dash-box-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.7rem 0.9rem;
    background: var(--navy);
    color: #fff;
    font-size: 0.9rem;
    font-weight: 700;
}
.dash-more {
    color: rgb(255 255 255 / 0.9);
    font-size: 0.75rem;
    font-weight: 700;
    text-decoration: underline;
    text-underline-offset: 2px;
}
.dash-pad { padding: 1rem; }
.dash-strong {
    margin: 0;
    color: var(--navy);
    font-size: 1.05rem;
    font-weight: 800;
}
.dash-muted {
    margin: 0.25rem 0 0;
    color: var(--muted);
    font-size: 0.85rem;
}

.dash-table-wrap { overflow-x: auto; }
.dash-table {
    width: 100%;
    min-width: 420px;
    border-collapse: collapse;
    font-size: 0.84rem;
}
.dash-table th,
.dash-table td {
    border: 1px solid #cfd8e3;
    padding: 0.58rem 0.65rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .dash-table th,
:global(.dark) .dash-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.dash-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.dash-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .dash-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.dash-table tbody tr:nth-child(even) td { background: #f8fafc; }
:global(.dark) .dash-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}

.c-sl { width: 3.4rem; }
.c-time,
.c-date {
    width: 7.2rem;
    font-weight: 700;
    white-space: nowrap;
}
.c-sub { width: 7rem; }
.c-status { width: 6.5rem; }
.c-cat { width: 6.5rem; }
.c-room { width: 4.5rem; }
.c-code { width: 5rem; }
.c-phone { width: 8rem; }
.c-img { width: 4rem; }
.c-name { text-align: left !important; }
.c-name strong {
    display: block;
    font-size: 0.86rem;
    font-weight: 700;
}
.c-name small {
    display: block;
    margin-top: 0.15rem;
    color: var(--muted);
    font-size: 0.72rem;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.dash-person {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    text-align: left;
}
.dash-link {
    color: var(--navy);
    font-weight: 700;
    text-decoration: none;
}
.dash-link:hover { text-decoration: underline; }
:global(.dark) .dash-link { color: #93c5fd; }

.dash-pill {
    display: inline-block;
    min-width: 4.2rem;
    padding: 0.22rem 0.55rem;
    border-radius: 3px;
    font-size: 0.74rem;
    font-weight: 700;
}
.dash-pill.soft {
    min-width: 0;
    background: #eef4f9;
    color: var(--navy);
}
.dash-pill.is-ok { background: #e8f7ee; color: #1a7a3c; }
.dash-pill.is-bad { background: #fdecea; color: #c0392b; }
.dash-pill.is-warn { background: #fff4e5; color: #c47a00; }
.dash-pill.is-mute { background: #f1f5f9; color: #64748b; }

.dash-empty {
    margin: 0;
    padding: 1.75rem 1rem;
    text-align: center;
    color: var(--muted);
    font-size: 0.88rem;
}

.dash-info {
    display: grid;
    gap: 1rem;
    padding: 1rem;
}
@media (min-width: 640px) {
    .dash-info {
        grid-template-columns: auto 1fr;
        align-items: start;
    }
}
.dash-info dl {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.65rem 0.85rem;
    margin: 0;
}
.dash-info .span-2 { grid-column: span 2; }
.dash-info dt {
    color: var(--muted);
    font-size: 0.7rem;
    font-weight: 600;
}
.dash-info dd {
    margin: 0.1rem 0 0;
    color: #0f172a;
    font-size: 0.88rem;
    font-weight: 700;
}
:global(.dark) .dash-info dd { color: #e2e8f0; }

@media (max-width: 640px) {
    .dash-head h1 { font-size: 1.15rem; }
    .dash-table { font-size: 0.78rem; }
    .dash-table th,
    .dash-table td { padding: 0.45rem 0.4rem; }
}
</style>
