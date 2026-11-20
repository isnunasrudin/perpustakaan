<script setup>
import Icon from '@/Components/ui/Icon.vue';

defineProps({
    title: { type: String, default: 'Belum ada data' },
    description: { type: String, default: null },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center">
        <div class="mb-1 flex size-12 items-center justify-center rounded-full border border-slate-200 bg-canvas text-slate-400">
            <Icon name="list" class="size-6" />
        </div>

        <p class="font-display text-lg text-slate-800">{{ title }}</p>
        <p v-if="description" class="max-w-sm text-[13px] leading-relaxed text-slate-500">{{ description }}</p>

        <div v-if="$slots.action" class="mt-2"><slot name="action" /></div>
    </div>
</template>
