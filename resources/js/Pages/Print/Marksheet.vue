<script setup>
import AcademicTranscript from '../../Components/AcademicTranscript.vue';

defineProps({
    transcript: { type: Object, required: true },
});
</script>

<template>
    <div class="ms-page">
        <AcademicTranscript :transcript="transcript" />
    </div>
</template>

<style>
.ms-page {
    width: 210mm;
    margin: 0 auto;
}

@media print {
    .ms-page {
        width: 210mm;
        margin: 0;
    }

    @page {
        size: A4 portrait;
        margin: 0;
    }
}
</style>
