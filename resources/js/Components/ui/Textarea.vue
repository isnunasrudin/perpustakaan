<script setup>
import { computed, useId } from 'vue';

defineOptions({ inheritAttrs: false });

const model = defineModel({ default: '' });

const props = defineProps({
    label: { type: String, default: null },
    error: { type: [String, Array], default: null },
    hint: { type: String, default: null },
    rows: { type: [Number, String], default: 4 },
    id: { type: String, default: null },
});

const fallbackId = useId();
const fieldId = computed(() => props.id ?? `field-${fallbackId}`);
const errorText = computed(() => (Array.isArray(props.error) ? props.error[0] : props.error));
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="fieldId" class="block text-[13px] font-medium text-slate-700">{{ label }}</label>

        <textarea v-model="model" :id="fieldId" :rows="rows"
                  :class="[
                      'block w-full rounded-lg border bg-parchment px-3.5 text-sm text-slate-900 transition outline-none placeholder:text-slate-400 focus-visible:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15',
                      errorText ? 'border-rose-400' : 'border-slate-300',
                   'py-2.5',
                  ]"
                  v-bind="$attrs"></textarea>

        <p v-if="hint" class="text-xs leading-relaxed text-slate-500">{{ hint }}</p>
        <p v-if="errorText" class="text-[13px] text-rose-600">{{ errorText }}</p>
    </div>
</template>
