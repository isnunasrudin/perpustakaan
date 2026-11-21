<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';
import Icon from '@/Components/ui/Icon.vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({ default: '' });

const props = defineProps({
    options: { type: Array, default: () => [] },
    label: { type: String, default: null },
    error: { type: [String, Array], default: null },
    hint: { type: String, default: null },
    placeholder: { type: String, default: 'Pilih…' },
    searchPlaceholder: { type: String, default: 'Cari…' },
    id: { type: String, default: null },
    required: { type: Boolean, default: false },
    creatable: { type: Boolean, default: false },
    createLabel: { type: String, default: 'Gunakan' },
    limit: { type: Number, default: 100 },
    teleport: { type: Boolean, default: false },
});

const fallbackId = useId();
const fieldId = computed(() => props.id ?? `combobox-${fallbackId}`);
const listId = computed(() => `${fieldId.value}-listbox`);
const errorText = computed(() => (Array.isArray(props.error) ? props.error[0] : props.error));

const normalized = computed(() =>
    props.options.map((option) =>
        typeof option === 'object' && option !== null
            ? { value: option.value, label: String(option.label ?? option.value ?? '') }
            : { value: option, label: String(option) },
    ),
);

const selectedLabel = computed(() => {
    const match = normalized.value.find((option) => String(option.value) === String(model.value));

    if (match) {
        return match.label;
    }

    return props.creatable && model.value ? String(model.value) : '';
});

const open = ref(false);
const query = ref('');
const activeIndex = ref(-1);
const root = ref(null);
const input = ref(null);
const menu = ref(null);
const position = ref({ top: 0, left: 0, width: 0 });

const filtered = computed(() => {
    const term = query.value.trim().toLocaleLowerCase('id-ID');

    if (term === '') {
        return normalized.value;
    }

    return normalized.value.filter((option) => option.label.toLocaleLowerCase('id-ID').includes(term));
});

const displayValue = computed(() => (open.value ? query.value : selectedLabel.value));

const visible = computed(() => filtered.value.slice(0, props.limit));

const canCreate = computed(() => {
    const term = query.value.trim();

    return props.creatable
        && term !== ''
        && !normalized.value.some((option) => option.label.toLocaleLowerCase('id-ID') === term.toLocaleLowerCase('id-ID'));
});

function updatePosition() {
    if (! props.teleport || ! root.value) {
        return;
    }

    const rect = root.value.getBoundingClientRect();
    const width = rect.width;
    const height = menu.value?.offsetHeight ?? 0;
    const gap = 6;
    const margin = 8;

    let top = rect.bottom + gap;

    if (height > 0 && top + height > window.innerHeight - margin) {
        top = Math.max(margin, rect.top - height - gap);
    }

    const left = Math.min(Math.max(rect.left, margin), window.innerWidth - width - margin);

    position.value = { top, left, width };
}

function show() {
    if (open.value) {
        return;
    }

    open.value = true;
    query.value = '';
    activeIndex.value = visible.value.findIndex((option) => String(option.value) === String(model.value));
    nextTick(updatePosition);
}

function hide() {
    open.value = false;
    query.value = '';
    activeIndex.value = -1;
}

function choose(option) {
    model.value = option.value;
    hide();
    nextTick(() => input.value?.blur());
}

function chooseCustom() {
    if (! canCreate.value) {
        return;
    }

    model.value = query.value.trim();
    hide();
    nextTick(() => input.value?.blur());
}

function clear() {
    model.value = '';
    hide();
    nextTick(() => input.value?.focus());
}

function onInput(event) {
    query.value = event.target.value;
    open.value = true;
    activeIndex.value = visible.value.length > 0 ? 0 : -1;
}

function onKeydown(event) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        show();
        activeIndex.value = Math.min(activeIndex.value + 1, visible.value.length - 1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        show();
        activeIndex.value = Math.max(activeIndex.value - 1, 0);
    } else if (event.key === 'Enter') {
        if (open.value && visible.value[activeIndex.value]) {
            event.preventDefault();
            choose(visible.value[activeIndex.value]);
        } else if (open.value && canCreate.value) {
            event.preventDefault();
            chooseCustom();
        }
    } else if (event.key === 'Escape') {
        event.preventDefault();
        hide();
    } else if (event.key === 'Tab') {
        hide();
    }
}

function onFocus() {
    show();
}

function onClickOutside(event) {
    const insideRoot = root.value?.contains(event.target);
    const insideMenu = menu.value?.contains(event.target);

    if (! insideRoot && ! insideMenu) {
        hide();
    }
}

