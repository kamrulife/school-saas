<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/transport.css?raw';

defineProps({ title: String, routes: Array });

const money = (fare) => {
    if (fare === null || fare === undefined || fare === '') return '—';
    const n = Number(fare);
    if (Number.isNaN(n)) return String(fare);
    return '৳ ' + n.toLocaleString('en-BD');
};
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="transport-panel">
            <h1 class="transport-heading">{{ title || 'পরিবহন' }}</h1>
            <p class="transport-sub">স্কুল বাসের রুট, যানবাহন ও ভাড়ার তথ্য</p>

            <div v-if="routes.length" class="transport-grid">
                <article v-for="(route, i) in routes" :key="i" class="transport-card">
                    <div class="transport-card-top">
                        <span class="transport-icon"><i class="fa fa-bus" aria-hidden="true"></i></span>
                        <div>
                            <h2>{{ route.name }}</h2>
                            <p v-if="route.vehicle_no"><i class="fa fa-id-card-o" aria-hidden="true"></i> {{ route.vehicle_no }}</p>
                        </div>
                    </div>
                    <ul class="transport-meta">
                        <li>
                            <span>ড্রাইভার</span>
                            <strong>{{ route.driver_name || '—' }}</strong>
                        </li>
                        <li>
                            <span>মোবাইল</span>
                            <strong>
                                <a v-if="route.driver_phone" :href="`tel:${route.driver_phone}`">{{ route.driver_phone }}</a>
                                <template v-else>—</template>
                            </strong>
                        </li>
                        <li class="transport-fare">
                            <span>রুট ভাড়া</span>
                            <strong>{{ money(route.fare) }}</strong>
                        </li>
                    </ul>
                </article>
            </div>
            <p v-else class="transport-empty">এখনো কোনো পরিবহন রুট যোগ করা হয়নি।</p>
        </div>
    </div>
</template>
