<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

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
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-brand-700 focus:px-4 focus:py-2 focus:text-sm focus:text-white">
        Lewati ke konten
    </a>

    <div class="min-h-screen bg-slate-50">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <Link :href="route('catalog.index')" class="flex min-w-0 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-900 text-xs font-bold text-white">SIP</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold text-slate-900">{{ app.name }}</span>
                        <span class="block truncate text-xs text-slate-500">{{ app.school }}</span>
                    </span>
                </Link>

                <nav class="flex shrink-0 items-center gap-2 text-sm">
                    <Link v-if="user" :href="homeUrl"
                          class="rounded-lg bg-brand-700 px-3 py-1.5 text-white transition hover:bg-brand-800">
                        Buka aplikasi
                    </Link>
                    <Link v-else :href="route('login')"
                          class="rounded-lg border border-slate-300 px-3 py-1.5 text-slate-700 transition hover:bg-slate-50">
                        Masuk
                    </Link>
                </nav>
            </div>
        </header>

        <main id="main" class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6">
            <slot />
        </main>

        <footer class="border-t border-slate-200 py-6 text-center text-xs text-slate-500">
            {{ app.name }} &middot; {{ app.school }}
        </footer>
    </div>
</template>
