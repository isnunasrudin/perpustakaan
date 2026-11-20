<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    href: { type: String, default: null },
    type: { type: String, default: 'button' },
    download: { type: Boolean, default: false },
});

const variants = {
    primary: 'bg-brand-800 text-parchment shadow-sm hover:bg-brand-900 active:bg-brand-950',
    secondary: 'border border-slate-300 bg-parchment text-slate-700 hover:border-slate-400 hover:bg-slate-50',
    ghost: 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
    danger: 'bg-rose-600 text-white shadow-sm hover:bg-rose-700',
    subtle: 'bg-brand-50 text-brand-800 ring-1 ring-brand-100 hover:bg-brand-100',
};

const sizes = {
    sm: 'h-9 px-3 text-[13px]',
    md: 'h-10 px-4 text-sm',
    lg: 'h-11 px-5 text-sm',
};

const tag = computed(() => {
    if (! props.href) {
        return 'button';
    }

    return props.download ? 'a' : Link;
});

const classes = computed(() => [
    'inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg font-medium whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-45',
    variants[props.variant] ?? variants.primary,
    sizes[props.size] ?? sizes.md,
]);
</script>

<template>
    <component :is="tag" :href="href ?? undefined" :type="href ? undefined : type"
               :download="download ? '' : undefined" :class="classes">
        <slot />
    </component>
</template>
