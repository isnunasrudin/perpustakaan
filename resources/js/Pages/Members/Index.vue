<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { Swal, confirmAction } from '@/lib/sweetAlert';
import { submitAlumniTransfer } from '@/lib/alumniTransfer';
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Dropdown from '@/Components/Dropdown.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import ImportPanel from '@/Components/ImportPanel.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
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

const currentYear = new Date().getFullYear();
const yearOptions = Array.from({ length: 26 }, (_, index) => currentYear + 1 - index);
function openTransfer(member) {
    const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[char]));

    const yearOptionsHtml = yearOptions
        .map((year) => `<option value="${year}" ${year === currentYear ? 'selected' : ''}>${year}</option>`)
        .join('');

    Swal.fire({
        title: 'Jadikan alumni',
        html: `
            <p style="margin:0 0 12px;font-size:13px;color:#5c5446">
                <strong style="color:#1c1915">${escape(member.name)}</strong><br>
                ${escape(member.nis_nip || member.username)}
            </p>
            <label style="display:block;margin-bottom:4px;text-align:left;font-size:12px;font-weight:500;color:#453f34">Tahun lulus</label>
            <select id="swal-year" class="swal2-select" style="width:100%;margin:0 0 12px">${yearOptionsHtml}</select>
            <label style="display:block;margin-bottom:4px;text-align:left;font-size:12px;font-weight:500;color:#453f34">Catatan (opsional)</label>
            <textarea id="swal-notes" class="swal2-textarea" placeholder="cth. lulus 2026" style="width:100%;margin:0"></textarea>
            <p style="margin:12px 0 0;text-align:left;font-size:11px;line-height:1.6;color:#7b7262">
                Akun login dihapus permanen. Riwayat pinjaman dan denda tetap tersimpan dan dapat dibuka di halaman alumni.
            </p>`,
        showCancelButton: true,
        confirmButtonText: 'Pindahkan',
        cancelButtonText: 'Batal',
        focusConfirm: false,
        reverseButtons: true,
        confirmButtonColor: '#223f37',
        cancelButtonColor: '#7b7262',
        preConfirm: () => ({
            graduation_year: Number(document.getElementById('swal-year').value),
            notes: document.getElementById('swal-notes').value,
        }),
    }).then((result) => {
        if (! result.isConfirmed) {
            return;
        }

        submitAlumniTransfer((confirmed, onError) => {
            router.post(route('alumni.transfer', member.id), {
                ...result.value,
                confirm_outstanding: confirmed,
            }, { preserveScroll: true, onError });
        });
    });
}
const classOptions = computed(() => props.classrooms.map((classroom) => ({ value: classroom.id, label: classroom.name })));

const roleBadges = {
    admin: 'danger',
    pustakawan: 'info',
    guru: 'warning',
    siswa: 'neutral',
};

function applyFilter() {
    router.get(route('members.index'), cleanParams(filters), { preserveState: true, replace: true });
}

async function resetPassword(member) {
    const confirmed = await confirmAction({
        title: 'Reset kata sandi?',
        text: `Kata sandi ${member.name} akan direset ke NIS/NIP.`,
        confirmButtonText: 'Reset',
        icon: 'question',
    });

    if (confirmed) {
        router.post(route('members.reset-password', member.id), {}, { preserveScroll: true });
    }
}

function toggleActive(member) {
    router.patch(route('members.toggle-active', member.id), {}, { preserveScroll: true });
}

async function destroy(member) {
    const confirmed = await confirmAction({
        title: 'Hapus anggota?',
        text: `${member.name} akan dihapus.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('members.destroy', member.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Anggota">
        <PageHeader title="Anggota"
                    description="Akun siswa dan guru. Kata sandi awal memakai NIS/NIP dan wajib diganti saat login pertama.">
            <template #actions>
                <Button :href="route('print.cards')" variant="secondary">Cetak kartu</Button>
                <Button :href="route('members.create')">Tambah anggota</Button>
            </template>
        </PageHeader>

        <div class="space-y-5">
            <ImportPanel title="Impor anggota dari Excel / CSV"
                         :preview-url="route('members.import.preview')"
                         :import-url="route('members.import')"
                         :template-url="route('members.import.template')"
                         noun="anggota">
                <template #help>
                    <p class="text-sm leading-relaxed text-slate-600">
                        Baris pertama harus berisi nama kolom (format Excel .xlsx / .xls atau CSV). Kolom yang dikenali:
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama, username, nis_nip, role, kelas, jurusan, telepon, email</code>.
                        Hanya <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama</code> dan
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">username</code> yang wajib.
                        Baris contoh berawalan “Contoh:” diabaikan otomatis.
                    </p>
                </template>
            </ImportPanel>

            <Card :padded="false">
                <template #actions>
                    <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                        <Input v-model="filters.q" placeholder="Nama, username, NIS…" aria-label="Cari anggota" class="w-44" />
                        <Select v-model="filters.role" aria-label="Peran" class="w-36">
                            <option value="">Semua peran</option>
                            <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                        </Select>
                        <SearchSelect v-model="filters.class_id" aria-label="Kelas" :options="classOptions"
                                      placeholder="Semua kelas" search-placeholder="Cari kelas…" class="w-40" />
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
                                    <p class="font-medium text-slate-800"><ResourceLink kind="person" :record="member" /></p>
                                    <p class="text-xs text-slate-500">{{ member.username }}</p>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ member.nis_nip || '—' }}</td>
                                <td class="px-5 py-3">
                                    <Badge :variant="roleBadges[member.role] ?? 'neutral'">{{ member.role_label }}</Badge>
                                </td>
                                <td class="px-5 py-3 text-slate-600"><ResourceLink v-if="member.classroom" kind="classroom" :record="member.classroom" /><ResourceLink v-else kind="major" :record="member.major" :label="member.major?.code" /></td>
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
                                                    @click="openTransfer(member)">Jadikan alumni</button>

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
