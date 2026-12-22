<script setup>
import { route } from 'ziggy-js';
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Alert from '@/Components/ui/Alert.vue';
import Badge from '@/Components/ui/Badge.vue';
import Dropdown from '@/Components/Dropdown.vue';
import Icon from '@/Components/ui/Icon.vue';
import { shell } from '@/shell';

defineProps({
    title: { type: String, default: null },
});

const page = usePage();

const app = computed(() => page.props.app ?? { name: 'SIP Perpus', school: '', academicYear: '' });
const nav = computed(() => page.props.nav ?? []);
const user = computed(() => page.props.auth?.user ?? null);
const flash = computed(() => page.props.flash ?? {});
const errorList = computed(() => Object.entries(page.props.errors ?? {})
    .filter(([field]) => field !== 'confirm_outstanding')
    .flatMap(([, messages]) => messages));
const importErrors = computed(() => flash.value.import_errors ?? []);

const today = new Date().toLocaleDateString('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const groupLabels = {
    Ringkasan: ['Dashboard'],
    Koleksi: ['Katalog', 'Buku', 'Jenis koleksi'],
    Keanggotaan: ['Anggota', 'Alumni', 'Jurusan', 'Kelas'],
    Layanan: ['Sirkulasi', 'Pinjaman', 'Denda', 'Laporan', 'Riwayat saya'],
    Sistem: ['Users', 'Aturan pinjam', 'Log aktivitas', 'Pengaturan'],
};

const navGroups = computed(() =>
    Object.entries(groupLabels)
        .map(([label, labels]) => ({
            label,
            items: nav.value.filter((item) => labels.includes(item.label)),
        }))
        .filter((group) => group.items.length > 0),
);

