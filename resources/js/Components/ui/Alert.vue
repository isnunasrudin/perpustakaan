<script setup>
import { computed, ref } from 'vue';
import Icon from '@/Components/ui/Icon.vue';

const props = defineProps({
    variant: { type: String, default: 'info' },
    dismissible: { type: Boolean, default: true },
});

const visible = ref(true);

const variants = {
    info: 'border-brand-200/80 bg-brand-50 text-brand-900',
    success: 'border-emerald-200/80 bg-emerald-50 text-emerald-900',
    warning: 'border-accent-200 bg-accent-50 text-accent-900',
    danger: 'border-rose-200/80 bg-rose-50 text-rose-900',
};

const classes = computed(() => [
    'flex items-start gap-3 rounded-xl border px-4 py-3.5 text-[13px] leading-relaxed',
    variants[props.variant] ?? variants.info,
]);
</script>

<template>
    <div v-if="visible" role="status" :class="classes">
        <div class="min-w-0 flex-1"><slot /></div>

        <button v-if="dismissible" type="button" class="shrink-0 rounded p-0.5 opacity-60 transition hover:opacity-100"
                aria-label="Tutup pemberitahuan" @click="visible = false">
            <Icon name="close" class="size-4" />
        </button>
    </div>
</template>
