<script setup>
import { computed, reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import Input from '@/Components/ui/Input.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    books: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const categoryOptions = computed(() => props.categories.map((category) => ({ value: category.id, label: `${category.code} — ${category.name}` })));

const filters = reactive({
    q: props.filters.q ?? '',
    category_id: props.filters.category_id ?? '',
    tersedia: Boolean(props.filters.tersedia),
});

function apply() {
    router.get(
        route('catalog.index'),
        cleanParams({ q: filters.q, category_id: filters.category_id, tersedia: filters.tersedia ? 1 : '' }),
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <PublicLayout title="Katalog">
        <section class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Katalog perpustakaan</h1>
            <p class="mt-1 text-sm text-slate-600">Cari koleksi yang tersedia. Ketersediaan diperbarui otomatis dari data sirkulasi.</p>
        </section>

        <form class="mb-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-4" @submit.prevent="apply">
            <Input v-model="filters.q" name="q" label="Cari" placeholder="Judul, pengarang, ISBN…" class="sm:col-span-2" />

            <SearchSelect v-model="filters.category_id" name="category_id" label="Kategori" :options="categoryOptions"
                          placeholder="Semua kategori" search-placeholder="Cari kategori…" />

            <div class="flex items-end gap-2">
                <label class="flex flex-1 items-center gap-2 text-sm text-slate-600">
                    <input v-model="filters.tersedia" type="checkbox"
                           class="size-4 rounded border-slate-300 text-brand-700 focus:ring-2 focus:ring-brand-500/40">
                    Tersedia
                </label>
                <Button type="submit">Cari</Button>
            </div>
        </form>

        <Empty v-if="books.data.length === 0" title="Tidak ada koleksi"
               description="Coba kata kunci lain atau ubah filter kategori." />

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link v-for="book in books.data" :key="book.id" :href="route('catalog.show', book.id)"
                  class="group flex gap-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-brand-300 hover:shadow">
                <img v-if="book.cover_url" :src="book.cover_url" :alt="`Sampul ${book.title}`"
                     class="h-28 w-20 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                <span v-else class="flex h-28 w-20 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-400 ring-1 ring-slate-200">
                    <Icon name="book" class="size-6" />
                </span>

                <span class="flex min-w-0 flex-1 flex-col justify-between">
                    <span>
                        <span class="line-clamp-2 block text-sm font-semibold text-slate-900 group-hover:text-brand-700">{{ book.title }}</span>
                        <span class="mt-1 block truncate text-xs text-slate-500">{{ book.author_names || 'Tanpa pengarang' }}</span>
                        <span class="mt-1 block text-xs text-slate-400">{{ book.category?.code }} · {{ book.published_year || '—' }}</span>
                    </span>

                    <span class="mt-2 flex items-center gap-2">
                        <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">
                            {{ book.available_copies_count > 0 ? `${book.available_copies_count} tersedia` : 'Sedang dipinjam' }}
                        </Badge>
                        <span class="text-xs text-slate-400">{{ book.copies_count }} eksemplar</span>
                    </span>
                </span>
            </Link>
        </div>

        <div v-if="books.data.length" class="mt-6">
            <Pagination :links="books.links" />
        </div>
    </PublicLayout>
</template>
