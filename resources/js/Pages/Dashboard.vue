<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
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

const milestones = [
    { code: 'M0', name: 'Fondasi aplikasi', status: 'selesai' },
    { code: 'M1', name: 'Master data buku & anggota', status: 'selesai' },
    { code: 'M2', name: 'Sirkulasi & denda', status: 'selesai' },
    { code: 'M3', name: 'Dashboard & laporan', status: 'berikutnya' },
    { code: 'M4', name: 'Cetak kartu & katalog publik', status: 'menunggu' },
    { code: 'M5', name: 'Penyempurnaan', status: 'menunggu' },
    { code: 'M6', name: 'Deployment', status: 'menunggu' },
];

const badges = {
    selesai: { variant: 'success', text: 'Selesai' },
    berikutnya: { variant: 'info', text: 'Berikutnya' },
    menunggu: { variant: 'neutral', text: 'Menunggu' },
};
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="space-y-6">
            <section class="overflow-hidden rounded-2xl bg-brand-900 p-6 text-brand-100 shadow-sm sm:p-8">
                <p class="text-sm text-brand-300">{{ tanggalWaktu(new Date()) }}</p>
                <h2 class="mt-1 text-xl font-semibold text-white sm:text-2xl">Selamat datang, {{ user.name }}</h2>
                <p class="mt-2 max-w-2xl text-sm text-brand-200">
                    Anda masuk sebagai {{ user.role_label }}. Statistik di bawah dihitung langsung dari data perpustakaan.
                </p>
            </section>

            <section v-if="overdueLoans.length" class="rounded-xl border border-rose-200 bg-rose-50 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-medium text-rose-800">
                        {{ overdueLoans.length }}{{ overdueLoans.length === 5 ? '+' : '' }} pinjaman terlambat perlu ditindaklanjuti.
                    </p>
                    <Button :href="route('loans.index', { status: 'terlambat' })" size="sm">Lihat daftar</Button>
                </div>

                <ul class="mt-3 space-y-1 text-sm text-rose-900">
                    <li v-for="loan in overdueLoans" :key="loan.id" class="truncate">
                        {{ loan.borrower?.name }} — {{ loan.copy?.book?.title }}
                        <span class="font-mono text-xs text-rose-700">({{ loan.copy?.inventory_code }})</span>
                    </li>
                </ul>
            </section>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <a v-for="stat in stats" :key="stat.label" :href="stat.href"
                   class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-300 hover:shadow">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ stat.label }}</p>
                        <span class="flex size-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <Icon :name="stat.icon" class="size-5" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-semibold tracking-tight text-slate-900">{{ angka(stat.value) }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ stat.hint }}</p>
                </a>
            </section>

            <section class="grid gap-6 lg:grid-cols-3">
                <ChartPanel class="lg:col-span-2" title="Peminjaman 30 hari terakhir"
                            :labels="charts.daily?.labels ?? []" :values="charts.daily?.values ?? []"
                            label="Peminjaman" type="line" />

                <ChartPanel title="Koleksi per kategori" description="Jumlah eksemplar"
                            :labels="charts.categories?.labels ?? []" :values="charts.categories?.values ?? []"
                            label="Eksemplar" type="doughnut" />
            </section>

            <ChartPanel title="8 buku paling sering dipinjam" description="Sepanjang waktu"
                        :labels="charts.popular?.labels ?? []" :values="charts.popular?.values ?? []"
                        label="Peminjaman" type="bar" horizontal />

            <div class="grid gap-6 lg:grid-cols-5">
                <Card title="Status pengembangan" description="Rencana kerja mengikuti plan.md" class="lg:col-span-3">
                    <ol class="divide-y divide-slate-100">
                        <li v-for="milestone in milestones" :key="milestone.code" class="flex items-center gap-3 py-2.5 first:pt-0 last:pb-0">
                            <span class="w-8 shrink-0 text-xs font-semibold text-slate-400">{{ milestone.code }}</span>
                            <span class="flex-1 text-sm text-slate-700">{{ milestone.name }}</span>
                            <Badge :variant="badges[milestone.status].variant">{{ badges[milestone.status].text }}</Badge>
                        </li>
                    </ol>
                </Card>

                <div class="space-y-6 lg:col-span-2">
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

                    <Card title="Langkah berikutnya">
                        <ul class="space-y-2 text-sm text-slate-600">
                            <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span> Bangun laporan sirkulasi &amp; grafik dashboard (M3).</li>
                            <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span> Lengkapi harga eksemplar agar denda kehilangan akurat.</li>
                            <li class="flex gap-2"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-brand-500"></span> Siapkan data jurusan &amp; kelas untuk tahun ajaran ini.</li>
                        </ul>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
