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
                      'inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-3 text-[13px] transition',
                      link.active
                          ? 'bg-brand-800 font-medium text-parchment'
                          : 'text-slate-600 hover:bg-slate-100',
                  ]"
                  v-html="link.label" />
            <span v-else class="inline-flex h-9 min-w-9 cursor-not-allowed items-center justify-center rounded-lg px-3 text-[13px] text-slate-300"
                  v-html="link.label" />
        </template>
    </nav>
</template>
