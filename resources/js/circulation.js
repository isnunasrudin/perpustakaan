/**
 * Pencarian langsung di meja sirkulasi.
 *
 * Input anggota/eksemplar langsung dicari dengan jeda singkat (debounce)
 * sehingga hasil muncul tanpa menekan tombol. Barcode scanner yang mengirim
 * Enter juga langsung memicu pencarian.
 */
export default function circulationLookup(initial = {}) {
    return {
        member: initial.member ?? '',
        code: initial.code ?? '',
        loading: false,
        controller: null,
        timer: null,

        init() {
            this.$watch('member', () => this.schedule());
            this.$watch('code', () => this.schedule());

            // Klik pada daftar kandidat di dalam panel hasil.
            this.$el.addEventListener('click', (event) => this.handleCandidateClick(event));
        },

        destroy() {
            clearTimeout(this.timer);
            this.controller?.abort();
        },

        schedule() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.fetch(), 350);
        },

        submitNow() {
            clearTimeout(this.timer);
            this.fetch();
        },

        focusCode() {
            this.$refs.code?.focus();
            this.$refs.code?.select();
        },

        handleCandidateClick(event) {
            const memberTarget = event.target.closest('[data-lookup-member]');

            if (memberTarget) {
                event.preventDefault();
                this.member = memberTarget.dataset.lookupMember;

                return;
            }

            const codeTarget = event.target.closest('[data-lookup-code]');

            if (codeTarget) {
                event.preventDefault();
                this.code = codeTarget.dataset.lookupCode;
            }
        },

        async fetch() {
            const member = this.member.trim();
            const code = this.code.trim();

            this.controller?.abort();

            this.controller = new AbortController();
            this.loading = true;

            const url = new URL(this.$el.dataset.lookupUrl, window.location.origin);

            if (member !== '') {
                url.searchParams.set('member', member);
            }

            if (code !== '') {
                url.searchParams.set('code', code);
            }

            try {
                const response = await window.fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.controller.signal,
                });

                if (! response.ok) {
                    return;
                }

                this.$refs.panels.innerHTML = await response.text();
                history.replaceState({}, '', url.pathname + url.search);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error(error);
                }
            } finally {
                this.loading = false;
            }
        },
    };
}
