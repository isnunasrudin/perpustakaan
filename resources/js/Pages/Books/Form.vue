<script setup>
import { route } from 'ziggy-js';
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { callNumber } from '@/lib/callNumber';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    book: { type: Object, default: null },
    categories: { type: Array, default: () => [] },
    gmds: { type: Array, default: () => [] },
    illustrations: { type: Array, default: () => [] },
    authorOptions: { type: Array, default: () => [] },
    publisherOptions: { type: Array, default: () => [] },
});

const editing = Boolean(props.book);
const preview = ref(props.book?.cover_url ?? null);

const categoryOptions = computed(() =>
    props.categories.map((category) => ({
        value: category.id,
        label: `${category.code} — ${category.name}`,
    })),
);
const authorDraft = ref('');

function addAuthor() {
    const name = authorDraft.value.trim();

    if (name === '' || form.authors.includes(name)) {
        authorDraft.value = '';

        return;
    }

    form.authors.push(name);
    authorDraft.value = '';
}

function removeAuthor(index) {
    form.authors.splice(index, 1);
}

const form = useForm({
    title: props.book?.title ?? '',
    authors: props.book?.authors?.map((author) => author.name) ?? [],
    publisher: props.book?.publisher?.name ?? '',
    publish_place: props.book?.publish_place ?? '',
    published_year: props.book?.published_year ?? '',
    isbn: props.book?.isbn ?? '',
    category_id: props.book?.category_id ?? '',
    gmd: props.book?.gmd ?? 'teks',
    ddc_code: props.book?.ddc_code ?? '',
    language: props.book?.language ?? 'Indonesia',
    pages: props.book?.pages ?? '',
    preliminary_pages: props.book?.preliminary_pages ?? '',
    illustration: props.book?.illustration ?? '',
    size_cm: props.book?.size_cm ?? '',
    accompanying: props.book?.accompanying ?? '',
    collation_note: props.book?.collation_note ?? '',
    edition: props.book?.edition ?? '',
    series: props.book?.series ?? '',
    synopsis: props.book?.synopsis ?? '',
    cover: null,
});

const categoryCode = computed(() => {
    const category = props.categories.find((item) => String(item.id) === String(form.category_id));

    return category?.code ?? null;
});

// Pratinjau langsung, mengikuti aturan yang sama dengan server.
const collationPreview = computed(() => {
    const parts = [form.preliminary_pages, form.pages ? `${form.pages} hlm.` : ''].filter(Boolean);
    let text = parts.join(', ');

    const illustration = [form.illustration, form.collation_note].filter(Boolean).join(', ');

    if (illustration) {
        text = text ? `${text} : ${illustration}` : illustration;
    }

    if (form.size_cm) {
        text = text ? `${text} ; ${form.size_cm} cm` : `${form.size_cm} cm`;
    }

    if (form.accompanying) {
        text = text ? `${text} + ${form.accompanying}` : form.accompanying;
    }

    return text;
});

const callNumberPreview = computed(() =>
    callNumber(form.ddc_code || categoryCode.value, form.authors.join('; '), form.title),
);

const callNumberChanged = computed(() =>
    editing && props.book?.call_number && props.book.call_number !== callNumberPreview.value,
);

function pickCover(event) {
    const file = event.target.files?.[0] ?? null;
    form.cover = file;
    preview.value = file ? URL.createObjectURL(file) : (props.book?.cover_url ?? null);
}

function submit() {
    if (editing) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(route('books.update', props.book.id), { forceFormData: true, preserveScroll: true });
    } else {
        form.post(route('books.store'), { forceFormData: true });
    }
}
</script>

