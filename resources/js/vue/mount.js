import { createApp } from 'vue';

/**
 * Pasang instance Vue pada tiap elemen yang cocok.
 *
 * Markup di dalam elemen (hasil render Blade) dipakai sebagai template,
 * sehingga tidak ada template yang ditulis dua kali. Elemen target sendiri
 * tidak diproses, jadi directive harus berada pada elemen di dalamnya.
 */
export function mountAll(selector, options, config = {}) {
    const { useDatasetAsProps = false } = config;

    document.querySelectorAll(selector).forEach((element) => {
        const props = useDatasetAsProps ? { ...element.dataset } : {};
        const app = createApp(options, props);

        // Ganti delimiter agar output Blade yang mengandung {{ }} tidak
        // ikut dikompilasi oleh Vue.
        if (app.config.compilerOptions) {
            app.config.compilerOptions.delimiters = ['<%', '%>'];
        }

        app.mount(element);
    });
}
