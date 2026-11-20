<script setup>
import { Link } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

defineProps({
    book: { type: Object, required: true },
    copies: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
});
</script>

<template>
    <PublicLayout :title="book.title">
        <div class="mb-5">
            <Button :href="route('catalog.index')" variant="ghost" size="sm">
                &larr; Kembali ke katalog
            </Button>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <div class="flex flex-col gap-6 sm:flex-row">
                    <img v-if="book.cover_url" :src="book.cover_url" :alt="`Sampul ${book.title}`"
                         class="h-64 w-44 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                    <div v-else class="flex h-64 w-44 shrink-0 flex-col items-center justify-center gap-2 rounded-lg bg-slate-100 text-slate-400 ring-1 ring-slate-200">
                        <Icon name="book" class="size-8" />
                        <span class="text-xs">Tanpa sampul</span>
                    </div>

                    <div class="min-w-0">
                        <h1 class="text-xl font-semibold tracking-tight text-slate-900">{{ book.title }}</h1>
                        <p class="mt-1 text-sm text-slate-600">{{ book.author_names || 'Tanpa pengarang' }}</p>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">
                                {{ book.available_copies_count > 0 ? `${book.available_copies_count} eksemplar tersedia` : 'Semua eksemplar dipinjam' }}
                            </Badge>
                            <Badge variant="neutral">{{ book.category?.code }} — {{ book.category?.name }}</Badge>
                            <Badge variant="neutral">{{ book.gmd_label }}</Badge>
                        </div>

                        <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Penerbit</dt><dd class="text-slate-800">{{ book.publisher_name || '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Tahun</dt><dd class="text-slate-800">{{ book.published_year || '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">ISBN</dt><dd class="text-slate-800">{{ book.isbn || '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Bahasa</dt><dd class="text-slate-800">{{ book.language || '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Halaman</dt><dd class="text-slate-800">{{ book.pages || '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">DDC</dt><dd class="text-slate-800">{{ book.ddc_code || '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">No. panggil</dt><dd class="font-mono text-slate-800">{{ book.call_number || '—' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">GMD</dt><dd class="text-slate-800">{{ book.gmd_label }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Tempat terbit</dt><dd class="text-slate-800">{{ book.publish_place || '—' }}</dd></div>
                        </dl>

                        <p v-if="book.synopsis" class="mt-4 border-t border-slate-100 pt-3 text-sm leading-relaxed text-slate-600">
                            {{ book.synopsis }}
                        </p>
                    </div>
                </div>
            </Card>

            <Card title="Status eksemplar" :padded="false">
                <ul v-if="copies.data.length" class="divide-y divide-slate-100">
                    <li v-for="copy in copies.data" :key="copy.id" class="flex items-center justify-between gap-3 px-5 py-2.5">
                        <span class="min-w-0">
                            <span class="block truncate font-mono text-xs font-semibold text-slate-700">{{ copy.inventory_code }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ copy.shelf_location || 'Tanpa lokasi rak' }}</span>
                        </span>
                        <Badge :variant="copy.status_variant">{{ copy.status_label }}</Badge>
                    </li>
                </ul>

                <Empty v-else title="Belum ada eksemplar" description="Judul ini belum memiliki eksemplar fisik." />

                <div v-if="copies.data.length" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3">
                    <p class="text-xs text-slate-500">
                        Menampilkan {{ copies.data.length }} dari {{ copies.total }} eksemplar.
                    </p>
                    <Pagination :links="copies.links" />
                </div>

                <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
                    Ingin meminjam? Datang ke perpustakaan dengan kartu anggota Anda.
                </p>
            </Card>
        </div>
    </PublicLayout>
</template>
