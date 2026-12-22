<script setup>
import MemberActions from '@/Components/MemberActions.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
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
                                <th class="px-5 py-3 text-right">Tindakan</th>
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
                                    <MemberActions :member="member" />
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
