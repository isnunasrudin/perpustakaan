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
const errorList = computed(() => Object.values(page.props.errors ?? {}).flat());
const importErrors = computed(() => flash.value.import_errors ?? []);

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <Head :title="title" />

    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-sm focus:text-white">
        Lewati ke konten
    </a>

    <div class="lg:flex">
        <!-- Overlay sidebar (layar kecil) -->
        <div class="contents">
            <div v-show="shell.open" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="shell.open = false"></div>
        </div>

        <!-- Sidebar -->
        <div class="contents">
            <aside :class="shell.open ? 'translate-x-0' : '-translate-x-full'"
                   class="app-sidebar fixed inset-y-0 left-0 z-40 flex w-72 flex-col bg-brand-900 text-brand-100 transition-transform duration-200 lg:static lg:translate-x-0">
                <div class="flex items-center gap-3 px-5 py-5">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-white/10 text-sm font-bold text-white ring-1 ring-white/20">
                        SIP
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white">{{ app.name }}</p>
                        <p class="truncate text-xs text-brand-300">{{ app.school }}</p>
                    </div>
                    <button type="button" class="ml-auto rounded p-1 text-brand-200 hover:bg-white/10 hover:text-white lg:hidden"
                            aria-label="Tutup menu" @click="shell.open = false">
                        <Icon name="close" />
                    </button>
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-6" aria-label="Navigasi utama">
                    <Link v-for="item in nav" :key="item.url" :href="item.url"
                          :aria-current="item.active ? 'page' : undefined"
                          :class="[
                              'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                              item.active ? 'bg-white/10 text-white shadow-sm' : 'text-brand-200 hover:bg-white/5 hover:text-white',
                          ]">
                        <Icon :name="item.icon" class="size-5 shrink-0" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="border-t border-white/10 px-5 py-4 text-xs text-brand-300">
                    <p>Tahun ajaran</p>
                    <p class="font-medium text-brand-100">{{ app.academicYear }}</p>
                </div>
            </aside>
        </div>

        <!-- Konten -->
        <div class="flex min-h-screen w-full flex-col lg:min-w-0">
            <header class="app-header sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                            aria-label="Buka menu" @click="shell.open = true">
                        <Icon name="menu" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <h1 class="truncate text-base font-semibold text-slate-900">{{ title ?? 'Dashboard' }}</h1>
                    </div>

                    <Dropdown v-if="user" width="w-56">
                        <template #trigger="{ toggle }">
                            <button type="button" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-left hover:bg-slate-100"
                                    @click="toggle">
                                <span class="flex size-9 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-800">
                                    {{ user.initials }}
                                </span>
                                <span class="hidden min-w-0 sm:block">
                                    <span class="block truncate text-sm font-medium text-slate-900">{{ user.name }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ user.role_label }}</span>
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

            <main id="main" class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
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

            <footer class="app-footer border-t border-slate-200 px-4 py-4 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
                {{ app.name }} &middot; {{ app.school }}
            </footer>
        </div>
    </div>
</template>