function onViewportChange() {
    if (props.teleport && open.value) {
        hide();
    }
}

watch(
    () => props.options,
    () => {
        if (open.value) {
            activeIndex.value = -1;
        }
    },
);

defineExpose({ focus: () => input.value?.focus() });

watch([open, () => visible.value.length], () => nextTick(updatePosition));

onMounted(() => {
    document.addEventListener('pointerdown', onClickOutside);
    window.addEventListener('resize', onViewportChange);
    document.addEventListener('scroll', onViewportChange, true);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onClickOutside);
    window.removeEventListener('resize', onViewportChange);
    document.removeEventListener('scroll', onViewportChange, true);
});
</script>

<template>
    <div ref="root" class="relative">
        <label v-if="label" :for="fieldId" class="mb-1.5 block text-[13px] font-medium text-slate-700">
            {{ label }}<span v-if="required" class="text-rose-500"> *</span>
        </label>

        <div class="relative">
            <input :id="fieldId" ref="input" type="text" role="combobox" autocomplete="off"
                   :value="displayValue" :placeholder="open ? searchPlaceholder : (selectedLabel || placeholder)"
                   :aria-expanded="open" :aria-controls="listId" :aria-activedescendant="open && activeIndex >= 0 && filtered[activeIndex] ? `${listId}-${activeIndex}` : undefined"
                   :class="[
                       'h-11 w-full rounded-lg border bg-white pr-10 pl-3.5 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus-visible:outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-500/15 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400',
                       errorText ? 'border-rose-400' : 'border-slate-300 hover:border-slate-400',
                   ]"
                   v-bind="$attrs" @focus="onFocus" @input="onInput" @keydown="onKeydown">

            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-slate-400">
                <Icon name="chevron-down" :class="['size-4 transition-transform duration-200', open ? 'rotate-180 text-brand-600' : '']" />
            </span>

            <button v-if="model && !open" type="button"
                    class="absolute inset-y-0 right-8 flex items-center px-1 text-slate-400 transition hover:text-slate-700"
                    aria-label="Kosongkan pilihan" @click="clear">
                <Icon name="close" class="size-3.5" />
            </button>
        </div>

        <Teleport to="body" :disabled="! teleport">
            <div v-if="open" ref="menu"
                 :style="teleport ? { position: 'fixed', top: `${position.top}px`, left: `${position.left}px`, width: `${position.width}px`, zIndex: 60 } : undefined"
                 :class="[
                     'overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_18px_40px_-20px_rgba(28,25,21,0.35)]',
                     teleport ? 'fixed' : 'absolute z-30 mt-2 w-full',
                 ]">
            <ul :id="listId" role="listbox" class="max-h-64 overflow-y-auto p-1.5">
                <li v-if="filtered.length === 0" class="px-3 py-3 text-[13px] text-slate-500">
                    Tidak ada pilihan yang cocok.
                </li>

                <li v-if="canCreate" role="option" :aria-selected="false"
                    class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-[13px] font-medium text-brand-800 transition hover:bg-brand-50"
                    @pointerdown.prevent="chooseCustom">
                    <span class="flex size-5 items-center justify-center rounded-full bg-brand-100 text-brand-700">+</span>
                    {{ createLabel }} “{{ query.trim() }}”
                </li>

                <li v-for="(option, index) in visible" :id="`${listId}-${index}`" :key="`${option.value}-${index}`"
                    role="option" :aria-selected="String(option.value) === String(model)"
                    :class="[
                        'flex cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 text-[13px] transition',
                        index === activeIndex ? 'bg-brand-50 text-brand-900' : 'text-slate-700 hover:bg-slate-50',
                    ]"
                    @pointerdown.prevent="choose(option)" @pointermove="activeIndex = index">
                    <span class="truncate">{{ option.label }}</span>
                    <Icon v-if="String(option.value) === String(model)" name="check" class="size-4 shrink-0 text-brand-600" />
                </li>
            </ul>

            <p v-if="filtered.length > visible.length" class="border-t border-slate-100 px-3 py-2 text-[11px] text-slate-500">
                Menampilkan {{ visible.length }} dari {{ filtered.length }} — ketik untuk mempersempit.
            </p>
            </div>
        </Teleport>

        <p v-if="hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ hint }}</p>
        <p v-if="errorText" class="mt-1.5 text-[13px] text-rose-600">{{ errorText }}</p>
    </div>
</template>
