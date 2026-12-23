<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    routine: { type: Array, default: () => [] },
});

const dayOrder = [6, 0, 1, 2, 3, 4, 5];
const dayNames = {
    0: 'রবিবার',
    1: 'সোমবার',
    2: 'মঙ্গলবার',
    3: 'বুধবার',
    4: 'বৃহস্পতিবার',
    5: 'শুক্রবার',
    6: 'শনিবার',
};
const dayShort = {
    0: 'রবি',
    1: 'সোম',
    2: 'মঙ্গল',
    3: 'বুধ',
    4: 'বৃহঃ',
    5: 'শুক্র',
    6: 'শনি',
};

const todayId = new Date().getDay();
const activeDay = ref(todayId);

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const dayTabs = computed(() =>
    dayOrder.map((id) => ({
        id,
        short: dayShort[id],
        full: dayNames[id],
        count: (props.routine || []).filter((r) => Number(r.day) === id).length,
        isToday: id === todayId,
    })),
);

const rows = computed(() =>
    (props.routine || [])
        .filter((r) => Number(r.day) === Number(activeDay.value))
        .slice()
        .sort((a, b) => String(a.starts_at).localeCompare(String(b.starts_at))),
);

const weekGroups = computed(() =>
    dayOrder
        .map((id) => ({
            id,
            name: dayNames[id],
            rows: (props.routine || [])
                .filter((r) => Number(r.day) === id)
                .slice()
                .sort((a, b) => String(a.starts_at).localeCompare(String(b.starts_at))),
        }))
        .filter((g) => g.rows.length),
);

const view = ref('day'); // day | week
</script>

<template>
    <Head title="ক্লাস রুটিন" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="rt">
            <header class="rt-head">
                <h1>ক্লাস রুটিন</h1>
                <p>
                    {{ classLabel || 'শ্রেণী' }}
                    <span v-if="routine.length"> · মোট {{ routine.length }} পিরিয়ড</span>
                </p>
            </header>

            <div class="rt-bar">
                <div class="rt-tabs" role="tablist">
                    <button
                        v-for="d in dayTabs"
                        :key="d.id"
                        type="button"
                        class="rt-tab"
                        :class="{ on: view === 'day' && activeDay === d.id, today: d.isToday }"
                        @click="view = 'day'; activeDay = d.id"
                    >
                        {{ d.short }}
                        <em v-if="d.isToday">আজ</em>
                    </button>
                </div>
                <button type="button" class="rt-week-btn" :class="{ on: view === 'week' }" @click="view = 'week'">
                    পুরো সপ্তাহ
                </button>
            </div>

            <!-- Day view: clean table -->
            <div v-if="view === 'day'" class="rt-box">
                <div class="rt-box-title">{{ dayNames[activeDay] }}{{ activeDay === todayId ? ' (আজ)' : '' }}</div>
                <div class="rt-table-wrap">
                    <table v-if="rows.length" class="rt-table">
                        <thead>
                            <tr>
                                <th class="c-sl">SL</th>
                                <th class="c-time">Time</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th class="c-room">Room</th>
                                <th class="c-live">Live</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(p, i) in rows" :key="`${p.starts_at}-${i}`">
                                <td class="c-sl">{{ i + 1 }}</td>
                                <td class="c-time">{{ p.starts_at }} – {{ p.ends_at }}</td>
                                <td class="c-sub">{{ p.subject || '—' }}</td>
                                <td class="c-teacher">
                                    <span class="rt-teacher">
                                        <span class="rt-photo">
                                            <img v-if="p.teacher_photo" :src="p.teacher_photo" :alt="p.teacher || ''">
                                            <span v-else>{{ (p.teacher || '?').slice(0, 1) }}</span>
                                        </span>
                                        <span class="rt-tname">
                                            <strong>{{ p.teacher || '—' }}</strong>
                                            <small v-if="p.teacher_designation">{{ p.teacher_designation }}</small>
                                        </span>
                                    </span>
                                </td>
                                <td class="c-room">{{ p.room || '—' }}</td>
                                <td class="c-live">
                                    <a v-if="p.meeting_url" :href="p.meeting_url" target="_blank" rel="noopener" class="rt-join">Join</a>
                                    <span v-else class="rt-dash">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="rt-empty">এই দিনে কোনো ক্লাস নির্ধারিত নেই।</p>
                </div>
            </div>

            <!-- Week view -->
            <div v-else class="rt-week">
                <section v-for="g in weekGroups" :key="g.id" class="rt-box">
                    <div class="rt-box-title">{{ g.name }}{{ g.id === todayId ? ' (আজ)' : '' }}</div>
                    <div class="rt-table-wrap">
                        <table class="rt-table">
                            <thead>
                                <tr>
                                    <th class="c-sl">SL</th>
                                    <th class="c-time">Time</th>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                    <th class="c-room">Room</th>
                                    <th class="c-live">Live</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(p, i) in g.rows" :key="`${g.id}-${i}`">
                                    <td class="c-sl">{{ i + 1 }}</td>
                                    <td class="c-time">{{ p.starts_at }} – {{ p.ends_at }}</td>
                                    <td class="c-sub">{{ p.subject || '—' }}</td>
                                    <td class="c-teacher">
                                        <span class="rt-teacher">
                                            <span class="rt-photo">
                                                <img v-if="p.teacher_photo" :src="p.teacher_photo" :alt="p.teacher || ''">
                                                <span v-else>{{ (p.teacher || '?').slice(0, 1) }}</span>
                                            </span>
                                            <span class="rt-tname">
                                                <strong>{{ p.teacher || '—' }}</strong>
                                            </span>
                                        </span>
                                    </td>
                                    <td class="c-room">{{ p.room || '—' }}</td>
                                    <td class="c-live">
                                        <a v-if="p.meeting_url" :href="p.meeting_url" target="_blank" rel="noopener" class="rt-join">Join</a>
                                        <span v-else class="rt-dash">—</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <p v-if="!weekGroups.length" class="rt-empty rt-empty-card">রুটিন এখনও প্রকাশিত হয়নি।</p>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.rt {
    --rt-navy: #0b3d6e;
    --rt-line: #d7dee7;
    --rt-muted: #6b7785;
}

