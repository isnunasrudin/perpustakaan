<script setup>
import { route } from 'ziggy-js';
import { computed, watch } from 'vue';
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
    member: { type: Object, default: null },
    roles: { type: Array, default: () => [] },
    classrooms: { type: Array, default: () => [] },
    majors: { type: Array, default: () => [] },
});

const editing = Boolean(props.member);

const form = useForm({
    name: props.member?.name ?? '',
    username: props.member?.username ?? '',
    nis_nip: props.member?.nis_nip ?? '',
    phone: props.member?.phone ?? '',
    email: props.member?.email ?? '',
    role: props.member?.role ?? 'siswa',
    class_id: props.member?.class_id ?? '',
    major_id: props.member?.major_id ?? '',
    is_active: props.member?.is_active ?? true,
    password: '',
});

const classOptions = computed(() => props.classrooms.map((classroom) => ({ value: classroom.id, label: classroom.name })));
const majorOptions = computed(() => props.majors.map((major) => ({ value: major.id, label: major.name })));

const isSiswa = computed(() => form.role === 'siswa');
const isGuru = computed(() => form.role === 'guru');

watch(isSiswa, (value) => {
    if (! value) {
        form.class_id = '';
    }
});

function submit() {
    if (editing) {
        form.put(route('members.update', props.member.id));
    } else {
        form.post(route('members.store'));
    }
}
</script>

<template>
    <AppLayout :title="editing ? `Ubah anggota — ${member.name}` : 'Tambah anggota'">
        <PageHeader :title="editing ? `Ubah anggota — ${member.name}` : 'Tambah anggota'"
                    :description="editing ? `Peran saat ini: ${member.role_label}` : 'Buat akun untuk siswa, guru, atau petugas perpustakaan.'" />

        <Card>
            <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
                <div class="space-y-4 lg:col-span-2">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Input v-model="form.name" name="name" label="Nama lengkap" :error="form.errors.name" required maxlength="100" />
                        <Input v-model="form.username" name="username" label="Nama pengguna" :error="form.errors.username" required maxlength="50"
                               hint="Dipakai untuk login, tanpa spasi." />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Input v-model="form.nis_nip" name="nis_nip" label="NIS / NIP" :error="form.errors.nis_nip" maxlength="30" />
                        <Input v-model="form.phone" name="phone" label="Nomor telepon" :error="form.errors.phone" maxlength="20" />
                    </div>

                    <Input v-model="form.email" name="email" type="email" label="Email" :error="form.errors.email" maxlength="255" hint="Opsional." />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Select v-model="form.role" name="role" label="Peran" :error="form.errors.role" required>
                            <option v-for="role in roles" :key="role.value" :value="role.value">{{ role.label }}</option>
                        </Select>

                        <SearchSelect v-if="isSiswa" v-model="form.class_id" name="class_id" label="Kelas" :error="form.errors.class_id"
                                      :options="classOptions" placeholder="Pilih kelas…" search-placeholder="Cari kelas…">
                            <option value="">— pilih kelas —</option>
                            <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">{{ classroom.name }}</option>
                        </SearchSelect>

                        <SearchSelect v-if="isGuru" v-model="form.major_id" name="major_id" label="Jurusan / unit kerja" :error="form.errors.major_id"
                                      :options="majorOptions" placeholder="Pilih jurusan…" search-placeholder="Cari jurusan…">
                            <option value="">— tidak ditentukan —</option>
                            <option v-for="major in majors" :key="major.id" :value="major.id">{{ major.code }} — {{ major.name }}</option>
                        </SearchSelect>
                    </div>

                    <Checkbox v-model="form.is_active" label="Akun aktif (dapat login dan meminjam)" :error="form.errors.is_active" />
                </div>

                <div class="space-y-4">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-sm font-medium text-slate-700">Kata sandi</p>

                        <div class="mt-3">
                            <Input v-model="form.password" name="password" type="password" label="Kata sandi baru" :error="form.errors.password"
                                   autocomplete="new-password" minlength="8"
                                   :hint="editing
                                       ? 'Kosongkan bila tidak ingin mengubah kata sandi.'
                                       : 'Kosongkan untuk memakai NIS/NIP atau nama pengguna sebagai kata sandi awal (wajib diganti saat login).'" />
                        </div>

                        <p v-if="editing" class="mt-2 text-xs text-slate-500">
                            Lupa kata sandi? Gunakan tombol “Reset sandi” pada daftar anggota untuk mengembalikannya ke NIS/NIP.
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 p-4 text-xs text-slate-500">
                        <p class="font-medium text-slate-700">Hak akses</p>
                        <ul class="mt-2 space-y-1">
                            <li><span class="font-medium">Siswa / Guru</span> — katalog dan riwayat pinjam sendiri.</li>
                            <li><span class="font-medium">Pustakawan</span> — kelola master data dan sirkulasi.</li>
                            <li><span class="font-medium">Administrator</span> — seluruh fitur termasuk pengaturan.</li>
                        </ul>
                    </div>
                </div>

                <div class="sticky bottom-0 z-10 -mx-6 -mb-6 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200/80 bg-parchment/95 px-6 py-4 backdrop-blur lg:col-span-3">
                    <Button :href="route('members.index')" variant="secondary">Batal</Button>
                    <Button type="submit" :disabled="form.processing">{{ editing ? 'Simpan perubahan' : 'Simpan anggota' }}</Button>
                </div>
            </form>
        </Card>
    </AppLayout>
</template>
