<script setup>
import { computed, reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    books: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
    q: props.filters.q ?? '',
    category_id: props.filters.category_id ?? '',
    tersedia: Boolean(props.filters.tersedia),
});

const activeCategory = computed(() =>
    props.categories.find((category) => String(category.id) === String(filters.category_id)),
);

const hasFilter = computed(() => filters.q !== '' || filters.category_id !== '' || filters.tersedia);

function apply() {
    router.get(
        route('catalog.index'),
        cleanParams({ q: filters.q, category_id: filters.category_id, tersedia: filters.tersedia ? 1 : '' }),
        { preserveState: true, replace: true },
    );
}

function chooseCategory(id) {
    filters.category_id = id;
    apply();
}

function toggleAvailable() {
    filters.tersedia = ! filters.tersedia;
    apply();
}

function resetFilters() {
    filters.q = '';
    filters.category_id = '';
    filters.tersedia = false;
    apply();
}
</script>

<template>
    <PublicLayout title="Katalog">
        <section class="relative overflow-hidden rounded-3xl border border-slate-200/80 bg-parchment px-6 py-9 sm:px-10 sm:py-12">
            <div class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full border border-brand-200/40"></div>
            <div class="pointer-events-none absolute -top-10 -right-2 size-52 rounded-full border border-brand-200/30"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 size-64 rounded-full bg-brand-100/40 blur-3xl"></div>

            <div class="relative">
                <p class="text-[10px] font-semibold tracking-[0.22em] text-brand-600 uppercase">Katalog perpustakaan</p>
                <h1 class="font-display mt-3 max-w-2xl text-4xl leading-[1.05] text-slate-900 sm:text-5xl">
                    Temukan buku berikutnya.
                </h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-slate-600">
                    Telusuri koleksi SMKN 1 Pogalan. Ketersediaan eksemplar diperbarui langsung dari meja sirkulasi.
                </p>

                <form class="mt-7 flex flex-col gap-2 sm:flex-row" @submit.prevent="apply">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400">
                            <Icon name="search" class="size-5" />
                        </span>
                        <input v-model="filters.q" name="q" type="search" autocomplete="off"
                               placeholder="Cari judul, pengarang, atau ISBN…" aria-label="Cari koleksi"
                               class="h-12 w-full rounded-full border border-slate-300 bg-white pr-4 pl-12 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus-visible:outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-500/15">
                    </div>
                    <Button type="submit" size="lg" class="h-12 rounded-full px-7">Jelajahi</Button>
                </form>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="button" :aria-pressed="filters.tersedia"
                            :class="[
                                'inline-flex h-8 items-center gap-2 rounded-full px-3 text-xs font-medium transition',
                                filters.tersedia
                                    ? 'bg-brand-800 text-parchment'
                                    : 'border border-slate-300 bg-white text-slate-600 hover:border-slate-400',
                            ]"
                            @click="toggleAvailable">
                        <span :class="['size-1.5 rounded-full', filters.tersedia ? 'bg-accent-300' : 'bg-emerald-500']"></span>
                        Tersedia saja
                    </button>
                    <button v-if="hasFilter" type="button"
                            class="text-xs font-medium text-slate-500 underline decoration-slate-300 underline-offset-4 transition hover:text-slate-800"
                            @click="resetFilters">
                        Reset pencarian
                    </button>
                </div>
            </div>
        </section>

        <section class="mt-7" aria-label="Filter kategori">
            <div class="flex gap-2 overflow-x-auto pb-1">
                <button type="button"
                        :class="[
                            'shrink-0 rounded-full px-3.5 py-1.5 text-[13px] transition',
                            ! filters.category_id
                                ? 'bg-brand-800 font-medium text-parchment'
                                : 'border border-slate-300 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900',
                        ]"
                        @click="chooseCategory('')">
                    Semua kategori
                </button>
                <button v-for="category in categories" :key="category.id" type="button"
                        :class="[
                            'shrink-0 rounded-full px-3.5 py-1.5 text-[13px] transition',
                            String(filters.category_id) === String(category.id)
                                ? 'bg-brand-800 font-medium text-parchment'
                                : 'border border-slate-300 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900',
                        ]"
                        @click="chooseCategory(category.id)">
                    {{ category.code }} · {{ category.name }}
                </button>
            </div>
        </section>

        <div class="mt-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm text-slate-600">
                    <span class="font-semibold text-slate-900">{{ books.total }}</span> koleksi ditemukan
                    <span v-if="filters.q"> untuk “{{ filters.q }}”</span>
                    <span v-if="activeCategory"> di kategori {{ activeCategory.code }}</span>
                </p>
                <p class="mt-0.5 text-xs text-slate-400">Halaman {{ books.current_page }} dari {{ books.last_page }}</p>
            </div>
        </div>

        <Empty v-if="books.data.length === 0" title="Koleksi tidak ditemukan"
               description="Coba kata kunci lain, pilih kategori berbeda, atau reset filter." class="mt-4">
            <template #action>
                <Button variant="secondary" size="sm" @click="resetFilters">Reset filter</Button>
            </template>
        </Empty>

        <div v-else class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <Link v-for="book in books.data" :key="book.id" :href="route('catalog.show', book.id)"
                  class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-parchment shadow-[0_1px_2px_rgba(28,25,21,0.04)] transition duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:-translate-y-1 hover:border-brand-300 hover:shadow-[0_20px_40px_-28px_rgba(28,25,21,0.5)] motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                <div class="relative flex h-44 items-center justify-center overflow-hidden bg-gradient-to-br from-slate-100 to-canvas">
                    <img v-if="book.cover_url" :src="book.cover_url" :alt="`Sampul ${book.title}`"
                         loading="lazy" class="h-full w-full object-contain p-3 transition duration-500 group-hover:scale-[1.03] motion-reduce:transition-none">
                    <span v-else class="flex flex-col items-center gap-2 text-slate-400">
                        <Icon name="book" class="size-9" />
                        <span class="text-[10px] tracking-[0.16em] uppercase">Tanpa sampul</span>
                    </span>

                    <span class="absolute top-3 left-3">
                        <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">
                            {{ book.available_copies_count > 0 ? `${book.available_copies_count} tersedia` : 'Dipinjam semua' }}
                        </Badge>
                    </span>
                    <span class="absolute top-3 right-3 rounded-full bg-white/90 px-2.5 py-1 font-mono text-[10px] font-semibold text-slate-600 ring-1 ring-slate-200">
                        {{ book.category?.code ?? '—' }}
                    </span>
                </div>

                <div class="flex flex-1 flex-col p-5">
                    <h2 class="font-display line-clamp-2 text-[19px] leading-snug text-slate-900 transition group-hover:text-brand-800">
                        {{ book.title }}
                    </h2>
                    <p class="mt-1.5 truncate text-[13px] text-slate-600">{{ book.author_names || 'Tanpa pengarang' }}</p>

                    <div class="mt-3 flex items-center gap-2 text-[11px] text-slate-400">
                        <span>{{ book.published_year || 'Tanpa tahun' }}</span>
                        <span class="size-1 rounded-full bg-slate-300"></span>
                        <span class="truncate">{{ book.gmd_label }}</span>
                        <span class="size-1 rounded-full bg-slate-300"></span>
                        <span class="shrink-0">{{ book.copies_count }} eks.</span>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                        <span class="font-mono text-[11px] text-slate-400">{{ book.call_number || '—' }}</span>
                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-brand-700">
                            Lihat detail
                            <Icon name="arrow-right" class="size-3.5 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </div>
                </div>
            </Link>
        </div>

        <div v-if="books.data.length" class="mt-8 flex justify-center">
            <Pagination :links="books.links" />
        </div>
    </PublicLayout>
</template>
