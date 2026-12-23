<script setup>
import { computed, ref, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/cabinet.css?raw';

const props = defineProps({ title: String, heading: String, people: Array });
const isT3 = computed(() => usePage().props.web?.design === '3');

const AVATAR = '/uploads/students/stu-b1.jpg';
const PER_PAGE = 20;
const page = ref(1);

const lastPage = computed(() => Math.max(1, Math.ceil(props.people.length / PER_PAGE)));
const rows = computed(() => props.people.slice((page.value - 1) * PER_PAGE, page.value * PER_PAGE));
const from = computed(() => (props.people.length ? (page.value - 1) * PER_PAGE + 1 : 0));
const to = computed(() => Math.min(page.value * PER_PAGE, props.people.length));

watch(() => props.people, () => { page.value = 1; });

function goTo(n) {
    if (n < 1 || n > lastPage.value) return;
    page.value = n;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="cabinet-panel">
            <h1 class="cabinet-heading">{{ heading }}</h1>
            <p class="cabinet-meta">মোট {{ people.length }} জন · দেখানো হচ্ছে {{ from }}–{{ to }}</p>

            <div v-if="isT3" class="t3-people-grid">
                <article v-for="(p, i) in rows" :key="i" class="t3-person-card">
                    <span class="t3-person-photo">
                        <a :href="p.photo || AVATAR" data-fancybox="cabinet" :title="p.name">
                            <img :src="p.photo || AVATAR" :alt="p.name">
                        </a>
                    </span>
                    <strong>{{ p.name }}</strong>
                    <em>{{ p.designation || '' }}</em>
                    <small v-if="p.class_name || p.roll">{{ [p.class_name, p.roll].filter(Boolean).join(' · ') }}</small>
                </article>
                <p v-if="!people.length" class="t3-empty">এখনো কোনো স্টুডেন্ট কেবিনেট সদস্য যোগ করা হয়নি।</p>
            </div>
            <div v-else class="cabinet-table-wrap">
                <table class="cabinet-table">
                    <thead>
                        <tr>
                            <th width="8%">ক্রমিক</th>
                            <th width="28%">নাম</th>
                            <th width="12%">রোল</th>
                            <th width="18%">শ্রেণী</th>
                            <th width="20%">পদবী</th>
                            <th width="14%">ছবি</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(p, i) in rows" :key="i">
                            <td>{{ (page - 1) * PER_PAGE + i + 1 }}</td>
                            <td class="cabinet-name">{{ p.name }}</td>
                            <td>{{ p.roll || '—' }}</td>
                            <td>{{ p.class_name || '—' }}</td>
                            <td>{{ p.designation || '—' }}</td>
                            <td class="cabinet-photo-cell">
                                <a :href="p.photo || AVATAR" data-fancybox="cabinet" :title="p.name">
                                    <img :src="p.photo || AVATAR" :alt="p.name">
                                </a>
                            </td>
                        </tr>
                        <tr v-if="!people.length">
                            <td colspan="6" class="cabinet-empty">এখনো কোনো স্টুডেন্ট কেবিনেট সদস্য যোগ করা হয়নি।</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="lastPage > 1" class="cabinet-pager" aria-label="পেজিনেশন">
                <button type="button" class="cabinet-pager-btn" :disabled="page <= 1" @click="goTo(page - 1)">‹ পূর্ববর্তী</button>
                <button
                    v-for="n in lastPage"
                    :key="n"
                    type="button"
                    class="cabinet-pager-num"
                    :class="{ active: n === page }"
                    @click="goTo(n)"
                >{{ n }}</button>
                <button type="button" class="cabinet-pager-btn" :disabled="page >= lastPage" @click="goTo(page + 1)">পরবর্তী ›</button>
            </nav>
        </div>
    </div>
</template>
