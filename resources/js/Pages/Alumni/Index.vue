<script setup>
import { route } from 'ziggy-js';
import { reactive } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { angka, tanggal } from '@/lib/format';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    alumni: { type: Object, required: true },
    classrooms: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({}) },
});

const filters = reactive({
    q: props.filters.q ?? '',
    class_id: props.filters.class_id ?? '',
    year: props.filters.year ?? '',
});

const currentYear = new Date().getFullYear();
const yearOptions = Array.from({ length: 30 }, (_, index) => currentYear + 1 - index);

const bulkForm = useForm({
    class_id: '',
    graduation_year: currentYear,
});

function applyFilter() {
    router.get(route('alumni.index'), cleanParams({ ...filters }), { preserveState: true, replace: true });
}

function transferClass() {
    if (!bulkForm.class_id) {
        return;
    }

    if (confirm('Pindahkan semua siswa pada kelas ini ke alumni? Riwayat pinjaman tetap tersimpan, akun login dihapus.')) {
        bulkForm.post(route('alumni.bulk'), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout title="Alumni">
        <PageHeader title="Alumni"
                    :description="`${angka(summary.total ?? 0)} alumni · ${angka(summary.tahun_ini ?? 0)} tahun ini · ${angka(summary.pinjaman ?? 0)} riwayat pinjaman tersimpan`">
            <template #actions>
                <Button :href="route('members.index')" variant="secondary">Daftar anggota</Button>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <Card title="Daftar alumni" :padded="false">
                    <div class="border-b border-slate-100 px-5 py-3 sm:px-6">
                        <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilter">
                            <Input v-model="filters.q" placeholder="Cari nama / NIS…" aria-label="Cari alumni" class="w-full sm:w-48" />
                            <Select v-model="filters.class_id" aria-label="Kelas" class="w-full sm:w-40">
                                <option value="">Semua kelas</option>
                                <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">{{ classroom.name }}</option>
                            </Select>
                            <Input v-model="filters.year" type="number" placeholder="Tahun lulus" aria-label="Tahun lulus" class="w-full sm:w-32" />
                            <Button type="submit" variant="secondary" size="sm">Terapkan</Button>
                        </form>
                    </div>

                    <Empty v-if="alumni.data.length === 0" title="Belum ada alumni"
                           description="Gunakan aksi “Jadikan alumni” pada daftar anggota atau form transfer kelas di samping." />

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Nama</th>
                                    <th class="px-5 py-3">Kelas</th>
                                    <th class="px-5 py-3">Tahun lulus</th>
                                    <th class="px-5 py-3">Riwayat</th>
                                    <th class="px-5 py-3">Dipindahkan</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="person in alumni.data" :key="person.id" class="hover:bg-slate-50">
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-800">{{ person.name }}</p>
                                        <p class="text-xs text-slate-500">{{ person.nis_nip || person.username || '—' }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ person.classroom?.name || person.classroom_name || '—' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ person.graduation_year || '—' }}</td>
                                    <td class="px-5 py-3">
                                        <Badge :variant="person.loans_count ? 'info' : 'neutral'">{{ angka(person.loans_count) }} pinjaman</Badge>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">{{ person.transferred_at ? tanggal(person.transferred_at) : '—' }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <Button :href="route('alumni.show', person.id)" variant="ghost" size="sm">Riwayat</Button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="alumni.data.length" class="border-t border-slate-200 px-5 py-3">
                        <Pagination :links="alumni.links" />
                    </div>
                </Card>
            </div>

            <Card title="Transfer kelas ke alumni"
                  description="Seluruh siswa pada kelas terpilih dipindahkan sekaligus. Anggota yang masih meminjam akan dilewati.">
                <form class="space-y-4" @submit.prevent="transferClass">
                    <Select v-model="bulkForm.class_id" label="Kelas" :error="bulkForm.errors.class_id" required>
                        <option value="">Pilih kelas…</option>
                        <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">{{ classroom.name }}</option>
                    </Select>

                    <Select v-model="bulkForm.graduation_year" label="Tahun lulus"
                            :error="bulkForm.errors.graduation_year">
                        <option v-for="year in yearOptions" :key="year" :value="year">{{ year }}</option>
                    </Select>

                    <Button type="submit" variant="primary" :disabled="bulkForm.processing">Pindahkan ke alumni</Button>
                    <p class="text-xs text-slate-500">
                        Akun login siswa dihapus permanen, tetapi seluruh riwayat pinjaman dan denda tetap tersimpan
                        dan dapat dibuka di halaman alumni.
                    </p>
                </form>
            </Card>
        </div>
    </AppLayout>
</template>
