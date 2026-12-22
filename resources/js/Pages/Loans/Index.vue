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
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { tanggal } from '@/lib/format';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    loans: { type: Object, required: true },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
    q: props.filters.q ?? '',
    status: props.filters.status ?? 'aktif',
});

const statusOptions = [
    { value: 'aktif', label: 'Aktif (belum kembali)' },
    { value: 'terlambat', label: 'Terlambat' },
    { value: 'dikembalikan', label: 'Sudah dikembalikan' },
    { value: 'hilang', label: 'Hilang' },
    { value: 'semua', label: 'Semua' },
];

const cards = [
    { key: 'aktif', label: 'Aktif', variant: 'text-slate-900' },
    { key: 'terlambat', label: 'Terlambat', variant: 'text-rose-600' },
    { key: 'hari_ini', label: 'Dipinjam hari ini', variant: 'text-slate-900' },
    { key: 'dikembalikan_hari_ini', label: 'Kembali hari ini', variant: 'text-emerald-600' },
];

function applyFilter() {
    router.get(route('loans.index'), cleanParams({ q: filters.q, status: filters.status === 'aktif' ? '' : filters.status }), { preserveState: true, replace: true });
}
</script>

<template>
    <AppLayout title="Pinjaman">
        <PageHeader title="Pinjaman"
                    description="Seluruh transaksi peminjaman. Peminjaman aktif dan yang terlambat ditampilkan lebih dahulu.">
            <template #actions>
                <Button :href="route('circulation.index')">Meja sirkulasi</Button>
            </template>
        </PageHeader>

        <section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="card in cards" :key="card.key" class="rounded-2xl border border-slate-200/90 bg-parchment p-5 shadow-[0_1px_2px_rgba(28,25,21,0.04)]">
                <p class="text-[10px] font-semibold tracking-[0.16em] text-slate-500 uppercase">{{ card.label }}</p>
                <p class="font-display mt-3 text-3xl leading-none font-medium" :class="card.variant">{{ summary[card.key] ?? 0 }}</p>
            </div>
        </section>

        <Card :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Kode, anggota, eksemplar…" aria-label="Cari pinjaman" class="w-52" />
                    <Select v-model="filters.status" aria-label="Status" class="w-48">
                        <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </Select>
                    <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                </form>
            </template>

            <Empty v-if="loans.data.length === 0" title="Tidak ada transaksi"
                   description="Belum ada pinjaman yang cocok dengan filter ini." />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode / eksemplar</th>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Pinjam</th>
                            <th class="px-5 py-3">Jatuh tempo</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="loan in loans.data" :key="loan.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <p class="font-mono text-xs font-semibold text-slate-700"><ResourceLink kind="loan" :record="loan" /></p>
                                <p class="mt-0.5 text-sm text-slate-800"><ResourceLink kind="book" :record="loan.copy?.book" /></p>
                                <p class="font-mono text-xs text-slate-500"><ResourceLink kind="copy" :record="loan.copy" /></p>
                            </td>
                            <td class="px-5 py-3">
                                <p class="text-slate-800"><ResourceLink kind="person" :record="loan.borrower" /></p>
                                <p class="text-xs text-slate-500">{{ loan.borrower?.nis_nip || loan.borrower?.username }}</p>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ tanggal(loan.borrowed_at, 'short') }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ tanggal(loan.due_at, 'short') }}</td>
                            <td class="px-5 py-3">
                                <Badge v-if="loan.is_overdue" variant="danger">Terlambat {{ Math.abs(loan.days_remaining) }} hari</Badge>
                                <Badge v-else-if="loan.status === 'dipinjam'" variant="info">Dipinjam</Badge>
                                <Badge v-else :variant="loan.status_variant">{{ loan.status_label }}</Badge>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <RowActions>
                                    <RowAction :href="route('loans.show', loan.id)">Lihat detail</RowAction>
                                </RowActions>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="loans.data.length" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="loans.links" />
            </div>
        </Card>
    </AppLayout>
</template>
