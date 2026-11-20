<script setup>
const model = defineModel({ type: Boolean, default: false });

defineProps({
    label: { type: String, required: true },
    error: { type: String, default: null },
});
</script>

<template>
    <div class="space-y-1">
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input v-model="model" type="checkbox"
                   class="size-4 rounded border-slate-300 accent-brand-700 focus:ring-2 focus:ring-brand-500/40">
            {{ label }}
        </label>
        <p v-if="error" class="text-sm text-rose-600">{{ error }}</p>
    </div>
</template>
