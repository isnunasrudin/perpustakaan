<script setup>
import { route } from 'ziggy-js';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { callNumber } from '@/lib/callNumber';
import { MAX_IMAGE_DIMENSION, optimizeImage } from '@/lib/uploads';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SearchMultiSelect from '@/Components/ui/SearchMultiSelect.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    book: { type: Object, default: null },
    collectionTypes: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    gmds: { type: Array, default: () => [] },
    illustrations: { type: Array, default: () => [] },
    authorOptions: { type: Array, default: () => [] },
    ddcOptions: { type: Array, default: () => [] },
    publisherOptions: { type: Array, default: () => [] },
});

const editing = Boolean(props.book);
const preview = ref(props.book?.cover_url ?? null);
const coverOptimizing = ref(false);
const coverInput = ref(null);
const coverOptimizationFailed = ref(false);
let coverSelection = 0;
let coverPreviewUrl = null;

const collectionTypeOptions = computed(() =>
    props.collectionTypes.map((category) => ({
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
    collection_type_id: props.book?.collection_type_id ?? props.collectionTypes.find((type) => type.code === 'UMM')?.id ?? '',
    subjects: (props.book?.subjects ?? []).join('; '),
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
    remove_cover: false,
});

const subjectSuggestions = ref([]);
const suggestionsLoading = ref(false);
const suggestionsError = ref(false);
const suggestionRefresh = ref(0);
const chosenSubjects = computed(() => String(form.subjects ?? '').split(';').map((value) => value.trim()).filter(Boolean));
const availableSuggestions = computed(() => subjectSuggestions.value.filter((item) =>
    !chosenSubjects.value.some((subject) => subject.toLocaleLowerCase('id-ID') === item.subject.toLocaleLowerCase('id-ID')),
));

function addSubject(subject) {
    const updated = [...chosenSubjects.value, subject].join('; ');
    if (updated.length <= 4000) {
        form.subjects = updated;
    }
}

watch([() => form.title, () => form.synopsis, () => form.ddc_code, () => form.isbn, suggestionRefresh],
    ([title, synopsis, ddcCode, isbn], _, onCleanup) => {
        subjectSuggestions.value = [];
        suggestionsError.value = false;
        suggestionsLoading.value = false;
        if (String(title ?? '').trim().length < 3 && String(synopsis ?? '').trim().length < 3 && !ddcCode && !isbn) return;

        const controller = new AbortController();
        suggestionsLoading.value = true;
        const timer = window.setTimeout(async () => {
            try {
                const response = await fetch(route('books.subjects.suggest'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({ title, synopsis: String(synopsis ?? '').slice(0, 5000), ddc_code: ddcCode, isbn }),
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Gagal memuat saran');
                const data = await response.json();
                if (!controller.signal.aborted) subjectSuggestions.value = data.suggestions ?? [];
            } catch {
                if (!controller.signal.aborted) suggestionsError.value = true;
            } finally {
                if (!controller.signal.aborted) suggestionsLoading.value = false;
            }
        }, 700);
        onCleanup(() => {
            window.clearTimeout(timer);
            controller.abort();
        });
    }, { immediate: true },
);

const ddcClass = computed(() => {
    const code = String(form.ddc_code ?? '').toUpperCase();
    if (! /^(?:\d{3}(?:\.\d+)?|2X[0-9A-Z]?(?:\.\d+)*)$/.test(code)) return null;
    const group = code.startsWith('2X') ? '200' : `${code[0]}00`;
    return props.categories.find((category) => category.code === group);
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
    callNumber(form.ddc_code, form.authors.join('; '), form.title),
);

const callNumberChanged = computed(() =>
    editing && props.book?.call_number && props.book.call_number !== callNumberPreview.value,
);

function clearCover() {
    coverSelection++;
    coverOptimizing.value = false;
    coverOptimizationFailed.value = false;
    form.cover = null;
    form.clearErrors('cover');

    if (coverPreviewUrl) {
        URL.revokeObjectURL(coverPreviewUrl);
        coverPreviewUrl = null;
    }

    preview.value = form.remove_cover ? null : (props.book?.cover_url ?? null);
}

async function pickCover(event) {
    const file = event.target.files?.[0];
    clearCover();

    if (!file) {
        return;
    }

    const selection = coverSelection;
    coverOptimizing.value = true;

    try {
        const optimized = await optimizeImage(file);

        if (selection !== coverSelection) {
            return;
        }

        form.cover = optimized;
        coverPreviewUrl = URL.createObjectURL(optimized);
        preview.value = coverPreviewUrl;
    } catch {
        if (selection === coverSelection) {
            coverOptimizationFailed.value = true;
            form.setError('cover', 'Gambar gagal dioptimalkan. Pilih gambar lain atau hapus pilihan.');
        }
    } finally {
        if (selection === coverSelection) {
            coverOptimizing.value = false;
        }
    }
}

function removeCoverSelection() {
    clearCover();
    coverInput.value.value = '';
}

function removeExistingCover() {
    form.remove_cover = true;
    removeCoverSelection();
}

function restoreExistingCover() {
    form.remove_cover = false;
    removeCoverSelection();
}

onBeforeUnmount(clearCover);

function submit() {
    if (coverOptimizing.value || coverOptimizationFailed.value || form.processing) {
        return;
    }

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
                        <SearchMultiSelect v-model="form.authors" label="Pengarang" :options="authorOptions"
                                           :error="form.errors.authors"
                                           hint="Bisa lebih dari satu — pilih dari daftar atau ketik nama baru lalu Enter."
                                           placeholder="Pilih atau ketik pengarang…"
                                           search-placeholder="Cari atau ketik pengarang baru…" />
                        <SearchSelect v-model="form.publisher" name="publisher" label="Penerbit"
                                      :options="publisherOptions" :error="form.errors.publisher"
                                      creatable create-label="Gunakan penerbit"
                                      placeholder="Cari atau ketik penerbit…" search-placeholder="Cari penerbit…" />
                        <Input v-model="form.publish_place" name="publish_place" label="Tempat terbit"
                               :error="form.errors.publish_place" maxlength="100" placeholder="cth. Jakarta" />
                        <Input v-model="form.published_year" name="published_year" type="number" label="Tahun terbit" :error="form.errors.published_year"
                               min="1900" :max="new Date().getFullYear() + 1" />
                        <Input v-model="form.isbn" name="isbn" label="ISBN" :error="form.errors.isbn" maxlength="35"
                               hint="Boleh memakai strip, contoh: 978-602-1234-56-7." />
                        <Input v-model="form.language" name="language" label="Bahasa" :error="form.errors.language" maxlength="30" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <SearchSelect v-model="form.collection_type_id" name="collection_type_id" label="Jenis koleksi" required
                                      :options="collectionTypeOptions" :error="form.errors.collection_type_id"
                                      placeholder="Pilih jenis koleksi…" search-placeholder="Cari jenis koleksi…" />

                        <Select v-model="form.gmd" name="gmd" label="GMD" :error="form.errors.gmd" required
                                hint="Bentuk/media koleksi.">
                            <option v-for="gmd in gmds" :key="gmd.value" :value="gmd.value">{{ gmd.label }}</option>
                        </Select>

                        <SearchSelect v-model="form.ddc_code" name="ddc_code" label="Kode DDC"
                                      :options="ddcOptions" :error="form.errors.ddc_code" maxlength="20" creatable
                                      placeholder="Pilih atau masukkan DDC…" search-placeholder="Cari kode atau bidang…"
                                      hint="Cari berdasarkan bidang ilmu atau masukkan kode yang lebih rinci." />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="block text-[13px] font-medium text-slate-700">Kelas DDC (otomatis)</label>
                            <div class="flex min-h-11 items-center rounded-lg border border-slate-200 bg-canvas px-3 text-sm text-slate-700">
                                {{ ddcClass ? `${ddcClass.code} — ${ddcClass.name}` : 'Belum diklasifikasikan' }}
                            </div>
                        </div>
                        <div class="space-y-2">
                            <Input v-model="form.subjects" name="subjects" label="Tajuk subjek" :error="form.errors.subjects"
                                   maxlength="4000" placeholder="cth. Pernikahan; Islam" hint="Pisahkan dengan titik koma (;). Saran muncul saat data buku diisi." />
                            <div aria-live="polite" class="space-y-2">
                                <p v-if="suggestionsLoading" class="text-xs text-slate-500">Mencari saran tajuk subjek…</p>
                                <div v-else-if="suggestionsError" class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    Saran belum dapat dimuat.
                                    <Button variant="ghost" size="sm" @click="suggestionRefresh++">Coba lagi</Button>
                                </div>
                                <template v-else-if="availableSuggestions.length">
                                    <p class="text-xs font-medium text-slate-600">Saran tajuk subjek · klik untuk menambahkan</p>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button v-for="item in availableSuggestions" :key="item.subject" type="button"
                                                :disabled="[...chosenSubjects, item.subject].join('; ').length > 4000"
                                                :title="item.source"
                                                class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1.5 text-xs text-brand-800 transition hover:bg-brand-100 disabled:opacity-50"
                                                @click="addSubject(item.subject)">
                                            <span aria-hidden="true">+</span> {{ item.subject }}
                                            <span class="text-[10px] text-slate-500">{{ item.source }}</span>
                                        </button>
                                    </div>
                                </template>
                                <p v-else-if="subjectSuggestions.length" class="text-xs text-slate-500">Semua saran sudah ditambahkan.</p>
                            </div>
                        </div>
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
                                Pratinjau langsung: DDC + 3 huruf pengarang + huruf awal judul.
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
                        <SearchSelect v-model="form.illustration" name="illustration" label="Ilustrasi"
                                      :options="[{ value: '', label: 'Tanpa ilustrasi' }, ...illustrations.map((item) => ({ value: item, label: item }))]"
                                      :error="form.errors.illustration" placeholder="Tanpa ilustrasi"
                                      search-placeholder="Cari jenis ilustrasi…" />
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

                        <input ref="coverInput" type="file" accept="image/jpeg,image/png,image/webp" :disabled="form.processing" @change="pickCover"
                               class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                        <p class="text-xs text-slate-500">JPG, PNG, atau WebP. Dioptimalkan otomatis ke WebP, maksimal {{ MAX_IMAGE_DIMENSION }} piksel pada sisi terpanjang.</p>
                        <p v-if="coverOptimizing" class="text-xs text-slate-500" role="status">Mengoptimalkan gambar…</p>
                        <button v-if="coverOptimizing || form.cover || coverOptimizationFailed" type="button" :disabled="form.processing"
                                class="text-xs font-medium text-slate-600 underline" @click="removeCoverSelection">Hapus pilihan sampul</button>
                        <div v-if="book?.cover_path && !coverOptimizing && !form.cover && !coverOptimizationFailed">
                            <template v-if="form.remove_cover">
                                <p class="text-xs text-slate-500">Sampul akan dihapus setelah perubahan disimpan.</p>
                                <Button size="sm" variant="secondary" :disabled="form.processing" @click="restoreExistingCover">Urungkan hapus sampul</Button>
                            </template>
                            <Button v-else size="sm" variant="danger" :disabled="form.processing" @click="removeExistingCover">Hapus sampul</Button>
                        </div>
                        <p v-if="form.errors.cover" class="text-sm text-rose-600">{{ form.errors.cover }}</p>
                        <p v-if="form.errors.remove_cover" class="text-sm text-rose-600">{{ form.errors.remove_cover }}</p>
                    </div>

                    <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
                        Setelah buku disimpan, tambahkan eksemplar fisik pada halaman detail buku.
                        Satu eksemplar memiliki satu kode inventaris yang bisa ditempel/di-scan.
                    </div>
                </div>

                <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200/80 bg-parchment/95 px-6 py-4 backdrop-blur lg:col-span-3">
                    <Button :href="editing ? route('books.show', book.id) : route('books.index')" variant="secondary">Batal</Button>
                    <Button type="submit" :disabled="form.processing || coverOptimizing || coverOptimizationFailed">{{ editing ? 'Simpan perubahan' : 'Simpan buku' }}</Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
