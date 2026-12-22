<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { confirmAction } from '@/lib/sweetAlert';
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    categories: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({ q: props.filters.q ?? '' });

function applyFilter() {
    router.get(route('categories.index'), cleanParams({ q: filters.q }), { preserveState: true, replace: true });
}

async function destroy(category) {
    const confirmed = await confirmAction({
        title: 'Hapus jenis koleksi?',
        text: `Jenis koleksi ${category.code} — ${category.name} akan dihapus.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('categories.destroy', category.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Jenis koleksi">
        <PageHeader title="Jenis koleksi"
                    description="Kelola jenis koleksi untuk sirkulasi, seperti Umum, Fiksi, Referensi, dan Buku Paket.">
            <template #actions>
                <Button :href="route('categories.create')">Tambah jenis koleksi</Button>
            </template>
        </PageHeader>

        <Card :padded="false">
            <template #actions>
                <form class="flex items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Cari kode atau nama…" aria-label="Cari jenis koleksi" class="w-48" />
                    <Button type="submit" variant="secondary" size="sm">Cari</Button>
                </form>
            </template>

            <Empty v-if="categories.data.length === 0" title="Belum ada jenis koleksi"
                   description="Tambahkan jenis koleksi sesuai kebutuhan perpustakaan.">
                <template #action><Button :href="route('categories.create')" size="sm">Tambah jenis koleksi</Button></template>
            </Empty>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama jenis koleksi</th>
                            <th class="px-5 py-3">Keterangan</th>
                            <th class="px-5 py-3">Judul buku</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="category in categories.data" :key="category.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-700">{{ category.code }}</td>
                            <td class="px-5 py-3 text-slate-800"><ResourceLink kind="collectionType" :record="category" /></td>
                            <td class="px-5 py-3 text-slate-500">{{ category.description || '—' }}</td>
                            <td class="px-5 py-3 text-slate-600"><ResourceLink :href="route('books.index', { collection_type_id: category.id })" :label="category.books_count" /></td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <Button :href="route('categories.edit', category.id)" variant="ghost" size="sm">Ubah</Button>
                                    <Button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                            @click="destroy(category)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="categories.data.length" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="categories.links" />
            </div>
        </Card>
    </AppLayout>
</template>
