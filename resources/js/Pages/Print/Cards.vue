<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { computed, reactive } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    cards: { type: Object, required: true },
    classrooms: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const classOptions = computed(() => props.classrooms.map((classroom) => ({ value: classroom.id, label: classroom.name })));

const page = usePage();
const app = computed(() => page.props.app ?? {});

const filters = reactive({
    role: props.filters.role ?? 'siswa',
    class_id: props.filters.class_id ?? '',
});

function apply() {
    router.get(
        route('print.cards'),
        cleanParams({ role: filters.role, class_id: filters.class_id }),
        { preserveState: true, replace: true },
    );
}

function print() {
    window.print();
}
</script>

<template>
    <AppLayout title="Cetak kartu anggota">
        <div class="no-print">
            <PageHeader title="Cetak kartu anggota"
                        description="Kartu berukuran 85×54 mm, dua kolom per halaman A4. Gunakan tombol Cetak lalu pilih printer/PDF.">
                <template #actions>
                    <Button :href="route('members.index')" variant="secondary">Daftar anggota</Button>
                    <Button :disabled="cards.data.length === 0" @click="print">Cetak halaman ini</Button>
                </template>
            </PageHeader>

            <Card class="mb-5">
                <form class="grid items-end gap-3 sm:grid-cols-3" @submit.prevent="apply">
                    <Select v-model="filters.role" name="role" label="Jenis anggota">
                        <option value="siswa">Siswa</option>
                        <option value="guru">Guru / Karyawan</option>
                    </Select>

                    <SearchSelect v-model="filters.class_id" name="class_id" label="Kelas" :options="classOptions"
                                  placeholder="Semua kelas" search-placeholder="Cari kelas…" />

                    <div><Button type="submit">Tampilkan</Button></div>
                </form>

                <p class="mt-3 text-xs text-slate-500">
                    {{ cards.from ?? 0 }}–{{ cards.to ?? 0 }} dari {{ cards.total }} kartu anggota.
                </p>
                <div class="mt-3"><Pagination :links="cards.links" /></div>
            </Card>
        </div>

        <div class="print-grid print-grid--cards grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div v-for="card in cards.data" :key="card.id"
                 class="print-card flex w-full max-w-[85mm] flex-col justify-between overflow-hidden rounded-xl border border-slate-300 bg-white p-4"
                 style="height: 54mm">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Kartu anggota perpustakaan</p>
                        <p class="truncate text-xs font-semibold text-slate-900">{{ app.school }}</p>
                    </div>
                    <span class="flex size-7 shrink-0 items-center justify-center rounded bg-brand-900 text-[9px] font-bold text-white">SIP</span>
                </div>

                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900"><ResourceLink kind="person" :record="card" class="print:text-inherit print:no-underline" /></p>
                    <p class="truncate text-[11px] text-slate-600">
                        {{ card.role_label }}<span v-if="card.classroom"> · <ResourceLink kind="classroom" :record="{ id: card.classroom_id, name: card.classroom }" class="print:text-inherit print:no-underline" /></span>
                    </p>
                </div>

                <div class="barcode" v-html="card.barcode"></div>

                <div class="flex items-end justify-between gap-2 text-[10px] text-slate-500">
                    <span class="font-mono font-semibold text-slate-800">{{ card.code }}</span>
                    <span>TA {{ app.academicYear }}</span>
                </div>
            </div>
        </div>

        <p v-if="cards.data.length === 0" class="no-print rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Tidak ada anggota aktif pada filter ini.
        </p>
    </AppLayout>
</template>
