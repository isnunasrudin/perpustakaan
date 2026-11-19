<script setup>
import { route } from 'ziggy-js';
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import FineActions from '@/Components/FineActions.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { rupiah, tanggal } from '@/lib/format';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    fines: { type: Object, required: true },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    types: { type: Array, default: () => [] },
});

const filters = reactive({
    q: props.filters.q ?? '',
    status: props.filters.status ?? 'belum',
    type: props.filters.type ?? '',
});

function applyFilter() {
    router.get(route('fines.index'), cleanParams({ q: filters.q, type: filters.type, status: filters.status === 'belum' ? '' : filters.status }), { preserveState: true, replace: true });
}
</script>

<template>
    <AppLayout title="Denda">
        <PageHeader title="Denda"
                    description="Denda keterlambatan, kerusakan, dan kehilangan. Pembayaran dapat dicicil atau dibebaskan dengan alasan." />

        <section class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                <p class="text-sm text-rose-700">Belum lunas</p>
                <p class="mt-1 text-2xl font-semibold text-rose-800">{{ rupiah(summary.belum) }}</p>
                <p class="text-xs text-rose-600">{{ summary.jumlah_belum ?? 0 }} catatan denda</p>
            </div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="text-sm text-emerald-700">Lunas bulan ini</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-800">{{ rupiah(summary.lunas_bulan_ini) }}</p>
                <p class="text-xs text-emerald-600">Dibayar atau dibebaskan</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-sm text-slate-500">Catatan</p>
                <p class="mt-1 text-sm text-slate-600">
                    Tarif dan batas denda mengikuti Aturan pinjam (per peran dan kategori).
                </p>
            </div>
        </section>

        <Card :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Anggota / kode pinjaman…" aria-label="Cari denda" class="w-48" />
                    <Select v-model="filters.status" aria-label="Status" class="w-36">
                        <option value="belum">Belum lunas</option>
                        <option value="lunas">Lunas / dibebaskan</option>
                        <option value="semua">Semua</option>
                    </Select>
                    <Select v-model="filters.type" aria-label="Jenis" class="w-36">
                        <option value="">Semua jenis</option>
                        <option v-for="fineType in types" :key="fineType.value" :value="fineType.value">{{ fineType.label }}</option>
                    </Select>
                    <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                </form>
            </template>

            <Empty v-if="fines.data.length === 0" title="Tidak ada denda"
                   description="Belum ada catatan denda yang cocok dengan filter ini." />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Denda</th>
                            <th class="px-5 py-3">Dibayar</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="fine in fines.data" :key="fine.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-800">{{ fine.user?.name }}</p>
                                <p class="text-xs text-slate-500">{{ fine.loan?.code }}</p>
                                <p class="text-xs text-slate-400">{{ fine.loan?.copy?.book?.title }}</p>
                            </td>
                            <td class="px-5 py-3"><Badge :variant="fine.type === 'terlambat' ? 'warning' : (fine.type === 'rusak' ? 'info' : 'danger')">{{ fine.type === 'terlambat' ? 'Keterlambatan' : (fine.type === 'rusak' ? 'Kerusakan' : 'Kehilangan') }}</Badge></td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ rupiah(fine.amount) }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ rupiah(fine.paid_amount) }}</td>
                            <td class="px-5 py-3">
                                <Badge :variant="fine.status_variant">{{ fine.status_label }}</Badge>
                                <p v-if="fine.waived_reason" class="mt-1 max-w-40 truncate text-xs text-slate-500" :title="fine.waived_reason">
                                    {{ fine.waived_reason }}
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <p v-if="fine.outstanding === 0" class="text-right text-xs text-slate-400">
                                    {{ fine.processed_by?.name ?? '—' }}<br>
                                    {{ tanggal(fine.paid_at, 'short') }}
                                </p>
                                <FineActions v-else :fine="fine" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="fines.data.length" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="fines.links" />
            </div>
        </Card>
    </AppLayout>
</template>
