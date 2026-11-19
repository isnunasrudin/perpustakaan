import { reactive } from 'vue';

/**
 * State kerangka aplikasi (sidebar) — disimpan di modul agar tidak hilang
 * saat Inertia mengganti halaman.
 */
export const shell = reactive({
    open: false,
});
