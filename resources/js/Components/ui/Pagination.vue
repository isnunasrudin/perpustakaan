<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: { type: Array, default: () => [] },
});
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap items-center gap-1" aria-label="Navigasi halaman">
        <template v-for="(link, index) in links" :key="index">
            <Link v-if="link.url" :href="link.url" preserve-scroll
                  :class="[
                      'rounded-lg px-3 py-1.5 text-sm transition',
                      link.active
                          ? 'bg-brand-700 font-medium text-white'
                          : 'text-slate-600 hover:bg-slate-100',
                  ]"
                  v-html="link.label" />
            <span v-else class="cursor-not-allowed rounded-lg px-3 py-1.5 text-sm text-slate-300"
                  v-html="link.label" />
        </template>
    </nav>
</template>
