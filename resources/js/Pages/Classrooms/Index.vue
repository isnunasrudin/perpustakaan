<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { confirmAction } from '@/lib/sweetAlert';
import { submitAlumniTransfer } from '@/lib/alumniTransfer';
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
    allClassrooms: { type: Array, default: () => [] },
    promotionSummary: { type: Object, default: () => ({ classes: 0, students: 0, graduates: 0 }) },
    majors: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const majorOptions = computed(() => props.majors.map((major) => ({ value: major.id, label: `${major.code} — ${major.name}` })));

const filters = reactive({
    q: props.filters.q ?? '',
    major_id: props.filters.major_id ?? '',
    status: props.filters.status ?? 'aktif',
});

const statusOptions = [
    { value: 'aktif', label: 'Aktif' },
    { value: 'nonaktif', label: 'Nonaktif' },
    { value: 'semua', label: 'Semua status' },
];

function applyFilter() {
    router.get(route('classrooms.index'), cleanParams(filters), { preserveState: true, replace: true });
}

function promotionValue(classroom) {
    if (classroom.promotion_action === 'graduate') {
        return 'graduate';
    }

    return classroom.promotion_target_id ? String(classroom.promotion_target_id) : '';
}

function canPromote(classroom) {
    if (classroom.users_count === 0) {
        return false;
    }

    return classroom.promotion_action === 'graduate'
        || (classroom.promotion_action === 'class' && Boolean(classroom.promotion_target_id));
}

function promotionHint(classroom) {
    if (classroom.users_count === 0) {
        return 'Tidak ada siswa';
    }

    if (! canPromote(classroom)) {
        return 'Atur arah naik kelas terlebih dahulu';
    }

    return 'Jalankan naik kelas';
}

function promotionOptions(classroom) {
    return [
        { value: '', label: 'Belum diatur' },
        { value: 'graduate', label: 'Lulus ke alumni' },
        ...props.allClassrooms
            .filter((option) => option.id !== classroom.id)
            .map((option) => ({ value: String(option.id), label: option.name })),
    ];
}

function savePromotion(classroom, value) {
    router.patch(route('classrooms.promotion', classroom.id), {
        promotion: value,
    }, { preserveScroll: true });
}

async function promoteAll() {
    const { classes, students, graduates } = props.promotionSummary;

    if (classes === 0) {
        return;
    }

    const confirmed = await confirmAction({
        title: 'Proses naik kelas massal?',
        html: `${classes} kelas dengan ${students} siswa akan diproses.<br>${graduates} kelas akan diluluskan ke alumni.`,
        confirmButtonText: 'Ya, proses',
        icon: 'question',
    });

    if (confirmed) {
        submitAlumniTransfer((confirmed, onError) => {
            router.post(route('classrooms.promote-all'), { confirm_outstanding: confirmed }, { preserveScroll: true, onError });
        });
    }
}

async function promote(classroom) {
    const target = classroom.promotion_target_id
        ? props.allClassrooms.find((option) => option.id === classroom.promotion_target_id)
        : null;

    const destination = classroom.promotion_action === 'graduate'
        ? 'alumni (akun login dihapus, riwayat & pinjaman tetap tersimpan)'
        : (target?.name ?? 'kelas tujuan');

    const confirmed = await confirmAction({
        title: classroom.promotion_action === 'graduate' ? 'Luluskan kelas ini?' : 'Naikkan kelas ini?',
        html: `${classroom.users_count} siswa dari <strong>${classroom.name}</strong> akan dipindahkan ke <strong>${destination}</strong>.`,
        confirmButtonText: classroom.promotion_action === 'graduate' ? 'Ya, luluskan' : 'Ya, naikkan',
        icon: 'question',
    });

    if (confirmed) {
        submitAlumniTransfer((confirmed, onError) => {
            router.post(route('classrooms.promote', classroom.id), { confirm_outstanding: confirmed }, { preserveScroll: true, onError });
        });
    }
}

async function destroy(classroom) {
    const confirmed = await confirmAction({
        title: 'Hapus kelas?',
        text: `Kelas ${classroom.name} akan dihapus.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('classrooms.destroy', classroom.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Kelas">
        <PageHeader title="Kelas" description="Rombongan belajar per jurusan dan tingkat. Kelas dipakai saat menambah anggota siswa.">
            <template #actions>
                <Button variant="secondary" :disabled="promotionSummary.classes === 0"
                        :title="promotionSummary.classes === 0 ? 'Atur arah naik kelas terlebih dahulu' : 'Jalankan semua kelas yang sudah dipetakan'"
                        @click="promoteAll">
                    Naik Kelas Massal
                </Button>
                <Button :href="route('classrooms.create')">Tambah kelas</Button>
            </template>
        </PageHeader>

        <Card :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Cari nama kelas…" aria-label="Cari kelas" class="w-40" />
                    <SearchSelect v-model="filters.major_id" aria-label="Filter jurusan" :options="majorOptions"
                                  placeholder="Semua jurusan" search-placeholder="Cari jurusan…" class="w-44" teleport />
                    <SearchSelect v-model="filters.status" aria-label="Filter status kelas" :options="statusOptions"
                                  placeholder="Semua status" search-placeholder="Cari status…" class="w-36" teleport />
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
                            <th class="px-5 py-3">Arah naik kelas</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="classroom in classrooms.data" :key="classroom.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800"><ResourceLink kind="classroom" :record="classroom" /></td>
                            <td class="px-5 py-3 text-slate-600">{{ classroom.grade_level }}</td>
                            <td class="px-5 py-3 text-slate-600"><ResourceLink kind="major" :record="classroom.major" /></td>
                            <td class="px-5 py-3 text-slate-600"><ResourceLink :href="route('members.index', { class_id: classroom.id })" :label="classroom.users_count" /></td>
                            <td class="px-5 py-3">
                                <div class="w-52">
                                    <SearchSelect :model-value="promotionValue(classroom)"
                                                  :options="promotionOptions(classroom)"
                                                  :aria-label="`Arah naik kelas ${classroom.name}`"
                                                  placeholder="Belum diatur"
                                                  search-placeholder="Cari kelas tujuan…"
                                                  teleport
                                                  @update:model-value="savePromotion(classroom, $event)" />
                                    <ResourceLink v-if="classroom.promotion_target" kind="classroom" :record="classroom.promotion_target" class="mt-1 inline-block text-xs" />
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <Badge :variant="classroom.is_active ? 'success' : 'neutral'">{{ classroom.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <Button variant="secondary" size="sm" :disabled="! canPromote(classroom)"
                                            :title="promotionHint(classroom)"
                                            @click="promote(classroom)">Naik Kelas</Button>
                                    <Button :href="route('classrooms.show', classroom.id)" variant="ghost" size="sm">Daftar murid</Button>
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
