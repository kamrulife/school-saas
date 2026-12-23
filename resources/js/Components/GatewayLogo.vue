<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    gateway: { type: String, required: true },
});

const logos = {
    bkash: { src: '/images/gateways/bkash.svg', alt: 'bKash' },
    nagad: { src: '/images/gateways/nagad.svg', alt: 'Nagad' },
    aamarpay: { src: '/images/gateways/aamarpay.png', alt: 'aamarPay' },
    sslcommerz: { src: '/images/gateways/sslcommerz.png', alt: 'SSLCommerz' },
    eps: { src: '/images/gateways/eps.png', alt: 'EPS' },
    surokkhapay: { src: '/images/gateways/surokkhapay.png?v=3', alt: 'Surokkha Pay' },
};

const logo = computed(() => logos[props.gateway]);
const failed = ref(false);
watch(() => props.gateway, () => { failed.value = false; });
</script>

<template>
    <img v-if="logo && !failed" :src="logo.src" :alt="logo.alt" class="gateway-logo" loading="lazy" draggable="false" @error="failed = true" />
    <span v-else class="text-sm font-semibold">{{ logo?.alt || gateway }}</span>
</template>

<style scoped>
.gateway-logo {
    display: block;
    height: 100%;
    width: auto;
    max-width: 100%;
    object-fit: contain;
}
</style>
