<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { ImageUp, RotateCcw, Trash2 } from 'lucide-vue-next';

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    // URL of the image currently saved on the server
    currentUrl: { type: String, default: null },
    accept: { type: String, default: 'image/png,image/jpeg,image/webp' },
    maxMb: { type: Number, default: 5 },
    // Rendered size of the preview box
    square: { type: Boolean, default: false },
    landscape: { type: Boolean, default: false },
    // When false, hide Remove (e.g. showing a built-in default image)
    removable: { type: Boolean, default: true },
    currentLabel: { type: String, default: 'Current image' },
});

const file = defineModel({ type: [File, null], default: null });
const removed = defineModel('removed', { type: Boolean, default: false });

const input = ref(null);
const localError = ref('');
const dragging = ref(false);
const objectUrl = ref(null);

watch(
    file,
    (value) => {
        if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
        objectUrl.value = value ? URL.createObjectURL(value) : null;
    },
    { immediate: true },
);
onBeforeUnmount(() => objectUrl.value && URL.revokeObjectURL(objectUrl.value));

const preview = computed(() => objectUrl.value ?? (removed.value ? null : props.currentUrl));
const hasSavedImage = computed(() => !!props.currentUrl && !removed.value && !file.value);

function pick(selected) {
    localError.value = '';
    if (!selected) return;

    const allowed = props.accept.split(',').map((t) => t.trim());
    const mimeOk = allowed.includes(selected.type) || ['image/png', 'image/jpeg', 'image/jpg', 'image/pjpeg', 'image/webp'].includes(selected.type);
    if (!mimeOk) {
        localError.value = 'Unsupported file type. Use PNG, JPG or WebP.';
        return;
    }
    if (selected.size > props.maxMb * 1024 * 1024) {
        localError.value = `File is too large (max ${props.maxMb} MB).`;
        return;
    }

    file.value = selected;
    removed.value = false;
}

function onChange(event) {
    pick(event.target.files?.[0]);
    event.target.value = ''; // allow re-selecting the same file
}

function onDrop(event) {
    dragging.value = false;
    pick(event.dataTransfer?.files?.[0]);
}

function clearSelection() {
    file.value = null;
    localError.value = '';
}

function removeSaved() {
    file.value = null;
    removed.value = true;
}

const shownError = computed(() => localError.value || props.error);
</script>

<template>
    <div>
        <label :for="id" class="label">{{ label }}</label>

        <div
            class="rounded-2xl border border-dashed p-3 transition"
            :class="[landscape ? 'block' : 'flex items-center gap-4', dragging ? 'border-brand-500 bg-brand-500/5' : 'border-slate-300 dark:border-white/15', shownError ? 'border-rose-400 dark:border-rose-500/50' : '']"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <!-- Preview on a neutral checkerboard so white and dark logos are both visible -->
            <div
                class="checker flex shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 dark:border-white/10"
                :class="landscape ? 'mb-3 aspect-[297/210] w-full' : square ? 'size-16' : 'h-16 w-32'"
            >
                <img v-if="preview" :src="preview" :alt="label" class="max-h-full max-w-full" :class="landscape ? 'h-full w-full object-cover' : 'object-contain p-1'" />
                <ImageUp v-else class="size-6 text-slate-400" :class="landscape ? 'size-10' : ''" />
            </div>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-slate-700 dark:text-slate-200">
                    <template v-if="file">{{ file.name }}</template>
                    <template v-else-if="hasSavedImage">{{ currentLabel }}</template>
                    <template v-else-if="removed">Will be removed on save</template>
                    <template v-else>No image</template>
                </p>

                <div class="mt-2 flex flex-wrap gap-2">
                    <label :for="id" class="btn btn-secondary cursor-pointer px-3 py-1.5 text-xs">
                        <ImageUp class="size-4" /> {{ preview ? 'Replace' : 'Upload' }}
                    </label>
                    <button v-if="file" type="button" class="btn btn-ghost px-3 py-1.5 text-xs" @click="clearSelection"><RotateCcw class="size-4" /> Undo</button>
                    <button v-else-if="hasSavedImage && removable" type="button" class="btn btn-ghost px-3 py-1.5 text-xs text-rose-600 dark:text-rose-400" @click="removeSaved"><Trash2 class="size-4" /> Remove</button>
                    <button v-else-if="removed" type="button" class="btn btn-ghost px-3 py-1.5 text-xs" @click="removed = false"><RotateCcw class="size-4" /> Undo</button>
                </div>
            </div>

            <input :id="id" ref="input" type="file" class="sr-only" :accept="accept" @change="onChange" />
        </div>

        <p v-if="hint && !shownError" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ hint }}</p>
        <p v-if="shownError" class="field-error" role="alert">{{ shownError }}</p>
    </div>
</template>

<style scoped>
.checker {
    background-color: #f8fafc;
    background-image: linear-gradient(45deg, #e2e8f0 25%, transparent 25%, transparent 75%, #e2e8f0 75%), linear-gradient(45deg, #e2e8f0 25%, transparent 25%, transparent 75%, #e2e8f0 75%);
    background-size: 12px 12px;
    background-position: 0 0, 6px 6px;
}
:global(.dark) .checker {
    background-color: #1e293b;
    background-image: linear-gradient(45deg, #334155 25%, transparent 25%, transparent 75%, #334155 75%), linear-gradient(45deg, #334155 25%, transparent 25%, transparent 75%, #334155 75%);
}
</style>
