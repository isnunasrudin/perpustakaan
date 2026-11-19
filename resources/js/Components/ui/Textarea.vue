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
        <label v-if="label" :for="fieldId" class="block text-sm font-medium text-slate-700">{{ label }}</label>

        <textarea v-model="model" :id="fieldId" :rows="rows"
                  :class="[
                      'block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition outline-none placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30',
                      errorText ? 'border-rose-400' : 'border-slate-300',
                  ]"
                  v-bind="$attrs"></textarea>

        <p v-if="hint" class="text-xs text-slate-500">{{ hint }}</p>
        <p v-if="errorText" class="text-sm text-rose-600">{{ errorText }}</p>
    </div>
</template>
