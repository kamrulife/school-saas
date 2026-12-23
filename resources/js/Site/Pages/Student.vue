<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/student.css?raw';

const props = defineProps({ title: String, student: Object });

const AVATAR = '/uploads/students/stu-b1.jpg';

const rows = (obj) => Object.entries(obj || {}).filter(([, v]) => v !== null && v !== undefined && String(v).trim() !== '');
const academic = computed(() => rows(props.student.info));
const family = computed(() => rows(props.student.family));
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="student-detail">
            <div class="student-detail-head">
                <SiteLink href="/student" class="student-back"><i class="fa fa-arrow-left" aria-hidden="true"></i> সব ছাত্র-ছাত্রী</SiteLink>
                <h1 class="student-detail-title">{{ student.name }}</h1>
            </div>

            <div class="student-detail-body">
                <div class="student-detail-photo">
                    <a :href="student.photo || AVATAR" data-fancybox="student">
                        <img :src="student.photo || AVATAR" :alt="student.name">
                    </a>
                </div>

                <div class="student-detail-info">
                    <section class="student-block">
                        <h2><i class="fa fa-graduation-cap" aria-hidden="true"></i> একাডেমিক তথ্য</h2>
                        <dl>
                            <div class="student-row">
                                <dt>নাম</dt>
                                <dd>{{ student.name }}</dd>
                            </div>
                            <div v-for="([label, value]) in academic" :key="label" class="student-row">
                                <dt>{{ label }}</dt>
                                <dd>{{ value }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section v-if="family.length" class="student-block">
                        <h2><i class="fa fa-users" aria-hidden="true"></i> পারিবারিক তথ্য</h2>
                        <dl>
                            <div v-for="([label, value]) in family" :key="label" class="student-row">
                                <dt>{{ label }}</dt>
                                <dd>{{ value }}</dd>
                            </div>
                        </dl>
                    </section>
                </div>
            </div>

            <div class="student-detail-note">
                সম্পূর্ণ তথ্য দেখতে
                <a href="/student-login">লগইন</a> করুন।
            </div>
        </div>
    </div>
</template>
