<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';

const props = defineProps({
    status: { type: Number, default: 500 },
});

const messages = {
    403: ['Akses ditolak', 'Anda tidak memiliki izin untuk membuka halaman ini.'],
    404: ['Halaman tidak ditemukan', 'Alamat yang Anda tuju tidak tersedia atau sudah dipindahkan.'],
    419: ['Sesi berakhir', 'Halaman terlalu lama terbuka. Muat ulang lalu coba lagi.'],
    429: ['Terlalu banyak permintaan', 'Mohon tunggu sebentar sebelum mencoba lagi.'],
    500: ['Terjadi kesalahan', 'Sistem mengalami gangguan. Silakan coba beberapa saat lagi.'],
    503: ['Sedang pemeliharaan', 'Aplikasi sedang dalam pemeliharaan. Silakan coba lagi nanti.'],
};

const content = computed(() => messages[props.status] ?? messages[500]);
</script>

<template>
    <AuthLayout :title="content[0]" :heading="content[0]" :description="content[1]">
        <div class="flex flex-col gap-3 sm:flex-row">
            <Button :href="route('home')">Kembali ke beranda</Button>
            <Button variant="secondary" @click="router.reload()">Muat ulang</Button>
        </div>
    </AuthLayout>
</template>
