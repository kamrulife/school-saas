<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { BookOpen, CalendarClock, Search } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    homework: { type: Array, default: () => [] },
});

const q = ref('');
const filter = ref('all');

const filtered = computed(() => {
    const term = q.value.trim().toLowerCase();
    return props.homework.filter((h) => {
        if (filter.value === 'soon' && !['soon', 'overdue'].includes(h.due_state)) return false;
        if (filter.value === 'ok' && h.due_state !== 'ok') return false;
        if (!term) return true;
        return [h.title, h.subject, h.description, h.teacher]
            .filter(Boolean)
            .some((v) => String(v).toLowerCase().includes(term));
    });
});

const summary = computed(() => ({
    total: props.homework.length,
    soon: props.homework.filter((h) => h.due_state === 'soon' || h.due_state === 'overdue').length,
}));
</script>

<template>
    <Head title="অ্যাসাইনমেন্ট" />
    <PortalShell
        :children="children"
        :selected="selected"
        :student="student"
        :application="application"
    >
        <template v-if="student">
            <div class="asg-hero">
                <div>
                    <p class="asg-hero-kicker">ক্লাস অ্যাসাইনমেন্ট</p>
                    <h2 class="asg-hero-title">{{ student.class_name || 'ক্লাস' }}{{ student.section_name ? ` · ${student.section_name}` : '' }}</h2>
                    <p class="asg-hero-sub">জমা দেওয়ার তারিখ অনুসারে সাজানো তালিকা</p>
                </div>
                <div class="asg-hero-stats">
                    <div class="asg-stat">
                        <span class="asg-stat-n">{{ summary.total }}</span>
                        <span class="asg-stat-l">মোট</span>
                    </div>
                    <div class="asg-stat asg-stat--warn">
                        <span class="asg-stat-n">{{ summary.soon }}</span>
                        <span class="asg-stat-l">জরুরি</span>
                    </div>
                </div>
            </div>

            <div class="asg-toolbar">
                <label class="asg-search">
                    <Search class="size-4 shrink-0 opacity-50" />
                    <input v-model="q" type="search" placeholder="শিরোনাম, বিষয় বা শিক্ষক খুঁজুন..." />
                </label>
                <div class="asg-chips" role="tablist">
                    <button type="button" class="asg-chip" :class="{ active: filter === 'all' }" @click="filter = 'all'">সব</button>
                    <button type="button" class="asg-chip" :class="{ active: filter === 'soon' }" @click="filter = 'soon'">জরুরি</button>
                    <button type="button" class="asg-chip" :class="{ active: filter === 'ok' }" @click="filter = 'ok'">সময় আছে</button>
                </div>
            </div>

            <div v-if="filtered.length" class="asg-list">
                <article v-for="(h, i) in filtered" :key="h.id" class="asg-card">
                    <div class="asg-card-top">
                        <span class="asg-index">{{ String(i + 1).padStart(2, '0') }}</span>
                        <span class="asg-subject">
                            <BookOpen class="size-3.5" />
                            {{ h.subject || 'সাধারণ' }}
                        </span>
                        <span
                            class="asg-due"
                            :class="{
                                'is-overdue': h.due_state === 'overdue',
                                'is-soon': h.due_state === 'soon',
                                'is-ok': h.due_state === 'ok',
                            }"
                        >
                            <CalendarClock class="size-3.5" />
                            {{ h.due_label || formatDate(h.due_on) || '—' }}
                        </span>
                    </div>

                    <h3 class="asg-title">{{ h.title }}</h3>
                    <p v-if="h.description" class="asg-body">{{ h.description }}</p>

                    <div class="asg-foot">
                        <div class="asg-teacher">
                            <span class="asg-avatar">
                                <img v-if="h.teacher_photo" :src="h.teacher_photo" :alt="h.teacher || ''">
                                <span v-else>{{ (h.teacher || h.subject || '?').slice(0, 1) }}</span>
                            </span>
                            <div class="min-w-0">
                                <p class="asg-teacher-name">{{ h.teacher || 'শ্রেণী শিক্ষক' }}</p>
                                <p class="asg-teacher-meta">{{ h.teacher_designation || 'বিষয় শিক্ষক' }}</p>
                            </div>
                        </div>
                        <div class="asg-date-box">
                            <span class="asg-date-label">জমার তারিখ</span>
                            <span class="asg-date-value">{{ formatDate(h.due_on) || '—' }}</span>
                        </div>
                    </div>
                </article>
            </div>

            <div v-else class="asg-empty">
                <BookOpen class="size-8 opacity-40" />
                <p class="font-semibold text-slate-700 dark:text-slate-200">কোনো অ্যাসাইনমেন্ট পাওয়া যায়নি</p>
                <p class="text-sm text-slate-500">ফিল্টার বদলান অথবা পরে আবার দেখুন।</p>
            </div>
        </template>
    </PortalShell>
