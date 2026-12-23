<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    // Which credit to show: the one on the left or on the right of the footer
    side: { type: String, default: 'right' },
});

const page = usePage();

// The credit is plain text. `{icon}` is replaced by the favicon, shown inline (never raw HTML).
const text = computed(() => (props.side === 'left' ? page.props.site?.footer_credit_left : page.props.site?.footer_credit) ?? '');
const parts = computed(() => text.value.split('{icon}'));
const icon = computed(() => page.props.site?.footer_icon_url || '/images/surokkha.png');
</script>

<template>
    <p v-if="text" class="text-sm leading-8 text-slate-600 dark:text-slate-300">
        <template v-for="(part, i) in parts" :key="i">
            <img v-if="i > 0" :src="icon" alt="" class="mx-1.5 inline-block size-8 object-contain align-middle" decoding="async" />
            <span>{{ part }}</span>
        </template>
    </p>
</template>
