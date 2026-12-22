<script setup>
import { route } from 'ziggy-js';
import { router } from '@inertiajs/vue3';
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import { confirmAction } from '@/lib/sweetAlert';

const props = defineProps({
    copy: { type: Object, required: true },
    bookId: { type: [Number, String], required: true },
});

async function destroy() {
    const confirmed = await confirmAction({
        title: 'Hapus eksemplar?',
        text: `Eksemplar ${props.copy.inventory_code} akan dihapus.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('copies.destroy', { book: props.bookId, copy: props.copy.id }), { preserveScroll: true });
    }
}
</script>

<template>
    <RowActions>
        <RowAction :href="route('copies.edit', { book: bookId, copy: copy.id })">Ubah data</RowAction>
        <RowAction danger @click="destroy">Hapus</RowAction>
    </RowActions>
</template>
