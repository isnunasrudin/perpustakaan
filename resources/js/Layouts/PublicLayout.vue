<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/ui/Icon.vue';

defineProps({
    title: { type: String, default: null },
});

const page = usePage();
const app = computed(() => page.props.app ?? { name: 'SIP Perpus', school: '', academicYear: '' });
const user = computed(() => page.props.auth?.user ?? null);

const homeUrl = computed(() => {
    if (! user.value) {
        return route('login');
    }

    return ['admin', 'pustakawan'].includes(user.value.role) ? route('dashboard') : route('my.loans');
});

const homeLabel = computed(() => {
    if (! user.value) {
        return 'Masuk';
    }

    return ['admin', 'pustakawan'].includes(user.value.role) ? 'Buka aplikasi' : 'Riwayat saya';
});
</script>

<template>
    <Head :title="title" />

    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-800 focus:px-4 focus:py-2 focus:text-sm focus:text-white">
        Lewati ke konten
    </a>

    <div class="min-h-screen bg-canvas">
        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-canvas/85 backdrop-blur">
            <div class="mx-auto flex h-[68px] max-w-6xl items-center gap-4 px-4 sm:px-6 lg:px-8">
                <Link :href="route('catalog.index')" class="flex min-w-0 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-900 text-accent-200 shadow-sm">
                        <Icon name="book" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="font-display block truncate text-[17px] leading-tight text-slate-900">SIP Perpustakaan</span>
                        <span class="block truncate text-[11px] font-medium tracking-[0.14em] text-slate-600 uppercase">{{ app.school }}</span>
                    </span>
                </Link>

                <nav class="ml-auto hidden items-center gap-1 text-sm sm:flex" aria-label="Navigasi katalog">
                    <Link :href="route('catalog.index')"
                          :class="[
                              'rounded-full px-3.5 py-2 transition',
                              page.component === 'Catalog/Index'
                                  ? 'bg-brand-50 font-medium text-brand-800'
                                  : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                          ]">
                        Katalog
                    </Link>
                    <Link v-if="user && ! ['admin', 'pustakawan'].includes(user.role)" :href="route('my.loans')"
                          class="rounded-full px-3.5 py-2 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                        Riwayat saya
                    </Link>
                </nav>

                <Link :href="homeUrl"
                      class="ml-auto inline-flex h-9 shrink-0 items-center gap-1.5 rounded-full bg-brand-800 px-4 text-[13px] font-medium text-parchment transition hover:bg-brand-900 sm:ml-2">
                    {{ homeLabel }}
                    <Icon name="arrow-right" class="size-3.5" />
                </Link>
            </div>
        </header>

        <main id="main" class="mx-auto w-full max-w-6xl px-4 py-9 sm:px-6 lg:px-8 lg:py-12">
            <slot />
        </main>

        <footer class="border-t border-slate-200/70">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-1.5 px-4 py-6 text-center text-xs leading-relaxed tracking-wide text-slate-600 sm:flex-row sm:text-left sm:px-6 lg:px-8">
                <p>{{ app.name }} &middot; {{ app.school }}</p>
                <p>Tahun ajaran {{ app.academicYear }} &middot; Dibuat oleh <span class="font-medium text-slate-700">Isnu Nasrudin</span></p>
            </div>
        </footer>
    </div>
</template>
