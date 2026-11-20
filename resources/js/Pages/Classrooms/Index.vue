<script setup>
import { route } from 'ziggy-js';
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    classrooms: { type: Object, required: true },
    majors: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const majorOptions = computed(() => props.majors.map((major) => ({ value: major.id, label: `${major.code} — ${major.name}` })));

const filters = reactive({
    q: props.filters.q ?? '',
    major_id: props.filters.major_id ?? '',
});

function applyFilter() {
    router.get(route('classrooms.index'), cleanParams(filters), { preserveState: true, replace: true });
}

function destroy(classroom) {
    if (confirm(`Hapus kelas ${classroom.name}?`)) {
        router.delete(route('classrooms.destroy', classroom.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Kelas">
        <PageHeader title="Kelas" description="Rombongan belajar per jurusan dan tingkat. Kelas dipakai saat menambah anggota siswa.">
            <template #actions>
                <Button :href="route('classrooms.create')">Tambah kelas</Button>
            </template>
        </PageHeader>

        <Card :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Cari nama kelas…" aria-label="Cari kelas" class="w-40" />
                    <SearchSelect v-model="filters.major_id" aria-label="Filter jurusan" :options="majorOptions"
                                  placeholder="Semua jurusan" search-placeholder="Cari jurusan…" class="w-44" />
                    <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                </form>
            </template>

            <Empty v-if="classrooms.data.length === 0" title="Belum ada kelas"
                   description="Tambahkan jurusan lalu buat kelas seperti “X TKJ 1”.">
                <template #action><Button :href="route('classrooms.create')" size="sm">Tambah kelas</Button></template>
            </Empty>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Tingkat</th>
                            <th class="px-5 py-3">Jurusan</th>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="classroom in classrooms.data" :key="classroom.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ classroom.name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ classroom.grade_level }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ classroom.major?.name ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ classroom.users_count }}</td>
                            <td class="px-5 py-3">
                                <Badge :variant="classroom.is_active ? 'success' : 'neutral'">{{ classroom.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <Button :href="route('classrooms.edit', classroom.id)" variant="ghost" size="sm">Ubah</Button>
                                    <Button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                            @click="destroy(classroom)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="classrooms.data.length" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="classrooms.links" />
            </div>
        </Card>
    </AppLayout>
</template>
