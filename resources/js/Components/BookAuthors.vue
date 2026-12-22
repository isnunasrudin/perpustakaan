<script setup>
import { computed } from 'vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';

const props = defineProps({
    names: { type: String, default: '' },
    publicCatalog: { type: Boolean, default: false },
});

const authors = computed(() => (props.names ?? '').split(';').map((name) => name.trim()).filter(Boolean));
</script>

<template>
    <span v-if="authors.length">
        <template v-for="(name, index) in authors" :key="index">
            <span v-if="index">; </span><ResourceLink kind="author" :record="{ name }" :public-catalog="publicCatalog" />
        </template>
    </span>
    <span v-else>Tanpa pengarang</span>
</template>
