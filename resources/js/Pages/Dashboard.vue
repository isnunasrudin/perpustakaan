<script setup>
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { computed } from 'vue';
import { route } from 'ziggy-js';
import { usePage } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Badge from '@/Components/ui/Badge.vue';
import ChartPanel from '@/Components/ChartPanel.vue';
import Card from '@/Components/ui/Card.vue';
import Icon from '@/Components/ui/Icon.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { angka, tanggalWaktu } from '@/lib/format';

defineProps({
    stats: { type: Array, default: () => [] },
    charts: { type: Object, default: () => ({}) },
    overdueLoans: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});

const quickLinks = [
    { label: 'Mulai sirkulasi', hint: 'Scan barcode anggota atau eksemplar', href: route('circulation.index'), icon: 'swap' },
    { label: 'Tambah buku', hint: 'Daftarkan judul baru ke katalog', href: route('books.create'), icon: 'book' },
    { label: 'Data anggota', hint: 'Kelola siswa, guru, dan alumni', href: route('members.index'), icon: 'users' },
    { label: 'Laporan', hint: 'Rekap sirkulasi, denda, dan koleksi', href: route('reports.index'), icon: 'chart' },
];
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="space-y-6">
            <section class="relative overflow-hidden rounded-3xl bg-brand-950 px-6 py-8 text-parchment sm:px-9 sm:py-10">
                <div class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full border border-white/[0.06]"></div>
                <div class="pointer-events-none absolute -top-10 -right-4 size-52 rounded-full border border-white/[0.05]"></div>
                <div class="pointer-events-none absolute inset-0"
                     style="background-image: radial-gradient(70% 80% at 0% 0%, rgba(193,132,42,.14), transparent 60%);"></div>

                <div class="relative">
                    <p class="text-[10px] font-semibold tracking-[0.2em] text-accent-300/90 uppercase">{{ tanggalWaktu(new Date()) }}</p>
                    <h1 class="font-display mt-3 text-3xl leading-tight font-medium text-parchment sm:text-[38px]">
                        Selamat datang, {{ user.name }}
                    </h1>
                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-brand-200/90">
                        Anda masuk sebagai {{ user.role_label }}. Ringkasan koleksi dan sirkulasi hari ini tersaji di bawah.
                    </p>

                    <div class="mt-6 flex flex-wrap gap-2">
                        <Button :href="route('circulation.index')" variant="secondary" size="sm">Mulai sirkulasi</Button>
                        <Button :href="route('books.create')" variant="ghost" size="sm" class="!text-parchment hover:!bg-white/10 hover:!text-white">Tambah buku</Button>
                    </div>
                </div>
            </section>

            <section v-if="overdueLoans.length" class="rounded-2xl border border-rose-200/60 bg-[#fdf7f4] p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[13px] font-semibold tracking-wide text-rose-800">
                        {{ overdueLoans.length }}{{ overdueLoans.length === 5 ? '+' : '' }} pinjaman terlambat perlu ditindaklanjuti.
                    </p>
                    <Button :href="route('loans.index', { status: 'terlambat' })" size="sm">Lihat daftar</Button>
                </div>

                <ul class="mt-3 space-y-1 text-sm text-rose-900">
                    <li v-for="loan in overdueLoans" :key="loan.id" class="truncate">
                        <ResourceLink kind="person" :record="loan.borrower" /> — <ResourceLink kind="book" :record="loan.copy?.book" />
                        <span class="font-mono text-xs text-rose-700">(<ResourceLink kind="copy" :record="loan.copy" />)</span>
                    </li>
                </ul>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <a v-for="stat in stats" :key="stat.label" :href="stat.href"
                   class="group rounded-2xl border border-slate-200/90 bg-parchment p-5 shadow-[0_1px_2px_rgba(28,25,21,0.04)] transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-[0_12px_24px_-18px_rgba(28,25,21,0.45)]">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-[10px] font-semibold tracking-[0.16em] text-slate-500 uppercase">{{ stat.label }}</p>
                        <Icon :name="stat.icon" class="size-4 text-slate-400 transition group-hover:text-brand-600" />
                    </div>
                    <p class="font-display mt-4 text-4xl leading-none font-medium tracking-tight text-slate-900">{{ angka(stat.value) }}</p>
                    <p class="mt-2 text-[11px] tracking-wide text-slate-400">{{ stat.hint }}</p>
                </a>
            </section>

            <section class="grid gap-6 lg:grid-cols-3">
                <ChartPanel class="lg:col-span-2" title="Peminjaman 30 hari terakhir"
                            :labels="charts.daily?.labels ?? []" :values="charts.daily?.values ?? []"
                            label="Peminjaman" type="line" />

                <ChartPanel title="Koleksi per kelas DDC" description="Jumlah eksemplar"
                            :labels="charts.categories?.labels ?? []" :values="charts.categories?.values ?? []" :links="charts.categories?.links ?? []"
                            label="Eksemplar" type="doughnut" />
            </section>

            <ChartPanel title="8 buku paling sering dipinjam" description="Sepanjang waktu"
                        :labels="charts.popular?.labels ?? []" :values="charts.popular?.values ?? []" :links="charts.popular?.links ?? []"
                        label="Peminjaman" type="bar" horizontal />

            <div class="grid gap-6 lg:grid-cols-3">
                <Card title="Akses cepat" description="Pekerjaan yang paling sering dilakukan petugas" class="lg:col-span-2" :padded="false">
                    <div class="grid sm:grid-cols-2">
                        <a v-for="link in quickLinks" :key="link.label" :href="link.href"
                           class="group flex items-start gap-3 border-b border-slate-100 px-6 py-4 transition last:border-b-0 hover:bg-slate-50 sm:[&:nth-child(odd)]:border-r">
                            <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                <Icon :name="link.icon" class="size-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-slate-800">{{ link.label }}</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ link.hint }}</span>
                            </span>
                            <Icon name="arrow-right" class="mt-2 size-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-600" />
                        </a>
                    </div>
                </Card>

                <div class="space-y-6 lg:col-span-1">
                    <Card title="Akun Anda">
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
                                <dt class="text-slate-500">Peran</dt>
                                <dd class="text-right"><Badge variant="info">{{ user.role_label }}</Badge></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-500">Login terakhir</dt>
                                <dd class="text-right font-medium text-slate-900">{{ tanggalWaktu(user.last_login_at) }}</dd>
                            </div>
                        </dl>
                    </Card>

                    <Card title="Pintasan" :padded="false">
                        <a :href="route('rules.index')" class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-3.5 text-sm text-slate-700 hover:bg-slate-50">
                            Aturan pinjam <Icon name="arrow-right" class="size-4 text-slate-300" />
                        </a>
                        <a :href="route('settings.index')" class="flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-3.5 text-sm text-slate-700 hover:bg-slate-50">
                            Pengaturan aplikasi <Icon name="arrow-right" class="size-4 text-slate-300" />
                        </a>
                        <a :href="route('logs.index')" class="flex items-center justify-between gap-3 px-6 py-3.5 text-sm text-slate-700 hover:bg-slate-50">
                            Log aktivitas <Icon name="arrow-right" class="size-4 text-slate-300" />
                        </a>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
