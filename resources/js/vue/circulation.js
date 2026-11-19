import { mountAll } from './mount';

const DEBOUNCE_MS = 350;

/**
 * Meja sirkulasi: pencarian langsung tanpa tombol cari.
 *
 * Input anggota/eksemplar dipantau; setelah jeda singkat, fragmen HTML
 * diambil dari server dan ditampilkan. Enter (umumnya dikirim barcode
 * scanner) langsung memproses tanpa menunggu jeda.
 */
const circulation = {
    props: {
        member: { type: String, default: '' },
        code: { type: String, default: '' },
        lookupUrl: { type: String, required: true },
    },

    data() {
        return {
            memberQuery: this.member,
            codeQuery: this.code,
            loading: false,
            inFlight: null,
            timer: null,
        };
    },

    watch: {
        memberQuery() {
            this.schedule();
        },

        codeQuery() {
            this.schedule();
        },
    },

    mounted() {
        this.$el.addEventListener('click', this.handleCandidateClick);
        this.$refs.code?.focus();
    },

    beforeUnmount() {
        clearTimeout(this.timer);
        this.inFlight?.abort();
        this.$el.removeEventListener('click', this.handleCandidateClick);
    },

    methods: {
        schedule() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.fetchPanels(), DEBOUNCE_MS);
        },

        submitNow() {
            clearTimeout(this.timer);
            this.fetchPanels();
        },

        focusCode() {
            this.$refs.code?.focus();
        },

        clearMember() {
            this.memberQuery = '';
            this.focusCode();
        },

        clearCode() {
            this.codeQuery = '';
            this.focusCode();
        },

        handleCandidateClick(event) {
            const member = event.target.closest('[data-lookup-member]');

            if (member) {
                event.preventDefault();
                this.memberQuery = member.dataset.lookupMember;

                return;
            }

            const code = event.target.closest('[data-lookup-code]');

            if (code) {
                event.preventDefault();
                this.codeQuery = code.dataset.lookupCode;
            }
        },

        async fetchPanels() {
            const member = this.memberQuery.trim();
            const code = this.codeQuery.trim();

            this.inFlight?.abort();
            this.inFlight = new AbortController();
            this.loading = true;

            const url = new URL(this.lookupUrl, window.location.origin);

            if (member !== '') {
                url.searchParams.set('member', member);
            }

            if (code !== '') {
                url.searchParams.set('code', code);
            }

            try {
                const response = await window.fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.inFlight.signal,
                });

                if (! response.ok) {
                    return;
                }

                this.$refs.panels.innerHTML = await response.text();
                window.history.replaceState({}, '', url.pathname + url.search);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error(error);
                }
            } finally {
                this.loading = false;
            }
        },
    },
};

export function initCirculation() {
    mountAll('[data-vue="circulation"]', circulation, { useDatasetAsProps: true });
}
