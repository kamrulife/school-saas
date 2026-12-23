<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/downloads.css?raw';

defineProps({ title: String, files: Array });
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container listing_page">
        <div class="page-wrapper">
            <header class="page-heading clearfix">
                <h1 class="heading-title">{{ title || 'ডাউনলোড' }}</h1>
            </header>
            <div class="row events student_listing">
                <div class="col-md-12">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>শিরোনাম</th>
                                    <th>ফাইল</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(file, i) in files" :key="i">
                                    <td>{{ i + 1 }}</td>
                                    <td>{{ file.title }}</td>
                                    <td>
                                        <a :href="file.url" class="icn" download><i class="glyphicon glyphicon-download-alt"></i> ডাউনলোড</a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
