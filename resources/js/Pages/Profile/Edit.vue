<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { tanggalWaktu } from '@/lib/format';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.put(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <AppLayout title="Profil">
        <PageHeader title="Profil" description="Data akun Anda dan pengaturan kata sandi." />

        <div class="grid gap-6 lg:grid-cols-3">
            <Card title="Informasi akun">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Nama</dt>
                        <dd class="text-right font-medium text-slate-900">{{ user.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Nama pengguna</dt>
                        <dd class="text-right font-medium text-slate-900">{{ user.username }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">NIS / NIP</dt>
                        <dd class="text-right font-medium text-slate-900">{{ user.nis_nip || '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Peran</dt>
                        <dd class="text-right"><Badge variant="info">{{ user.role_label }}</Badge></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Kelas / Unit</dt>
                        <dd class="text-right font-medium text-slate-900"><ResourceLink v-if="user.classroom" kind="classroom" :record="{ id: user.classroom_id, name: user.classroom }" /><ResourceLink v-else kind="major" :record="{ id: user.major_id, name: user.major || '—' }" /></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Login terakhir</dt>
                        <dd class="text-right font-medium text-slate-900">{{ tanggalWaktu(user.last_login_at) }}</dd>
                    </div>
                </dl>

                <p class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-500">
                    Perubahan nama, kelas, atau peran dilakukan oleh petugas perpustakaan.
                </p>
            </Card>

            <Card title="Ubah kata sandi" class="lg:col-span-2">
                <div v-if="user.must_change_password"
                     class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Anda masih memakai kata sandi awal. Ganti sekarang agar akun aman dan dapat memakai aplikasi.
                </div>

                <form class="max-w-md space-y-4" @submit.prevent="submit">
                    <Input v-model="form.current_password" name="current_password" type="password" label="Kata sandi saat ini"
                           :error="form.errors.current_password" required autocomplete="current-password" />

                    <Input v-model="form.password" name="password" type="password" label="Kata sandi baru"
                           :error="form.errors.password" required autocomplete="new-password" minlength="8"
                           hint="Minimal 8 karakter." />

                    <Input v-model="form.password_confirmation" name="password_confirmation" type="password" label="Ulangi kata sandi baru"
                           required autocomplete="new-password" />

                    <div class="flex justify-end">
                        <Button type="submit" :disabled="form.processing">Simpan kata sandi</Button>
                    </div>
                </form>
            </Card>
        </div>
    </AppLayout>
</template>
