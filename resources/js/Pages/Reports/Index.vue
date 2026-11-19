<script setup>
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { cleanParams } from '@/lib/url';

const props = defineProps({
    jenis: { type: String, required: true },
    label: { type: String, required: true },
    description: { type: String, default: null },
    columns: { type: Array, default: () => [] },
    rows: { type: Array, default: () => [] },
    links: { type: Array, default: () => [] },
    summary: { type: Array, default: () => [] },
    total: { type: Number, default: 0 },
    types: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const filters = reactive({
    jenis: props.filters.jenis ?? 'sirkulasi',
    dari: props.filters.dari ?? '',
    sampai: props.filters.sampai ?? '',
});

const activeType = computed(() => props.types.find((type) => type.value === filters.jenis) ?? props.types[0]);

const isoDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

const monthStart = () => {
    const date = new Date();
    date.setDate(1);

    return isoDate(date);
};

const today = () => isoDate(new Date());

/**
 * Hanya kirim parameter yang berbeda dari nilai default agar URL tetap rapi.
 */
const params = computed(() => {
    const result = {};

    if (filters.jenis !== 'sirkulasi') {
        result.jenis = filters.jenis;
    }

    if (filters.dari !== '' && filters.dari !== monthStart()) {
        result.dari = filters.dari;
    }

    if (filters.sampai !== '' && filters.sampai !== today()) {
        result.sampai = filters.sampai;
    }

    return cleanParams(result);
});

const exportUrl = computed(() => route('reports.export', params.value));
const pdfUrl = computed(() => route('reports.pdf', params.value));

function apply() {
    router.get(route('reports.index'), params.value, { preserveState: true, replace: true });
}

function useThisMonth() {
    filters.dari = monthStart();
    filters.sampai = today();
}
</script>

<template>
    <AppLayout title="Laporan">
        <PageHeader title="Laporan"
                    description="Pilih jenis laporan dan rentang tanggal. Data dapat diunduh sebagai CSV (dibuka di Excel)." />

        <Card class="mb-5">
            <form class="grid items-end gap-4 md:grid-cols-4" @submit.prevent="apply">
                <Select v-model="filters.jenis" name="jenis" label="Jenis laporan">
                    <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                </Select>

                <Input v-model="filters.dari" name="dari" type="date" label="Dari tanggal" />
                <Input v-model="filters.sampai" name="sampai" type="date" label="Sampai tanggal" />

                <div class="flex flex-wrap items-center gap-2">
                    <Button type="submit">Terapkan</Button>
                    <Button variant="secondary" :href="exportUrl">Unduh CSV</Button>
                    <Button variant="secondary" :href="pdfUrl">Unduh PDF</Button>
                </div>
            </form>

            <p class="mt-3 text-xs text-slate-500">{{ activeType?.description }}</p>
        </Card>

        <section v-if="summary.length" class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="item in summary" :key="item.label" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">{{ item.label }}</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ item.value }}</p>
            </div>
        </section>

        <Card :padded="false" :title="label" :description="`${total} baris · rentang ${filters.dari} s/d ${filters.sampai}`">
            <template #actions>
                <Button variant="secondary" size="sm" @click="useThisMonth">Bulan ini</Button>
            </template>

            <Empty v-if="rows.length === 0" title="Tidak ada data"
                   description="Tidak ada catatan pada periode dan jenis laporan ini." />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th v-for="column in columns" :key="column.key" class="whitespace-nowrap px-5 py-3">{{ column.label }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(row, index) in rows" :key="index" class="hover:bg-slate-50">
                            <td v-for="column in columns" :key="column.key" class="whitespace-nowrap px-5 py-3 text-slate-700">
                                {{ row[column.key] }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="links.length > 3" class="border-t border-slate-200 px-5 py-3">
                <Pagination :links="links" />
            </div>
        </Card>
    </AppLayout>
</template>
