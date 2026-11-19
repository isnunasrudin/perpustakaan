<script setup>
defineProps({
    title: { type: String, default: null },
    description: { type: String, default: null },
    padded: { type: Boolean, default: true },
});
</script>

<template>
    <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <header v-if="title || $slots.actions" class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
            <div class="min-w-0">
                <h2 v-if="title" class="text-base font-semibold text-slate-900">{{ title }}</h2>
                <p v-if="description" class="mt-0.5 text-sm text-slate-500">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="shrink-0"><slot name="actions" /></div>
        </header>

        <div :class="padded ? 'p-5' : ''">
            <slot />
        </div>
    </section>
</template>
