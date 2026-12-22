<script setup>
import BookAuthors from '@/Components/BookAuthors.vue';
import { computed, reactive, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { angka } from '@/lib/format';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    books: { type: Object, required: true },
    collectionTypes: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    highlights: { type: Object, default: () => ({ available_books: 0, categories: 0 }) },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
    q: props.filters.q ?? '',
    collection_type_id: props.filters.collection_type_id ?? '',
    category_id: props.filters.category_id ?? '',
    tersedia: Boolean(props.filters.tersedia),
    sort: props.filters.sort ?? 'terbaru',
});

const pageJump = ref(props.books.current_page);
const pageError = ref('');
const pending = ref(false);
const loadError = ref('');
const showAllCategories = ref(false);

watch(() => props.books.current_page, (page) => {
    pageJump.value = page;
});

const activeCategory = computed(() =>
    props.categories.find((category) => String(category.id) === String(filters.category_id)),
);

const hasFilter = computed(() =>
    filters.q !== '' || filters.category_id !== '' || filters.collection_type_id !== '' || filters.tersedia || filters.sort !== 'terbaru',
);

function visit(params) {
    pending.value = true;
    loadError.value = '';

    router.get(
        route('catalog.index'),
        cleanParams(params),
        {
            preserveState: true,
            replace: true,
            onFinish: () => {
                pending.value = false;
            },
            onError: () => {
                loadError.value = 'Katalog gagal dimuat. Periksa koneksi, lalu coba lagi.';
            },
        },
    );
}

function apply() {
    pageError.value = '';
    visit({ ...filters });
}

function chooseCategory(id) {
    filters.category_id = id;
    apply();
}

function toggleAvailable() {
    filters.tersedia = ! filters.tersedia;
    apply();
}

function goToPage() {
    const page = Number(pageJump.value);

    if (! Number.isInteger(page) || page < 1 || page > props.books.last_page) {
        pageError.value = `Halaman harus antara 1 dan ${props.books.last_page}.`;

        return;
    }

    pageError.value = '';
    visit({ ...filters, page });
}

function resetFilters() {
    filters.q = '';
    filters.category_id = '';
    filters.collection_type_id = '';
    filters.tersedia = false;
    filters.sort = 'terbaru';
    pageError.value = '';
    apply();
}

function categoryClass(category, index) {
    return [
        'h-11 items-center rounded-full px-4 text-[13px] transition sm:h-8 sm:px-3.5',
        index >= 4 && ! showAllCategories.value && String(filters.category_id) !== String(category.id) ? 'hidden sm:inline-flex' : 'inline-flex',
        String(filters.category_id) === String(category.id)
            ? 'bg-brand-800 font-medium text-parchment'
            : 'border border-slate-300 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900',
    ];
}
</script>

