<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

defineProps({
    title: { type: String, default: null },
    heading: { type: String, default: null },
    description: { type: String, default: null },
});

const page = usePage();
const app = computed(() => page.props.app ?? { name: 'SIP Perpus', school: '', academicYear: '' });
</script>

<template>
    <Head :title="title" />

    <div class="grid min-h-screen lg:grid-cols-2">
        <aside class="relative hidden overflow-hidden bg-brand-900 px-12 py-12 text-brand-100 lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-brand-700/40 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-32 -left-24 size-96 rounded-full bg-brand-600/20 blur-3xl"></div>

            <div class="relative">
                <div class="flex size-12 items-center justify-center rounded-xl bg-white/10 text-sm font-bold text-white ring-1 ring-white/20">
                    SIP
                </div>
                <h2 class="mt-6 text-2xl font-semibold text-white">Perpustakaan {{ app.school }}</h2>
                <p class="mt-2 max-w-sm text-sm text-brand-200">
                    Sistem informasi pengelolaan koleksi, keanggotaan, dan sirkulasi peminjaman buku.
                </p>
            </div>

            <ul class="relative space-y-3 text-sm text-brand-200">
                <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-brand-400"></span> Katalog dan inventaris koleksi</li>
                <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-brand-400"></span> Peminjaman &amp; pengembalian cepat</li>
                <li class="flex items-center gap-2"><span class="size-1.5 rounded-full bg-brand-400"></span> Denda dan laporan otomatis</li>
            </ul>

            <p class="relative text-xs text-brand-300">Tahun ajaran {{ app.academicYear }}</p>
        </aside>

        <main class="flex items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <div class="flex size-10 items-center justify-center rounded-lg bg-brand-900 text-xs font-bold text-white">SIP</div>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">{{ app.name }}</p>
                        <p class="text-xs text-slate-500">{{ app.school }}</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <h1 v-if="heading" class="text-xl font-semibold tracking-tight text-slate-900">{{ heading }}</h1>
                    <p v-if="description" class="mt-1.5 text-sm text-slate-500">{{ description }}</p>

                    <div :class="heading ? 'mt-6' : ''">
                        <slot />
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-slate-500">
                    &copy; {{ new Date().getFullYear() }} {{ app.school }}
                </p>
            </div>
        </main>
    </div>
</template>
