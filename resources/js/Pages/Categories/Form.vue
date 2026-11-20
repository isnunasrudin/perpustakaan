<script setup>
import { route } from 'ziggy-js';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    category: { type: Object, default: null },
});

const editing = Boolean(props.category);

const form = useForm({
    code: props.category?.code ?? '',
    name: props.category?.name ?? '',
    description: props.category?.description ?? '',
});

function submit() {
    if (editing) {
        form.put(route('categories.update', props.category.id));
    } else {
        form.post(route('categories.store'));
    }
}
</script>

<template>
    <AppLayout :title="editing ? `Ubah kategori — ${category.code}` : 'Tambah kategori'">
        <PageHeader :title="editing ? `Ubah kategori — ${category.code}` : 'Tambah kategori'"
                    description="Gunakan kode DDC tiga digit atau kode praktis seperti FKS/REF." />

        <Card class="max-w-2xl">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-3">
                    <Input v-model="form.code" name="code" label="Kode" :error="form.errors.code" required maxlength="10"
                           placeholder="cth. 600 atau FKS" hint="Dipakai pada kode inventaris." />
                    <Input v-model="form.name" name="name" label="Nama kategori" :error="form.errors.name" required maxlength="100"
                           placeholder="cth. Teknologi dan Ilmu Terapan" class="sm:col-span-2" />
                </div>

                <Input v-model="form.description" name="description" label="Keterangan" :error="form.errors.description" maxlength="255"
                       hint="Opsional, misal cakupan DDC." />

                <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200/80 bg-parchment/95 px-6 py-4 backdrop-blur">
                    <Button :href="route('categories.index')" variant="secondary">Batal</Button>
                    <Button type="submit" :disabled="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan kategori' }}</Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