</template>

<style scoped>
.asg-hero {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.85rem;
    padding: 1.1rem 1.15rem;
    border-radius: 1.15rem;
    background: linear-gradient(135deg, #0369a1 0%, #1d4ed8 55%, #1e3a8a 100%);
    color: #fff;
    box-shadow: 0 10px 28px rgb(29 78 216 / 0.22);
}
.asg-hero-kicker {
    margin: 0;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: rgb(224 242 254);
}
.asg-hero-title {
    margin: 0.2rem 0 0;
    font-size: 1.25rem;
    font-weight: 800;
    line-height: 1.25;
}
.asg-hero-sub {
    margin: 0.25rem 0 0;
    font-size: 0.8rem;
    color: rgb(186 230 253);
}
.asg-hero-stats {
    display: flex;
    gap: 0.55rem;
}
.asg-stat {
    min-width: 4.25rem;
    padding: 0.55rem 0.7rem;
    border-radius: 0.85rem;
    background: rgb(255 255 255 / 0.14);
    text-align: center;
    backdrop-filter: blur(4px);
}
.asg-stat--warn {
    background: rgb(251 191 36 / 0.25);
}
.asg-stat-n {
    display: block;
    font-size: 1.2rem;
    font-weight: 800;
    line-height: 1;
}
.asg-stat-l {
    display: block;
    margin-top: 0.2rem;
    font-size: 0.65rem;
    font-weight: 600;
    opacity: 0.9;
}

.asg-toolbar {
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    margin-bottom: 0.85rem;
}
@media (min-width: 640px) {
    .asg-toolbar {
        flex-direction: row;
        align-items: center;
    }
}
.asg-search {
    display: flex;
    flex: 1;
    align-items: center;
    gap: 0.5rem;
    min-height: 2.75rem;
    padding: 0 0.85rem;
    border-radius: 0.9rem;
    background: #fff;
    box-shadow: 0 1px 2px rgb(15 23 42 / 0.04);
    outline: 1px solid rgb(226 232 240);
}
:global(.dark) .asg-search {
    background: rgb(15 23 42);
    outline-color: rgb(255 255 255 / 0.1);
}
.asg-search input {
    width: 100%;
    border: 0;
    background: transparent;
    font-size: 0.9rem;
    outline: none;
    color: inherit;
}
.asg-chips {
    display: flex;
    gap: 0.4rem;
    overflow-x: auto;
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.asg-chips::-webkit-scrollbar {
    display: none;
}
.asg-chip {
    flex-shrink: 0;
    min-height: 2.25rem;
    padding: 0.4rem 0.9rem;
    border-radius: 999px;
    border: 1px solid rgb(226 232 240);
    background: #fff;
    font-size: 0.78rem;
    font-weight: 700;
    color: rgb(71 85 105);
    cursor: pointer;
    transition: 0.15s;
}
:global(.dark) .asg-chip {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
    color: rgb(203 213 225);
}
.asg-chip.active {
    background: #0284c7;
    border-color: #0284c7;
    color: #fff;
}

.asg-list {
    display: grid;
    gap: 0.75rem;
}
.asg-card {
    padding: 1rem 1.05rem;
    border-radius: 1.1rem;
    background: #fff;
    box-shadow: 0 1px 2px rgb(15 23 42 / 0.04);
    outline: 1px solid rgb(226 232 240 / 0.95);
    transition: transform 0.15s, box-shadow 0.15s;
}
:global(.dark) .asg-card {
    background: rgb(15 23 42);
    outline-color: rgb(255 255 255 / 0.1);
}
@media (hover: hover) {
    .asg-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 24px rgb(15 23 42 / 0.08);
    }
}
.asg-card-top {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.45rem;
    margin-bottom: 0.65rem;
}
.asg-index {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 1.75rem;
    height: 1.75rem;
    border-radius: 0.5rem;
    background: rgb(241 245 249);
    color: rgb(71 85 105);
    font-size: 0.7rem;
    font-weight: 800;
}
:global(.dark) .asg-index {
    background: rgb(255 255 255 / 0.06);
    color: rgb(203 213 225);
}
.asg-subject,
.asg-due {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.28rem 0.6rem;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 700;
}
.asg-subject {
    background: rgb(14 165 233 / 0.12);
    color: rgb(3 105 161);
}
:global(.dark) .asg-subject {
    background: rgb(14 165 233 / 0.18);
    color: rgb(125 211 252);
}
.asg-due {
    margin-left: auto;
    background: rgb(241 245 249);
    color: rgb(71 85 105);
}
.asg-due.is-ok {
    background: rgb(16 185 129 / 0.12);
    color: rgb(4 120 87);
}
.asg-due.is-soon {
    background: rgb(245 158 11 / 0.15);
    color: rgb(180 83 9);
}
.asg-due.is-overdue {
    background: rgb(244 63 94 / 0.12);
    color: rgb(190 18 60);
}
:global(.dark) .asg-due {
    background: rgb(255 255 255 / 0.06);
    color: rgb(203 213 225);
}
.asg-title {
    margin: 0;
    font-size: 1.02rem;
    font-weight: 800;
    line-height: 1.35;
    color: rgb(15 23 42);
}
:global(.dark) .asg-title {
    color: #fff;
}
.asg-body {
    margin: 0.45rem 0 0;
    font-size: 0.88rem;
    line-height: 1.55;
    color: rgb(71 85 105);
    white-space: pre-wrap;
}
:global(.dark) .asg-body {
    color: rgb(203 213 225);
}
.asg-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-top: 0.9rem;
    padding-top: 0.85rem;
    border-top: 1px solid rgb(241 245 249);
}
:global(.dark) .asg-foot {
    border-top-color: rgb(255 255 255 / 0.08);
}
.asg-teacher {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    min-width: 0;
}
.asg-avatar {
    display: inline-flex;
    width: 2.5rem;
    height: 2.5rem;
    flex-shrink: 0;
    overflow: hidden;
    border-radius: 0.8rem;
    border: 1px solid rgb(226 232 240);
    background: rgb(241 245 249);
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    font-weight: 800;
    color: rgb(100 116 139);
}
.asg-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
}
.asg-teacher-name {
    margin: 0;
    font-size: 0.84rem;
    font-weight: 700;
    color: rgb(15 23 42);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
:global(.dark) .asg-teacher-name {
    color: #fff;
}
.asg-teacher-meta {
    margin: 0.1rem 0 0;
    font-size: 0.7rem;
    color: rgb(100 116 139);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.asg-date-box {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 0.1rem;
}
.asg-date-label {
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: rgb(148 163 184);
}
.asg-date-value {
    font-size: 0.84rem;
    font-weight: 700;
    color: rgb(15 23 42);
}
:global(.dark) .asg-date-value {
    color: #fff;
}
.asg-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.35rem;
    padding: 2.5rem 1rem;
    border-radius: 1.1rem;
    background: #fff;
    text-align: center;
    outline: 1px solid rgb(226 232 240);
}
:global(.dark) .asg-empty {
    background: rgb(15 23 42);
    outline-color: rgb(255 255 255 / 0.1);
}
</style>
