<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
});
</script>

<template>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">{{ title }}</h2>
            <p v-if="description" class="mt-1 max-w-2xl text-sm text-slate-500">{{ description }}</p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
