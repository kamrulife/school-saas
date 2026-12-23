<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { internalPath, siteHref } from '../link';

defineOptions({ inheritAttrs: false });

const props = defineProps({
    href: { type: String, default: '#' },
    // Always open in a new tab.
    newTab: { type: Boolean, default: false },
    // Open in a new tab unless it is a website page (those open in place, without reload).
    blank: { type: Boolean, default: false },
});

const page = usePage();
const base = computed(() => page.props.web?.base || '');
const path = computed(() => (props.newTab ? null : internalPath(props.href, page.props.web?.spa ?? [], base.value)));
const fallbackHref = computed(() => siteHref(props.href, base.value));
const target = computed(() => (props.newTab || props.blank ? '_blank' : null));
</script>

<template>
    <Link v-if="path" :href="path" v-bind="$attrs"><slot /></Link>
    <a v-else :href="fallbackHref" :target="target" :rel="target ? 'noopener' : null" v-bind="$attrs"><slot /></a>
</template>
