<script setup>
import { route } from 'ziggy-js';
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Checkbox from '@/Components/ui/Checkbox.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import Select from '@/Components/ui/Select.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    classroom: { type: Object, default: null },
    classrooms: { type: Array, default: () => [] },
    majors: { type: Array, default: () => [] },
});

const editing = Boolean(props.classroom);
const majorOptions = computed(() => props.majors.map((major) => ({ value: major.id, label: major.name })));

const promotionOptions = computed(() => [
    { value: '', label: 'Belum diatur' },
    { value: 'graduate', label: 'Lulus ke alumni' },
    ...props.classrooms.map((classroom) => ({ value: String(classroom.id), label: classroom.name })),
]);

const form = useForm({
    name: props.classroom?.name ?? '',
    grade_level: props.classroom?.grade_level ?? 10,
    major_id: props.classroom?.major_id ?? '',
    is_active: props.classroom?.is_active ?? true,
    promotion: props.classroom?.promotion_action === 'graduate'
        ? 'graduate'
        : String(props.classroom?.promotion_target_id ?? ''),
});

function submit() {
    if (editing) {
        form.put(route('classrooms.update', props.classroom.id));
    } else {
        form.post(route('classrooms.store'));
    }
}
</script>

<template>
    <AppLayout :title="editing ? `Ubah kelas — ${classroom.name}` : 'Tambah kelas'">
        <PageHeader :title="editing ? `Ubah kelas — ${classroom.name}` : 'Tambah kelas'"
                    description="Kelas terdiri dari tingkat, jurusan, dan nomor rombel." />

        <Card class="max-w-2xl">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Input v-model="form.name" name="name" label="Nama kelas" :error="form.errors.name" required maxlength="50"
                           placeholder="cth. X TKJ 1" hint="Gunakan format yang konsisten agar mudah dicari." />

                    <Select v-model="form.grade_level" name="grade_level" label="Tingkat" :error="form.errors.grade_level" required>
                        <option :value="10">Kelas X</option>
                        <option :value="11">Kelas XI</option>
                        <option :value="12">Kelas XII</option>
                    </Select>
                </div>

                <SearchSelect v-model="form.major_id" name="major_id" label="Jurusan" :error="form.errors.major_id" required
                              :options="majorOptions" placeholder="Pilih jurusan…" search-placeholder="Cari jurusan…" />

                <SearchSelect v-model="form.promotion" name="promotion" label="Arah naik kelas"
                              :options="promotionOptions" :error="form.errors.promotion"
                              placeholder="Belum diatur" search-placeholder="Cari kelas tujuan…"
                              hint="Dipakai tombol “Naik Kelas” di daftar kelas. Pilih “Lulus ke alumni” untuk kelas XII." />

                <Checkbox v-model="form.is_active" label="Kelas aktif" :error="form.errors.is_active" />

                <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200/80 bg-parchment/95 px-6 py-4 backdrop-blur">
                    <Button :href="route('classrooms.index')" variant="secondary">Batal</Button>
                    <Button type="submit" :disabled="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan kelas' }}</Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
