<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import GatewayLogo from '../../Components/GatewayLogo.vue';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/apply.css?raw';

const props = defineProps({
    title: String,
    refNo: { type: String, required: true },
    name: { type: String, required: true },
    class_name: { type: String, default: '' },
    exam_roll: { type: String, default: null },
    temp_login: { type: Object, default: null },
    token: { type: String, required: true },
    completed: { type: Boolean, default: false },
    fee_amount: { type: Number, default: 0 },
    fee_paid: { type: Number, default: 0 },
    payment_gateway: { type: String, default: null },
    payment_reference: { type: String, default: null },
    payment_pending: { type: Boolean, default: false },
    paymentGateways: { type: Array, default: () => [] },
});

const payForm = useForm({ gateway: '' });
const page = usePage();
function pay(gateway) {
    payForm.gateway = gateway;
    payForm.post(`/apply/status/${props.token}/pay`);
}
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="apply-panel apply-thanks">
            <div class="apply-thanks-icon" :class="{ 'is-waiting': !completed }"><i class="fa" :class="completed ? 'fa-check-circle' : 'fa-clock-o'" aria-hidden="true"></i></div>
            <h1 class="apply-heading">{{ completed ? 'আবেদন সম্পূর্ণ হয়েছে' : 'আবেদন ফি পরিশোধ করুন' }}</h1>
            <p class="apply-sub">
                <template v-if="completed">ধন্যবাদ, <strong>{{ name }}</strong>। নিচের রেফারেন্স নম্বরটি সংরক্ষণ করুন।</template>
                <template v-else><strong>{{ name }}</strong>, আবেদন সম্পূর্ণ করতে ৳{{ fee_amount.toFixed(2) }} পরিশোধ করুন।</template>
            </p>
            <p v-if="page.props.flash?.success" class="apply-payment-message is-success">{{ page.props.flash.success }}</p>
            <p v-if="page.props.flash?.error" class="apply-payment-message is-error">{{ page.props.flash.error }}</p>

            <div class="apply-ref">{{ refNo }}</div>
            <p v-if="exam_roll" class="apply-meta">পরীক্ষার রোল: <strong>{{ exam_roll }}</strong></p>
            <p v-if="class_name" class="apply-meta">আবেদনকৃত শ্রেণী: <strong>{{ class_name }}</strong></p>
            <p v-if="completed && payment_reference" class="apply-meta">পেমেন্ট রেফারেন্স: <strong>{{ payment_reference }}</strong></p>

            <p v-if="!completed && payment_pending" class="apply-payment-message">পেমেন্ট এখনও নিশ্চিত হয়নি। গেটওয়ে পেমেন্ট সম্পন্ন বললে এই পেজে আবেদন ফরম তৈরি হয়ে প্রিন্ট ও PDF অপশন চলে আসবে।</p>

            <div v-if="!completed" class="apply-payment-box">
                <h3>পেমেন্ট মাধ্যম নির্বাচন করুন</h3>
                <div v-if="paymentGateways.length" class="apply-gateway-grid">
                    <button v-for="gateway in paymentGateways" :key="gateway.key" type="button" :disabled="payForm.processing" @click="pay(gateway.key)">
                        <GatewayLogo :gateway="gateway.key" />
                        <span>{{ gateway.label }}</span>
                        <small v-if="gateway.sandbox">Test mode</small>
                    </button>
                </div>
                <p v-else class="apply-global-error">কোনো পেমেন্ট গেটওয়ে এখন পাওয়া যাচ্ছে না। অ্যাডমিনের সঙ্গে যোগাযোগ করুন।</p>
                <p v-if="payForm.errors.gateway" class="apply-global-error">{{ payForm.errors.gateway }}</p>
            </div>

            <div v-if="temp_login" class="apply-login-box">
                <h3><i class="fa fa-key" aria-hidden="true"></i> অস্থায়ী লগইন</h3>
                <p><span>ইমেইল</span> <strong>{{ temp_login.email }}</strong></p>
                <p><span>পাসওয়ার্ড</span> <strong>{{ temp_login.password }}</strong></p>
                <a href="/student-login" class="apply-login-link">স্টুডেন্ট লগইন খুলুন</a>
            </div>

            <div class="apply-thanks-actions">
                <a v-if="completed" :href="`/apply/status/${token}/print`" target="_blank" class="apply-submit apply-submit--ghost"><i class="fa fa-print"></i> প্রিন্ট করুন</a>
                <a v-if="completed" :href="`/apply/status/${token}/pdf`" class="apply-submit"><i class="fa fa-download"></i> PDF ডাউনলোড</a>
                <SiteLink href="/" class="apply-submit apply-submit--ghost">হোমপেইজ</SiteLink>
                <SiteLink v-if="completed" href="/apply" class="apply-submit">নতুন আবেদন</SiteLink>
            </div>
        </div>
    </div>
</template>
