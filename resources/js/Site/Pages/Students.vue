<script setup>
import { reactive, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/students.css?raw';

const props = defineProps({ title: String, students: Array, page: Number, lastPage: Number, filters: Object, options: Object, total: Number });

const AVATAR = '/uploads/students/stu-b1.jpg';
const view = ref('grid');
const form = reactive({
    name: props.filters.name ?? '',
    session: props.filters.session ?? '',
    class: props.filters.class ?? '',
    section: props.filters.section ?? '',
});

const query = (extra = {}) => Object.fromEntries(Object.entries({ ...form, ...extra }).filter(([, v]) => v !== '' && v !== null && v !== undefined));
const filter = () => router.get('/student', query(), { preserveScroll: true });
const reset = () => router.get('/student', {}, { preserveScroll: true });
const goTo = (n) => router.get('/student', query({ page: n > 1 ? n : undefined }));
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="students-panel">
            <h1 class="students-heading">{{ title || 'ছাত্র-ছাত্রী' }}</h1>
            <p class="students-sub">শ্রেণী, সাল ও নাম দিয়ে খুঁজে দেখুন</p>

            <form class="students-filter" @submit.prevent="filter">
                <label class="students-field">
                    <span>নাম</span>
                    <input v-model="form.name" type="search" placeholder="ছাত্র-ছাত্রীর নাম">
                </label>
                <label class="students-field">
                    <span>সাল</span>
                    <select v-model="form.session">
                        <option value="">সব সাল</option>
                        <option v-for="o in options.sessions" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label class="students-field">
                    <span>শ্রেণী</span>
                    <select v-model="form.class">
                        <option value="">সব শ্রেণী</option>
                        <option v-for="o in options.classes" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label class="students-field">
                    <span>সেকশন</span>
                    <select v-model="form.section">
                        <option value="">সব সেকশন</option>
                        <option v-for="o in options.sections" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <div class="students-filter-actions">
                    <button type="submit" class="students-btn students-btn--primary"><i class="fa fa-search" aria-hidden="true"></i> খুঁজুন</button>
                    <button type="button" class="students-btn" @click="reset">রিসেট</button>
                </div>
            </form>

            <div class="students-toolbar">
                <p class="students-meta">মোট {{ total ?? students.length }} জন · পৃষ্ঠা {{ page }} / {{ lastPage || 1 }}</p>
                <div class="students-views">
                    <button type="button" :class="{ active: view === 'grid' }" title="গ্রিড" @click="view = 'grid'"><i class="fa fa-th" aria-hidden="true"></i></button>
                    <button type="button" :class="{ active: view === 'list' }" title="তালিকা" @click="view = 'list'"><i class="fa fa-list" aria-hidden="true"></i></button>
                </div>
            </div>

            <div v-if="students.length" class="students-list" :class="view === 'list' ? 'is-list' : 'is-grid'">
                <SiteLink v-for="(s, i) in students" :key="i" :href="s.url" class="student-card">
                    <span class="student-photo">
                        <img :src="s.photo || AVATAR" :alt="s.name" loading="lazy">
                    </span>
                    <span class="student-info">
                        <strong>{{ s.name }}</strong>
                        <em>Class: {{ s.class || '—' }}</em>
                        <small v-if="s.roll">Roll: {{ s.roll }}</small>
                        <small v-if="s.session">Session: {{ s.session }}</small>
                    </span>
                </SiteLink>
            </div>
            <p v-else class="students-empty">কোনো ছাত্র-ছাত্রী পাওয়া যায়নি।</p>

            <nav v-if="lastPage > 1" class="students-pager" aria-label="পেজিনেশন">
                <button type="button" class="students-pager-btn" :disabled="page <= 1" @click="goTo(page - 1)">‹ পূর্ববর্তী</button>
                <button
                    v-for="n in lastPage"
                    :key="n"
                    type="button"
                    class="students-pager-num"
                    :class="{ active: n === page }"
                    @click="goTo(n)"
                >{{ n }}</button>
                <button type="button" class="students-pager-btn" :disabled="page >= lastPage" @click="goTo(page + 1)">পরবর্তী ›</button>
            </nav>
        </div>
    </div>
</template>