const ungrouped = computed(() => {
    const known = Object.values(groupLabels).flat();

    return nav.value.filter((item) => !known.includes(item.label));
});

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <Head :title="title" />

    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-800 focus:px-4 focus:py-2 focus:text-sm focus:text-white">
        Lewati ke konten
    </a>

    <div class="lg:flex">
        <!-- Overlay sidebar (layar kecil) -->
        <div class="contents">
            <div v-show="shell.open" class="fixed inset-0 z-30 bg-slate-950/40 backdrop-blur-sm lg:hidden" @click="shell.open = false"></div>
        </div>

        <!-- Sidebar -->
        <div class="contents">
            <aside :class="shell.open ? 'translate-x-0' : '-translate-x-full'"
                   class="app-sidebar fixed inset-y-0 left-0 z-40 flex w-72 flex-col bg-brand-950 text-brand-100 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
                <div class="flex items-center gap-3 px-5 pt-6 pb-5">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent-400/15 text-accent-200 ring-1 ring-accent-300/25">
                        <Icon name="book" class="size-6" />
                    </div>
                    <div class="min-w-0">
                        <p class="font-display truncate text-[17px] leading-tight font-medium text-parchment">SIP Perpustakaan</p>
                        <p class="mt-1 truncate text-[10px] font-medium tracking-[0.16em] text-brand-300/80 uppercase">{{ app.school }}</p>
                    </div>
                    <button type="button" class="ml-auto rounded-lg p-1.5 text-brand-200 hover:bg-white/10 hover:text-white lg:hidden"
                            aria-label="Tutup menu" @click="shell.open = false">
                        <Icon name="close" />
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 pb-10" aria-label="Navigasi utama">
                    <template v-for="group in navGroups" :key="group.label">
                        <p class="px-3 pt-3.5 pb-1 text-[10px] font-semibold tracking-[0.18em] text-brand-400/90 uppercase">
                            {{ group.label }}
                        </p>

                        <div class="space-y-0.5">
                            <Link v-for="item in group.items" :key="item.url" :href="item.url"
                                  :aria-current="item.active ? 'page' : undefined"
                                  :class="[
                                      'group relative flex items-center gap-3 rounded-lg px-3 py-1.5 text-[13px] transition',
                                      item.active
                                          ? 'bg-white/[0.08] font-medium text-parchment ring-1 ring-white/10'
                                          : 'text-brand-200/90 hover:bg-white/[0.04] hover:text-white',
                                  ]">
                                <span v-if="item.active" class="absolute left-0 h-4 w-0.5 rounded-full bg-accent-400"></span>
                                <Icon :name="item.icon" :class="['size-[18px] shrink-0', item.active ? 'text-accent-200' : 'text-brand-400']" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </div>
                    </template>

                    <template v-if="ungrouped.length">
                        <p class="px-3 pt-3.5 pb-1 text-[10px] font-semibold tracking-[0.18em] text-brand-400/90 uppercase">Lainnya</p>
                        <div class="space-y-0.5">
                            <Link v-for="item in ungrouped" :key="item.url" :href="item.url"
                                  :aria-current="item.active ? 'page' : undefined"
                                  :class="[
                                      'relative flex items-center gap-3 rounded-lg px-3 py-1.5 text-[13px] transition',
                                      item.active ? 'bg-white/[0.08] font-medium text-parchment' : 'text-brand-200/90 hover:bg-white/[0.04] hover:text-white',
                                  ]">
                                <Icon :name="item.icon" class="size-[18px] shrink-0 text-brand-400" />
                                <span class="truncate">{{ item.label }}</span>
                            </Link>
                        </div>
                    </template>
                </nav>

                <div class="mx-4 mb-4 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-2.5">
                    <p class="text-[10px] font-medium tracking-[0.16em] text-brand-400 uppercase">Tahun ajaran</p>
                    <p class="font-display mt-0.5 text-base text-parchment">{{ app.academicYear }}</p>
                </div>
            </aside>
        </div>

        <!-- Konten -->
        <div class="flex min-h-screen w-full flex-col lg:min-w-0">
            <header class="app-header sticky top-0 z-20 border-b border-slate-200/80 bg-canvas/85 backdrop-blur">
                <div class="flex h-[68px] items-center gap-3 px-4 sm:px-6 lg:px-10">
                    <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                            aria-label="Buka menu" @click="shell.open = true">
                        <Icon name="menu" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] text-slate-500">
                            <span class="text-slate-400">Perpustakaan</span>
                            <span class="mx-1.5 text-slate-300">/</span>
                            <span class="font-medium text-slate-800">{{ title ?? 'Dashboard' }}</span>
                        </p>
                    </div>

                    <p class="mr-2 hidden text-xs text-slate-500 xl:block">{{ today }}</p>

                    <Dropdown v-if="user" width="w-60">
                        <template #trigger="{ toggle }">
                            <button type="button" class="flex items-center gap-2 rounded-full py-1 pr-2 pl-1 text-left transition hover:bg-slate-100"
                                    @click="toggle">
                                <span class="flex size-9 items-center justify-center rounded-full bg-brand-800 text-xs font-semibold text-parchment">
                                    {{ user.initials }}
                                </span>
                                <span class="hidden min-w-0 sm:block">
                                    <span class="block max-w-40 truncate text-sm font-medium text-slate-900">{{ user.name }}</span>
                                    <span class="block truncate text-[11px] text-slate-500">{{ user.role_label }}</span>
                                </span>
                                <Icon name="chevron-down" class="size-4 text-slate-400" />
                            </button>
                        </template>

                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="truncate text-sm font-medium text-slate-900">{{ user.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ user.username }}</p>
                            <div class="mt-2"><Badge variant="info">{{ user.role_label }}</Badge></div>
                        </div>

                        <Link :href="route('profile.edit')"
                              class="flex items-center gap-2 border-t border-slate-100 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50">
                            Profil &amp; kata sandi
                        </Link>

                        <button type="button" @click="logout"
                                class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-slate-700 hover:bg-slate-50">
                            <Icon name="logout" class="size-4 text-slate-400" />
                            Keluar
                        </button>
                    </Dropdown>
                </div>
            </header>

            <main id="main" class="mx-auto w-full max-w-[88rem] flex-1 px-4 py-7 sm:px-6 lg:px-10 lg:py-9">
                <Alert v-if="flash.status" variant="success" class="no-print mb-5">{{ flash.status }}</Alert>

                <Alert v-if="importErrors.length" variant="warning" class="no-print mb-5">
                    <p class="font-medium">Sebagian baris tidak diimpor:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        <li v-for="(error, index) in importErrors" :key="index">{{ error }}</li>
                    </ul>
                </Alert>

                <Alert v-if="errorList.length" variant="danger" class="no-print mb-5">
                    <p class="font-medium">Periksa kembali isian Anda:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        <li v-for="(error, index) in errorList" :key="index">{{ error }}</li>
                    </ul>
                </Alert>

                <slot />
            </main>

            <footer class="app-footer border-t border-slate-200/70 px-4 py-5 text-center text-[11px] tracking-wide text-slate-500 sm:px-6 lg:px-10">
                {{ app.name }} &middot; {{ app.school }} &middot; Tahun ajaran {{ app.academicYear }}
                <span class="mx-1.5 text-slate-300">/</span>
                <span>Dibuat oleh <span class="font-medium text-slate-700">Isnu Nasrudin</span></span>
            </footer>
        </div>
    </div>
</template>
