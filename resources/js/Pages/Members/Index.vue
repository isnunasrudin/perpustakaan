<script setup>
import { route } from 'ziggy-js';
import { computed, reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Dropdown from '@/Components/Dropdown.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import ImportPreview from '@/Components/ImportPreview.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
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
const fileInput = ref(null);
const preview = ref(null);
const previewLoading = ref(false);
const previewError = ref('');

const currentYear = new Date().getFullYear();
const yearOptions = Array.from({ length: 26 }, (_, index) => currentYear + 1 - index);
const transferTarget = reactive({ member: null });
const transferForm = useForm({ graduation_year: currentYear, notes: '' });

function openTransfer(member) {
    transferTarget.member = member;
    transferForm.graduation_year = currentYear;
    transferForm.notes = '';
    transferForm.clearErrors();
}

function closeTransfer() {
    transferTarget.member = null;
}

function submitTransfer() {
    transferForm.post(route('alumni.transfer', transferTarget.member.id), {
        preserveScroll: true,
        onSuccess: () => closeTransfer(),
    });
}
const importOpen = reactive({ open: false });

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

function pickFile(event) {
    importForm.file = event.target.files?.[0] ?? null;
    preview.value = null;
    previewError.value = '';
}

async function loadPreview() {
    if (! importForm.file) {
        previewError.value = 'Pilih berkas Excel/CSV terlebih dahulu.';

        return;
    }

    previewLoading.value = true;
    previewError.value = '';

    try {
        const body = new FormData();
        body.append('file', importForm.file);

        const response = await fetch(route('members.import.preview'), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                Accept: 'application/json',
            },
            body,
        });

        if (! response.ok) {
            const data = await response.json().catch(() => null);
            throw new Error(data?.message ?? data?.errors?.file?.[0] ?? 'Gagal membaca berkas.');
        }

        preview.value = await response.json();
    } catch (error) {
        previewError.value = error.message;
    } finally {
        previewLoading.value = false;
    }
}

function submitImport() {
    importForm.post(route('members.import'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            importForm.reset();
            preview.value = null;

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

function resetPassword(member) {
    if (confirm(`Reset kata sandi ${member.name} ke NIS/NIP?`)) {
        router.post(route('members.reset-password', member.id), {}, { preserveScroll: true });
    }
}

function toggleActive(member) {
    router.patch(route('members.toggle-active', member.id), {}, { preserveScroll: true });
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
                    <span class="text-sm font-semibold text-slate-800">Impor anggota dari Excel / CSV</span>
                    <span :class="importOpen.open ? 'rotate-180' : ''" class="transition-transform">
                        <Icon name="chevron-down" class="size-4 text-slate-400" />
                    </span>
                </button>

                <div v-show="importOpen.open" class="border-t border-slate-200 px-5 py-4">
                    <p class="text-sm text-slate-600">
                        Baris pertama harus berisi nama kolom (format Excel .xlsx / .xls atau CSV). Kolom yang dikenali:
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama, username, nis_nip, role, kelas, jurusan, telepon, email</code>.
                        Hanya <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama</code> dan
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">username</code> yang wajib.
                        Baris contoh berawalan “Contoh:” diabaikan otomatis. Maksimal 2.000 baris.
                    </p>

                    <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="submitImport">
                        <div class="min-w-56 flex-1">
                            <label for="member-file" class="block text-sm font-medium text-slate-700">Berkas Excel / CSV</label>
                            <input id="member-file" ref="fileInput" type="file" accept=".csv,.xlsx,.xls,text/csv" @change="pickFile"
                                   class="mt-1.5 block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                            <p v-if="importForm.errors.file" class="mt-1 text-sm text-rose-600">{{ importForm.errors.file }}</p>
                        </div>
                        <Button type="button" variant="secondary" :disabled="previewLoading || ! importForm.file" @click="loadPreview">
                            {{ previewLoading ? 'Membaca…' : 'Pratinjau' }}
                        </Button>
                        <Button type="submit" :disabled="importForm.processing || ! importForm.file">Impor</Button>
                        <Button :href="route('members.import.template')" variant="secondary" download>Unduh template</Button>
                    </form>

                    <p v-if="previewError" class="mt-2 text-sm text-rose-600">{{ previewError }}</p>
                    <ImportPreview v-if="preview" :preview="preview" noun="anggota" />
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

        <div v-if="transferTarget.member" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
             role="dialog" aria-modal="true" aria-labelledby="transfer-title">
            <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-xl">
                <h2 id="transfer-title" class="text-lg font-semibold text-slate-800">Jadikan alumni</h2>
                <p class="mt-1 text-sm text-slate-600">{{ transferTarget.member.name }} · {{ transferTarget.member.nis_nip || transferTarget.member.username }}</p>

                <form class="mt-4 space-y-4" @submit.prevent="submitTransfer">
                    <SearchSelect v-model="transferForm.graduation_year" label="Tahun lulus"
                                  :options="yearOptions" :error="transferForm.errors.graduation_year"
                                  search-placeholder="Cari tahun…" />

                    <Textarea v-model="transferForm.notes" label="Catatan (opsional)"
                              :error="transferForm.errors.notes" rows="2" placeholder="cth. lulus 2026" />

                    <p v-if="transferForm.errors.member" class="text-sm text-rose-600">{{ transferForm.errors.member }}</p>

                    <p class="text-xs text-slate-500">
                        Akun login dihapus permanen. Seluruh riwayat pinjaman dan denda tetap tersimpan
                        dan dapat dibuka di halaman alumni.
                    </p>

                    <div class="flex justify-end gap-2">
                        <Button type="button" variant="secondary" @click="closeTransfer">Batal</Button>
                        <Button type="submit" :disabled="transferForm.processing">Pindahkan</Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