.rt-head {
    margin-bottom: 1rem;
    text-align: center;
}
.rt-head h1 {
    margin: 0;
    color: var(--rt-navy);
    font-size: 1.45rem;
    font-weight: 800;
    letter-spacing: 0.01em;
}
.rt-head p {
    margin: 0.35rem 0 0;
    color: var(--rt-muted);
    font-size: 0.9rem;
}

.rt-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.85rem;
    padding: 0.65rem 0.75rem;
    border: 1px solid var(--rt-line);
    border-radius: 6px;
    background: #f4f8fb;
}
:global(.dark) .rt-bar {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.rt-tabs {
    display: flex;
    flex: 1;
    flex-wrap: nowrap;
    gap: 0.35rem;
    overflow-x: auto;
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.rt-tabs::-webkit-scrollbar {
    display: none;
}
.rt-tab {
    position: relative;
    flex-shrink: 0;
    min-height: 2.15rem;
    padding: 0.35rem 0.75rem;
    border: 1px solid var(--rt-line);
    border-radius: 4px;
    background: #fff;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
}
:global(.dark) .rt-tab {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.12);
    color: #e2e8f0;
}
.rt-tab.today:not(.on) {
    border-color: #0b3d6e;
    color: var(--rt-navy);
}
.rt-tab.on {
    background: var(--rt-navy);
    border-color: var(--rt-navy);
    color: #fff;
}
.rt-tab em {
    margin-left: 0.25rem;
    font-style: normal;
    font-size: 0.62rem;
    font-weight: 800;
    opacity: 0.9;
}
.rt-week-btn {
    flex-shrink: 0;
    min-height: 2.15rem;
    padding: 0.35rem 0.85rem;
    border: 1px solid var(--rt-navy);
    border-radius: 4px;
    background: #fff;
    color: var(--rt-navy);
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
}
.rt-week-btn.on {
    background: var(--rt-navy);
    color: #fff;
}

.rt-box {
    margin-bottom: 0.85rem;
    overflow: hidden;
    border: 1px solid var(--rt-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .rt-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.rt-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--rt-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.rt-table-wrap {
    overflow-x: auto;
}
.rt-table {
    width: 100%;
    min-width: 560px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.rt-table th,
.rt-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .rt-table th,
:global(.dark) .rt-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.rt-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
:global(.dark) .rt-table thead th {
    background: #0b3d6e;
    color: #fff;
}
.rt-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .rt-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.rt-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .rt-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}
.c-sl {
    width: 3rem;
}
.c-time {
    width: 8.5rem;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
    font-weight: 700;
}
.c-sub {
    font-weight: 700;
    text-align: left;
    padding-left: 0.85rem !important;
}
.c-room {
    width: 5rem;
}
.c-live {
    width: 4.5rem;
}
.c-teacher {
    text-align: left !important;
}

.rt-teacher {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    text-align: left;
}
.rt-photo {
    display: inline-flex;
    width: 2.25rem;
    height: 2.25rem;
    flex-shrink: 0;
    overflow: hidden;
    border: 1px solid #cfd8e3;
    border-radius: 4px;
    background: #f1f5f9;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 800;
    color: #64748b;
}
.rt-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
}
.rt-tname {
    display: flex;
    min-width: 0;
    flex-direction: column;
    gap: 0.05rem;
}
.rt-tname strong {
    font-size: 0.84rem;
    font-weight: 700;
    color: #0f172a;
}
:global(.dark) .rt-tname strong {
    color: #f8fafc;
}
.rt-tname small {
    font-size: 0.68rem;
    color: var(--rt-muted);
}

.rt-join {
    display: inline-block;
    padding: 0.25rem 0.55rem;
    border-radius: 3px;
    background: #0b3d6e;
    color: #fff !important;
    font-size: 0.72rem;
    font-weight: 700;
    text-decoration: none;
}
.rt-join:hover {
    background: #082f56;
}
.rt-dash {
    color: #94a3b8;
}

.rt-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--rt-muted);
    font-size: 0.9rem;
}
.rt-empty-card {
    border: 1px solid var(--rt-line);
    border-radius: 6px;
    background: #fff;
}
.rt-week {
    display: grid;
    gap: 0.85rem;
}

@media (max-width: 640px) {
    .rt-head h1 {
        font-size: 1.25rem;
    }
    .rt-table {
        font-size: 0.8rem;
    }
    .rt-table th,
    .rt-table td {
        padding: 0.5rem 0.45rem;
    }
}
</style>
