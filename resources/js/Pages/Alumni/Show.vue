<script setup>
import LoanActions from '@/Components/LoanActions.vue';
import FineActions from '@/Components/FineActions.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { angka, rupiah, tanggal } from '@/lib/format';

defineProps({
    alumnus: { type: Object, required: true },
    loans: { type: Object, required: true },
    fines: { type: Object, required: true },
});
</script>

<template>
    <AppLayout :title="`Alumni — ${alumnus.name}`">
        <PageHeader :title="alumnus.name"
                    :description="[alumnus.nis_nip || alumnus.username, alumnus.classroom?.name || alumnus.classroom_name, alumnus.graduation_year ? `Lulus ${alumnus.graduation_year}` : null].filter(Boolean).join(' · ')">
            <template #description>
                {{ alumnus.nis_nip || alumnus.username }}<template v-if="alumnus.classroom || alumnus.classroom_name"> · <ResourceLink kind="classroom" :record="alumnus.classroom" :label="alumnus.classroom?.name || alumnus.classroom_name" /></template><template v-if="alumnus.graduation_year"> · Lulus {{ alumnus.graduation_year }}</template>
            </template>
            <template #actions>
                <Button :href="route('alumni.index')" variant="secondary">Daftar alumni</Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <Card title="Identitas" class="lg:col-span-1">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">NIS / NIP</dt>
                        <dd class="font-medium text-slate-800">{{ alumnus.nis_nip || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Username</dt>
                        <dd class="text-slate-800">{{ alumnus.username || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Kelas</dt>
                        <dd class="text-slate-800"><ResourceLink kind="classroom" :record="alumnus.classroom" :label="alumnus.classroom?.name || alumnus.classroom_name || '—'" /></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Jurusan</dt>
                        <dd class="text-slate-800"><ResourceLink kind="major" :record="alumnus.major" /></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Tahun lulus</dt>
                        <dd class="text-slate-800">{{ alumnus.graduation_year || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Dipindahkan</dt>
                        <dd class="text-slate-800">{{ alumnus.transferred_at ? tanggal(alumnus.transferred_at) : '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">Total pinjaman</dt>
                        <dd class="text-slate-800">{{ angka(alumnus.loans_count ?? 0) }}</dd>
                    </div>
                    <div v-if="alumnus.notes">
                        <dt class="text-slate-500">Catatan</dt>
                        <dd class="mt-1 text-slate-700">{{ alumnus.notes }}</dd>
                    </div>
                </dl>
            </Card>

            <div class="space-y-6 lg:col-span-2">
                <Card title="Riwayat pinjaman" :padded="false">
                    <Empty v-if="loans.data.length === 0" title="Belum ada riwayat pinjaman"
                           description="Alumni ini tidak memiliki catatan peminjaman." />

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Kode</th>
                                    <th class="px-5 py-3">Judul</th>
                                    <th class="px-5 py-3">Pinjam</th>
                                    <th class="px-5 py-3">Kembali</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="loan in loans.data" :key="loan.id" class="hover:bg-slate-50">
                                    <td class="px-5 py-3 font-mono text-xs text-slate-600"><ResourceLink kind="loan" :record="loan" /></td>
                                    <td class="px-5 py-3 text-slate-800"><ResourceLink kind="book" :record="loan.copy?.book" /></td>
                                    <td class="px-5 py-3 text-slate-600">{{ loan.borrowed_at ? tanggal(loan.borrowed_at) : '—' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ loan.returned_at ? tanggal(loan.returned_at) : '—' }}</td>
                                    <td class="px-5 py-3"><Badge :variant="loan.status_variant">{{ loan.status_label }}</Badge></td>
                                    <td class="px-5 py-3 text-right"><LoanActions :loan="loan" /></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="loans.data.length" class="border-t border-slate-200 px-5 py-3">
                        <Pagination :links="loans.links" />
                    </div>
                </Card>

                <Card title="Denda" :padded="false">
                    <Empty v-if="fines.data.length === 0" title="Tidak ada denda" />

                    <ul v-else class="divide-y divide-slate-100">
                        <li v-for="fine in fines.data" :key="fine.id" class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                            <div>
                                <p class="text-slate-800">{{ fine.type?.label ?? fine.type }} · <ResourceLink kind="loan" :record="fine.loan" /></p>
                                <p class="text-xs text-slate-500">{{ fine.created_at ? tanggal(fine.created_at) : '' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-medium text-slate-800"><ResourceLink kind="fine" :record="fine" :label="rupiah(fine.amount)" /></p>
                                <Badge :variant="fine.status_variant">{{ fine.status_label }}</Badge>
                                <FineActions v-if="fine.outstanding > 0" :fine="fine" />
                            </div>
                        </li>
                    </ul>
                    <div v-if="fines.total" class="border-t border-slate-200 px-5 py-3"><Pagination :links="fines.links" /></div>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
