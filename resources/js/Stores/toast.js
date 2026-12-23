import { ref } from 'vue';
import { defineStore } from 'pinia';

let nextId = 1;

export const useToastStore = defineStore('toast', () => {
    const toasts = ref([]);

    function push(type, message, { title = null, duration = 4200 } = {}) {
        const id = nextId++;
        toasts.value.push({ id, type, title, message });
        if (duration > 0) setTimeout(() => dismiss(id), duration);
        // Keep the stack short on small screens.
        if (toasts.value.length > 4) toasts.value.shift();

        return id;
    }

    function dismiss(id) {
        toasts.value = toasts.value.filter((t) => t.id !== id);
    }

    return {
        toasts,
        push,
        dismiss,
        success: (message, opts) => push('success', message, opts),
        error: (message, opts) => push('error', message, { duration: 6000, ...opts }),
        warning: (message, opts) => push('warning', message, opts),
        info: (message, opts) => push('info', message, opts),
    };
});
