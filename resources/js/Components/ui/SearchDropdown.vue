<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    anchor: { type: Object, required: true },
    root: { type: Object, required: true },
});

const emit = defineEmits(['dismiss']);
const menu = ref(null);
const position = ref({ visibility: 'hidden', maxHeight: '300px' });
let animationFrame = null;
let resizeObserver = null;
let intersectionObserver = null;
let anchorVisible = true;

function updatePosition() {
    const anchor = props.anchor;
    const popup = menu.value;

    if (!anchor || !popup) {
        return;
    }

    const rect = anchor.getBoundingClientRect();
    const viewport = window.visualViewport;
    const margin = 8;
    const gap = 6;
    const viewportLeft = viewport?.offsetLeft ?? 0;
    const viewportTop = viewport?.offsetTop ?? 0;
    const viewportWidth = viewport?.width ?? document.documentElement.clientWidth;
    const viewportHeight = viewport?.height ?? window.innerHeight;
    const viewportRight = viewportLeft + viewportWidth;
    const viewportBottom = viewportTop + viewportHeight;

    const width = Math.min(rect.width, Math.max(0, viewportWidth - margin * 2));
    const left = Math.min(Math.max(rect.left, viewportLeft + margin), viewportRight - width - margin);
    const below = Math.max(0, viewportBottom - margin - rect.bottom - gap);
    const above = Math.max(0, rect.top - gap - viewportTop - margin);

    const list = popup.querySelector('[role="listbox"]');
    const hiddenContent = list ? Math.max(0, list.scrollHeight - list.clientHeight) : 0;
    const desiredHeight = Math.min(300, popup.offsetHeight + hiddenContent);
    const openAbove = below < desiredHeight && above > below;
    const availableHeight = Math.min(300, openAbove ? above : below);
    const height = Math.min(desiredHeight, availableHeight);
    const preferredTop = openAbove ? rect.top - gap - height : rect.bottom + gap;
    const top = Math.max(viewportTop + margin, Math.min(preferredTop, viewportBottom - margin - height));

    const visible = anchorVisible && width > 0 && height > 0
        && rect.bottom > viewportTop && rect.top < viewportBottom
        && rect.right > viewportLeft && rect.left < viewportRight;

    position.value = {
        top: `${top}px`,
        left: `${left}px`,
        width: `${width}px`,
        maxHeight: `${availableHeight}px`,
        visibility: visible ? 'visible' : 'hidden',
    };
}

function schedulePosition(event) {
    if (event?.type === 'scroll' && event.target instanceof Node && menu.value?.contains(event.target)) {
        return;
    }

    if (animationFrame !== null) {
        return;
    }

    animationFrame = window.requestAnimationFrame(() => {
        animationFrame = null;
        updatePosition();
    });
}

function onClickOutside(event) {
    const path = event.composedPath();

    if (path.includes(props.root) || path.includes(menu.value)) {
        return;
    }

    // Browser scrollbars can report the click on the document rather than the scrolled element.
    const rect = menu.value?.getBoundingClientRect();
    if (position.value.visibility === 'visible' && rect && event.clientX >= rect.left && event.clientX <= rect.right
        && event.clientY >= rect.top && event.clientY <= rect.bottom) {
        return;
    }

    if (event.clientX >= document.documentElement.clientWidth || event.clientY >= document.documentElement.clientHeight) {
        return;
    }

    const target = event.target;
    if (target instanceof HTMLElement) {
        const bounds = target.getBoundingClientRect();
        const scrollbarX = target.scrollHeight > target.clientHeight
            && target.offsetWidth > target.clientWidth
            && (event.clientX < bounds.left + target.clientLeft || event.clientX >= bounds.left + target.clientLeft + target.clientWidth);
        const scrollbarY = target.scrollWidth > target.clientWidth
            && target.offsetHeight > target.clientHeight
            && event.clientY >= bounds.top + target.clientTop + target.clientHeight;

        if (scrollbarX || scrollbarY) {
            return;
        }
    }

    emit('dismiss');
}

function onKeydown(event) {
    if (event.key === 'Escape' && !event.defaultPrevented) {
        emit('dismiss');
    }
}

onMounted(() => {
    updatePosition();
    document.addEventListener('click', onClickOutside, true);
    document.addEventListener('keydown', onKeydown);
    window.addEventListener('resize', schedulePosition);
    window.addEventListener('scroll', schedulePosition, true);
    window.visualViewport?.addEventListener('resize', schedulePosition);
    window.visualViewport?.addEventListener('scroll', schedulePosition);

    if (typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(schedulePosition);
        resizeObserver.observe(props.anchor);
        resizeObserver.observe(menu.value);
    }

    if (typeof IntersectionObserver !== 'undefined') {
        intersectionObserver = new IntersectionObserver(([entry]) => {
            anchorVisible = entry.isIntersecting;
            schedulePosition();
        });
        intersectionObserver.observe(props.anchor);
    }
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onClickOutside, true);
    document.removeEventListener('keydown', onKeydown);
    window.removeEventListener('resize', schedulePosition);
    window.removeEventListener('scroll', schedulePosition, true);
    window.visualViewport?.removeEventListener('resize', schedulePosition);
    window.visualViewport?.removeEventListener('scroll', schedulePosition);
    resizeObserver?.disconnect();
    intersectionObserver?.disconnect();

    if (animationFrame !== null) {
        window.cancelAnimationFrame(animationFrame);
    }
});
</script>

<template>
    <Teleport to="body">
        <div ref="menu" :style="position"
             class="fixed z-[70] flex max-h-[300px] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_18px_40px_-20px_rgba(28,25,21,0.35)]">
            <slot />
        </div>
    </Teleport>
</template>
