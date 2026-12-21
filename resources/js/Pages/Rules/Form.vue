<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Checkbox from '@/Components/ui/Checkbox.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    rule: { type: Object, default: null },
    roles: { type: Array, default: () => [] },
    collectionTypes: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
});

const editing = Boolean(props.rule);

const form = useForm({
    role: props.rule?.role ?? 'siswa',
    category_id: props.rule?.category_id ?? '',
    collection_type_id: props.rule?.collection_type_id ?? '',
    max_books: props.rule?.max_books ?? 3,
    loan_days: props.rule?.loan_days ?? 7,
    max_extensions: props.rule?.max_extensions ?? 1,
    fine_per_day: props.rule?.fine_per_day ?? 500,
    fine_max_percent: props.rule?.fine_max_percent ?? 100,
    is_active: props.rule?.is_active ?? true,
});

const categoryOptions = computed(() => props.categories.map((category) => ({
    value: category.id,
    label: `${category.code} — ${category.name}`,
})));

const typeOptions = computed(() => props.collectionTypes.map((type) => ({ value: type.id, label: type.name })));
const isDefault = computed(() => !form.category_id && !form.collection_type_id);

function submit() {
    if (editing) {
        form.put(route('rules.update', props.rule.id));
    } else {
        form.post(route('rules.store'));
    }
}
</script>

<template>
    <AppLayout :title="editing ? `Ubah aturan — ${rule.label}` : 'Tambah aturan pinjam'">
        <PageHeader :title="editing ? `Ubah aturan — ${rule.label}` : 'Tambah aturan pinjam'"
                    description="Satu kombinasi peran dan lingkup hanya boleh memiliki satu aturan." />

        <Card class="max-w-3xl">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Select v-model="form.role" name="role" label="Peran" :error="form.errors.role" required>
                        <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                    </Select>

                    <SearchSelect v-model="form.collection_type_id" @update:model-value="form.category_id = ''" name="collection_type_id"
                                  label="Jenis koleksi" :error="form.errors.collection_type_id" :options="typeOptions"
                                  placeholder="Semua jenis koleksi" search-placeholder="Cari jenis koleksi…" />
                    <SearchSelect v-model="form.category_id" @update:model-value="form.collection_type_id = ''" name="category_id"
                                  label="Kelas DDC (opsional)" :error="form.errors.category_id" :options="categoryOptions"
                                  placeholder="Semua kelas DDC" search-placeholder="Cari kelas DDC…" />
                </div>

                <p v-if="isDefault" class="rounded-lg bg-brand-50 px-3 py-2 text-xs text-brand-900">
                    Aturan ini menjadi nilai bawaan per jenis koleksi pada peran terpilih.
                </p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Input v-model="form.max_books" name="max_books" type="number" label="Maks. buku dipinjam"
                           :error="form.errors.max_books" min="1" max="20" required
                           hint="Batas jumlah eksemplar untuk lingkup ini." />

                    <Input v-model="form.loan_days" name="loan_days" type="number" label="Lama pinjam (hari)"
                           :error="form.errors.loan_days" min="1" max="180" required />

                    <Input v-model="form.max_extensions" name="max_extensions" type="number" label="Maks. perpanjangan"
                           :error="form.errors.max_extensions" min="0" max="10" required hint="Isi 0 bila tidak boleh diperpanjang." />

                    <Input v-model="form.fine_per_day" name="fine_per_day" type="number" label="Denda per hari (Rp)"
                           :error="form.errors.fine_per_day" min="0" max="100000" required />

                    <Input v-model="form.fine_max_percent" name="fine_max_percent" type="number"
                           label="Batas denda (% harga buku)" :error="form.errors.fine_max_percent"
                           min="0" max="500" required hint="Contoh 100 = denda tidak melebihi harga buku." />
                </div>

                <Checkbox v-model="form.is_active" label="Aturan aktif" :error="form.errors.is_active" />

                <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200/80 bg-parchment/95 px-6 py-4 backdrop-blur">
                    <Button :href="route('rules.index')" variant="secondary">Batal</Button>
                    <Button type="submit" :disabled="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan aturan' }}</Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
