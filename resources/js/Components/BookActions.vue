<script setup>
import { route } from 'ziggy-js';
import { router } from '@inertiajs/vue3';
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import { confirmAction } from '@/lib/sweetAlert';

const props = defineProps({
    book: { type: Object, required: true },
    showDetail: { type: Boolean, default: true },
});

async function destroy() {
    const confirmed = await confirmAction({
        title: 'Hapus buku?',
        text: `"${props.book.title}" akan dihapus dari katalog.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('books.destroy', props.book.id), { preserveScroll: true });
    }
}
</script>

<template>
    <RowActions>
        <RowAction v-if="showDetail" :href="route('books.show', book.id)">Lihat detail</RowAction>
        <RowAction :href="route('copies.index', book.id)">Kelola eksemplar</RowAction>
        <RowAction :href="route('books.edit', book.id)">Ubah data</RowAction>
        <RowAction danger @click="destroy">Hapus</RowAction>
    </RowActions>
</template>
