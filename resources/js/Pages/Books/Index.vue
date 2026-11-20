<script setup>
import { route } from 'ziggy-js';
import { reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import ImportPreview from '@/Components/ImportPreview.vue';
import Icon from '@/Components/ui/Icon.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    books: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
    q: props.filters.q ?? '',
    category_id: props.filters.category_id ?? '',
    availability: props.filters.availability ?? '',
});

function applyFilter() {
    router.get(route('books.index'), cleanParams(filters), { preserveState: true, replace: true });
}

const importOpen = reactive({ open: false });
const importForm = useForm({ file: null });
const fileInput = ref(null);
const preview = ref(null);
const previewLoading = ref(false);
const previewError = ref('');

function pickFile(event) {
    importForm.file = event.target.files?.[0] ?? null;
    preview.value = null;
    previewError.value = '';
}

async function loadPreview() {
    if (! importForm.file) {
        previewError.value = 'Pilih berkas Excel/CSV terlebih dahulu.';

        return;
    }

    previewLoading.value = true;
    previewError.value = '';

    try {
        const body = new FormData();
        body.append('file', importForm.file);

        const response = await fetch(route('books.import.preview'), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                Accept: 'application/json',
            },
            body,
        });

        if (! response.ok) {
            const data = await response.json().catch(() => null);
            throw new Error(data?.message ?? data?.errors?.file?.[0] ?? 'Gagal membaca berkas.');
        }

        preview.value = await response.json();
    } catch (error) {
        previewError.value = error.message;
    } finally {
        previewLoading.value = false;
    }
}

function submitImport() {
    importForm.post(route('books.import'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            importForm.reset();
            preview.value = null;

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}
</script>

<template>
    <AppLayout title="Buku">
        <PageHeader title="Buku" description="Katalog bibliografi. Jumlah eksemplar dicatat terpisah per buku fisik.">
            <template #actions>
                <Button :href="route('books.create')">Tambah buku</Button>
            </template>
        </PageHeader>

        <div class="mb-5 rounded-xl border border-slate-200 bg-white shadow-sm">
            <button type="button" class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left"
                    :aria-expanded="importOpen.open ? 'true' : 'false'" @click="importOpen.open = ! importOpen.open">
                <span class="text-sm font-semibold text-slate-800">Impor buku dari Excel / CSV</span>
                <span :class="importOpen.open ? 'rotate-180' : ''" class="transition-transform">
                    <Icon name="chevron-down" class="size-4 text-slate-400" />
                </span>
            </button>

            <div v-show="importOpen.open" class="border-t border-slate-200 px-5 py-4">
                <p class="text-sm leading-relaxed text-slate-600">
                    Baris pertama harus berisi nama kolom. Kolom yang dikenali:
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">judul, pengarang, penerbit, tempat_terbit, tahun_terbit, isbn, kategori, gmd, ddc, bahasa,
                    kolasi, edisi, seri, sinopsis, jumlah_eksemplar</code>.
                    Wajib: <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">judul</code> dan
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">kategori</code> (kode atau nama).
                    Beberapa pengarang dipisah <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">;</code>.
                    Kolom <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">kolasi</code> diisi satu kesatuan, sistem memecahnya otomatis.
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">jumlah_eksemplar</code> membuat eksemplar otomatis
                    (sumber Pembelian, kode inventaris berurutan). Baris contoh berawalan “Contoh:” diabaikan.
                    Maksimal 2.000 baris.
                </p>

                <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="submitImport">
                    <div class="min-w-56 flex-1">
                        <label for="book-file" class="block text-sm font-medium text-slate-700">Berkas Excel / CSV</label>
                        <input id="book-file" ref="fileInput" type="file" accept=".csv,.xlsx,.xls,text/csv" @change="pickFile"
                               class="mt-1.5 block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                        <p v-if="importForm.errors.file" class="mt-1 text-sm text-rose-600">{{ importForm.errors.file }}</p>
                    </div>
                    <Button type="button" variant="secondary" :disabled="previewLoading || ! importForm.file" @click="loadPreview">
                        {{ previewLoading ? 'Membaca…' : 'Pratinjau' }}
                    </Button>
                    <Button type="submit" :disabled="importForm.processing || ! importForm.file">Impor</Button>
                    <Button :href="route('books.import.template')" variant="secondary" download>Unduh template</Button>
                </form>

                <p v-if="previewError" class="mt-2 text-sm text-rose-600">{{ previewError }}</p>
                <ImportPreview v-if="preview" :preview="preview" noun="buku" />
            </div>
        </div>

        <Card :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Judul, pengarang, ISBN…" aria-label="Cari buku" class="w-52" />
                    <SearchSelect v-model="filters.category_id" aria-label="Kategori" class="w-40"
                                  :options="categories.map((category) => ({ value: category.id, label: `${category.code} — ${category.name}` }))"
                                  placeholder="Semua kategori" search-placeholder="Cari kategori…">
                    </SearchSelect>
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
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Buku</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">GMD</th>
                            <th class="px-5 py-3">Eksemplar</th>
                            <th class="px-5 py-3">Tersedia</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="book in books.data" :key="book.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <img v-if="book.cover_url" :src="book.cover_url" :alt="`Sampul ${book.title}`"
                                         class="h-14 w-10 shrink-0 rounded object-cover ring-1 ring-slate-200">
                                    <span v-else class="flex h-14 w-10 shrink-0 items-center justify-center rounded bg-slate-100 text-slate-400 ring-1 ring-slate-200">
                                        <Icon name="book" class="size-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <Link :href="route('books.show', book.id)" class="block truncate font-medium text-slate-800 hover:text-brand-700">
                                            {{ book.title }}
                                        </Link>
                                        <p class="truncate text-xs text-slate-500">
                                            {{ book.author_names || 'Tanpa pengarang' }}<span v-if="book.published_year"> &middot; {{ book.published_year }}</span>
                                        </p>
                                        <p v-if="book.ddc_code" class="mt-0.5 font-mono text-[11px] text-slate-400">DDC {{ book.ddc_code }}</p>
                                        <p v-if="book.call_number" class="font-mono text-[11px] font-medium text-slate-500">{{ book.call_number }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-600"><Badge variant="neutral">{{ book.category?.code ?? '—' }}</Badge></td>
                            <td class="px-5 py-3 text-slate-600">{{ book.gmd_label }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ book.copies_count }}</td>
                            <td class="px-5 py-3">
                                <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">{{ book.available_copies_count }}</Badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <Button :href="route('copies.index', book.id)" variant="ghost" size="sm">Eksemplar</Button>
                                    <Button :href="route('books.edit', book.id)" variant="ghost" size="sm">Ubah</Button>
                                </div>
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
