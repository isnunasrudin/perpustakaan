<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    align: { type: String, default: 'right' },
    width: { type: String, default: 'w-48' },
    closeOnClick: { type: Boolean, default: true },
    focusOnOpen: { type: Boolean, default: false },
});

const open = ref(false);
const root = ref(null);
const menu = ref(null);
const position = ref({ top: 0, left: 0 });

function updatePosition() {
    if (! root.value) {
        return;
    }

    const rect = root.value.getBoundingClientRect();
    const menuWidth = menu.value?.offsetWidth ?? 192;
    const menuHeight = menu.value?.offsetHeight ?? 0;
    const gap = 6;
    const margin = 8;

    let left = props.align === 'right' ? rect.right - menuWidth : rect.left;
    left = Math.min(Math.max(left, margin), window.innerWidth - menuWidth - margin);

    let top = rect.bottom + gap;

    if (menuHeight > 0 && top + menuHeight > window.innerHeight - margin) {
        top = Math.max(margin, rect.top - menuHeight - gap);
    }

    position.value = { top, left };
}

function openMenu(event) {
    open.value = true;
    nextTick(() => {
        updatePosition();

        if (props.focusOnOpen && event?.detail === 0) {
            menu.value?.querySelector('a[href], button:not([disabled]), input:not([disabled])')?.focus({ preventScroll: true });
        }
    });
}

function toggle(event) {
    if (open.value) {
        close();
    } else {
        openMenu(event);
    }
}

function close() {
    open.value = false;
}

function onClick(event) {
    const insideRoot = root.value?.contains(event.target);
    const insideMenu = menu.value?.contains(event.target);

    if (! insideRoot && ! insideMenu) {
        close();
    }
}

function onKeydown(event) {
    if (open.value && event.key === 'Escape') {
        close();
        if (props.focusOnOpen) {
            root.value?.querySelector('button')?.focus({ preventScroll: true });
        }
    }
}

function onViewportChange(event) {
    if (event.type === 'scroll' && event.target instanceof Node && menu.value?.contains(event.target)) {
        return;
    }

    if (open.value) {
        if (event.type === 'resize' || !props.closeOnClick) {
            updatePosition();
        } else {
            close();
        }
    }
}

onMounted(() => {
    document.addEventListener('click', onClick);
    document.addEventListener('keydown', onKeydown);
    window.addEventListener('resize', onViewportChange);
    document.addEventListener('scroll', onViewportChange, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onClick);
    document.removeEventListener('keydown', onKeydown);
    window.removeEventListener('resize', onViewportChange);
    document.removeEventListener('scroll', onViewportChange, true);
});
</script>

<template>
    <div ref="root" class="relative">
        <slot name="trigger" :open="open" :toggle="toggle" />

        <Teleport to="body">
            <div v-if="open" ref="menu"
                 :style="{ position: 'fixed', top: `${position.top}px`, left: `${position.left}px`, zIndex: 50 }"
                 :class="[
                     'max-h-[calc(100dvh-1rem)] max-w-[calc(100vw-1rem)] overflow-y-auto rounded-lg border border-slate-200 bg-white text-left shadow-lg',
                     width,
                 ]"
                 @click="closeOnClick && close()">
                <slot :close="close" />
            </div>
        </Teleport>
    </div>
</template>
