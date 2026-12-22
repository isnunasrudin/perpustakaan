<script setup>
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { angka } from '@/lib/format';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    classroom: { type: Object, required: true },
    students: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.q ?? '');

function applyFilter() {
    router.get(route('classrooms.show', props.classroom.id), cleanParams({ q: search.value }), {
        preserveState: true,
        replace: true,
    });
}
</script>

<template>
    <AppLayout :title="`Kelas — ${classroom.name}`">
        <PageHeader :title="classroom.name"
                    :description="`Tingkat ${classroom.grade_level}`">
            <template #description>
                Tingkat {{ classroom.grade_level }}<template v-if="classroom.major"> · <ResourceLink kind="major" :record="classroom.major" /></template>
            </template>
            <template #actions>
                <Button :href="route('classrooms.index')" variant="secondary">Daftar kelas</Button>
                <Button :href="route('classrooms.edit', classroom.id)">Ubah kelas</Button>
            </template>
        </PageHeader>

        <Card title="Daftar murid" :description="`${angka(students.total)} murid`" :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="search" placeholder="Cari nama / NIS / username…" aria-label="Cari murid" class="w-full sm:w-64" />
                    <Button type="submit" variant="secondary" size="sm">Cari</Button>
                </form>
            </template>

            <Empty v-if="students.data.length === 0"
                   :title="filters.q ? 'Murid tidak ditemukan' : 'Belum ada murid di kelas ini'" />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">NIS</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="student in students.data" :key="student.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-800"><ResourceLink kind="person" :record="student" /></p>
                                <p class="text-xs text-slate-500">{{ student.username }}</p>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ student.nis_nip || '—' }}</td>
                            <td class="px-5 py-3">
                                <Badge :variant="student.is_active ? 'success' : 'neutral'">{{ student.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <RowActions>
                                    <RowAction :href="route('members.edit', student.id)">Ubah data</RowAction>
                                </RowActions>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="students.total" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-5 py-3">
                <p v-if="students.from" class="text-xs text-slate-500">
                    Menampilkan {{ angka(students.from) }}–{{ angka(students.to) }} dari {{ angka(students.total) }} murid
                </p>
                <Pagination :links="students.links" />
            </div>
        </Card>
    </AppLayout>
</template>
