<script setup>
import { computed, ref, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import Theme4Teachers from './Theme4Teachers.vue';
import css from '../css/teachers.css?raw';

const props = defineProps({ title: String, teachers: Array });
const design = computed(() => usePage().props.web?.design);
const isT3 = computed(() => design.value === '3');
const isT4 = computed(() => design.value === '4');

const AVATAR = '/site/images/uploads/2025/10/Passport-Size-Photo-Schoo-Uniform-214x300.jpg';
const PER_PAGE = 20;
const page = ref(1);

const lastPage = computed(() => Math.max(1, Math.ceil(props.teachers.length / PER_PAGE)));
const rows = computed(() => props.teachers.slice((page.value - 1) * PER_PAGE, page.value * PER_PAGE));
const from = computed(() => (props.teachers.length ? (page.value - 1) * PER_PAGE + 1 : 0));
const to = computed(() => Math.min(page.value * PER_PAGE, props.teachers.length));

watch(() => props.teachers, () => { page.value = 1; });

function goTo(n) {
    if (n < 1 || n > lastPage.value) return;
    page.value = n;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <Theme4Teachers v-if="isT4" v-bind="props" />
    <template v-else>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="teachers-panel">
            <h2 class="teachers-heading">{{ title }}</h2>
            <p class="teachers-meta">মোট {{ teachers.length }} জন · দেখানো হচ্ছে {{ from }}–{{ to }}</p>

            <div v-if="isT3" class="t3-people-grid">
                <SiteLink v-for="(t, i) in rows" :key="t.url || i" :href="t.url" class="t3-person-card">
                    <span class="t3-person-photo">
                        <img :src="t.photo || AVATAR" :alt="t.name">
                    </span>
                    <strong>{{ t.name }}</strong>
                    <em v-if="t.designation">{{ t.designation }}</em>
                    <small v-if="t.phone">{{ t.phone }}</small>
                </SiteLink>
                <p v-if="!teachers.length" class="t3-empty">কোনো শিক্ষক পাওয়া যায়নি।</p>
            </div>
            <div v-else class="teachers-table-wrap">
                <table class="teachers-table">
                    <thead>
                        <tr>
                            <th>Teacher Name</th>
                            <th>Mobile Number</th>
                            <th>Designation</th>
                            <th>Image</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(t, i) in rows" :key="t.url || i">
                            <td class="teachers-name">
                                <SiteLink :href="t.url">{{ t.name }}</SiteLink>
                            </td>
                            <td class="teachers-phone">
                                <a v-if="t.phone" :href="`tel:${t.phone}`">{{ t.phone }}</a>
                                <span v-else>—</span>
                            </td>
                            <td>{{ t.designation || '—' }}</td>
                            <td class="teachers-photo-cell">
                                <SiteLink :href="t.url" class="teachers-photo">
                                    <img :src="t.photo || AVATAR" :alt="t.name">
                                </SiteLink>
                            </td>
                        </tr>
                        <tr v-if="!teachers.length">
                            <td colspan="4" class="teachers-empty">কোনো শিক্ষক পাওয়া যায়নি।</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="lastPage > 1" class="teachers-pager" aria-label="পেজিনেশন">
                <button type="button" class="teachers-pager-btn" :disabled="page <= 1" @click="goTo(page - 1)">‹ পূর্ববর্তী</button>
                <button
                    v-for="n in lastPage"
                    :key="n"
                    type="button"
                    class="teachers-pager-num"
                    :class="{ active: n === page }"
                    @click="goTo(n)"
                >{{ n }}</button>
                <button type="button" class="teachers-pager-btn" :disabled="page >= lastPage" @click="goTo(page + 1)">পরবর্তী ›</button>
            </nav>
        </div>
    </div>
    </template>
</template>
