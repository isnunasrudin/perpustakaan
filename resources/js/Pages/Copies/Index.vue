<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { confirmAction } from '@/lib/sweetAlert';
import { reactive } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import CopyForm from '@/Components/CopyForm.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    book: { type: Object, required: true },
    copies: { type: Object, required: true },
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    statuses: { type: Array, default: () => [] },
    sources: { type: Array, default: () => [] },
    suggestedCode: { type: String, default: '' },
});

const filters = reactive({
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
});

function applyFilter() {
    router.get(
        route('copies.index', props.book.id),
        cleanParams({ ...filters }),
        { preserveState: true, replace: true },
    );
}

const now = new Date();
const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

const bulkForm = useForm({
    count: 100,
    source: 'pembelian',
    acquired_at: today,
    shelf_location: '',
    price: '',
});

async function submitBulk() {
    const confirmed = await confirmAction({
        title: `Buat ${bulkForm.count} eksemplar?`,
        text: 'Kode inventaris akan dibuat otomatis berurutan.',
        confirmButtonText: 'Buat eksemplar',
        icon: 'question',
    });

    if (! confirmed) {
        return;
    }

    bulkForm.post(route('copies.bulk', props.book.id), {
        preserveScroll: true,
        onSuccess: () => bulkForm.reset('count', 'shelf_location', 'price'),
    });
}

async function destroy(copy) {
    const confirmed = await confirmAction({
        title: 'Hapus eksemplar?',
        text: `Eksemplar ${copy.inventory_code} akan dihapus.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('copies.destroy', { book: props.book.id, copy: copy.id }), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout :title="`Eksemplar — ${book.title}`">
        <PageHeader :title="`Eksemplar — ${book.title}`"
                    :description="`Kelas DDC ${book.category?.code ?? '—'} · ${counts.total ?? 0} eksemplar · ${counts.tersedia ?? 0} tersedia · ${counts.dipinjam ?? 0} dipinjam`">
            <template #title>Eksemplar — <ResourceLink kind="book" :record="book" /></template>
            <template #description>Kelas DDC <ResourceLink kind="ddc" :record="book.category" :label="book.category?.code" /> · {{ counts.total ?? 0 }} eksemplar · {{ counts.tersedia ?? 0 }} tersedia · {{ counts.dipinjam ?? 0 }} dipinjam</template>
            <template #actions>
                <Button :href="route('print.labels', book.id)" variant="secondary">Cetak label</Button>
                <Button :href="route('books.show', book.id)" variant="secondary">Detail buku</Button>
                <Button :href="route('books.index')" variant="ghost">Daftar buku</Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <Card title="Daftar eksemplar" :description="copies.total !== counts.total ? `${copies.total} eksemplar ditemukan` : null" :padded="false">
                    <template #actions>
                        <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                            <Input v-model="filters.q" placeholder="Cari kode / rak…" aria-label="Cari eksemplar" class="w-40" />
                            <Select v-model="filters.status" aria-label="Status" class="w-36">
                                <option value="">Semua status</option>
                                <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                            </Select>
                            <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                        </form>
                    </template>

                    <Empty v-if="copies.data.length === 0" :title="counts.total ? 'Eksemplar tidak ditemukan' : 'Belum ada eksemplar'"
                           :description="counts.total ? 'Ubah filter pencarian.' : 'Gunakan formulir di samping untuk menambahkan eksemplar.'" />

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
                                <tr v-for="copy in copies.data" :key="copy.id" class="hover:bg-slate-50">
                                    <td class="px-5 py-3">
                                        <p class="font-mono text-xs font-semibold text-slate-700"><ResourceLink kind="copy" :record="copy" /></p>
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

                    <div v-if="copies.total" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3">
                        <p class="text-xs text-slate-500">{{ copies.from ?? 0 }}–{{ copies.to ?? 0 }} dari {{ copies.total }} eksemplar</p>
                        <Pagination :links="copies.links" />
                    </div>
                </Card>
            </div>

            <div class="space-y-6">
                <Card title="Tambah eksemplar" description="Kode dibuat otomatis bila dikosongkan.">
                    <CopyForm :book="book" :suggested-code="suggestedCode" />
                </Card>

                <Card title="Buat banyak eksemplar" description="Kode inventaris dibuat berurutan otomatis.">
                    <form class="space-y-4" @submit.prevent="submitBulk">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <Input v-model="bulkForm.count" name="count" type="number" label="Jumlah eksemplar"
                                   :error="bulkForm.errors.count" min="1" max="500" required
                                   hint="Maksimal 500 sekali buat." />
                            <Input v-model="bulkForm.acquired_at" name="acquired_at" type="date"
                                   label="Tanggal perolehan" :error="bulkForm.errors.acquired_at" />
                        </div>

                        <Input v-model="bulkForm.price" name="price" type="number" label="Harga per buku (Rp)"
                               :error="bulkForm.errors.price" min="0" placeholder="opsional" />

                        <Select v-model="bulkForm.source" name="source" label="Sumber perolehan" :error="bulkForm.errors.source" required>
                            <option v-for="source in sources" :key="source.value" :value="source.value">{{ source.label }}</option>
                        </Select>

                        <Input v-model="bulkForm.shelf_location" name="shelf_location" label="Lokasi rak"
                               :error="bulkForm.errors.shelf_location" maxlength="50" placeholder="cth. RAK BUKU PAKET" />

                        <p class="text-xs leading-relaxed text-slate-500">
                            Kode dimulai dari <span class="font-mono font-medium text-slate-700">{{ suggestedCode }}</span>
                            dan berlanjut otomatis. Eksemplar berstatus tersedia.
                        </p>

                        <Button type="submit" class="w-full" :disabled="bulkForm.processing">
                            Buat {{ bulkForm.count || 0 }} eksemplar
                        </Button>
                    </form>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
