<script setup>
import FineActions from '@/Components/FineActions.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { confirmAction } from '@/lib/sweetAlert';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { rupiah, tanggal, tanggalWaktu } from '@/lib/format';

const props = defineProps({
    loan: { type: Object, required: true },
    fineSummary: { type: Object, default: () => ({ days: 0, rate: 0, amount: 0 }) },
});

function extend() {
    router.post(route('circulation.extend', props.loan.id));
}

async function markLost() {
    const confirmed = await confirmAction({
        title: 'Tandai eksemplar hilang?',
        text: 'Denda seharga buku akan dibuat dan eksemplar ditandai hilang.',
        confirmButtonText: 'Ya, tandai hilang',
        danger: true,
    });

    if (confirmed) {
        router.post(route('circulation.lost', props.loan.id), { notes: 'Dilaporkan hilang' });
    }
}
</script>

<template>
    <AppLayout :title="`Pinjaman ${loan.code}`">
        <PageHeader :title="`Pinjaman ${loan.code}`" :description="`${loan.copy?.book?.title} — ${loan.copy?.inventory_code}`">
            <template #description><ResourceLink kind="book" :record="loan.copy?.book" /> — <ResourceLink kind="copy" :record="loan.copy" /></template>
            <template #actions>
                <Button :href="route('loans.index')" variant="secondary">Daftar pinjaman</Button>
                <Button v-if="loan.status === 'dipinjam' && loan.copy?.inventory_code"
                        :href="route('circulation.copy', { code: loan.copy?.inventory_code })">
                    Proses di meja sirkulasi
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <Card title="Ringkasan">
                    <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500">Anggota</dt>
                            <dd class="font-medium text-slate-900"><ResourceLink kind="person" :record="loan.borrower" /></dd>
                            <dd class="text-xs text-slate-500">{{ loan.borrower?.username }}<span v-if="loan.borrower?.classroom"> &middot; <ResourceLink kind="classroom" :record="loan.borrower.classroom" /></span></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Eksemplar</dt>
                            <dd class="font-medium text-slate-900"><ResourceLink kind="copy" :record="loan.copy" /></dd>
                            <dd class="text-xs text-slate-500"><ResourceLink kind="book" :record="loan.copy?.book" /></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Tanggal pinjam</dt>
                            <dd class="font-medium text-slate-900">{{ tanggalWaktu(loan.borrowed_at) }}</dd>
                            <dd class="text-xs text-slate-500">Petugas: <ResourceLink kind="person" :record="loan.borrowed_by" /></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Jatuh tempo</dt>
                            <dd class="font-medium text-slate-900">{{ tanggalWaktu(loan.due_at) }}</dd>
                            <dd class="text-xs" :class="loan.is_overdue ? 'text-rose-600' : 'text-slate-500'">
                                {{ loan.is_overdue ? `Terlambat ${Math.abs(loan.days_remaining)} hari` : `Sisa ${Math.max(0, loan.days_remaining)} hari` }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Tanggal kembali</dt>
                            <dd class="font-medium text-slate-900">{{ tanggalWaktu(loan.returned_at) }}</dd>
                            <dd class="text-xs text-slate-500">Petugas: <ResourceLink kind="person" :record="loan.returned_to" /></dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Status</dt>
                            <dd><Badge :variant="loan.status_variant">{{ loan.status_label }}</Badge></dd>
                            <dd class="mt-1 text-xs text-slate-500">Perpanjangan {{ loan.extensions_count }}&times;</dd>
                        </div>
                    </dl>

                    <div v-if="loan.notes" class="mt-4 border-t border-slate-100 pt-3">
                        <p class="text-xs text-slate-500">Catatan</p>
                        <p class="text-sm text-slate-700">{{ loan.notes }}</p>
                    </div>
                </Card>

                <Card title="Riwayat perpanjangan" :padded="false">
                    <Empty v-if="loan.extensions.length === 0" title="Belum pernah diperpanjang" />
                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="extension in loan.extensions" :key="extension.id" class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div>
                                <p class="text-slate-700">
                                    {{ tanggal(extension.previous_due_at, 'short') }} &rarr;
                                    <span class="font-medium">{{ tanggal(extension.new_due_at, 'short') }}</span>
                                </p>
                                <p class="text-xs text-slate-500">Oleh <ResourceLink kind="person" :record="extension.approved_by" /></p>
                            </div>
                            <span class="text-xs text-slate-400">{{ tanggalWaktu(extension.created_at) }}</span>
                        </li>
                    </ul>
                </Card>

                <Card title="Denda" :padded="false">
                    <Empty v-if="loan.fines.length === 0" title="Tidak ada denda" description="Pinjaman ini tidak dikenakan denda." />
                    <template v-else>
                        <ul class="divide-y divide-slate-100">
                            <li v-for="fine in loan.fines" :key="fine.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-800">{{ fine.type === 'terlambat' ? 'Keterlambatan' : (fine.type === 'rusak' ? 'Kerusakan' : 'Kehilangan') }} — <ResourceLink kind="fine" :record="fine" :label="rupiah(fine.amount)" /></p>
                                    <p class="text-xs text-slate-500">
                                        Dibayar {{ rupiah(fine.paid_amount) }}
                                        <span v-if="fine.waived_reason"> &middot; dibebaskan: {{ fine.waived_reason }}</span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-500">Sisa {{ rupiah(fine.outstanding) }}</span>
                                    <Badge :variant="fine.status_variant">{{ fine.status_label }}</Badge>
                                    <FineActions v-if="fine.outstanding > 0" :fine="fine" />
                                </div>
                            </li>
                        </ul>
                        <div class="border-t border-slate-200 px-5 py-3 text-right">
                            <Button :href="route('fines.index', { q: loan.borrower?.username })" variant="secondary" size="sm">Kelola denda</Button>
                        </div>
                    </template>
                </Card>
            </div>

            <div class="space-y-6">
                <Card title="Perhitungan denda berjalan">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Hari terlambat</dt>
                            <dd class="font-medium text-slate-900">{{ fineSummary.days }} hari</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Tarif per hari</dt>
                            <dd class="font-medium text-slate-900">{{ rupiah(fineSummary.rate) }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-slate-100 pt-2">
                            <dt class="text-slate-500">Denda</dt>
                            <dd class="font-semibold text-slate-900">{{ rupiah(fineSummary.amount) }}</dd>
                        </div>
                    </dl>
                </Card>

                <Card v-if="loan.status === 'dipinjam'" title="Tindakan">
                    <div class="space-y-3">
                        <Button variant="secondary" class="w-full" :disabled="loan.is_overdue || loan.max_extensions == null || loan.extensions_count >= loan.max_extensions" @click="extend">Perpanjang pinjaman</Button>
                        <Button v-if="loan.copy?.inventory_code" :href="route('circulation.copy', { code: loan.copy.inventory_code })" class="w-full">
                            Proses pengembalian
                        </Button>
                        <Button variant="ghost" class="w-full text-rose-600 hover:bg-rose-50 hover:text-rose-700" @click="markLost">
                            Tandai hilang
                        </Button>
                    </div>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