<template>
    <AppLayout :title="editing ? `Ubah buku — ${book.title}` : 'Tambah buku'">
        <PageHeader :title="editing ? `Ubah buku — ${book.title}` : 'Tambah buku'"
                    :description="editing ? book.author_names : 'Catat data bibliografi terlebih dahulu, eksemplar fisik ditambahkan setelahnya.'" />

        <Card>
            <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
                <div class="space-y-4 lg:col-span-2">
                    <Input v-model="form.title" name="title" label="Judul" :error="form.errors.title" required maxlength="255" />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">Pengarang</label>
                            <div class="flex flex-wrap items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2 py-2 shadow-sm focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/30">
                                <span v-for="(author, index) in form.authors" :key="author"
                                      class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-800 ring-1 ring-brand-200">
                                    {{ author }}
                                    <button type="button" class="text-brand-500 hover:text-brand-800"
                                            :aria-label="`Hapus ${author}`" @click="removeAuthor(index)">&#10005;</button>
                                </span>

                                <input v-model="authorDraft" list="author-options" type="text"
                                       placeholder="Ketik/pilih lalu Enter…"
                                       class="min-w-40 flex-1 border-0 bg-transparent p-0 text-sm outline-none placeholder:text-slate-400"
                                       @keydown.enter.prevent="addAuthor">

                                <datalist id="author-options">
                                    <option v-for="author in authorOptions" :key="author" :value="author"></option>
                                </datalist>
                            </div>
                            <p class="text-xs text-slate-500">Bisa lebih dari satu pengarang — pilih dari daftar atau ketik nama baru lalu Enter.</p>
                            <p v-if="form.errors.authors" class="text-sm text-rose-600">{{ form.errors.authors }}</p>
                        </div>

                        <div>
                            <Input v-model="form.publisher" name="publisher" label="Penerbit" :error="form.errors.publisher"
                                   maxlength="255" list="publisher-options" placeholder="Pilih atau ketik penerbit…" />
                            <datalist id="publisher-options">
                                <option v-for="publisher in publisherOptions" :key="publisher" :value="publisher"></option>
                            </datalist>
                        </div>
                        <Input v-model="form.publish_place" name="publish_place" label="Tempat terbit"
                               :error="form.errors.publish_place" maxlength="100" placeholder="cth. Jakarta" />
                        <Input v-model="form.published_year" name="published_year" type="number" label="Tahun terbit" :error="form.errors.published_year"
                               min="1900" :max="new Date().getFullYear() + 1" />
                        <Input v-model="form.isbn" name="isbn" label="ISBN" :error="form.errors.isbn" maxlength="30" />
                        <Input v-model="form.language" name="language" label="Bahasa" :error="form.errors.language" maxlength="30" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <SearchSelect v-model="form.category_id" name="category_id" label="Kategori" required
                                      :options="categoryOptions" :error="form.errors.category_id"
                                      placeholder="Pilih kategori…" search-placeholder="Cari kategori…" />

                        <Select v-model="form.gmd" name="gmd" label="GMD" :error="form.errors.gmd" required
                                hint="Bentuk/media koleksi.">
                            <option v-for="gmd in gmds" :key="gmd.value" :value="gmd.value">{{ gmd.label }}</option>
                        </Select>

                        <Input v-model="form.ddc_code" name="ddc_code" label="Kode DDC" :error="form.errors.ddc_code" maxlength="20"
                               placeholder="cth. 005.133" hint="Opsional, bila berbeda dari kode kategori." />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                                No. panggil
                                <span v-if="callNumberChanged" class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-800">
                                    akan diperbarui saat disimpan
                                </span>
                            </label>
                            <div class="flex h-11 items-center rounded-lg border border-dashed border-slate-300 bg-canvas px-3 font-mono text-sm font-medium text-slate-700">
                                {{ callNumberPreview || '—' }}
                            </div>
                            <p class="text-xs text-slate-500">
                                Pratinjau langsung: DDC/(kategori/GMD) + 3 huruf pengarang + huruf awal judul.
                            </p>
                        </div>
                        <Input v-model="form.edition" name="edition" label="Edisi" :error="form.errors.edition" maxlength="50" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Input v-model="form.preliminary_pages" name="preliminary_pages" label="Halaman pendahuluan"
                               :error="form.errors.preliminary_pages" maxlength="20" placeholder="cth. xii"
                               hint="Angka romawi di bagian depan." />
                        <Input v-model="form.pages" name="pages" type="number" label="Jumlah halaman"
                               :error="form.errors.pages" min="1" />
                        <Input v-model="form.size_cm" name="size_cm" type="number" label="Ukuran (cm)"
                               :error="form.errors.size_cm" min="1" max="100" placeholder="cth. 24" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Select v-model="form.illustration" name="illustration" label="Ilustrasi" :error="form.errors.illustration">
                            <option value="">Tanpa ilustrasi</option>
                            <option v-for="item in illustrations" :key="item" :value="item">{{ item }}</option>
                        </Select>
                        <Input v-model="form.collation_note" name="collation_note" label="Catatan kolasi"
                               :error="form.errors.collation_note" maxlength="100" placeholder="cth. bibl., ind."
                               hint="Daftar pustaka, indeks, glosarium." />
                        <Input v-model="form.accompanying" name="accompanying" label="Materi pendamping"
                               :error="form.errors.accompanying" maxlength="100" placeholder="cth. 1 CD-ROM" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">Kolasi (otomatis)</label>
                        <div class="flex h-11 items-center rounded-lg border border-dashed border-slate-300 bg-canvas px-3 font-mono text-sm text-slate-700">
                            {{ collationPreview || '—' }}
                        </div>
                        <p class="text-xs text-slate-500">
                            Dirangkai otomatis: halaman pendahuluan, jumlah halaman, ilustrasi, ukuran, materi pendamping.
                        </p>
                    </div>

                    <Input v-model="form.series" name="series" label="Seri" :error="form.errors.series" maxlength="100" />

                    <Textarea v-model="form.synopsis" name="synopsis" label="Sinopsis / catatan" :error="form.errors.synopsis" :rows="4" />
                </div>

                <div class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-slate-700">Sampul</p>

                        <img v-if="preview" :src="preview" alt="Pratinjau sampul"
                             class="h-48 w-32 rounded-lg object-cover ring-1 ring-slate-200">

                        <input type="file" accept="image/jpeg,image/png,image/webp" @change="pickCover"
                               class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                        <p class="text-xs text-slate-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                        <p v-if="form.errors.cover" class="text-sm text-rose-600">{{ form.errors.cover }}</p>
                    </div>

                    <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
                        Setelah buku disimpan, tambahkan eksemplar fisik pada halaman detail buku.
                        Satu eksemplar memiliki satu kode inventaris yang bisa ditempel/di-scan.
                    </div>
                </div>

                <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200/80 bg-parchment/95 px-6 py-4 backdrop-blur lg:col-span-3">
                    <Button :href="editing ? route('books.show', book.id) : route('books.index')" variant="secondary">Batal</Button>
                    <Button type="submit" :disabled="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan buku' }}</Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
