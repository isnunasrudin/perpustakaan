<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { reactive, computed } from 'vue';
import { router, Link, usePage } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Dropdown from '@/Components/Dropdown.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';
import { confirmAction } from '@/lib/sweetAlert';
import { tanggalWaktu } from '@/lib/format';

const props = defineProps({
    users: { type: Object, required: true },
    roles: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const filters = reactive({
    q: props.filters.q ?? '',
    role: props.filters.role ?? '',
    status: props.filters.status ?? '',
});

const roleBadges = { admin: 'danger', pustakawan: 'info', guru: 'warning', siswa: 'neutral' };

function applyFilter() {
    router.get(route('users.index'), cleanParams(filters), { preserveState: true, replace: true });
}

async function resetPassword(user) {
    const confirmed = await confirmAction({
        title: 'Reset kata sandi?',
        text: user.is_staff
            ? `Kata sandi sementara baru akan dibuat untuk ${user.name}.`
            : `Kata sandi ${user.name} akan direset ke NIS/NIP atau nama pengguna.`,
        confirmButtonText: 'Reset',
        icon: 'question',
    });

    if (confirmed) {
        router.post(route('users.reset-password', user.id), {}, { preserveScroll: true });
    }
}

async function toggleActive(user) {
    const action = user.is_active ? 'Nonaktifkan' : 'Aktifkan';
    const confirmed = await confirmAction({
        title: `${action} akun?`,
        text: user.is_active ? `${user.name} tidak dapat login sampai akun diaktifkan kembali.` : `${user.name} dapat login kembali.`,
        confirmButtonText: action,
        danger: user.is_active,
    });

    if (confirmed) {
        router.patch(route('users.toggle-active', user.id), {}, { preserveScroll: true });
    }
}

async function destroy(user) {
    const confirmed = await confirmAction({
        title: 'Hapus akun?',
        text: `Akun ${user.name} akan dihapus. Akun dengan riwayat pinjaman atau denda hanya dapat dinonaktifkan.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('users.destroy', user.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Users">
        <PageHeader title="Users" description="Kelola akun pengguna, peran, dan akses masuk aplikasi.">
            <template #actions>
                <Button :href="route('users.create')">Tambah pengguna</Button>
            </template>
        </PageHeader>

        <Card :padded="false">
            <template #actions>
                <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                    <Input v-model="filters.q" placeholder="Nama, username, email…" aria-label="Cari pengguna" class="w-56" />
                    <Select v-model="filters.role" aria-label="Peran" class="w-40">
                        <option value="">Semua peran</option>
                        <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                    </Select>
                    <Select v-model="filters.status" aria-label="Status" class="w-36">
                        <option value="">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </Select>
                    <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                </form>
            </template>

            <Empty v-if="users.data.length === 0" title="Pengguna tidak ditemukan" description="Ubah filter pencarian atau tambahkan pengguna baru." />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Login terakhir</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="user in users.data" :key="user.id" class="hover:bg-slate-50">
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-800"><ResourceLink :href="route('users.edit', user.id)" :label="user.name" /> <span v-if="user.id === currentUser?.id" class="text-xs font-normal text-slate-500">(Anda)</span></p>
                                <p class="text-xs text-slate-500">{{ user.username }}<template v-if="user.email"> · {{ user.email }}</template></p>
                            </td>
                            <td class="px-5 py-3"><Badge :variant="roleBadges[user.role] ?? 'neutral'">{{ user.role_label }}</Badge></td>
                            <td class="px-5 py-3">
                                <Badge :variant="user.is_active ? 'success' : 'neutral'">{{ user.is_active ? 'Aktif' : 'Nonaktif' }}</Badge>
                                <p v-if="user.must_change_password" class="mt-1 text-xs text-slate-500">Wajib ganti sandi</p>
                            </td>
                            <td class="px-5 py-3 whitespace-nowrap text-slate-600">{{ tanggalWaktu(user.last_login_at) }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end">
                                    <Dropdown width="w-48">
                                        <template #trigger="{ toggle }"><Button variant="ghost" size="sm" @click="toggle">Tindakan</Button></template>
                                        <Link :href="route('users.edit', user.id)" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Ubah data</Link>
                                        <template v-if="user.id !== currentUser?.id">
                                            <button type="button" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50" @click="resetPassword(user)">Reset sandi</button>
                                            <button type="button" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50" @click="toggleActive(user)">{{ user.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                            <button type="button" class="block w-full border-t border-slate-100 px-4 py-2 text-left text-sm text-rose-600 hover:bg-rose-50" @click="destroy(user)">Hapus</button>
                                        </template>
                                    </Dropdown>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="users.data.length" class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3">
                <p class="text-xs text-slate-500">{{ users.from }}–{{ users.to }} dari {{ users.total }} pengguna</p>
                <Pagination :links="users.links" />
            </div>
        </Card>
    </AppLayout>
</template>
