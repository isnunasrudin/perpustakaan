import { reactive } from 'vue';

/**
 * State bersama untuk kerangka aplikasi (sidebar & overlay).
 *
 * Sidebar, overlay, dan tombol menu berada di subtree DOM yang berbeda,
 * jadi masing-masing instance Vue membaca store reaktif yang sama.
 */
export const shell = reactive({
    open: false,
});
