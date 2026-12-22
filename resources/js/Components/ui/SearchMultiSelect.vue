<script setup>
import { computed, nextTick, ref, useId } from 'vue';
import SearchDropdown from '@/Components/ui/SearchDropdown.vue';
import { scrollSearchOption } from '@/lib/searchDropdown';
import Icon from '@/Components/ui/Icon.vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({ type: Array, default: () => [] });

const props = defineProps({
    options: { type: Array, default: () => [] },
    label: { type: String, default: null },
    error: { type: [String, Array], default: null },
    hint: { type: String, default: null },
    placeholder: { type: String, default: 'Ketik atau pilih…' },
    searchPlaceholder: { type: String, default: 'Cari atau ketik nama baru…' },
    id: { type: String, default: null },
    allowCreate: { type: Boolean, default: true },
    limit: { type: Number, default: 100 },
});

const fallbackId = useId();
const fieldId = computed(() => props.id ?? `multiselect-${fallbackId}`);
const listId = computed(() => `${fieldId.value}-listbox`);
const errorText = computed(() => (Array.isArray(props.error) ? props.error[0] : props.error));

const selected = computed(() => (Array.isArray(model.value) ? model.value : []));
const query = ref('');
const open = ref(false);
const activeIndex = ref(-1);
const root = ref(null);
const anchor = ref(null);
const input = ref(null);

const filtered = computed(() => {
    const term = query.value.trim().toLocaleLowerCase('id-ID');

    return props.options
        .filter((option) => !selected.value.includes(option))
        .filter((option) => term === '' || option.toLocaleLowerCase('id-ID').includes(term));
});

const visible = computed(() => filtered.value.slice(0, props.limit));

const canCreate = computed(() => {
    const term = query.value.trim();

    return props.allowCreate
        && term !== ''
        && !props.options.some((option) => option.toLocaleLowerCase('id-ID') === term.toLocaleLowerCase('id-ID'))
        && !selected.value.some((option) => option.toLocaleLowerCase('id-ID') === term.toLocaleLowerCase('id-ID'));
});

function show() {
    if (open.value) return;

    open.value = true;
    activeIndex.value = visible.value.length > 0 ? 0 : -1;
}

function hide() {
    open.value = false;
    query.value = '';
    activeIndex.value = -1;
}

function add(name) {
    const value = name.trim();

    if (value === '' || selected.value.some((item) => item.toLocaleLowerCase('id-ID') === value.toLocaleLowerCase('id-ID'))) {
        query.value = '';

        return;
    }

    model.value = [...selected.value, value];
    query.value = '';
    open.value = true;
    activeIndex.value = -1;
    nextTick(() => input.value?.focus());
}

function remove(index) {
    model.value = selected.value.filter((_, itemIndex) => itemIndex !== index);
}

function onInput(event) {
    query.value = event.target.value;
    open.value = true;
    activeIndex.value = visible.value.length > 0 ? 0 : -1;
}

function scrollActiveOption() {
    nextTick(() => scrollSearchOption(listId.value, activeIndex.value));
}

function onKeydown(event) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        show();
        activeIndex.value = Math.min(activeIndex.value + 1, visible.value.length - 1);
        scrollActiveOption();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex.value = visible.value.length ? Math.max(activeIndex.value - 1, 0) : -1;
        scrollActiveOption();
    } else if (event.key === 'Enter') {
        event.preventDefault();

        if (open.value && visible.value[activeIndex.value]) {
            add(visible.value[activeIndex.value]);
        } else if (canCreate.value) {
            add(query.value);
        }
    } else if (event.key === 'Backspace' && query.value === '' && selected.value.length > 0) {
        remove(selected.value.length - 1);
    } else if (event.key === 'Escape') {
        hide();
    } else if (event.key === 'Tab') {
        hide();
    }
}

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div ref="root" class="relative">
        <label v-if="label" :for="fieldId" class="mb-1.5 block text-[13px] font-medium text-slate-700">{{ label }}</label>

        <div ref="anchor" :class="[
                 'flex min-h-11 w-full flex-wrap items-center gap-1.5 rounded-lg border bg-white px-2 py-1.5 transition',
                 errorText ? 'border-rose-400' : 'border-slate-300 hover:border-slate-400',
                 open ? 'border-brand-600 ring-4 ring-brand-500/15' : '',
             ]">
            <span v-for="(item, index) in selected" :key="item"
                  class="inline-flex items-center gap-1 rounded-full bg-brand-50 py-0.5 pr-1 pl-2.5 text-xs font-medium text-brand-800 ring-1 ring-brand-200">
                {{ item }}
                <button type="button" class="rounded-full p-0.5 text-brand-500 transition hover:bg-brand-100 hover:text-brand-800"
                        :aria-label="`Hapus ${item}`" @click="remove(index)">
                    <Icon name="close" class="size-3" />
                </button>
            </span>

            <input :id="fieldId" ref="input" type="text" role="combobox" autocomplete="off"
                   :value="query" :placeholder="selected.length ? '' : (open ? searchPlaceholder : placeholder)"
                   :aria-expanded="open" :aria-controls="listId" :aria-activedescendant="open && activeIndex >= 0 && visible[activeIndex] ? `${listId}-${activeIndex}` : undefined"
                   class="min-w-32 flex-1 border-0 bg-transparent p-0 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:outline-none focus-visible:outline-none"
                   v-bind="$attrs" @focus="show" @click="show" @input="onInput" @keydown="onKeydown">

            <span class="flex items-center pr-1 text-slate-400">
                <Icon name="chevron-down" :class="['size-4 transition-transform duration-200', open ? 'rotate-180 text-brand-600' : '']" />
            </span>
        </div>

        <SearchDropdown v-if="open" :anchor="anchor" :root="root" @dismiss="hide">
            <ul :id="listId" role="listbox" class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-1.5">
                <li v-if="canCreate" role="option" :aria-selected="false"
                    class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-[13px] font-medium text-brand-800 transition hover:bg-brand-50"
                    @mousedown.prevent @click="add(query)">
                    <span class="flex size-5 items-center justify-center rounded-full bg-brand-100 text-brand-700">+</span>
                    Tambah “{{ query.trim() }}”
                </li>

                <li v-if="filtered.length === 0 && !canCreate" class="px-3 py-3 text-[13px] text-slate-500">
                    Tidak ada pilihan yang cocok.
                </li>

                <li v-for="(option, index) in visible" :id="`${listId}-${index}`" :key="option" role="option" :aria-selected="false"
                    :class="[
                        'cursor-pointer rounded-lg px-3 py-2 text-[13px] transition',
                        index === activeIndex ? 'bg-brand-50 text-brand-900' : 'text-slate-700 hover:bg-slate-50',
                    ]"
                    @mousedown.prevent @click="add(option)" @pointermove="activeIndex = index">
                    {{ option }}
                </li>
            </ul>

            <p v-if="filtered.length > visible.length" class="shrink-0 border-t border-slate-100 px-3 py-2 text-[11px] text-slate-500">
                Menampilkan {{ visible.length }} dari {{ filtered.length }} — ketik untuk mempersempit.
            </p>
        </SearchDropdown>

        <p v-if="hint" class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ hint }}</p>
        <p v-if="errorText" class="mt-1.5 text-[13px] text-rose-600">{{ errorText }}</p>
    </div>
</template>
