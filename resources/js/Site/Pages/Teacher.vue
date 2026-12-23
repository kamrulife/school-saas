<script setup>
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/teacher.css?raw';

defineProps({ title: String, person: Object });

const isT3 = computed(() => usePage().props.web?.design === '3');
const AVATAR = '/site/images/uploads/2025/10/Passport-Size-Photo-Schoo-Uniform-214x300.jpg';
const tabs = computed(() => isT3.value
    ? [
        ['home', 'ব্যক্তিগত তথ্য'],
        ['profile', 'শিক্ষাগত যোগ্যতা'],
        ['messages', 'শিক্ষকতা সংক্রান্ত'],
        ['settings', 'প্রশিক্ষণ'],
    ]
    : [
        ['home', 'Personal Information'],
        ['profile', 'Academic Qualification'],
        ['messages', 'Teaching Information'],
        ['settings', 'Training Information'],
    ]);
const active = ref('home');
const labelMap = {
    Designation: 'পদবী',
    Name: 'নাম',
    Mobile: 'মোবাইল',
    Email: 'ইমেইল',
    'Present Address': 'বর্তমান ঠিকানা',
    Department: 'বিভাগ',
    'Designation role': 'ধরন',
    'Specialist Area': 'বিশেষায়িত ক্ষেত্র',
    'Joining Date': 'যোগদানের তারিখ',
};
const showLabel = (label) => (isT3.value ? (labelMap[label] || label) : label);
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <section class="" style=" margin: 50px 0; ">
        <div class="container student_listing">
            <div class="clo-sm-12">
                <h2 class="text-center ">শিক্ষক পরিচিতি</h2>
            </div>
            <div class="row">
                <div class="panel panel-default">
                    <div id="teacher-tab-wrapper" class="bootstrap5-isolated">
                        <div class="panel-heading" style="padding: 0; border-bottom: none; ">
                            <ul id="teacherTabs" class="nav nav-tabs" role="tablist">
                                <li v-for="[id, label] in tabs" :key="id" class="nav-item" :class="{ active: active === id }" role="presentation">
                                    <button class="nav-link" :class="{ active: active === id }" type="button" role="tab" :aria-selected="active === id" @click="active = id">{{ label }}</button>
                                </li>
                            </ul>
                        </div>
                        <div class="panel-body">
                            <div id="teacherTabContent" class="tab-content">
                                <div id="home" class="tab-pane" :class="{ 'show active': active === 'home' }" role="tabpanel">
                                    <div class="row">
                                        <div class="col-sm-2">
                                            <a class="fancybox-pop zoom" :href="person.photo || AVATAR" data-fancybox="teacher">
                                                <img :src="person.photo || AVATAR" class="img-responsive img-thumbnail teacher_pic" :alt="person.name">
                                            </a>
                                        </div>
                                        <div class="col-sm-10">
                                            <div class="pinfo">
                                                <ul>
                                                    <li v-for="row in person.personal" :key="row.label">
                                                        <span><i class="fa" :class="row.icon"></i> {{ showLabel(row.label) }}</span>
                                                        {{ row.value }}
                                                    </li>
                                                </ul>
                                            </div>
                                            <p v-if="person.bio" style="margin-top: 15px; white-space: pre-line;">{{ person.bio }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div id="profile" class="tab-pane" :class="{ 'show active': active === 'profile' }" role="tabpanel">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>{{ isT3 ? 'শিক্ষা' : 'Education Type' }}</th>
                                                <th>{{ isT3 ? 'বিষয়' : 'Group/Major Subject' }}</th>
                                                <th>{{ isT3 ? 'বোর্ড/প্রতিষ্ঠান' : 'Board/Institute' }}</th>
                                                <th>{{ isT3 ? 'জিপিএ/বিভাগ' : 'GPA/Division' }}</th>
                                                <th>{{ isT3 ? 'সাল' : 'Year' }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-if="person.qualification">
                                                <td colspan="5">{{ person.qualification }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div id="messages" class="tab-pane" :class="{ 'show active': active === 'messages' }" role="tabpanel">
                                    <div class="pinfo">
                                        <div class="row">
                                            <div class="col-sm-4">
                                                <div class="thumb">
                                                    <img class="img-responsive img-thumbnail teacher_pic" src="/site/images/themes/campus-theme/t_job.jpg" alt="">
                                                </div>
                                            </div>
                                            <div class="col-sm-8">
                                                <ul>
                                                    <li v-for="row in person.teaching" :key="row.label">
                                                        <span><i class="fa" :class="row.icon"></i> {{ showLabel(row.label) }}</span>
                                                        {{ row.value }}
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="settings" class="tab-pane" :class="{ 'show active': active === 'settings' }" role="tabpanel">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>SL No</th>
                                                <th>Training Name</th>
                                                <th>Training Status</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
