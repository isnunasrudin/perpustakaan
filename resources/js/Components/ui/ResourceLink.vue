<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';

const props = defineProps({
    kind: { type: String, default: null },
    record: { type: Object, default: null },
    href: { type: String, default: null },
    label: { type: [String, Number], default: null },
    publicCatalog: { type: Boolean, default: false },
});

const page = usePage();
const viewer = computed(() => page.props.auth?.user);
const isStaff = computed(() => ['admin', 'pustakawan'].includes(viewer.value?.role));
const catalogRoute = computed(() => isStaff.value && !props.publicCatalog ? 'books.index' : 'catalog.index');

const target = computed(() => {
    if (props.href) {
        return props.href;
    }

    const record = props.record;

    if (!record || record.deleted_at) {
        return null;
    }

    switch (props.kind) {
        case 'book':
            return record.id ? route(isStaff.value && !props.publicCatalog ? 'books.show' : 'catalog.show', record.id) : null;
        case 'ddc':
            return record.id ? route(catalogRoute.value, { category_id: record.id }) : null;
        case 'collectionType':
            if (!record.id) return null;
            return isStaff.value && !props.publicCatalog
                ? route('categories.edit', record.id)
                : route('catalog.index', { collection_type_id: record.id });
        case 'author':
        case 'publisher':
        case 'subject':
            return record.name ? route(catalogRoute.value, { q: record.name }) : null;
        case 'classroom':
            return isStaff.value && record.id ? route('classrooms.show', record.id) : null;
        case 'major':
            return isStaff.value && record.id ? route('majors.edit', record.id) : null;
        case 'person':
            if (!isStaff.value || !record.id) return null;
            if (record.role_label === 'Alumni' || record.kind === 'alumni') return route('alumni.show', record.id);
            if (['admin', 'pustakawan'].includes(record.role)) {
                if (viewer.value?.role === 'admin') return route('users.edit', record.id);
                return viewer.value?.id === record.id ? route('profile.edit') : null;
            }
            return ['siswa', 'guru'].includes(record.role) ? route('members.edit', record.id) : null;
        case 'copy':
            return isStaff.value && record.inventory_code
                ? route('circulation.copy', { code: record.inventory_code })
                : null;
        case 'loan':
            return isStaff.value && record.id ? route('loans.show', record.id) : null;
        case 'rule':
            return viewer.value?.role === 'admin' && record.id ? route('rules.edit', record.id) : null;
        case 'fine':
            return isStaff.value && record.id ? route('fines.index', { fine_id: record.id, status: 'semua' }) : null;
        default:
            return null;
    }
});

const text = computed(() => props.label ?? props.record?.name ?? props.record?.title ?? props.record?.inventory_code ?? props.record?.code ?? '—');
</script>

<template>
    <Link v-if="target" :href="target"
          class="text-brand-700 underline decoration-brand-300 underline-offset-2 transition hover:text-brand-900 hover:decoration-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
        <slot>{{ text }}</slot>
    </Link>
    <span v-else><slot>{{ text }}</slot></span>
</template>
