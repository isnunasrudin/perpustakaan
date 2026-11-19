<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({
    align: { type: String, default: 'right' },
    width: { type: String, default: 'w-48' },
});

const open = ref(false);
const root = ref(null);

function toggle() {
    open.value = ! open.value;
}

function close() {
    open.value = false;
}

function onClick(event) {
    if (root.value && ! root.value.contains(event.target)) {
        close();
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        close();
    }
}

onMounted(() => {
    document.addEventListener('click', onClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <slot name="trigger" :open="open" :toggle="toggle" />

        <div v-if="open"
             :class="[
                 'absolute top-full z-20 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white text-left shadow-lg',
                 align === 'right' ? 'right-0' : 'left-0',
                 width,
             ]">
            <slot :close="close" />
        </div>
    </div>
</template>
