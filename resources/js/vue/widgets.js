import { shell } from './shell';
import { mountAll } from './mount';

/**
 * Perilaku dropdown: tutup saat klik di luar atau menekan Escape.
 */
const dropdownBehaviour = {
    data: () => ({ open: false }),

    mounted() {
        document.addEventListener('click', this.closeWhenOutside);
        document.addEventListener('keydown', this.closeOnEscape);
    },

    beforeUnmount() {
        document.removeEventListener('click', this.closeWhenOutside);
        document.removeEventListener('keydown', this.closeOnEscape);
    },

    methods: {
        toggle() {
            this.open = ! this.open;
        },

        close() {
            this.open = false;
        },

        closeWhenOutside(event) {
            if (this.$refs.toggle?.contains(event.target) || this.$refs.menu?.contains(event.target)) {
                return;
            }

            this.open = false;
        },

        closeOnEscape(event) {
            if (event.key === 'Escape') {
                this.open = false;
            }
        },
    },
};

const sidebar = {
    data: () => ({ shell }),
};

const sidebarOverlay = {
    data: () => ({ shell }),
};

const topbar = {
    ...dropdownBehaviour,
    data: () => ({ open: false, shell }),
};

const alert = {
    data: () => ({ visible: true }),
};

const collapse = {
    data: () => ({ open: false }),
};

const memberForm = {
    props: {
        role: { type: String, default: 'siswa' },
    },

    data() {
        return { selectedRole: this.role };
    },
};

/**
 * Pasang semua widget kecil. Setiap selector dipasang pada elemen penanda
 * `data-vue="..."` di file Blade.
 */
export function initWidgets() {
    mountAll('[data-vue="sidebar"]', sidebar);
    mountAll('[data-vue="sidebar-overlay"]', sidebarOverlay);
    mountAll('[data-vue="topbar"]', topbar);
    mountAll('[data-vue="alert"]', alert);
    mountAll('[data-vue="collapse"]', collapse);
    mountAll('[data-vue="dropdown"]', dropdownBehaviour);
    mountAll('[data-vue="member-form"]', memberForm, { useDatasetAsProps: true });
}
