<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';

defineProps({
    title: String,
    donation: { type: Object, required: true },
});

const page = usePage();
</script>

<template>
    <Head :title="title" />
    <section class="main_home">
        <div class="container">
            <div class="t3-donate-thanks">
                <h1>{{ donation.status === 'paid' ? 'দান গ্রহণ করা হয়েছে' : 'দানের অবস্থা' }}</h1>
                <p v-if="page.props.flash?.success" class="is-ok">{{ page.props.flash.success }}</p>
                <p v-if="page.props.flash?.error" class="is-bad">{{ page.props.flash.error }}</p>
                <p><strong>{{ donation.name }}</strong>, আপনার দান ৳{{ Number(donation.amount).toFixed(2) }}।</p>
                <p>রেফারেন্স: <strong>{{ donation.tran_id }}</strong></p>
                <SiteLink href="/" class="t3-donate-home">হোমপেইজ</SiteLink>
            </div>
        </div>
    </section>
</template>
