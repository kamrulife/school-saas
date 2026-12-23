<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Video } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate } from '../../Utils/format';

const days = { 0: 'রবিবার', 1: 'সোমবার', 2: 'মঙ্গলবার', 3: 'বুধবার', 4: 'বৃহস্পতিবার', 5: 'শুক্রবার', 6: 'শনিবার' };

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    live: { type: Array, default: () => [] },
});

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const today = computed(() => props.live.filter((p) => p.is_today));
const upcoming = computed(() => props.live.filter((p) => !p.is_today));

function whenLabel(p) {
    if (p.date) return formatDate(p.date);
    if (p.day != null) return days[p.day] || '—';
    return '—';
}
</script>

<template>
    <Head title="জুম লাইভ ক্লাস" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="lc">
            <header class="lc-head">
                <h1>জুম লাইভ ক্লাস</h1>
                <p>
                    {{ classLabel || 'শ্রেণী' }}
                    <span v-if="live.length"> · {{ live.length }}টি ক্লাস</span>
                </p>
            </header>

            <section v-if="today.length" class="lc-box">
                <div class="lc-box-title">আজকের লাইভ ক্লাস</div>
                <ul class="lc-list">
                    <li v-for="p in today" :key="p.id" class="lc-item is-today">
                        <div class="lc-main">
                            <p class="lc-title">{{ p.title || p.subject || 'লাইভ ক্লাস' }}</p>
                            <p class="lc-meta">
                                {{ p.starts_at }}–{{ p.ends_at }}
                                <span v-if="p.subject && p.title !== p.subject"> · {{ p.subject }}</span>
                                <span v-if="p.teacher"> · {{ p.teacher }}</span>
                            </p>
                            <p v-if="p.meeting_password" class="lc-pass">পাসওয়ার্ড: {{ p.meeting_password }}</p>
                            <p v-if="p.remarks" class="lc-note">{{ p.remarks }}</p>
                        </div>
                        <a :href="p.meeting_url" target="_blank" rel="noopener" class="lc-join">
                            <Video class="size-4" /> জয়েন
                        </a>
                    </li>
                </ul>
            </section>

            <section class="lc-box">
                <div class="lc-box-title">{{ today.length ? 'আসন্ন / রুটিন ক্লাস' : 'লাইভ ক্লাস তালিকা' }}</div>
                <div class="lc-table-wrap">
                    <table v-if="upcoming.length || (!today.length && live.length)" class="lc-table">
                        <thead>
                            <tr>
                                <th class="c-sl">ক্রমিক</th>
                                <th>ক্লাস</th>
                                <th class="c-when">সময়</th>
                                <th class="c-teacher">শিক্ষক</th>
                                <th class="c-live">জয়েন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(p, i) in (today.length ? upcoming : live)" :key="p.id">
                                <td class="c-sl">{{ i + 1 }}</td>
                                <td class="c-sub">
                                    <strong>{{ p.title || p.subject || 'লাইভ ক্লাস' }}</strong>
                                    <small v-if="p.subject && p.title && p.title !== p.subject">{{ p.subject }}</small>
                                    <small v-if="p.meeting_password">পাস: {{ p.meeting_password }}</small>
                                </td>
                                <td class="c-when">
                                    <strong>{{ whenLabel(p) }}</strong>
                                    <span>{{ p.starts_at }}–{{ p.ends_at }}</span>
                                </td>
                                <td class="c-teacher">{{ p.teacher || '—' }}</td>
                                <td class="c-live">
                                    <a :href="p.meeting_url" target="_blank" rel="noopener" class="lc-join lc-join--sm">জয়েন</a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="lc-empty">এখন কোনো লাইভ ক্লাস নির্ধারিত নেই।</p>
                </div>
            </section>
        </div>
    </PortalShell>
</template>

<style scoped>
.lc {
    --lc-navy: #0b3d6e;
    --lc-line: #d7dee7;
    --lc-muted: #6b7785;
}

.lc-head {
    margin-bottom: 1rem;
    text-align: center;
}
.lc-head h1 {
    margin: 0;
    color: var(--lc-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.lc-head p {
    margin: 0.35rem 0 0;
    color: var(--lc-muted);
    font-size: 0.9rem;
}

.lc-box {
    margin-bottom: 0.85rem;
    overflow: hidden;
    border: 1px solid var(--lc-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .lc-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.lc-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--lc-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.lc-list {
    margin: 0;
    padding: 0;
    list-style: none;
}
.lc-item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.9rem 1rem;
    border-bottom: 1px solid var(--lc-line);
}
.lc-item:last-child {
    border-bottom: 0;
}
.lc-item.is-today {
    background: #f0f7fc;
}
:global(.dark) .lc-item.is-today {
    background: rgb(14 165 233 / 0.08);
}
.lc-title {
    margin: 0;
    color: #0f172a;
    font-size: 0.95rem;
    font-weight: 700;
}
:global(.dark) .lc-title {
    color: #f8fafc;
}
.lc-meta,
.lc-pass,
.lc-note {
    margin: 0.2rem 0 0;
    color: var(--lc-muted);
    font-size: 0.8rem;
}
.lc-pass {
    font-weight: 700;
    color: #0b3d6e;
}

.lc-join {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    min-height: 2.25rem;
    padding: 0.4rem 0.9rem;
    border-radius: 4px;
    background: #0b3d6e;
    color: #fff !important;
    font-size: 0.8rem;
    font-weight: 700;
    text-decoration: none;
}
.lc-join:hover {
    background: #082f56;
}
.lc-join--sm {
    min-height: 1.85rem;
    padding: 0.25rem 0.65rem;
    font-size: 0.72rem;
}

.lc-table-wrap {
    overflow-x: auto;
}
.lc-table {
    width: 100%;
    min-width: 520px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.lc-table th,
.lc-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .lc-table th,
:global(.dark) .lc-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.lc-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.lc-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .lc-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.lc-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .lc-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}
.c-sl {
    width: 3.5rem;
}
.c-when {
    width: 8.5rem;
}
.c-when strong,
.c-when span {
    display: block;
}
.c-when span {
    margin-top: 0.1rem;
    color: var(--lc-muted);
    font-size: 0.75rem;
}
.c-teacher {
    width: 8rem;
}
.c-live {
    width: 5rem;
}
.c-sub {
    text-align: left !important;
}
.c-sub strong {
    display: block;
    font-weight: 700;
}
.c-sub small {
    display: block;
    margin-top: 0.15rem;
    color: var(--lc-muted);
    font-size: 0.72rem;
}

.lc-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--lc-muted);
    font-size: 0.9rem;
}

@media (max-width: 640px) {
    .lc-head h1 {
        font-size: 1.25rem;
    }
    .lc-table {
        font-size: 0.8rem;
    }
}
</style>
