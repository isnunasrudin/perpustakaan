<script setup>
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import BookAuthors from '@/Components/BookAuthors.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import ImportPanel from '@/Components/ImportPanel.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    books: { type: Object, required: true },
    collectionTypes: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
    q: props.filters.q ?? '',
    collection_type_id: props.filters.collection_type_id ?? '',
    category_id: props.filters.category_id ?? '',
    availability: props.filters.availability ?? '',
});

function applyFilter() {
    router.get(route('books.index'), cleanParams(filters), { preserveState: true, replace: true });
}

</script>

<template>
    <AppLayout title="Buku">
        <PageHeader title="Buku" description="Katalog bibliografi. Jumlah eksemplar dicatat terpisah per buku fisik.">
            <template #actions>
                <Button :href="route('books.create')">Tambah buku</Button>
            </template>
        </PageHeader>

        <ImportPanel class="mb-5" title="Impor buku dari Excel / CSV"
                     :preview-url="route('books.import.preview')"
                     :import-url="route('books.import')"
                     :template-url="route('books.import.template')"
                     noun="buku">
            <template #help>
                <p class="text-sm leading-relaxed text-slate-600">
                    Baris pertama harus berisi nama kolom. Kolom yang dikenali:
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">judul, pengarang, penerbit, tempat_terbit, tahun_terbit, isbn, jenis_koleksi, gmd, ddc, bahasa,
                    kolasi, edisi, seri, sinopsis, jumlah_eksemplar, tajuk_subjek</code>.
                    Wajib: <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">judul</code> dan
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">jenis_koleksi</code> (kode atau nama).
                    Beberapa pengarang dipisah <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">;</code>. ISBN boleh memakai strip.
                    Kolom <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">kolasi</code> diisi satu kesatuan, sistem memecahnya otomatis.
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">jumlah_eksemplar</code> membuat eksemplar otomatis
                    (sumber Pembelian, kode inventaris berurutan). Baris contoh berawalan “Contoh:” diabaikan.
                </p>
            </template>
        </ImportPanel>

        <Card :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Judul, pengarang, subjek…" aria-label="Cari buku" class="w-52" />
                    <SearchSelect v-model="filters.category_id" aria-label="Kelas DDC" class="w-40"
                                  :options="categories.map((category) => ({ value: category.id, label: `${category.code} — ${category.name}` }))"
                                  placeholder="Semua kelas DDC" search-placeholder="Cari kelas DDC…">
                    </SearchSelect>
                    <SearchSelect v-model="filters.collection_type_id" aria-label="Jenis koleksi" class="w-40"
                                  :options="collectionTypes.map((type) => ({ value: type.id, label: type.name }))"
                                  placeholder="Semua jenis koleksi" search-placeholder="Cari jenis koleksi…" />
                    <Select v-model="filters.availability" aria-label="Ketersediaan" class="w-48">
                        <option value="">Semua stok</option>
                        <option value="tersedia">Ada eksemplar tersedia</option>
                    </Select>
                    <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                </form>
            </template>

            <Empty v-if="books.data.length === 0" title="Belum ada buku"
                   description="Tambahkan katalog buku, lalu catat eksemplar fisiknya beserta kode inventaris.">
                <template #action><Button :href="route('books.create')" size="sm">Tambah buku</Button></template>
            </Empty>

            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[900px] table-fixed text-left text-sm">
                    <colgroup>
                        <col>
                        <col class="w-[105px]">
                        <col class="w-[130px]">
                        <col class="w-[110px]">
                        <col class="w-[100px]">
                        <col class="w-[145px]">
                    </colgroup>
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Buku</th>
                            <th class="px-5 py-3">DDC / Jenis</th>
                            <th class="px-5 py-3">GMD</th>
                            <th class="px-5 py-3">Eksemplar</th>
                            <th class="px-5 py-3">Tersedia</th>
                            <th class="px-5 py-3 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="book in books.data" :key="book.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="flex items-start gap-3">
                                    <img v-if="book.cover_url" :src="book.cover_url" :alt="`Sampul ${book.title}`"
                                         class="h-14 w-10 shrink-0 rounded object-cover ring-1 ring-slate-200">
                                    <span v-else class="flex h-14 w-10 shrink-0 items-center justify-center rounded bg-slate-100 text-slate-400 ring-1 ring-slate-200">
                                        <Icon name="book" class="size-4" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <Link :href="route('books.show', book.id)" :title="book.title"
                                              class="line-clamp-3 font-medium leading-snug text-slate-800 [overflow-wrap:anywhere] hover:text-brand-700">
                                            {{ book.title }}
                                        </Link>
                                        <p class="mt-0.5 truncate text-xs text-slate-500" :title="book.author_names || 'Tanpa pengarang'">
                                            <BookAuthors :names="book.author_names" /><span v-if="book.published_year"> &middot; {{ book.published_year }}</span>
                                        </p>
                                        <p v-if="book.ddc_code" class="mt-0.5 truncate font-mono text-[11px] text-slate-400" :title="book.ddc_code">DDC {{ book.ddc_code }}</p>
                                        <p v-if="book.call_number" class="truncate font-mono text-[11px] font-medium text-slate-500" :title="book.call_number">{{ book.call_number }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-600"><ResourceLink kind="ddc" :record="book.category"><Badge variant="neutral">{{ book.category?.code === 'UNK' ? '—' : book.category?.code }}</Badge></ResourceLink><div class="mt-1 text-xs"><ResourceLink kind="collectionType" :record="book.collection_type" /></div></td>
                            <td class="px-5 py-3 text-slate-600">{{ book.gmd_label }}</td>
                            <td class="px-5 py-3 text-slate-600"><ResourceLink :href="route('copies.index', book.id)" :label="book.copies_count" /></td>
                            <td class="px-5 py-3">
                                <ResourceLink :href="route('copies.index', { book: book.id, status: 'tersedia' })"><Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">{{ book.available_copies_count }}</Badge></ResourceLink>
                            </td>
                            <td class="px-5 py-3">
                                <RowActions>
                                    <RowAction :href="route('books.show', book.id)">Lihat detail</RowAction>
                                    <RowAction :href="route('copies.index', book.id)">Kelola eksemplar</RowAction>
                                    <RowAction :href="route('books.edit', book.id)">Ubah data</RowAction>
                                </RowActions>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="books.data.length" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="books.links" />
            </div>
        </Card>
    </AppLayout>
</template>
