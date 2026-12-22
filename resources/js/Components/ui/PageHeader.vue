<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
});
</script>

<template>
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="font-display text-[28px] leading-[1.15] font-medium tracking-tight text-slate-900"><slot name="title">{{ title }}</slot></h1>
            <p v-if="description || $slots.description" class="mt-1.5 max-w-2xl text-[13px] leading-relaxed text-slate-500"><slot name="description">{{ description }}</slot></p>
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
