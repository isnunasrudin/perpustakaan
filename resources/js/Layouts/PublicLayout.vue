<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/ui/Icon.vue';

defineProps({
    title: { type: String, default: null },
});

const page = usePage();
const app = computed(() => page.props.app ?? { name: 'SIP Perpus', school: '' });
const user = computed(() => page.props.auth?.user ?? null);

const homeUrl = computed(() => {
    if (! user.value) {
        return route('catalog.index');
    }

    return ['admin', 'pustakawan'].includes(user.value.role) ? route('dashboard') : route('my.loans');
});
</script>

<template>
    <Head :title="title" />

    <a href="#main"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-800 focus:px-4 focus:py-2 focus:text-sm focus:text-white">
        Lewati ke konten
    </a>

    <div class="min-h-screen bg-canvas">
        <header class="border-b border-slate-200/80 bg-parchment/90 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <Link :href="route('catalog.index')" class="flex min-w-0 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-900 text-accent-200">
                        <Icon name="book" class="size-5" />
                    </span>
                    <span class="min-w-0">
                        <span class="font-display block truncate text-base leading-tight text-slate-900">{{ app.name }}</span>
                        <span class="block truncate text-[10px] font-medium tracking-[0.14em] text-slate-500 uppercase">{{ app.school }}</span>
                    </span>
                </Link>

                <nav class="flex shrink-0 items-center gap-2 text-sm">
                    <Link v-if="user" :href="homeUrl"
                          class="inline-flex h-9 items-center rounded-lg bg-brand-800 px-4 text-[13px] font-medium text-parchment transition hover:bg-brand-900">
                        Buka aplikasi
                    </Link>
                    <Link v-else :href="route('login')"
                          class="inline-flex h-9 items-center rounded-lg border border-slate-300 px-4 text-[13px] font-medium text-slate-700 transition hover:bg-slate-50">
                        Masuk
                    </Link>
                </nav>
            </div>
        </header>

        <main id="main" class="mx-auto w-full max-w-7xl px-4 py-9 sm:px-6 lg:px-8">
            <slot />
        </main>

        <footer class="border-t border-slate-200/70 py-6 text-center text-[11px] tracking-wide text-slate-500">
            {{ app.name }} &middot; {{ app.school }}
            <span class="mx-1.5 text-slate-300">/</span>
            Dibuat oleh <span class="font-medium text-slate-700">Isnu Nasrudin</span>
        </footer>
    </div>
</template>
