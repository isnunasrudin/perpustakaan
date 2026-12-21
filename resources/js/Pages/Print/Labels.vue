<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    book: { type: Object, required: true },
    category: { type: Object, default: null },
    labels: { type: Object, required: true },
});

const page = usePage();
const app = computed(() => page.props.app ?? {});

function print() {
    window.print();
}
</script>

<template>
    <AppLayout :title="`Label — ${book.title}`">
        <div class="no-print">
            <PageHeader :title="`Label barcode — ${book.title}`"
                        description="Tiga kolom per halaman A4. Tempel label pada eksemplar fisik sesuai kode inventaris.">
                <template #actions>
                    <Button :href="route('copies.index', book.id)" variant="secondary">Kelola eksemplar</Button>
                    <Button :disabled="labels.data.length === 0" @click="print">Cetak halaman ini</Button>
                </template>
            </PageHeader>

            <div class="mb-5 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600 shadow-sm">
                {{ labels.from ?? 0 }}–{{ labels.to ?? 0 }} dari {{ labels.total }} label ·
                {{ category?.code ?? '—' }} {{ category?.name ?? '' }} ·
                {{ app.school }}
                <div class="mt-3"><Pagination :links="labels.links" /></div>
            </div>
        </div>

        <div class="print-grid print-grid--labels grid grid-cols-2 gap-2 sm:grid-cols-3">
            <div v-for="label in labels.data" :key="label.id"
                 class="print-card rounded-lg border border-slate-300 bg-white px-3 py-2">
                <p class="truncate text-[9px] font-semibold tracking-wide text-slate-500 uppercase">
                    {{ category?.code ?? 'Koleksi' }}<span v-if="book.call_number"> · {{ book.call_number }}</span> · {{ book.gmd_label }} · {{ app.school }}
                </p>
                <p class="line-clamp-2 text-[10px] leading-tight text-slate-700">{{ book.title }}</p>

                <div class="barcode mt-1" v-html="label.barcode"></div>

                <div class="mt-0.5 flex items-center justify-between gap-2 text-[9px] text-slate-600">
                    <span class="font-mono font-semibold text-slate-900">{{ label.code }}</span>
                    <span>{{ label.shelf || '—' }}</span>
                </div>
            </div>
        </div>

        <p v-if="labels.data.length === 0" class="no-print rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Buku ini belum memiliki eksemplar.
        </p>
    </AppLayout>
</template>
