<script setup>
import Icon from '@/Components/ui/Icon.vue';

defineProps({
    title: { type: String, default: 'Belum ada data' },
    description: { type: String, default: null },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center">
        <div class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
            <Icon name="list" class="size-6" />
        </div>

        <p class="text-sm font-medium text-slate-700">{{ title }}</p>
        <p v-if="description" class="max-w-sm text-sm text-slate-500">{{ description }}</p>

        <div v-if="$slots.action" class="mt-2"><slot name="action" /></div>
    </div>
</template>
