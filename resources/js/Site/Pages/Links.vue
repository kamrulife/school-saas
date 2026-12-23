<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/links.css?raw';

defineProps({ title: String, links: Array });
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="container student_listing">
        <h2 class="heading-titl head">{{ title || 'সকল গুরুত্বপূর্ণ লিঙ্ক' }}</h2>
        <div class="panel panel-default">
            <div class="panel-heading">লিংক সমূহ</div>
            <div class="panel-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>ক্রমিক</th>
                            <th>নাম</th>
                            <th>বর্ণনা</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(link, i) in links" :key="i">
                            <td>{{ i + 1 }}</td>
                            <td><SiteLink :href="link.url" blank>{{ link.title }}</SiteLink></td>
                            <td class="imp_logo"><img v-if="link.image" :src="link.image" :alt="link.title"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
