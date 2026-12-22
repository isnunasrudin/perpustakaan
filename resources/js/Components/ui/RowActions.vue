<script setup>
import Dropdown from '@/Components/Dropdown.vue';
import Button from '@/Components/ui/Button.vue';
import Icon from '@/Components/ui/Icon.vue';

defineProps({
    width: { type: String, default: 'w-52' },
    closeOnClick: { type: Boolean, default: true },
});
</script>

<template>
    <div class="flex justify-end">
        <Dropdown :width="width" :close-on-click="closeOnClick" focus-on-open>
            <template #trigger="{ open, toggle }">
                <Button variant="ghost" size="sm" :aria-expanded="open" @click="toggle">
                    Tindakan
                    <Icon name="chevron-down" class="size-3.5" />
                </Button>
            </template>

            <template #default="{ close }">
                <div class="p-1">
                    <slot :close="close" />
                </div>
            </template>
        </Dropdown>
    </div>
</template>
