<script setup>
import { route } from 'ziggy-js';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Checkbox from '@/Components/ui/Checkbox.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    major: { type: Object, default: null },
});

const editing = Boolean(props.major);

const form = useForm({
    code: props.major?.code ?? '',
    name: props.major?.name ?? '',
    is_active: props.major?.is_active ?? true,
});

function submit() {
    if (editing) {
        form.put(route('majors.update', props.major.id));
    } else {
        form.post(route('majors.store'));
    }
}
</script>

<template>
    <AppLayout :title="editing ? `Ubah jurusan — ${major.name}` : 'Tambah jurusan'">
        <PageHeader :title="editing ? `Ubah jurusan — ${major.name}` : 'Tambah jurusan'"
                    description="Kode jurusan dipakai sebagai bagian kode inventaris buku." />

        <Card class="max-w-2xl">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Input v-model="form.code" name="code" label="Kode jurusan" :error="form.errors.code" required maxlength="20"
                           placeholder="cth. TKJ" hint="Huruf/angka tanpa spasi, maksimal 20 karakter." />

                    <Input v-model="form.name" name="name" label="Nama jurusan" :error="form.errors.name" required maxlength="100"
                           placeholder="cth. Teknik Komputer dan Jaringan" />
                </div>

                <Checkbox v-model="form.is_active" label="Jurusan aktif (dapat dipilih pada data kelas)" :error="form.errors.is_active" />

                <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200/80 bg-parchment/95 px-6 py-4 backdrop-blur">
                    <Button :href="route('majors.index')" variant="secondary">Batal</Button>
                    <Button type="submit" :disabled="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan jurusan' }}</Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
