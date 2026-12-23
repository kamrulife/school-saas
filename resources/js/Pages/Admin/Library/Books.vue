<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    books: { type: Array, required: true },
    filters: { type: Object, required: true },
});

const q = ref(props.filters.q || '');
const editing = ref(null);
let searchTimer;

const form = useForm({
    accession_no: '',
    title: '',
    author: '',
    publisher: '',
    published_year: '',
    isbn: '',
    category: '',
    shelf: '',
    copies: 1,
    note: '',
    is_active: true,
});

watch(q, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get('/library/books', { q: value || undefined }, { preserveState: true, replace: true });
    }, 300);
});

function resetForm() {
    editing.value = null;
    form.reset();
    form.copies = 1;
    form.is_active = true;
}

function edit(row) {
    editing.value = row.id;
    Object.assign(form, {
        accession_no: row.accession_no || '',
        title: row.title,
        author: row.author || '',
        publisher: row.publisher || '',
        published_year: row.published_year || '',
        isbn: row.isbn || '',
        category: row.category || '',
        shelf: row.shelf || '',
        copies: row.copies,
        note: row.note || '',
        is_active: row.is_active,
    });
}

function save() {
    const options = { preserveScroll: true, onSuccess: resetForm };
    if (editing.value) form.put(`/library/books/${editing.value}`, options);
    else form.post('/library/books', options);
}

function destroy(id) {
    if (!confirm('Delete this book from the catalogue?')) return;
    router.delete(`/library/books/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Library books" />
    <PageHeader title="Books" subtitle="Maintain the library catalogue and copy counts.">
        <template #actions>
            <Link href="/library" class="btn btn-secondary">Overview</Link>
            <Link href="/library/issues" class="btn btn-primary">Issue & return</Link>
        </template>
    </PageHeader>

    <div class="mb-4">
        <input v-model="q" class="input max-w-md" placeholder="Search title, author, ISBN, accession…" />
    </div>

    <div class="grid gap-4 lg:grid-cols-[1fr_1.3fr]">
        <form class="card h-fit space-y-3 p-5" @submit.prevent="save">
            <h3 class="font-semibold">{{ editing ? 'Edit book' : 'Add book' }}</h3>
            <div><label class="label">Title</label><input v-model="form.title" class="input" required /></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Author</label><input v-model="form.author" class="input" /></div>
                <div><label class="label">Accession no.</label><input v-model="form.accession_no" class="input" /></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Publisher</label><input v-model="form.publisher" class="input" /></div>
                <div><label class="label">Year</label><input v-model="form.published_year" type="number" min="1800" class="input" /></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">ISBN</label><input v-model="form.isbn" class="input" /></div>
                <div><label class="label">Category</label><input v-model="form.category" class="input" /></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Shelf</label><input v-model="form.shelf" class="input" /></div>
                <div><label class="label">Copies</label><input v-model="form.copies" type="number" min="1" class="input" required /></div>
            </div>
            <div><label class="label">Note</label><input v-model="form.note" class="input" /></div>
            <label class="flex items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" class="rounded" /> Active</label>
            <p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p>
            <p v-if="form.errors.accession_no" class="field-error">{{ form.errors.accession_no }}</p>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary" :disabled="form.processing">
                    <Plus v-if="!editing" class="size-4" />{{ editing ? 'Update' : 'Add book' }}
                </button>
                <button v-if="editing" type="button" class="btn btn-secondary" @click="resetForm">Cancel</button>
            </div>
        </form>

        <div class="card overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-slate-100 text-xs uppercase text-slate-500 dark:border-white/5">
                    <tr>
                        <th class="px-4 py-3">Book</th>
                        <th class="px-4 py-3">Shelf</th>
                        <th class="px-4 py-3">Copies</th>
                        <th class="px-4 py-3">Available</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in books" :key="row.id" class="border-b border-slate-50 dark:border-white/5" :class="!row.is_active ? 'opacity-60' : ''">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ row.title }}</p>
                            <p class="text-xs text-slate-500">
                                {{ [row.author, row.category, row.accession_no || row.isbn].filter(Boolean).join(' · ') || '—' }}
                            </p>
                        </td>
                        <td class="px-4 py-3">{{ row.shelf || '—' }}</td>
                        <td class="px-4 py-3">{{ row.copies }}</td>
                        <td class="px-4 py-3 font-semibold" :class="row.available < 1 ? 'text-rose-600' : 'text-emerald-600'">{{ row.available }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <button type="button" class="btn-icon size-9" @click="edit(row)"><Pencil class="size-4" /></button>
                                <button type="button" class="btn-icon size-9 text-rose-600" @click="destroy(row.id)"><Trash2 class="size-4" /></button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!books.length">
                        <td colspan="5" class="px-4 py-10 text-center text-slate-400">No books found.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
