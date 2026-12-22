<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import BookAuthors from '@/Components/BookAuthors.vue';
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    book: { type: Object, required: true },
    copies: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
});

const details = computed(() => [
    { label: 'Penerbit', value: props.book.publisher_name },
    { label: 'Tempat terbit', value: props.book.publish_place },
    { label: 'Tahun terbit', value: props.book.published_year },
    { label: 'ISBN', value: props.book.isbn },
    { label: 'Bahasa', value: props.book.language },
    { label: 'Jumlah halaman', value: props.book.pages ? `${props.book.pages} hlm.` : null },
    { label: 'Kolasi', value: props.book.collation },
    { label: 'Ukuran', value: props.book.size_cm ? `${props.book.size_cm} cm` : null },
    { label: 'Kode DDC', value: props.book.ddc_code },
    { label: 'GMD', value: props.book.gmd_label },
    { label: 'Edisi', value: props.book.edition },
    { label: 'Seri', value: props.book.series },
].filter((item) => item.value));
</script>

<template>
    <PublicLayout :title="book.title">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <Link :href="route('catalog.index')"
                  class="inline-flex items-center gap-2 text-[13px] font-medium text-slate-500 transition hover:text-brand-800">
                <span aria-hidden="true">←</span> Kembali ke katalog
            </Link>
            <p class="text-[11px] tracking-wide text-slate-400">
                <ResourceLink kind="ddc" :record="book.category" public-catalog>{{ book.category?.code }} &middot; {{ book.category?.name }}</ResourceLink>
            </p>
        </div>

        <header class="mb-7">
            <p class="text-[10px] font-semibold tracking-[0.2em] text-brand-600 uppercase">{{ book.gmd_label }}</p>
            <h1 class="font-display mt-2 max-w-3xl text-3xl leading-[1.1] text-slate-900 sm:text-4xl">{{ book.title }}</h1>
            <p class="mt-2 text-base text-slate-600"><BookAuthors :names="book.author_names" public-catalog /></p>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">
                    {{ book.available_copies_count > 0 ? `${book.available_copies_count} eksemplar tersedia` : 'Tidak ada eksemplar tersedia' }}
                </Badge>
                <ResourceLink kind="ddc" :record="book.category" public-catalog><Badge variant="neutral">{{ book.category?.code }} — {{ book.category?.name }}</Badge></ResourceLink>
                <ResourceLink v-if="book.collection_type" kind="collectionType" :record="book.collection_type" public-catalog><Badge variant="neutral">{{ book.collection_type.name }}</Badge></ResourceLink>
                <ResourceLink v-for="subject in book.subjects ?? []" :key="subject" kind="subject" :record="{ name: subject }" public-catalog><Badge variant="neutral">{{ subject }}</Badge></ResourceLink>
                <Badge v-if="book.published_year" variant="neutral">{{ book.published_year }}</Badge>
            </div>
        </header>

        <div class="grid gap-8 lg:grid-cols-[300px_minmax(0,1fr)] lg:gap-10">
            <aside class="space-y-5 self-start lg:sticky lg:top-24">
                <div class="rounded-2xl border border-slate-200/80 bg-parchment p-3 shadow-[0_24px_48px_-32px_rgba(28,25,21,0.55)]">
                    <img v-if="book.cover_url" :src="book.cover_url" :alt="`Sampul ${book.title}`"
                         class="mx-auto h-64 w-48 rounded-xl object-cover sm:aspect-[3/4] sm:h-auto sm:w-full">
                    <div v-else class="mx-auto flex h-64 w-48 flex-col items-center justify-center gap-3 rounded-xl bg-gradient-to-br from-slate-100 to-canvas text-slate-400 sm:aspect-[3/4] sm:h-auto sm:w-full">
                        <Icon name="book" class="size-10" />
                        <span class="text-[10px] tracking-[0.18em] uppercase">Tanpa sampul</span>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200/90 bg-parchment p-5">
                    <p class="text-[10px] font-semibold tracking-[0.18em] text-slate-500 uppercase">Ketersediaan</p>

                    <div class="mt-3 flex items-end justify-between gap-3">
                        <p class="font-display text-4xl leading-none text-slate-900">{{ book.available_copies_count }}</p>
                        <p class="pb-1 text-xs text-slate-500">dari {{ book.copies_count }} eksemplar</p>
                    </div>

                    <div class="mt-3">
                        <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">
                            {{ book.available_copies_count > 0 ? 'Bisa dipinjam' : 'Sedang dipinjam semua' }}
                        </Badge>
                    </div>

                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <p class="text-[10px] font-semibold tracking-[0.16em] text-slate-500 uppercase">No. panggil</p>
                        <p class="mt-1 font-mono text-sm font-semibold text-slate-800">{{ book.call_number || '—' }}</p>
                    </div>

                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <p class="mb-3 text-[10px] font-semibold tracking-[0.16em] text-slate-500 uppercase">Cara meminjam</p>
                        <ol class="space-y-2.5 text-xs leading-relaxed text-slate-600">
                            <li class="flex gap-2.5">
                                <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[10px] font-semibold text-brand-800">1</span>
                                Datang ke perpustakaan dengan kartu anggota.
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[10px] font-semibold text-brand-800">2</span>
                                Tunjukkan buku dan kartu kepada petugas.
                            </li>
                            <li class="flex gap-2.5">
                                <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[10px] font-semibold text-brand-800">3</span>
                                Petugas mencatat pinjaman dan jatuh tempo.
                            </li>
                        </ol>
                    </div>
                </div>
            </aside>

            <article class="min-w-0">
                <section v-if="book.synopsis">
                    <h2 class="text-[10px] font-semibold tracking-[0.18em] text-slate-500 uppercase">Sinopsis</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-700">{{ book.synopsis }}</p>
                </section>

                <section v-if="details.length" class="mt-7">
                    <h2 class="text-[10px] font-semibold tracking-[0.18em] text-slate-500 uppercase">Detail bibliografi</h2>
                    <dl class="mt-3 grid overflow-hidden rounded-2xl border border-slate-200/90 bg-parchment sm:grid-cols-2">
                        <div v-for="(item, index) in details" :key="item.label"
                             :class="['flex flex-col gap-0.5 px-4 py-3', index % 2 === 0 ? 'sm:border-r sm:border-slate-100' : '', 'border-b border-slate-100 last:border-b-0']">
                            <dt class="text-[10px] font-medium tracking-[0.12em] text-slate-400 uppercase">{{ item.label }}</dt>
                            <dd class="text-sm text-slate-800"><ResourceLink v-if="item.label === 'Penerbit'" kind="publisher" :record="{ name: item.value }" public-catalog /><span v-else>{{ item.value }}</span></dd>
                        </div>
                    </dl>
                </section>

                <section class="mt-7">
                    <div class="flex flex-wrap items-end justify-between gap-2">
                        <div>
                            <h2 class="font-display text-xl text-slate-900">Status eksemplar</h2>
                            <p class="mt-0.5 text-xs text-slate-500">{{ copies.total }} eksemplar terdaftar di katalog.</p>
                        </div>
                    </div>

                    <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200/90 bg-parchment">
                        <Empty v-if="copies.data.length === 0" title="Belum ada eksemplar"
                               description="Judul ini belum memiliki eksemplar fisik." />

                        <ul v-else class="divide-y divide-slate-100">
                            <li v-for="copy in copies.data" :key="copy.id" class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="truncate font-mono text-xs font-semibold text-slate-700"><ResourceLink kind="copy" :record="copy" /></p>
                                    <p class="truncate text-[11px] text-slate-500">{{ copy.shelf_location || 'Tanpa lokasi rak' }}</p>
                                </div>
                                <Badge :variant="copy.status_variant">{{ copy.status_label }}</Badge>
                            </li>
                        </ul>

                        <div v-if="copies.data.length" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3">
                            <p class="text-[11px] text-slate-500">
                                Menampilkan {{ copies.data.length }} dari {{ copies.total }} eksemplar.
                            </p>
                            <Pagination :links="copies.links" />
                        </div>
                    </div>
                </section>
            </article>
        </div>
    </PublicLayout>
</template>
