<script setup>
import { route } from 'ziggy-js';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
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
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { tanggalWaktu } from '@/lib/format';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    logs: { type: Object, required: true },
    users: { type: Array, default: () => [] },
    actions: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const userOptions = computed(() => props.users.map((user) => ({ value: user.id, label: `${user.name} — ${user.username}` })));

const filters = reactive({
    q: props.filters.q ?? '',
    user_id: props.filters.user_id ?? '',
    action: props.filters.action ?? '',
    dari: props.filters.dari ?? '',
    sampai: props.filters.sampai ?? '',
});

const variants = { created: 'success', updated: 'info', deleted: 'danger', restored: 'success', login: 'success', login_failed: 'danger', logout: 'info', access_denied: 'warning', request_failed: 'danger', password_changed: 'success', password_failed: 'danger', command: 'success', command_failed: 'danger', command_started: 'info' };
const actionLabels = computed(() => Object.fromEntries(props.actions.map((action) => [action.value, action.label])));

function apply() {
    router.get(route('logs.index'), cleanParams({ ...filters }), { preserveState: true, replace: true });
}
</script>

<template>
    <AppLayout title="Log aktivitas">
        <PageHeader title="Log aktivitas"
                    description="Riwayat autentikasi, akses, perubahan data, dan operasi sistem." />

        <Card class="mb-5">
            <form class="grid items-end gap-3 md:grid-cols-3 lg:grid-cols-6" @submit.prevent="apply">
                <Input v-model="filters.q" name="q" label="Cari aktivitas" placeholder="Deskripsi, username, rute, IP…" class="lg:col-span-2" />

                <SearchSelect v-model="filters.user_id" name="user_id" label="Pengguna" :options="userOptions"
                              placeholder="Semua pengguna" search-placeholder="Cari pengguna…" />

                <Select v-model="filters.action" name="action" label="Aksi">
                    <option value="">Semua aksi</option>
                    <option v-for="action in actions" :key="action.value" :value="action.value">{{ action.label }}</option>
                </Select>

                <Input v-model="filters.dari" name="dari" type="date" label="Dari" />
                <Input v-model="filters.sampai" name="sampai" type="date" label="Sampai" />

                <div class="lg:col-span-6">
                    <Button type="submit" size="sm">Terapkan</Button>
                </div>
            </form>
        </Card>

        <Card :padded="false">
            <Empty v-if="logs.data.length === 0" title="Belum ada aktivitas"
                   description="Belum ada catatan yang cocok dengan filter ini." />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Aksi</th>
                            <th class="px-5 py-3">Deskripsi</th>
                            <th class="px-5 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ tanggalWaktu(log.created_at) }}</td>
                            <td class="px-5 py-3">
                                <p class="text-slate-800"><ResourceLink v-if="log.user && !log.user.deleted_at" :href="route('users.edit', log.user.id)" :label="log.user.name" /><span v-else>{{ log.user?.name ?? (log.action === 'login_failed' ? 'Percobaan login' : (log.actor_username ? 'Pengguna' : (log.http_method ? 'Tamu' : 'Sistem'))) }}</span></p>
                                <p class="text-xs text-slate-500">{{ log.actor_username ?? log.user?.username ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <Badge :variant="variants[log.action] ?? 'neutral'">
                                    {{ actionLabels[log.action] ?? log.action }}
                                </Badge>
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                {{ log.description }}
                                <p v-if="log.http_method || log.status_code || log.subject_id" class="mt-1 font-mono text-xs text-slate-500">
                                    {{ [log.http_method, log.route_name, log.status_code ? `HTTP ${log.status_code}` : null].filter(Boolean).join(' · ') }}
                                    <ResourceLink v-if="log.subject_id" :href="log.subject_url" :label="` ${log.subject_type?.split('\\').pop() ?? 'Objek'} #${log.subject_id}`" />
                                </p>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ log.ip || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="logs.data.length" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="logs.links" />
            </div>
        </Card>
    </AppLayout>
</template>
