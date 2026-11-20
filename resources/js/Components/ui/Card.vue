<script setup>
defineProps({
    title: { type: String, default: null },
    description: { type: String, default: null },
    padded: { type: Boolean, default: true },
});
</script>

<template>
    <section class="overflow-hidden rounded-2xl border border-slate-200/90 bg-parchment shadow-[0_1px_2px_rgba(28,25,21,0.05)]">
        <header v-if="title || $slots.actions" class="flex flex-wrap items-start justify-between gap-x-5 gap-y-3 border-b border-slate-200/80 px-6 py-4">
            <div class="min-w-24 flex-1">
                <h2 v-if="title" class="font-display text-[19px] leading-snug font-medium text-slate-900">{{ title }}</h2>
                <p v-if="description" class="mt-1 text-[13px] leading-relaxed text-slate-500">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="max-w-full"><slot name="actions" /></div>
        </header>

        <div :class="padded ? 'p-6' : ''">
            <slot />
        </div>
    </section>
</template>
