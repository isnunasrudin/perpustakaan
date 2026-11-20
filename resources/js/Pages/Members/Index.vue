<script setup>
import { route } from 'ziggy-js';
import { reactive } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Dropdown from '@/Components/Dropdown.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    members: { type: Object, required: true },
    classrooms: { type: Array, default: () => [] },
    roles: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
    q: props.filters.q ?? '',
    role: props.filters.role ?? '',
    class_id: props.filters.class_id ?? '',
});

const importForm = useForm({ file: null });
const importOpen = reactive({ open: false });

const roleBadges = {
    admin: 'danger',
    pustakawan: 'info',
    guru: 'warning',
    siswa: 'neutral',
};

function applyFilter() {
    router.get(route('members.index'), cleanParams(filters), { preserveState: true, replace: true });
}

function pickFile(event) {
    importForm.file = event.target.files?.[0] ?? null;
}

function submitImport() {
    importForm.post(route('members.import'), { forceFormData: true, preserveScroll: true });
}

function resetPassword(member) {
    if (confirm(`Reset kata sandi ${member.name} ke NIS/NIP?`)) {
        router.post(route('members.reset-password', member.id), {}, { preserveScroll: true });
    }
}

function toggleActive(member) {
    router.patch(route('members.toggle-active', member.id), {}, { preserveScroll: true });
}

function transferToAlumni(member) {
    const year = new Date().getFullYear();

    if (confirm(`Pindahkan ${member.name} ke alumni? Akun login dihapus, tetapi riwayat pinjaman tetap tersimpan.`)) {
        router.post(route('alumni.transfer', member.id), { graduation_year: year }, { preserveScroll: true });
    }
}

function destroy(member) {
    if (confirm(`Hapus anggota ${member.name}?`)) {
        router.delete(route('members.destroy', member.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Anggota">
        <PageHeader title="Anggota"
                    description="Akun siswa, guru, dan petugas. Kata sandi awal memakai NIS/NIP dan wajib diganti saat login pertama.">
            <template #actions>
                <Button :href="route('print.cards')" variant="secondary">Cetak kartu</Button>
                <Button :href="route('members.create')">Tambah anggota</Button>
            </template>
        </PageHeader>

        <div class="space-y-5">
            <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <button type="button" class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left"
                        :aria-expanded="importOpen.open ? 'true' : 'false'" @click="importOpen.open = ! importOpen.open">
                    <span class="text-sm font-semibold text-slate-800">Impor anggota dari CSV</span>
                    <span :class="importOpen.open ? 'rotate-180' : ''" class="transition-transform">
                        <Icon name="chevron-down" class="size-4 text-slate-400" />
                    </span>
                </button>

                <div v-show="importOpen.open" class="border-t border-slate-200 px-5 py-4">
                    <p class="text-sm text-slate-600">
                        Baris pertama harus berisi nama kolom. Kolom yang dikenali:
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama, username, nis_nip, role, kelas, jurusan, telepon, email</code>.
                        Hanya <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama</code> dan
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">username</code> yang wajib.
                    </p>

                    <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="submitImport">
                        <div class="min-w-56 flex-1">
                            <label for="member-file" class="block text-sm font-medium text-slate-700">Berkas CSV</label>
                            <input id="member-file" type="file" accept=".csv,text/csv" @change="pickFile"
                                   class="mt-1.5 block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                            <p v-if="importForm.errors.file" class="mt-1 text-sm text-rose-600">{{ importForm.errors.file }}</p>
                        </div>
                        <Button type="submit" variant="secondary" :disabled="importForm.processing">Impor</Button>
                    </form>
                </div>
            </div>

            <Card :padded="false">
                <template #actions>
                    <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                        <Input v-model="filters.q" placeholder="Nama, username, NIS…" aria-label="Cari anggota" class="w-44" />
                        <Select v-model="filters.role" aria-label="Peran" class="w-36">
                            <option value="">Semua peran</option>
                            <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                        </Select>
                        <Select v-model="filters.class_id" aria-label="Kelas" class="w-32">
                            <option value="">Semua kelas</option>
                            <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">{{ classroom.name }}</option>
                        </Select>
                        <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                    </form>
                </template>

                <Empty v-if="members.data.length === 0" title="Belum ada anggota"
                       description="Tambahkan anggota satu per satu atau impor dari berkas CSV.">
                    <template #action><Button :href="route('members.create')" size="sm">Tambah anggota</Button></template>
                </Empty>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Nama</th>
                                <th class="px-5 py-3">NIS / NIP</th>
                                <th class="px-5 py-3">Peran</th>
                                <th class="px-5 py-3">Kelas / Unit</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="member in members.data" :key="member.id" class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ member.name }}</p>
                                    <p class="text-xs text-slate-500">{{ member.username }}</p>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ member.nis_nip || '—' }}</td>
                                <td class="px-5 py-3">
                                    <Badge :variant="roleBadges[member.role] ?? 'neutral'">{{ member.role_label }}</Badge>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ member.classroom?.name ?? member.major?.code ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <Badge :variant="member.is_active ? 'success' : 'neutral'">{{ member.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end">
                                        <Dropdown width="w-48">
                                            <template #trigger="{ toggle }">
                                                <Button variant="ghost" size="sm" @click="toggle">Tindakan</Button>
                                            </template>

                                            <a :href="route('members.edit', member.id)"
                                               class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Ubah data</a>

                                            <button type="button" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                                                    @click="resetPassword(member)">Reset sandi</button>

                                            <button v-if="member.role === 'siswa'" type="button"
                                                    class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                                                    @click="transferToAlumni(member)">Jadikan alumni</button>

                                            <button type="button" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50"
                                                    @click="toggleActive(member)">
                                                {{ member.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>

                                            <button type="button" class="block w-full border-t border-slate-100 px-4 py-2 text-left text-sm text-rose-600 hover:bg-rose-50"
                                                    @click="destroy(member)">Hapus</button>
                                        </Dropdown>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="members.data.length" class="border-t border-slate-200 px-5 py-3">
                    <Pagination :links="members.links" />
                </div>
            </Card>
        </div>
    </AppLayout>
</template>
