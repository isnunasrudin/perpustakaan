<script setup>
import BookAuthors from '@/Components/BookAuthors.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { confirmAction } from '@/lib/sweetAlert';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { angka } from '@/lib/format';

const props = defineProps({
    book: { type: Object, required: true },
    copies: { type: Object, required: true },
});

async function destroy() {
    const confirmed = await confirmAction({
        title: 'Hapus buku?',
        text: `"${props.book.title}" akan dihapus dari katalog.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('books.destroy', props.book.id));
    }
}
</script>

<template>
    <AppLayout :title="book.title">
        <PageHeader :title="book.title">
            <template #description><BookAuthors :names="book.author_names" /></template>
            <template #actions>
                <Button :href="route('books.index')" variant="secondary">Kembali</Button>
                <Button :href="route('books.edit', book.id)" variant="secondary">Ubah data</Button>
                <Button :href="route('copies.index', book.id)">Kelola eksemplar</Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <Card title="Informasi buku" class="lg:col-span-2">
                <div class="flex flex-col gap-6 sm:flex-row">
                    <img v-if="book.cover_url" :src="book.cover_url" :alt="`Sampul ${book.title}`"
                         class="h-56 w-40 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                    <div v-else class="flex h-56 w-40 shrink-0 flex-col items-center justify-center gap-2 rounded-lg bg-slate-100 text-slate-400 ring-1 ring-slate-200">
                        <Icon name="book" class="size-8" />
                        <span class="text-xs">Tanpa sampul</span>
                    </div>

                    <dl class="grid flex-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500">Kelas DDC</dt>
                            <dd class="font-medium text-slate-800"><ResourceLink kind="ddc" :record="book.category">{{ book.category?.code }} — {{ book.category?.name }}</ResourceLink></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Jenis koleksi</dt>
                            <dd class="font-medium text-slate-800"><ResourceLink kind="collectionType" :record="book.collection_type" /></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Tajuk subjek</dt>
                            <dd class="font-medium text-slate-800"><template v-if="book.subjects?.length"><template v-for="(subject, index) in book.subjects" :key="index"><span v-if="index">; </span><ResourceLink kind="subject" :record="{ name: subject }" /></template></template><span v-else>—</span></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Kode DDC</dt>
                            <dd class="font-medium text-slate-800">{{ book.ddc_code || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">GMD</dt>
                            <dd class="font-medium text-slate-800">{{ book.gmd_label }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">No. panggil</dt>
                            <dd class="font-mono font-medium text-slate-800">{{ book.call_number || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Penerbit</dt>
                            <dd class="font-medium text-slate-800">
                                <ResourceLink kind="publisher" :record="book.publisher" :label="book.publisher_name || '—'" /><span v-if="book.publish_place">, {{ book.publish_place }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Tahun terbit</dt>
                            <dd class="font-medium text-slate-800">{{ book.published_year || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">ISBN</dt>
                            <dd class="font-medium text-slate-800">{{ book.isbn || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Bahasa</dt>
                            <dd class="font-medium text-slate-800">{{ book.language || '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500">Kolasi</dt>
                            <dd class="font-medium text-slate-800">{{ book.collation || '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Edisi / Seri</dt>
                            <dd class="font-medium text-slate-800">
                                {{ book.edition || '—' }}<span v-if="book.series"> &middot; {{ book.series }}</span>
                            </dd>
                        </div>
                    </dl>
                </div>

                <div v-if="book.synopsis" class="mt-6 border-t border-slate-100 pt-4">
                    <p class="text-sm font-medium text-slate-700">Sinopsis</p>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ book.synopsis }}</p>
                </div>
            </Card>

            <div class="space-y-6">
                <Card title="Stok">
                    <dl class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-slate-200/80 bg-canvas px-4 py-3">
                            <dt class="text-[10px] font-semibold tracking-[0.14em] text-slate-500 uppercase">Eksemplar</dt>
                            <dd class="font-display mt-2 text-3xl leading-none text-slate-900"><ResourceLink :href="route('copies.index', book.id)" :label="angka(book.copies_count)" /></dd>
                        </div>
                        <div class="rounded-xl border border-brand-200/70 bg-brand-50 px-4 py-3">
                            <dt class="text-[10px] font-semibold tracking-[0.14em] text-brand-700 uppercase">Tersedia</dt>
                            <dd class="font-display mt-2 text-3xl leading-none text-brand-900"><ResourceLink :href="route('copies.index', { book: book.id, status: 'tersedia' })" :label="angka(book.available_copies_count)" /></dd>
                        </div>
                    </dl>

                    <Button variant="ghost" size="sm" class="mt-4 w-full text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                            @click="destroy">Hapus buku</Button>
                </Card>

                <Card title="Daftar eksemplar" :padded="false">
                    <Empty v-if="copies.data.length === 0" title="Belum ada eksemplar"
                           description="Tambahkan eksemplar agar buku dapat dipinjam.">
                        <template #action>
                            <Button :href="route('copies.index', book.id)" size="sm">Tambah eksemplar</Button>
                        </template>
                    </Empty>

                    <ul v-if="copies.data.length" class="divide-y divide-slate-100">
                        <li v-for="copy in copies.data" :key="copy.id" class="flex items-center justify-between gap-3 px-5 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate font-mono text-xs font-semibold text-slate-700"><ResourceLink kind="copy" :record="copy" /></p>
                                <p class="truncate text-xs text-slate-500">{{ copy.shelf_location || 'Tanpa lokasi rak' }}</p>
                            </div>
                            <Badge :variant="copy.status_variant">{{ copy.status_label }}</Badge>
                        </li>
                    </ul>
                    <div v-if="copies.total" class="space-y-2 border-t border-slate-200 px-5 py-3">
                        <p class="text-xs text-slate-500">{{ copies.from ?? 0 }}–{{ copies.to ?? 0 }} dari {{ angka(copies.total) }} eksemplar</p>
                        <Pagination :links="copies.links" />
                    </div>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
