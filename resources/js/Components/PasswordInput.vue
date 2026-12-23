<script setup>
import { ref } from 'vue';
import { Eye, EyeOff, Lock } from 'lucide-vue-next';

const model = defineModel({ type: String, default: '' });

defineProps({
    id: { type: String, default: 'password' },
    placeholder: { type: String, default: '••••••••' },
    autocomplete: { type: String, default: 'current-password' },
    invalid: { type: Boolean, default: false },
    icon: { type: Boolean, default: true },
    required: { type: Boolean, default: false },
});

const visible = ref(false);
</script>

<template>
    <div class="relative">
        <Lock v-if="icon" class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-slate-400" />
        <input
            :id="id"
            v-model="model"
            :type="visible ? 'text' : 'password'"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :required="required"
            class="input pr-11"
            :class="[icon ? 'pl-10' : '', invalid ? 'input-error' : '']"
        />
        <button
            type="button"
            class="absolute top-1/2 right-1.5 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:text-slate-700 dark:hover:text-slate-200"
            :aria-label="visible ? 'Hide password' : 'Show password'"
            :aria-pressed="visible"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="size-[18px]" />
            <Eye v-else class="size-[18px]" />
        </button>
    </div>
</template>
