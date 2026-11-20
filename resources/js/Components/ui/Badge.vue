<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: { type: String, default: 'neutral' },
});

const variants = {
    neutral: 'bg-slate-100 text-slate-700 ring-slate-200',
    success: 'bg-emerald-50 text-emerald-800 ring-emerald-200/80',
    warning: 'bg-accent-50 text-accent-800 ring-accent-200',
    danger: 'bg-rose-50 text-rose-700 ring-rose-200/80',
    info: 'bg-brand-50 text-brand-800 ring-brand-200/80',
};

const classes = computed(() => [
    'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] leading-none font-medium tracking-wide whitespace-nowrap ring-1 ring-inset',
    variants[props.variant] ?? variants.neutral,
]);
</script>

<template>
    <span :class="classes"><slot /></span>
</template>
