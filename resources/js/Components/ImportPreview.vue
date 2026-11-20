<script setup>
import Badge from '@/Components/ui/Badge.vue';

defineProps({
    preview: { type: Object, required: true },
    noun: { type: String, default: 'baris' },
    compact: { type: Boolean, default: false },
});

const status = {
    valid: { variant: 'success', label: 'Siap' },
    skipped: { variant: 'warning', label: 'Dilewati' },
    error: { variant: 'danger', label: 'Gagal' },
};
</script>

<template>
    <div :class="compact ? '' : 'mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white'">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-canvas px-4 py-3">
            <p v-if="! compact" class="mr-auto text-sm font-semibold text-slate-800">Pratinjau impor</p>
            <Badge variant="neutral">{{ preview.summary.total }} {{ noun }}</Badge>
            <Badge variant="success">{{ preview.summary.valid }} siap</Badge>
            <Badge variant="warning">{{ preview.summary.skipped }} dilewati</Badge>
            <Badge variant="danger">{{ preview.summary.error }} gagal</Badge>
        </div>

        <div v-if="preview.rows.length === 0" class="px-4 py-6 text-center text-sm text-slate-500">
            Tidak ada baris data yang dapat dibaca.
        </div>

        <div v-else class="max-h-96 overflow-auto">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 z-10 border-b border-slate-200 bg-parchment text-[10px] font-semibold tracking-[0.12em] text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5">Baris</th>
                        <th class="px-4 py-2.5">Data</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                        <th class="px-4 py-2.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="row in preview.rows" :key="row.line" class="align-top hover:bg-slate-50/60">
                        <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ row.line }}</td>
                        <td class="px-4 py-2.5">
                            <p class="font-medium text-slate-800">{{ row.primary }}</p>
                            <p class="text-xs text-slate-500">{{ row.secondary }}</p>
                            <p class="text-[11px] text-slate-400">{{ row.meta }}</p>
                        </td>
                        <td class="px-4 py-2.5 text-xs leading-relaxed" :class="row.status === 'error' ? 'text-rose-700' : 'text-slate-500'">
                            {{ row.message }}
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            <Badge :variant="status[row.status]?.variant ?? 'neutral'">{{ status[row.status]?.label ?? row.status }}</Badge>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p v-if="preview.truncated" class="border-t border-slate-100 px-4 py-2 text-[11px] text-slate-500">
            Hanya 100 baris pertama yang ditampilkan; baris lainnya tetap diproses saat impor.
        </p>
    </div>
</template>
