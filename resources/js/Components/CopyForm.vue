<script setup>
import { route } from 'ziggy-js';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Input from '@/Components/ui/Input.vue';
import Select from '@/Components/ui/Select.vue';

const props = defineProps({
    book: { type: Object, required: true },
    copy: { type: Object, default: null },
    suggestedCode: { type: String, default: '' },
});

const editing = Boolean(props.copy);

const sources = [
    { value: 'pembelian', label: 'Pembelian' },
    { value: 'bosp', label: 'Dana BOSP' },
    { value: 'hibah', label: 'Hibah' },
    { value: 'droping', label: 'Droping Pemerintah' },
];

const statuses = [
    { value: 'tersedia', label: 'Tersedia' },
    { value: 'dipinjam', label: 'Dipinjam' },
    { value: 'rusak', label: 'Rusak' },
    { value: 'hilang', label: 'Hilang' },
    { value: 'dihapus', label: 'Dihapus' },
];

const form = useForm({
    inventory_code: props.copy?.inventory_code ?? props.suggestedCode ?? '',
    source: props.copy?.source ?? 'pembelian',
    status: props.copy?.status ?? 'tersedia',
    acquired_at: props.copy?.acquired_at ? String(props.copy.acquired_at).slice(0, 10) : '',
    price: props.copy?.price ?? '',
    shelf_location: props.copy?.shelf_location ?? '',
    condition_note: props.copy?.condition_note ?? '',
});

function submit() {
    if (editing) {
        form.put(route('copies.update', { book: props.book.id, copy: props.copy.id }));
    } else {
        form.post(route('copies.store', props.book.id));
    }
}
</script>

<template>
    <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
        <Input v-model="form.inventory_code" name="inventory_code" label="Kode inventaris" :error="form.errors.inventory_code"
               maxlength="50" class="font-mono" hint="Kosongkan untuk dibuat otomatis." />

        <Input v-model="form.shelf_location" name="shelf_location" label="Lokasi rak" :error="form.errors.shelf_location"
               maxlength="50" placeholder="cth. R-600-02" />

        <Select v-model="form.source" name="source" label="Sumber perolehan" :error="form.errors.source" required>
            <option v-for="source in sources" :key="source.value" :value="source.value">{{ source.label }}</option>
        </Select>

        <Select v-model="form.status" name="status" label="Status" :error="form.errors.status" required>
            <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
        </Select>

        <Input v-model="form.acquired_at" name="acquired_at" type="date" label="Tanggal perolehan" :error="form.errors.acquired_at" />

        <Input v-model="form.price" name="price" type="number" label="Harga (Rp)" :error="form.errors.price" min="0" step="500" />

        <div class="sm:col-span-2">
            <Input v-model="form.condition_note" name="condition_note" label="Catatan kondisi" :error="form.errors.condition_note"
                   maxlength="255" placeholder="cth. sampul lepas, halaman 12 robek" />
        </div>

        <div class="flex items-center justify-end gap-2 sm:col-span-2">
            <Button v-if="editing" :href="route('copies.index', book.id)" variant="secondary">Batal</Button>
            <Button type="submit" :disabled="form.processing">{{ editing ? 'Simpan perubahan' : 'Tambah eksemplar' }}</Button>
        </div>
    </form>
</template>