<template>
    <PublicLayout title="Katalog">
        <section class="relative overflow-hidden rounded-3xl border border-slate-200/80 bg-parchment px-6 py-9 sm:px-10 sm:py-12">
            <div class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full border border-brand-200/40"></div>
            <div class="pointer-events-none absolute -top-10 -right-2 size-52 rounded-full border border-brand-200/30"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 size-64 rounded-full bg-brand-100/40 blur-3xl"></div>

            <div class="relative">
                <h1 class="font-display max-w-2xl text-4xl leading-[1.05] text-balance text-slate-900 sm:text-5xl">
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
                               class="h-12 w-full rounded-full border border-slate-300 bg-white pr-4 pl-12 text-sm text-slate-900 transition outline-none placeholder:text-slate-500 focus-visible:outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-500/15">
                    </div>
                    <Button type="submit" size="lg" class="h-12 rounded-full px-7" :disabled="pending">{{ pending ? 'Mencari…' : 'Cari' }}</Button>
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
                        Reset semua filter
                    </button>
                </div>
            </div>
        </section>

        <section class="mt-6 grid gap-3 sm:grid-cols-3" aria-label="Pintasan koleksi">
            <Link :href="route('catalog.index', { sort: 'terbaru' })"
                  class="group flex items-center gap-3 rounded-2xl border border-slate-200/90 bg-parchment p-4 transition hover:-translate-y-0.5 hover:border-brand-300 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <Icon name="clock" class="size-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[13px] font-semibold text-slate-800">Baru masuk</span>
                    <span class="block text-xs text-slate-600">Urutkan dari yang terbaru</span>
                </span>
                <Icon name="arrow-right" class="size-4 shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-brand-700" />
            </Link>

            <Link :href="route('catalog.index', { tersedia: 1 })"
                  class="group flex items-center gap-3 rounded-2xl border border-slate-200/90 bg-parchment p-4 transition hover:-translate-y-0.5 hover:border-brand-300 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <Icon name="book" class="size-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[13px] font-semibold text-slate-800">Siap dipinjam</span>
                    <span class="block text-xs text-slate-600">{{ angka(highlights.available_books) }} judul tersedia</span>
                </span>
                <Icon name="arrow-right" class="size-4 shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-brand-700" />
            </Link>

            <a href="#kategori"
               class="group flex items-center gap-3 rounded-2xl border border-slate-200/90 bg-parchment p-4 transition hover:-translate-y-0.5 hover:border-brand-300 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent-50 text-accent-700">
                    <Icon name="tag" class="size-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[13px] font-semibold text-slate-800">Kelas DDC</span>
                    <span class="block text-xs text-slate-600">{{ angka(highlights.categories) }} kelompok subjek</span>
                </span>
                <Icon name="arrow-right" class="size-4 shrink-0 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-brand-700" />
            </a>
        </section>

        <section id="kategori" class="mt-7 scroll-mt-24" aria-label="Filter kelas DDC">
            <SearchSelect v-model="filters.collection_type_id" @update:model-value="apply" class="mb-3 max-w-xs"
                          :options="collectionTypes.map((type) => ({ value: type.id, label: type.name }))"
                          placeholder="Semua jenis koleksi" search-placeholder="Cari jenis koleksi…" aria-label="Jenis koleksi" />
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-[11px] font-semibold tracking-[0.16em] text-slate-600 uppercase">Kelas DDC</h2>
                <span class="text-xs text-slate-600">{{ categories.length }} kelompok</span>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button"
                        :class="[
                            'inline-flex h-11 items-center rounded-full px-4 text-[13px] transition sm:h-8 sm:px-3.5',
                            ! filters.category_id
                                ? 'bg-brand-800 font-medium text-parchment'
                                : 'border border-slate-300 bg-white text-slate-600 hover:border-slate-400 hover:text-slate-900',
                        ]"
                        @click="chooseCategory('')">
                    Semua kelas DDC
                </button>
                <button v-for="(category, index) in categories" :key="category.id" type="button"
                        :class="categoryClass(category, index)"
                        @click="chooseCategory(category.id)">
                    {{ category.code }} · {{ category.name }}
                </button>

                <button v-if="categories.length > 4" type="button"
                        class="inline-flex h-11 items-center rounded-full border border-dashed border-slate-400 bg-white px-4 text-[13px] font-medium text-slate-600 transition hover:border-slate-500 hover:text-slate-900 sm:hidden"
                        :aria-expanded="showAllCategories"
                        @click="showAllCategories = ! showAllCategories">
                    {{ showAllCategories ? 'Ringkas kelas' : `Lainnya (${categories.length - 4})` }}
                </button>
            </div>
        </section>

        <div class="mt-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm text-slate-600" aria-live="polite" :aria-busy="pending">
                    <template v-if="pending">Memuat koleksi…</template>
                    <template v-else>
                        <span class="font-semibold text-slate-900">{{ angka(books.total) }}</span> koleksi ditemukan
                        <span v-if="filters.q"> untuk “{{ filters.q }}”</span>
                        <span v-if="activeCategory"> di kelas {{ activeCategory.code }}</span>
                    </template>
                </p>
                <p class="mt-0.5 text-xs text-slate-600">Halaman {{ books.current_page }} dari {{ books.last_page }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex h-11 items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 text-[13px] text-slate-700 sm:h-9">
                    <span class="text-slate-600">Urutkan</span>
                    <select v-model="filters.sort" aria-label="Urutkan koleksi"
                            class="h-full border-0 bg-transparent py-0 pr-6 text-[13px] font-medium text-slate-800 outline-none focus-visible:outline-none"
                            @change="apply">
                        <option value="terbaru">Terbaru</option>
                        <option value="judul">Judul A–Z</option>
                        <option value="tersedia">Paling tersedia</option>
                    </select>
                </label>

                <div class="flex flex-col items-end gap-1">
                    <form class="inline-flex h-11 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2 text-[13px] text-slate-700 sm:h-9"
                          @submit.prevent="goToPage">
                        <label for="page-jump" class="text-slate-600">Halaman</label>
                        <input id="page-jump" v-model.number="pageJump" type="number" min="1" :max="books.last_page"
                               class="h-8 w-14 rounded border-0 bg-transparent px-1 text-center text-[13px] font-medium text-slate-800 outline-none focus-visible:outline-none"
                               aria-label="Nomor halaman" :aria-invalid="pageError !== ''"
                               :aria-describedby="pageError ? 'page-jump-error' : undefined"
                               @input="pageError = ''">
                        <span class="text-slate-600">/ {{ books.last_page }}</span>
                        <button type="submit" class="h-8 rounded px-2 font-medium text-brand-700 transition hover:bg-brand-50">Pergi</button>
                    </form>
                    <p v-if="pageError" id="page-jump-error" class="text-xs text-rose-700">{{ pageError }}</p>
                </div>
            </div>
        </div>

        <div v-if="loadError" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
             role="alert">
            <p>{{ loadError }}</p>
            <Button variant="secondary" size="sm" @click="apply">Coba lagi</Button>
        </div>

        <Empty v-if="! loadError && books.data.length === 0" title="Koleksi tidak ditemukan"
               description="Coba kata kunci lain, pilih kelas berbeda, atau reset filter." class="mt-4">
            <template #action>
                <Button variant="secondary" size="sm" @click="resetFilters">Reset semua filter</Button>
            </template>
        </Empty>

        <div v-else class="mt-5 grid gap-5 transition-opacity sm:grid-cols-2 lg:grid-cols-3" :class="pending ? 'opacity-60' : ''" :aria-busy="pending">
            <article v-for="book in books.data" :key="book.id"
                  class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-parchment shadow-[0_1px_2px_rgba(28,25,21,0.04)] transition duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] hover:-translate-y-1 hover:border-brand-300 hover:shadow-[0_20px_40px_-28px_rgba(28,25,21,0.5)] motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                <div v-if="book.cover_url" class="relative flex h-44 items-center justify-center overflow-hidden bg-gradient-to-br from-slate-100 to-canvas">
                    <img :src="book.cover_url" :alt="`Sampul ${book.title}`" loading="lazy"
                         class="h-full w-full object-contain p-3 transition duration-500 group-hover:scale-[1.03] motion-reduce:transition-none">

                    <span class="absolute top-3 left-3">
                        <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">
                            {{ book.available_copies_count > 0 ? `${book.available_copies_count} tersedia` : 'Dipinjam semua' }}
                        </Badge>
                    </span>
                    <span class="absolute top-3 right-3 rounded-full bg-white/90 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                        {{ book.ddc_code || '—' }}
                    </span>
                </div>

                <div v-else class="flex h-14 items-center justify-between gap-2 border-b border-slate-100 bg-canvas px-5">
                    <span class="flex items-center gap-2 text-xs text-slate-600">
                        <Icon name="book" class="size-4 text-slate-400" />
                        Tanpa sampul
                    </span>
                    <span class="flex items-center gap-2">
                        <span class="font-mono text-xs font-semibold text-slate-600">{{ book.ddc_code || '—' }}</span>
                        <Badge :variant="book.available_copies_count > 0 ? 'success' : 'warning'">
                            {{ book.available_copies_count > 0 ? `${book.available_copies_count} tersedia` : 'Dipinjam' }}
                        </Badge>
                    </span>
                </div>

                <div class="flex flex-1 flex-col p-5">
                    <h2 class="font-display line-clamp-2 text-[19px] leading-snug text-balance text-slate-900 transition group-hover:text-brand-800">
                        <Link :href="route('catalog.show', book.id)" class="after:absolute after:inset-0 after:z-10">{{ book.title }}</Link>
                    </h2>
                    <p class="relative z-20 mt-1.5 truncate text-[13px] text-slate-600"><BookAuthors :names="book.author_names" public-catalog /></p>

                    <div class="mt-3 flex items-center gap-2 text-xs text-slate-600">
                        <span>{{ book.published_year || 'Tanpa tahun' }}</span>
                        <span class="size-1 rounded-full bg-slate-300"></span>
                        <span class="shrink-0">{{ book.copies_count }} eksemplar</span>
                    </div>

                    <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-3">
                        <span class="font-mono text-xs text-slate-600">{{ book.call_number || '—' }}</span>
                        <span class="inline-flex items-center gap-1 text-xs font-medium text-brand-700">
                            Lihat detail
                            <Icon name="arrow-right" class="size-3.5 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </div>
                </div>
            </article>
        </div>

        <div v-if="books.data.length" class="mt-8 flex justify-center">
            <Pagination :links="books.links" />
        </div>
    </PublicLayout>
</template>
