<script setup>
import { computed } from 'vue';
import { route } from 'ziggy-js';
import { router } from '@inertiajs/vue3';
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import { confirmAction } from '@/lib/sweetAlert';

const props = defineProps({
    loan: { type: Object, required: true },
    processCopy: { type: Function, default: null },
    onProcessed: { type: Function, default: null },
});

const active = computed(() => props.loan.status === 'dipinjam');
const extensionBlocked = computed(() => props.loan.is_overdue
    || props.loan.max_extensions == null
    || props.loan.extensions_count >= props.loan.max_extensions);

function extend() {
    router.post(route('circulation.extend', props.loan.id), {}, {
        preserveScroll: true,
        onSuccess: () => props.onProcessed?.(),
    });
}

async function markLost() {
    const confirmed = await confirmAction({
        title: 'Tandai eksemplar hilang?',
        text: 'Denda seharga buku akan dibuat dan eksemplar ditandai hilang.',
        confirmButtonText: 'Ya, tandai hilang',
        danger: true,
    });

    if (confirmed) {
        router.post(route('circulation.lost', props.loan.id), { notes: 'Dilaporkan hilang' }, {
            preserveScroll: true,
            onSuccess: () => props.onProcessed?.(),
        });
    }
}
</script>

<template>
    <RowActions>
        <RowAction :href="route('loans.show', loan.id)">Lihat detail</RowAction>
        <template v-if="active">
            <template v-if="loan.copy?.inventory_code">
                <RowAction v-if="processCopy" @click="processCopy(loan.copy.inventory_code)">Proses kembali</RowAction>
                <RowAction v-else :href="route('circulation.copy', { code: loan.copy.inventory_code })">Proses kembali</RowAction>
            </template>
            <RowAction :disabled="extensionBlocked" @click="extend">
                {{ loan.is_overdue ? 'Perpanjang (terlambat)' : extensionBlocked ? 'Batas perpanjangan tercapai' : 'Perpanjang' }}
            </RowAction>
            <RowAction danger @click="markLost">Tandai hilang</RowAction>
        </template>
    </RowActions>
</template>
