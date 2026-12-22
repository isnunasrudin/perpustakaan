<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { confirmAction } from '@/lib/sweetAlert';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { rupiah } from '@/lib/format';

defineProps({
    rules: { type: Object, required: true },
});

async function destroy(rule) {
    const confirmed = await confirmAction({
        title: 'Hapus aturan pinjam?',
        text: `Aturan "${rule.label}" akan dihapus.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('rules.destroy', rule.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Aturan pinjam">
        <PageHeader title="Aturan pinjam"
                    description="Atur kuota, lama pinjam, perpanjangan, dan denda untuk setiap kombinasi peran dan jenis koleksi / kelas DDC.">
            <template #actions>
                <Button :href="route('rules.create')">Tambah aturan</Button>
            </template>
        </PageHeader>

        <div class="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">
            Aturan <span class="font-semibold">“Semua koleksi”</span> menjadi nilai bawaan per jenis koleksi untuk peran tersebut.
            Aturan khusus <span class="font-semibold">menimpa</span> bawaan hanya untuk lingkup itu.
        </div>

        <Card :padded="false">
            <Empty v-if="rules.data.length === 0" title="Belum ada aturan"
                   description="Tambahkan aturan bawaan untuk siswa dan guru terlebih dahulu.">
                <template #action><Button :href="route('rules.create')" size="sm">Tambah aturan</Button></template>
            </Empty>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">Lingkup</th>
                            <th class="px-5 py-3 text-center">Maks buku</th>
                            <th class="px-5 py-3 text-center">Lama pinjam</th>
                            <th class="px-5 py-3 text-center">Perpanjangan</th>
                            <th class="px-5 py-3">Denda / hari</th>
                            <th class="px-5 py-3 text-center">Batas denda</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="rule in rules.data" :key="rule.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <Badge :variant="rule.role === 'guru' ? 'warning' : 'info'">{{ rule.role_label }}</Badge>
                            </td>
                            <td class="px-5 py-3">
                                <span v-if="rule.collection_type" class="text-slate-800"><ResourceLink kind="collectionType" :record="rule.collection_type">{{ rule.collection_type.code }} — {{ rule.collection_type.name }}</ResourceLink></span>
                                <span v-else-if="rule.category" class="text-slate-800"><ResourceLink kind="ddc" :record="rule.category">{{ rule.category.code }} — {{ rule.category.name }}</ResourceLink></span>
                                <span v-else class="font-medium text-slate-900">Semua koleksi <span class="text-xs text-slate-500">(bawaan)</span></span>
                            </td>
                            <td class="px-5 py-3 text-center text-slate-700">{{ rule.max_books }}</td>
                            <td class="px-5 py-3 text-center text-slate-700">{{ rule.loan_days }} hari</td>
                            <td class="px-5 py-3 text-center text-slate-700">{{ rule.max_extensions }}&times;</td>
                            <td class="px-5 py-3 text-slate-700">{{ rupiah(rule.fine_per_day) }}</td>
                            <td class="px-5 py-3 text-center text-slate-700">{{ rule.fine_max_percent }}%</td>
                            <td class="px-5 py-3">
                                <Badge :variant="rule.is_active ? 'success' : 'neutral'">{{ rule.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <Button :href="route('rules.edit', rule.id)" variant="ghost" size="sm">Ubah</Button>
                                    <Button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                            @click="destroy(rule)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="rules.total" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="rules.links" />
            </div>
        </Card>
    </AppLayout>
</template>
