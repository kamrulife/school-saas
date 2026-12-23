<script setup>
import { computed, ref, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import Theme4Teachers from './Theme4Teachers.vue';
import css from '../css/people.css?raw';

const props = defineProps({ title: String, heading: String, people: Array });
const design = computed(() => usePage().props.web?.design);
const isT3 = computed(() => design.value === '3');
const isT4 = computed(() => design.value === '4');
const t4Teachers = computed(() => (props.people || []).map((p) => ({
    name: p.name,
    phone: p.phone || '',
    designation: p.designation || p.category || p.period || '',
    photo: p.photo,
    url: p.url || '#',
})));

const AVATAR = '/site/images/uploads/2025/10/people/person-m1.jpg';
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
    <Theme4Teachers v-if="isT4" :title="heading || title" :teachers="t4Teachers" />
    <template v-else>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="people-panel">
            <h2 class="people-heading">{{ heading }}</h2>
            <p class="people-meta">মোট {{ people.length }} জন · দেখানো হচ্ছে {{ from }}–{{ to }}</p>

            <div v-if="isT3" class="t3-people-grid">
                <article v-for="(p, i) in rows" :key="i" class="t3-person-card">
                    <span class="t3-person-photo">
                        <img :src="p.photo || AVATAR" :alt="p.name">
                    </span>
                    <strong>{{ p.name }}</strong>
                    <em>{{ p.designation || p.category || p.period || '' }}</em>
                    <small v-if="p.phone">{{ p.phone }}</small>
                </article>
                <p v-if="!people.length" class="t3-empty">কোনো তথ্য পাওয়া যায়নি।</p>
            </div>
            <div v-else class="people-table-wrap">
                <table class="people-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Mobile Number</th>
                            <th>Designation</th>
                            <th>Image</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(p, i) in rows" :key="i">
                            <td class="people-name">{{ p.name }}</td>
                            <td class="people-phone">
                                <a v-if="p.phone" :href="`tel:${p.phone}`">{{ p.phone }}</a>
                                <span v-else>—</span>
                            </td>
                            <td>{{ p.designation || p.category || p.period || '—' }}</td>
                            <td class="people-photo-cell">
                                <img :src="p.photo || AVATAR" :alt="p.name">
                            </td>
                        </tr>
                        <tr v-if="!people.length">
                            <td colspan="4" class="people-empty">কোনো তথ্য পাওয়া যায়নি।</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="lastPage > 1" class="people-pager" aria-label="পেজিনেশন">
                <button type="button" class="people-pager-btn" :disabled="page <= 1" @click="goTo(page - 1)">‹ পূর্ববর্তী</button>
                <button
                    v-for="n in lastPage"
                    :key="n"
                    type="button"
                    class="people-pager-num"
                    :class="{ active: n === page }"
                    @click="goTo(n)"
                >{{ n }}</button>
                <button type="button" class="people-pager-btn" :disabled="page >= lastPage" @click="goTo(page + 1)">পরবর্তী ›</button>
            </nav>
        </div>
    </div>
    </template>
</template>
