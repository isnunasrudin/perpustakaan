<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { confirmAction } from '@/lib/sweetAlert';
import { reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    majors: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = reactive({ q: props.filters.q ?? '' });

function applyFilter() {
    router.get(route('majors.index'), cleanParams({ q: search.q }), { preserveState: true, replace: true });
}

async function destroy(major) {
    const confirmed = await confirmAction({
        title: 'Hapus jurusan?',
        text: `Jurusan ${major.name} akan dihapus.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('majors.destroy', major.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Jurusan">
        <PageHeader title="Jurusan" description="Daftar konsentrasi keahlian yang digunakan pada data kelas dan anggota.">
            <template #actions>
                <Button :href="route('majors.create')">Tambah jurusan</Button>
            </template>
        </PageHeader>

        <Card :padded="false">
            <template #actions>
                <form class="flex items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="search.q" placeholder="Cari kode atau nama…" aria-label="Cari jurusan" class="w-48" />
                    <Button type="submit" variant="secondary" size="sm">Cari</Button>
                </form>
            </template>

            <Empty v-if="majors.data.length === 0" title="Belum ada jurusan"
                   description="Tambahkan jurusan terlebih dahulu agar kelas dan anggota dapat dikelompokkan.">
                <template #action>
                    <Button :href="route('majors.create')" size="sm">Tambah jurusan</Button>
                </template>
            </Empty>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama jurusan</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="major in majors.data" :key="major.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-700">{{ major.code }}</td>
                            <td class="px-5 py-3 text-slate-800"><ResourceLink kind="major" :record="major" /></td>
                            <td class="px-5 py-3 text-slate-600"><ResourceLink :href="route('classrooms.index', { major_id: major.id, status: 'semua' })" :label="major.classrooms_count" /></td>
                            <td class="px-5 py-3">
                                <Badge :variant="major.is_active ? 'success' : 'neutral'">{{ major.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <Button :href="route('majors.edit', major.id)" variant="ghost" size="sm">Ubah</Button>
                                    <Button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                            @click="destroy(major)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="majors.data.length" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="majors.links" />
            </div>
        </Card>
    </AppLayout>
</template>
