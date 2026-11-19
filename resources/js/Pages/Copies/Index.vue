<script setup>
import { route } from 'ziggy-js';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import CopyForm from '@/Components/CopyForm.vue';
import Empty from '@/Components/ui/Empty.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    book: { type: Object, required: true },
    suggestedCode: { type: String, default: '' },
});

function destroy(copy) {
    if (confirm(`Hapus eksemplar ${copy.inventory_code}?`)) {
        router.delete(route('copies.destroy', { book: props.book.id, copy: copy.id }), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout :title="`Eksemplar — ${book.title}`">
        <PageHeader :title="`Eksemplar — ${book.title}`"
                    :description="`Kategori / GMD ${book.category?.code ?? '—'}. Setiap baris mewakili satu buku fisik.`">
            <template #actions>
                <Button :href="route('print.labels', book.id)" variant="secondary">Cetak label</Button>
                <Button :href="route('books.show', book.id)" variant="secondary">Detail buku</Button>
                <Button :href="route('books.index')" variant="ghost">Daftar buku</Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <Card title="Daftar eksemplar" :padded="false">
                    <Empty v-if="book.copies.length === 0" title="Belum ada eksemplar"
                           description="Gunakan formulir di samping untuk menambahkan eksemplar pertama." />

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Kode</th>
                                    <th class="px-5 py-3">Rak</th>
                                    <th class="px-5 py-3">Sumber</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="copy in book.copies" :key="copy.id" class="hover:bg-slate-50">
                                    <td class="px-5 py-3">
                                        <p class="font-mono text-xs font-semibold text-slate-700">{{ copy.inventory_code }}</p>
                                        <p v-if="copy.condition_note" class="mt-0.5 text-xs text-amber-700">{{ copy.condition_note }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ copy.shelf_location || '—' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ copy.source_label }}</td>
                                    <td class="px-5 py-3"><Badge :variant="copy.status_variant">{{ copy.status_label }}</Badge></td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center justify-end gap-2">
                                            <Button :href="route('copies.edit', { book: book.id, copy: copy.id })" variant="ghost" size="sm">Ubah</Button>
                                            <Button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                                    @click="destroy(copy)">Hapus</Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>
            </div>

            <Card title="Tambah eksemplar" description="Kode dibuat otomatis bila dikosongkan.">
                <CopyForm :book="book" :suggested-code="suggestedCode" />
            </Card>
        </div>
    </AppLayout>
</template>
