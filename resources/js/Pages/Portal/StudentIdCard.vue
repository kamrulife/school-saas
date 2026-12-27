<script setup>
import { Head } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';
import StudentIdCardPair from '../../Components/StudentIdCardPair.vue';

defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    school: { type: Object, default: null },
    card: { type: Object, default: null },
});

const printCard = () => window.print();
</script>

<template>
    <Head title="আইডি কার্ড">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Pacifico&display=swap">
    </Head>

    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student && card && school" class="sic">
            <header class="sic-head">
                <div>
                    <h1>আইডি কার্ড</h1>
                    <p>{{ card.class_label }} · শিক্ষার্থীর আইডি কার্ড (এপিট ওপিট)</p>
                </div>
                <button type="button" class="sic-print-btn" @click="printCard">
                    <Printer class="size-4" />
                    প্রিন্ট করুন
                </button>
            </header>

            <StudentIdCardPair :school="school" :student="card" show-labels />
        </div>
    </PortalShell>
</template>

<style scoped>
.sic {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.sic-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}

.sic-head h1 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 800;
    color: #0f172a;
}

.sic-head p {
    margin: 0.15rem 0 0;
    font-size: 0.8125rem;
    color: #64748b;
}

.sic-print-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.5rem 0.95rem;
    border-radius: 0.75rem;
    background: #14532d;
    color: #fff;
    font-size: 0.8125rem;
    font-weight: 700;
    cursor: pointer;
    border: none;
}

@media print {
    @page {
        size: A4 portrait;
        margin: 6mm;
    }

    .sic-head {
        display: none !important;
    }
}
</style>
