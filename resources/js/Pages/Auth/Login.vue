<script setup>
import { route } from 'ziggy-js';
import { useForm, usePage } from '@inertiajs/vue3';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Input from '@/Components/ui/Input.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const page = usePage();

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login.store'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <AuthLayout title="Masuk" heading="Masuk ke akun Anda"
                description="Gunakan nama pengguna, NIS, atau NIP yang terdaftar di perpustakaan.">
        <Alert v-if="page.props.flash?.status" variant="success" class="mb-5">{{ page.props.flash.status }}</Alert>

        <form class="space-y-4" @submit.prevent="submit">
            <Input v-model="form.username" name="username" label="Nama pengguna / NIS / NIP" :error="form.errors.username"
                   required autofocus autocomplete="username" placeholder="cth. admin atau 0051234567" />

            <Input v-model="form.password" name="password" type="password" label="Kata sandi" :error="form.errors.password"
                   required autocomplete="current-password" placeholder="••••••••" />

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input v-model="form.remember" type="checkbox"
                       class="size-4 rounded border-slate-300 accent-brand-700 focus:ring-2 focus:ring-brand-500/40">
                Ingat saya di perangkat ini
            </label>

            <Button type="submit" size="lg" class="w-full" :disabled="form.processing">Masuk</Button>
        </form>

        <p class="mt-6 border-t border-slate-100 pt-4 text-center text-xs text-slate-500">
            Lupa kata sandi? Hubungi petugas perpustakaan untuk melakukan reset.
        </p>
    </AuthLayout>
</template>
