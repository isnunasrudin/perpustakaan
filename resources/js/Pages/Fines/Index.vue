<script setup>
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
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
    accruing: { type: Object, default: () => ({ data: [], links: [] }) },
    accruingSummary: { type: Object, default: () => ({ count: 0, total: 0, members: 0 }) },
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

        <!-- Denda berjalan: pinjaman aktif yang lewat jatuh tempo -->
        <section class="mb-8 space-y-4">
            <div>
                <h2 class="text-lg font-semibold tracking-tight text-slate-900">Denda berjalan</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Pinjaman aktif yang sudah melewati jatuh tempo. Angka ini <span class="font-medium">estimasi</span> —
                    baru menjadi catatan denda setelah buku dikembalikan.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm text-amber-800">Pinjaman terlambat</p>
                    <p class="mt-1 text-2xl font-semibold text-amber-900">{{ accruingSummary.count }}</p>
                    <p class="text-xs text-amber-700">dari {{ accruingSummary.members }} anggota</p>
                </div>
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 sm:col-span-2">
                    <p class="text-sm text-rose-800">Estimasi total denda</p>
                    <p class="mt-1 text-2xl font-semibold text-rose-900">{{ rupiah(accruingSummary.total) }}</p>
                    <p class="text-xs text-rose-700">Mengikuti aturan pinjam per kategori yang berlaku sekarang.</p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                Banyak pinjaman warisan SLiMS (2018–2020) masih berstatus aktif, sehingga estimasi bisa sangat besar.
                Sebaiknya rekonsiliasi pinjaman lama sebelum menagih.
            </div>

            <Card :padded="false">
                <Empty v-if="accruing.data.length === 0" title="Tidak ada pinjaman terlambat"
                       description="Semua pinjaman aktif masih dalam masa pinjam." />

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Pinjaman</th>
                                <th class="px-5 py-3">Anggota</th>
                                <th class="px-5 py-3">Buku</th>
                                <th class="px-5 py-3">Jatuh tempo</th>
                                <th class="px-5 py-3 text-center">Terlambat</th>
                                <th class="px-5 py-3">Estimasi</th>
                                <th class="px-5 py-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="loan in accruing.data" :key="loan.id" class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-600"><ResourceLink kind="loan" :record="loan" /></td>
                                <td class="px-5 py-3">
                                    <p class="text-slate-800"><ResourceLink kind="person" :record="loan.borrower" :label="loan.member" /></p>
                                    <p class="text-xs text-slate-500">{{ loan.username }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="max-w-56 truncate text-slate-700"><ResourceLink kind="book" :record="loan.book" :label="loan.title" /></p>
                                    <p class="font-mono text-xs text-slate-500"><ResourceLink kind="copy" :record="{ inventory_code: loan.inventory_code }" /></p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ tanggal(loan.due_at, 'short') }}</td>
                                <td class="px-5 py-3 text-center">
                                    <Badge variant="danger">{{ loan.days }} hari</Badge>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-rose-700">{{ rupiah(loan.amount) }}</p>
                                    <p class="text-xs text-slate-500">{{ rupiah(loan.rate) }}/hari</p>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <RowActions>
                                        <RowAction :href="route('circulation.copy', { code: loan.inventory_code })">Proses</RowAction>
                                    </RowActions>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="accruing.data.length" class="border-t border-slate-200 px-5 py-3">
                    <Pagination :links="accruing.links" />
                </div>
            </Card>
        </section>

        <div class="mb-3">
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Denda tercatat</h2>
            <p v-if="props.filters.fine_id" class="mt-1 text-sm text-slate-600">Denda #{{ props.filters.fine_id }} · <ResourceLink :href="route('fines.index', { status: 'semua' })" label="Lihat semua denda" /></p>
            <p class="mt-1 text-sm text-slate-500">Denda yang sudah resmi tercatat dari pengembalian atau kehilangan.</p>
        </div>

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
                            <th class="px-5 py-3 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="fine in fines.data" :key="fine.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-800"><ResourceLink kind="person" :record="fine.borrower" /></p>
                                <p class="text-xs text-slate-500"><ResourceLink kind="loan" :record="fine.loan" /></p>
                                <p class="text-xs text-slate-400"><ResourceLink kind="book" :record="fine.loan?.copy?.book" /></p>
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
                                    <ResourceLink kind="person" :record="fine.processed_by" /><br>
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
