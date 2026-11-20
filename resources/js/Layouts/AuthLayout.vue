<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/ui/Icon.vue';

defineProps({
    title: { type: String, default: null },
    heading: { type: String, default: null },
    description: { type: String, default: null },
});

const page = usePage();
const app = computed(() => page.props.app ?? { name: 'SIP Perpus', school: '', academicYear: '' });

const highlights = [
    'Katalog dan inventaris koleksi',
    'Peminjaman & pengembalian cepat',
    'Denda, laporan, dan riwayat otomatis',
];
</script>

<template>
    <Head :title="title" />

    <div class="grid min-h-screen bg-canvas lg:grid-cols-[1.05fr_1fr]">
        <aside class="relative hidden overflow-hidden bg-brand-950 px-14 py-12 text-brand-100 lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute inset-0 opacity-70"
                 style="background-image: radial-gradient(80% 55% at 10% 0%, rgba(193,132,42,.18), transparent 60%), radial-gradient(70% 60% at 100% 100%, rgba(99,149,130,.16), transparent 65%);"></div>
            <div class="pointer-events-none absolute -top-32 -right-24 size-[26rem] rounded-full border border-white/[0.07]"></div>
            <div class="pointer-events-none absolute -top-20 -right-12 size-[20rem] rounded-full border border-white/[0.05]"></div>

            <div class="relative">
                <div class="flex items-center gap-3">
                    <div class="flex size-11 items-center justify-center rounded-xl bg-accent-400/15 text-accent-200 ring-1 ring-accent-300/25">
                        <Icon name="book" class="size-6" />
                    </div>
                    <div>
                        <p class="font-display text-lg leading-tight text-parchment">SIP Perpustakaan</p>
                        <p class="text-[10px] font-medium tracking-[0.18em] text-brand-300/80 uppercase">{{ app.school }}</p>
                    </div>
                </div>

                <p class="mt-16 text-[11px] font-semibold tracking-[0.22em] text-accent-300/90 uppercase">Ruang baca sekolah</p>
                <h2 class="font-display mt-4 max-w-md text-[42px] leading-[1.1] font-medium text-parchment">
                    Setiap buku punya pembacanya.
                </h2>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-brand-200/90">
                    Kelola koleksi, keanggotaan, dan sirkulasi perpustakaan dalam satu tempat yang tenang dan tertata.
                </p>
            </div>

            <ul class="relative mt-12 space-y-3.5">
                <li v-for="item in highlights" :key="item" class="flex items-center gap-3 text-sm text-brand-100/90">
                    <span class="flex size-6 items-center justify-center rounded-full border border-accent-300/30 bg-accent-400/10 text-accent-200">
                        <Icon name="check" class="size-3.5" />
                    </span>
                    {{ item }}
                </li>
            </ul>

            <div class="relative mt-12 flex items-end justify-between gap-4 border-t border-white/10 pt-5">
                <p class="text-[11px] tracking-wide text-brand-300">Tahun ajaran {{ app.academicYear }}</p>
                <p class="text-[11px] text-brand-400">SMKN 1 Pogalan</p>
            </div>
        </aside>

        <main class="flex items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-[420px]">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="flex size-10 items-center justify-center rounded-xl bg-brand-900 text-accent-200">
                        <Icon name="book" class="size-5" />
                    </div>
                    <div>
                        <p class="font-display text-base leading-tight text-slate-900">{{ app.name }}</p>
                        <p class="text-[11px] tracking-wide text-slate-500">{{ app.school }}</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200/90 bg-parchment p-6 shadow-[0_18px_40px_-24px_rgba(28,25,21,0.35)] sm:p-8">
                    <p class="text-[10px] font-semibold tracking-[0.2em] text-brand-600 uppercase">Masuk</p>
                    <h1 v-if="heading" class="font-display mt-2 text-[32px] leading-[1.15] font-medium tracking-tight text-slate-900">{{ heading }}</h1>
                    <p v-if="description" class="mt-2 text-[13px] leading-relaxed text-slate-500">{{ description }}</p>

                    <div :class="heading ? 'mt-7' : ''">
                        <slot />
                    </div>
                </div>

                <div class="mt-6 space-y-1 text-center text-[11px] tracking-wide text-slate-500">
                    <p>&copy; {{ new Date().getFullYear() }} {{ app.school }}</p>
                    <p>Dibuat oleh <span class="font-medium text-slate-700">Isnu Nasrudin</span></p>
                </div>
            </div>
        </main>
    </div>
</template>
