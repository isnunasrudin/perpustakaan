<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: { type: String, default: null },
    danger: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const tag = computed(() => props.href && !props.disabled ? Link : 'button');
</script>

<template>
    <component :is="tag" :href="href && !disabled ? href : undefined"
               :type="tag === 'button' ? 'button' : undefined" :disabled="disabled || undefined"
               :class="[
                   'block w-full rounded-md px-3 py-2 text-left text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-50',
                   danger ? 'text-rose-600 hover:bg-rose-50' : 'text-slate-700 hover:bg-slate-50',
               ]">
        <slot />
    </component>
</template>
