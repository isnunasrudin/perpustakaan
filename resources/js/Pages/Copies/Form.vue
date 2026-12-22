<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import CopyForm from '@/Components/CopyForm.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    book: { type: Object, required: true },
    copy: { type: Object, required: true },
});
</script>

<template>
    <AppLayout :title="`Ubah eksemplar — ${copy.inventory_code}`">
        <PageHeader :title="`Ubah eksemplar — ${copy.inventory_code}`">
            <template #description><ResourceLink kind="book" :record="book" /></template>
            <template #actions>
                <Button :href="route('copies.index', book.id)" variant="secondary">Kembali</Button>
            </template>
        </PageHeader>

        <Card class="max-w-3xl">
            <CopyForm :book="book" :copy="copy" />
        </Card>
    </AppLayout>
</template>
