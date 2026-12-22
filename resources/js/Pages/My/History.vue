<script setup>
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { rupiah, tanggal } from '@/lib/format';

const props = defineProps({
    active: { type: Object, required: true },
    history: { type: Object, required: true },
    fines: { type: Object, required: true },
    quotas: { type: Object, default: () => ({}) },
    unpaidFine: { type: Number, default: 0 },
    overdueCount: { type: Number, default: 0 },
});

function extend(loan) {
    router.post(route('my.loans.extend', loan.id), {}, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Riwayat pinjaman">
        <PageHeader title="Riwayat pinjaman"
                    description="Pinjaman aktif, riwayat, dan denda atas nama Anda." />

        <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">Pinjaman aktif</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ quotas.active }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">Lama pinjam</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ quotas.days }} hari</p>
            </div>
            <div class="rounded-xl border p-4 shadow-sm" :class="overdueCount > 0 ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-white'">
                <p class="text-sm" :class="overdueCount > 0 ? 'text-rose-700' : 'text-slate-500'">Terlambat</p>
                <p class="mt-1 text-2xl font-semibold" :class="overdueCount > 0 ? 'text-rose-700' : 'text-slate-900'">{{ overdueCount }}</p>
            </div>
            <div class="rounded-xl border p-4 shadow-sm" :class="unpaidFine > 0 ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-white'">
                <p class="text-sm" :class="unpaidFine > 0 ? 'text-rose-700' : 'text-slate-500'">Denda belum lunas</p>
                <p class="mt-1 text-2xl font-semibold" :class="unpaidFine > 0 ? 'text-rose-700' : 'text-slate-900'">{{ rupiah(unpaidFine) }}</p>
            </div>
        </section>

        <div class="space-y-6">
            <Card title="Pinjaman aktif" :padded="false">
                <Empty v-if="active.data.length === 0" title="Tidak ada pinjaman aktif"
                       description="Anda dapat meminjam di perpustakaan sesuai kuota." />

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Buku</th>
                                <th class="px-5 py-3">Eksemplar</th>
                                <th class="px-5 py-3">Jatuh tempo</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="loan in active.data" :key="loan.id" class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800"><ResourceLink kind="book" :record="loan.copy?.book" /></p>
                                    <p class="text-xs text-slate-500"><ResourceLink kind="loan" :record="loan" /></p>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600"><ResourceLink kind="copy" :record="loan.copy" /></td>
                                <td class="px-5 py-3 text-slate-600">{{ tanggal(loan.due_at, 'short') }}</td>
                                <td class="px-5 py-3">
                                    <Badge :variant="loan.is_overdue ? 'danger' : 'info'">
                                        {{ loan.is_overdue ? `Terlambat ${Math.abs(loan.days_remaining)} hari` : `Sisa ${loan.days_remaining} hari` }}
                                    </Badge>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <RowActions v-if="! loan.is_overdue && loan.extensions_count < (loan.max_extensions ?? quotas.extensions)">
                                        <RowAction @click="extend(loan)">Perpanjang</RowAction>
                                    </RowActions>
                                    <span v-else-if="loan.is_overdue" class="text-xs text-rose-600">Kembalikan segera</span>
                                    <span v-else class="text-xs text-slate-400">Batas perpanjangan</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="active.total" class="border-t border-slate-200 px-5 py-3"><Pagination :links="active.links" /></div>
            </Card>

            <Card title="Denda" :padded="false">
                <Empty v-if="fines.data.length === 0" title="Tidak ada denda" description="Terima kasih, tidak ada tunggakan." />

                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="fine in fines.data" :key="fine.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium text-slate-800">
                                {{ fine.type === 'terlambat' ? 'Keterlambatan' : (fine.type === 'rusak' ? 'Kerusakan' : 'Kehilangan') }}
                                — {{ rupiah(fine.amount) }}
                            </p>
                            <p class="text-xs text-slate-500"><ResourceLink kind="loan" :record="fine.loan" /> · {{ tanggal(fine.created_at, 'short') }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-500">Sisa {{ rupiah(fine.outstanding) }}</span>
                            <Badge :variant="fine.status_variant">{{ fine.status_label }}</Badge>
                        </div>
                    </li>
                </ul>
                <div v-if="fines.total" class="border-t border-slate-200 px-5 py-3"><Pagination :links="fines.links" /></div>
            </Card>

            <Card title="Riwayat" :padded="false">
                <Empty v-if="history.data.length === 0" title="Belum ada riwayat" />

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Buku</th>
                                <th class="px-5 py-3">Pinjam</th>
                                <th class="px-5 py-3">Kembali</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="loan in history.data" :key="loan.id" class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800"><ResourceLink kind="book" :record="loan.copy?.book" /></p>
                                    <p class="font-mono text-xs text-slate-500"><ResourceLink kind="copy" :record="loan.copy" /></p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ tanggal(loan.borrowed_at, 'short') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ tanggal(loan.returned_at, 'short') }}</td>
                                <td class="px-5 py-3"><Badge :variant="loan.status_variant">{{ loan.status_label }}</Badge></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="history.data.length" class="border-t border-slate-200 px-5 py-3">
                    <Pagination :links="history.links" />
                </div>
            </Card>
        </div>
    </AppLayout>
</template>
