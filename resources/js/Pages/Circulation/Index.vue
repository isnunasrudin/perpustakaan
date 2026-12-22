<script setup>
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import ResourceLink from '@/Components/ui/ResourceLink.vue';
import { route } from 'ziggy-js';
import { confirmAction } from '@/lib/sweetAlert';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import Badge from '@/Components/ui/Badge.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Empty from '@/Components/ui/Empty.vue';
import Icon from '@/Components/ui/Icon.vue';
import SearchSelect from '@/Components/ui/SearchSelect.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import Pagination from '@/Components/ui/Pagination.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { rupiah, tanggal } from '@/lib/format';

const props = defineProps({
    memberQuery: { type: String, default: '' },
    codeQuery: { type: String, default: '' },
    member: { type: Object, default: null },
    memberCandidates: { type: Array, default: () => [] },
    copy: { type: Object, default: null },
    copyCandidates: { type: Array, default: () => [] },
    activeLoans: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
    quotas: { type: Object, default: null },
    unpaidFine: { type: Number, default: 0 },
    overdueCount: { type: Number, default: 0 },
    activeLoan: { type: Object, default: null },
    finePreview: { type: Object, default: null },
    memberOptions: { type: Array, default: () => [] },
});

const propsState = () => ({
    memberQuery: props.memberQuery,
    codeQuery: props.codeQuery,
    member: props.member,
    memberCandidates: props.memberCandidates,
    copy: props.copy,
    copyCandidates: props.copyCandidates,
    activeLoans: props.activeLoans,
    quotas: props.quotas,
    unpaidFine: props.unpaidFine,
    overdueCount: props.overdueCount,
    activeLoan: props.activeLoan,
    finePreview: props.finePreview,
    memberOptions: props.memberOptions,
});

const memberQ = ref(props.memberQuery);
const codeQ = ref(props.codeQuery);
const loading = ref(false);
const result = ref(null);
const selectFirstOnEnter = ref(false);

const codeSearch = ref(null);
const memberSearch = ref(null);
const memberBorrowCode = ref(null);
const copyMember = ref(null);
const timer = ref(null);
const controller = ref(null);

// Konteks aktif: hanya panel yang sedang dipakai yang ditampilkan.
const mode = ref(props.codeQuery !== '' ? 'copy' : (props.memberQuery !== '' ? 'member' : ''));

const view = computed(() => result.value ?? propsState());

watch(
    () => [props.memberQuery, props.codeQuery, props.member?.id, props.copy?.id, props.activeLoans],
    () => {
        result.value = null;
        memberQ.value = props.memberQuery;
        codeQ.value = props.codeQuery;
        mode.value = props.codeQuery !== ''
            ? 'copy'
            : (props.memberQuery !== '' ? 'member' : '');
        loading.value = false;

        if (mode.value === '') {
            focusMember();
        } else if (mode.value === 'member' && props.member) {
            nextTick(() => memberBorrowCode.value?.focus());
        }
    },
);

const borrowForm = useForm({ inventory_code: '', member: '', notes: '', context: 'member' });
const copyBorrowForm = useForm({ inventory_code: '', member: '', notes: '', context: 'copy' });
const returnForm = useForm({ pay_fine: false, waive_reason: '', notes: '' });

function onMemberInput(event) {
    memberQ.value = event.target.value;
    codeQ.value = '';
    mode.value = memberQ.value.trim() !== '' ? 'member' : '';
    schedule();
}

function onCodeInput(event) {
    codeQ.value = event.target.value;
    memberQ.value = '';
    mode.value = codeQ.value.trim() !== '' ? 'copy' : '';
    schedule();
}

function selectMember(username) {
    memberQ.value = username;
    codeQ.value = '';
    mode.value = 'member';
    result.value = null;

    router.get(route('circulation.member', { member: username }), {}, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        onSuccess: () => nextTick(() => memberBorrowCode.value?.focus()),
    });
}

function selectCopy(code) {
    codeQ.value = code;
    memberQ.value = '';
    mode.value = 'copy';
    replaceUrl();
    schedule();
}

function switchToCopy() {
    memberQ.value = '';
    result.value = null;
    mode.value = 'copy';
    replaceUrl();
    nextTick(() => document.getElementById('code-search')?.focus());
}

function switchToMember() {
    codeQ.value = '';
    result.value = null;
    mode.value = 'member';
    replaceUrl();
    nextTick(() => document.getElementById('member-search')?.focus());
}

function focusCode() {
    nextTick(() => codeSearch.value?.focus());
}

function focusMember() {
    nextTick(() => memberSearch.value?.focus());
}

function focusCopySubmit() {
    nextTick(() => document.getElementById('copy-borrow-submit')?.focus());
}

function resetDesk() {
    clearTimeout(timer.value);
    controller.value?.abort();

    borrowForm.reset();
    copyBorrowForm.reset();
    returnForm.reset();

    memberQ.value = '';
    codeQ.value = '';
    mode.value = '';
    result.value = null;
    loading.value = false;
    selectFirstOnEnter.value = false;

    focusMember();
}

function focusContext() {
    const current = view.value;

    if (mode.value === 'member') {
        if (current.member) {
            nextTick(() => memberBorrowCode.value?.focus());
        }

        return;
    }

    if (mode.value === 'copy') {
        if (current.activeLoan) {
            nextTick(() => document.getElementById('waive_reason')?.focus());
        } else if (current.copy?.status === 'tersedia') {
            nextTick(() => copyMember.value?.focus());
        } else {
            focusCode();
        }
    }
}

function isExactLookup() {
    if (mode.value === 'member') {
        const term = memberQ.value.trim().toLocaleLowerCase('id-ID');
        const member = view.value.member;

        return Boolean(member) && [member.username, member.nis_nip]
            .filter(Boolean)
            .some((value) => String(value).toLocaleLowerCase('id-ID') === term);
    }

    if (mode.value === 'copy') {
        return Boolean(view.value.copy)
            && codeQ.value.trim().toLocaleLowerCase('id-ID') === String(view.value.copy.inventory_code).toLocaleLowerCase('id-ID');
    }

    return false;
}

function finishServing() {
    clearTimeout(timer.value);
    controller.value?.abort();

    memberQ.value = '';
    codeQ.value = '';
    mode.value = '';
    result.value = null;
    loading.value = false;
    replaceUrl();
    focusMember();
}

/**
 * URL rapi: menunjuk entitas yang sedang dilayani, bukan potongan kata kunci.
 *
 *   /sirkulasi                      → belum ada konteks / masih memilih kandidat
 *   /sirkulasi/anggota/{username}   → konteks anggota
 *   /sirkulasi/eksemplar/{kode}     → konteks eksemplar
 */
function replaceUrl() {
    let url = route('circulation.index');

    if (mode.value === 'member' && view.value.member) {
        url = route('circulation.member', { member: view.value.member.username });
    } else if (mode.value === 'copy' && view.value.copy) {
        url = route('circulation.copy', { code: view.value.copy.inventory_code });
    }

    window.history.replaceState({}, '', url);
}

function schedule() {
    clearTimeout(timer.value);
    timer.value = setTimeout(fetchPanels, 350);
}

function submitNow(selectFirst = false) {
    clearTimeout(timer.value);
    selectFirstOnEnter.value = selectFirst;
    fetchPanels();
}

function takeSelectOnEnter() {
    const value = selectFirstOnEnter.value;
    selectFirstOnEnter.value = false;

    return value;
}

async function fetchPanels() {
    controller.value?.abort();
    const shouldSelectFirst = takeSelectOnEnter();

    const hasQuery = mode.value === 'member'
        ? memberQ.value.trim() !== ''
        : (mode.value === 'copy' && codeQ.value.trim() !== '');

    if (! hasQuery) {
        return;
    }

    controller.value = new AbortController();
    loading.value = true;

    const url = new URL(route('circulation.lookup'), window.location.origin);

    if (mode.value === 'member') {
        url.searchParams.set('member', memberQ.value.trim());
    } else {
        url.searchParams.set('code', codeQ.value.trim());
    }

    try {
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            signal: controller.value.signal,
        });

        if (! response.ok) {
            return;
        }

        const data = await response.json();
        data.memberOptions = props.memberOptions;
        result.value = data;
        replaceUrl();

        const firstCandidate = result.value.memberCandidates?.[0];

        if (shouldSelectFirst && mode.value === 'member' && firstCandidate) {
            selectMember(firstCandidate.username);

            return;
        }

        if (isExactLookup()) {
            focusContext();
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            console.error(error);
        }
    } finally {
        loading.value = false;
    }
}

function borrowFromMember() {
    borrowForm.member = view.value.member.username;
    borrowForm.post(route('circulation.store'), {
        preserveScroll: true,
        onSuccess: () => {
            borrowForm.reset('inventory_code', 'notes');
            nextTick(() => memberBorrowCode.value?.focus());
        },
    });
}

function borrowFromCopy() {
    copyBorrowForm.inventory_code = view.value.copy.inventory_code;
    copyBorrowForm.post(route('circulation.store'), {
        preserveScroll: true,
        onSuccess: () => {
            copyBorrowForm.reset('member', 'notes');
            nextTick(() => memberBorrowCode.value?.focus());
        },
    });
}

function submitReturn() {
    returnForm.post(route('circulation.return', view.value.activeLoan.id), {
        preserveScroll: true,
        onSuccess: () => resetDesk(),
    });
}

function extend(loan) {
    router.post(route('circulation.extend', loan.id), {}, { preserveScroll: true, onSuccess: () => resetDesk() });
}

async function markLost() {
    const confirmed = await confirmAction({
        title: 'Tandai eksemplar hilang?',
        text: 'Denda seharga buku akan dibuat dan eksemplar ditandai hilang.',
        confirmButtonText: 'Ya, tandai hilang',
        danger: true,
    });

    if (confirmed) {
        router.post(route('circulation.lost', view.value.activeLoan.id), { notes: 'Dilaporkan hilang di meja sirkulasi' }, {
            preserveScroll: true,
            onSuccess: () => resetDesk(),
        });
    }
}

onMounted(() => {
    if (isExactLookup()) {
        focusContext();
    } else if (mode.value === 'member' || mode.value === 'copy') {
        focusContext();
    } else {
        focusMember();
    }
});
</script>

<template>
    <AppLayout title="Meja sirkulasi">
        <PageHeader title="Meja sirkulasi"
                    description="Scan barcode atau ketik langsung — hasil muncul otomatis tanpa menekan tombol cari." />

        <div class="space-y-5">
            <!-- Belum ada konteks: tampilkan kedua kolom -->
            <!-- Dua kolom selalu ada di DOM agar fokus mengetik tidak hilang;
                 yang tidak aktif disembunyikan (bukan sekadar diberi keterangan). -->
            <div :class="mode === '' ? 'grid gap-5 md:grid-cols-2' : 'grid gap-5'">
                <Card v-show="mode !== 'copy'" title="Cari anggota" description="Nama, username, atau NIS/NIP">
                    <template #actions>
                        <div v-if="mode === 'member'" class="flex items-center gap-2">
                            <Button variant="ghost" size="sm" @click="switchToCopy">Cari eksemplar</Button>
                            <Button variant="ghost" size="sm" @click="finishServing">Tutup</Button>
                        </div>
                    </template>

                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <Icon name="search" class="size-4" />
                        </span>

                        <input id="member-search" ref="memberSearch" :value="memberQ" type="text" autocomplete="off" spellcheck="false"
                               placeholder="cth. siswa1 atau 0051234567" aria-label="Cari anggota"
                               class="block w-full rounded-lg border border-slate-300 py-2 pr-10 pl-9 text-sm text-slate-900 shadow-sm outline-none placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30"
                               @input="onMemberInput" @keydown.enter.prevent="submitNow(true)">

                        <button v-if="memberQ !== ''" type="button"
                                class="absolute inset-y-0 right-2 my-auto flex size-6 items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                aria-label="Bersihkan pencarian anggota" @click="finishServing">
                            <Icon name="close" class="size-4" />
                        </button>
                    </div>

                    <p class="mt-2 text-xs text-slate-400">Hasil muncul otomatis setelah berhenti mengetik atau menekan Enter.</p>
                </Card>

                <Card v-show="mode !== 'member'" title="Scan eksemplar" description="Kode inventaris pada label buku">
                    <template #actions>
                        <div v-if="mode === 'copy'" class="flex items-center gap-2">
                            <Button variant="ghost" size="sm" @click="switchToMember">Cari anggota</Button>
                            <Button variant="ghost" size="sm" @click="finishServing">Tutup</Button>
                        </div>
                    </template>

                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                            <Icon name="book" class="size-4" />
                        </span>

                        <input id="code-search" ref="codeSearch" :value="codeQ" type="text" autocomplete="off" spellcheck="false"
                               placeholder="cth. FKS-2026-0001" aria-label="Cari eksemplar"
                               class="block w-full rounded-lg border border-slate-300 py-2 pr-10 pl-9 font-mono text-sm uppercase text-slate-900 shadow-sm outline-none placeholder:font-sans placeholder:normal-case placeholder:text-slate-400 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30"
                               @input="onCodeInput" @keydown.enter.prevent="submitNow">

                        <button v-if="codeQ !== ''" type="button"
                                class="absolute inset-y-0 right-2 my-auto flex size-6 items-center justify-center rounded text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                aria-label="Bersihkan pencarian eksemplar" @click="finishServing">
                            <Icon name="close" class="size-4" />
                        </button>
                    </div>

                    <p class="mt-2 text-xs text-slate-400">Fokus awal ada di pencarian anggota; klik kolom ini untuk mulai dari scan buku.</p>
                </Card>
            </div>

            <div class="relative">
                <div v-if="loading"
                     class="absolute -top-3 right-0 z-10 flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-500 shadow-sm ring-1 ring-slate-200">
                    <span class="size-1.5 animate-pulse rounded-full bg-brand-500"></span> Mencari…
                </div>

                <div :class="loading ? 'opacity-60' : ''" class="space-y-5 transition-opacity">
                    <Card v-if="mode === 'member' && view.memberQuery !== '' && ! view.member && view.memberCandidates.length === 0" :padded="false">
                        <div class="p-5">
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                Anggota dengan kata kunci <span class="font-semibold">{{ view.memberQuery }}</span> tidak ditemukan.
                            </div>
                        </div>
                    </Card>

                    <Card v-if="mode === 'copy' && view.codeQuery !== '' && ! view.copy && view.copyCandidates.length === 0" :padded="false">
                        <div class="p-5">
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                Eksemplar dengan kode <span class="font-semibold">{{ view.codeQuery }}</span> tidak ditemukan.
                            </div>
                        </div>
                    </Card>

                    <Card v-if="mode === 'member' && view.memberCandidates.length"
                          :title="view.memberCandidates.length === 1 ? '1 anggota ditemukan' : `${view.memberCandidates.length} anggota cocok`"
                          description="Pilih anggota untuk melanjutkan — tidak ada yang dipilih otomatis.">
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div v-for="candidate in view.memberCandidates" :key="candidate.id"
                                 class="rounded-lg border border-slate-200 px-4 py-3 transition hover:border-brand-300 hover:bg-brand-50/40">
                                <button type="button" class="flex w-full items-center justify-between gap-3 text-left"
                                        @click="selectMember(candidate.username)">
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-slate-800">{{ candidate.name }}</span>
                                        <span class="block truncate text-xs text-slate-500">{{ candidate.username }}</span>
                                    </span>
                                    <Badge variant="info">{{ candidate.role_label }}</Badge>
                                </button>
                                <div class="mt-1 flex flex-wrap gap-2 text-xs">
                                    <ResourceLink kind="person" :record="candidate" label="Data anggota" />
                                    <ResourceLink v-if="candidate.classroom" kind="classroom" :record="candidate.classroom" />
                                </div>
                            </div>
                        </div>
                    </Card>

                    <Card v-if="mode === 'copy' && view.copyCandidates.length" title="Beberapa eksemplar cocok" description="Pilih eksemplar yang dimaksud.">
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div v-for="candidate in view.copyCandidates" :key="candidate.id"
                                 class="rounded-lg border border-slate-200 px-4 py-3 transition hover:border-brand-300 hover:bg-brand-50/40">
                                <button type="button" class="flex w-full items-center justify-between gap-3 text-left"
                                        @click="selectCopy(candidate.inventory_code)">
                                    <span class="min-w-0 truncate font-mono text-sm font-semibold text-slate-800">{{ candidate.inventory_code }}</span>
                                    <Badge :variant="candidate.status_variant">{{ candidate.status_label }}</Badge>
                                </button>
                                <p v-if="candidate.book" class="mt-1 truncate text-xs"><ResourceLink kind="book" :record="candidate.book" /></p>
                            </div>
                        </div>
                    </Card>

                    <!-- Panel anggota -->
                    <Card v-if="mode === 'member' && view.member" :padded="false"
                          :title="`Anggota: ${view.member.name}`"
                          :description="[view.member.username, view.member.role_label].filter(Boolean).join(' · ')">
                        <template #actions>
                            <div class="flex flex-wrap gap-2 text-sm">
                                <ResourceLink kind="person" :record="view.member" label="Data anggota" />
                                <ResourceLink v-if="view.member.classroom" kind="classroom" :record="view.member.classroom" />
                                <ResourceLink v-if="view.member.major" kind="major" :record="view.member.major" />
                            </div>
                        </template>
                        <div class="grid gap-4 border-b border-slate-200 px-5 py-4 sm:grid-cols-4">
                            <div>
                                <p class="text-xs text-slate-500">Pinjaman aktif (total)</p>
                                <p class="text-lg font-semibold text-slate-900">{{ view.quotas.active }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Lama pinjam</p>
                                <p class="text-lg font-semibold text-slate-900">{{ view.quotas.days }} hari</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Maks. perpanjangan</p>
                                <p class="text-lg font-semibold text-slate-900">{{ view.quotas.extensions }}&times;</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Denda belum lunas</p>
                                <p class="text-lg font-semibold" :class="view.unpaidFine > 0 ? 'text-rose-600' : 'text-slate-900'">
                                    {{ rupiah(view.unpaidFine) }}
                                </p>
                            </div>
                        </div>

                        <div v-if="view.quotas?.rules?.length" class="border-b border-slate-200 px-5 py-4">
                            <p class="text-sm font-medium text-slate-700">Kuota &amp; denda koleksi</p>
                            <div class="mt-2 overflow-x-auto">
                                <table class="w-full text-left text-xs">
                                    <thead class="text-slate-500">
                                        <tr>
                                            <th class="py-1 pr-3 font-medium">Lingkup</th>
                                            <th class="py-1 pr-3 text-center font-medium">Dipinjam</th>
                                            <th class="py-1 pr-3 text-center font-medium">Maks</th>
                                            <th class="py-1 pr-3 text-center font-medium">Lama</th>
                                            <th class="py-1 text-right font-medium">Denda/hari</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <tr v-for="(item, index) in view.quotas.rules" :key="index">
                                            <td class="py-1.5 pr-3 text-slate-700"><ResourceLink v-if="item.collection_type" kind="collectionType" :record="item.collection_type" :label="item.label" /><ResourceLink v-else-if="item.category" kind="ddc" :record="item.category" :label="item.label" /><span v-else>{{ item.label }}</span></td>
                                            <td class="py-1.5 pr-3 text-center" :class="item.used >= item.max ? 'font-semibold text-rose-600' : 'text-slate-600'">{{ item.used }}</td>
                                            <td class="py-1.5 pr-3 text-center text-slate-600"><ResourceLink kind="rule" :record="{ id: item.rule_id }" :label="item.max" /></td>
                                            <td class="py-1.5 pr-3 text-center text-slate-600">{{ item.days }}h</td>
                                            <td class="py-1.5 text-right text-slate-600">{{ rupiah(item.fine) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div v-if="view.overdueCount > 0" class="border-b border-slate-200 px-5 py-3">
                            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                                {{ view.overdueCount }} pinjaman sudah terlambat. Peminjaman baru diblokir sampai diselesaikan.
                            </div>
                        </div>
                        <div v-else-if="view.unpaidFine > 0" class="border-b border-slate-200 px-5 py-3">
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                Masih ada denda belum lunas. Peminjaman baru diblokir sampai denda dibayar atau dibebaskan.
                            </div>
                        </div>

                        <Empty v-if="view.activeLoans.data.length === 0" title="Tidak ada pinjaman aktif"
                               description="Anggota ini dapat meminjam buku baru sesuai kuota." />

                        <div v-else class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-3">Eksemplar</th>
                                        <th class="px-5 py-3">Jatuh tempo</th>
                                        <th class="px-5 py-3">Status</th>
                                        <th class="px-5 py-3 text-right">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="loan in view.activeLoans.data" :key="loan.id" class="hover:bg-slate-50">
                                        <td class="px-5 py-3">
                                            <p class="font-medium text-slate-800"><ResourceLink kind="book" :record="loan.copy?.book" /></p>
                                            <p class="font-mono text-xs text-slate-500"><ResourceLink kind="copy" :record="loan.copy" /></p>
                                            <p class="text-xs text-slate-400"><ResourceLink kind="loan" :record="loan" /></p>
                                        </td>
                                        <td class="px-5 py-3 text-slate-600">{{ tanggal(loan.due_at, 'short') }}</td>
                                        <td class="px-5 py-3">
                                            <Badge :variant="loan.is_overdue ? 'danger' : 'info'">
                                                {{ loan.is_overdue ? `Terlambat ${Math.abs(loan.days_remaining)} hari` : `Sisa ${loan.days_remaining} hari` }}
                                            </Badge>
                                        </td>
                                        <td class="px-5 py-3">
                                            <RowActions>
                                                <RowAction @click="selectCopy(loan.copy.inventory_code)">Proses kembali</RowAction>
                                                <RowAction :disabled="loan.extensions_count >= (loan.max_extensions ?? 99)"
                                                           :title="loan.extensions_count >= (loan.max_extensions ?? 99) ? 'Batas perpanjangan' : undefined"
                                                           @click="extend(loan)">{{ loan.extensions_count >= (loan.max_extensions ?? 99) ? 'Batas perpanjangan tercapai' : 'Perpanjang' }}</RowAction>
                                            </RowActions>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-if="view.activeLoans.total" class="border-t border-slate-200 px-5 py-3">
                            <Pagination :links="view.activeLoans.links" />
                        </div>

                        <div class="border-t border-slate-200 px-5 py-4">
                            <p class="mb-2 text-sm font-medium text-slate-700">Pinjamkan buku baru</p>
                            <p class="mb-2 text-xs text-slate-400">Setelah tersimpan, Anda tetap di halaman anggota ini — lanjutkan scan buku berikutnya.</p>
                            <form class="flex flex-wrap items-end gap-2" @submit.prevent="borrowFromMember">
                                <div class="min-w-48 flex-1">
                                    <input id="member-borrow-code" ref="memberBorrowCode" v-model="borrowForm.inventory_code" placeholder="Scan / ketik kode eksemplar"
                                           aria-label="Kode eksemplar"
                                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                </div>
                                <div class="min-w-40 flex-1">
                                    <input v-model="borrowForm.notes" placeholder="Catatan (opsional)" aria-label="Catatan"
                                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                </div>
                                <Button type="submit" :disabled="borrowForm.processing">Pinjamkan</Button>
                            </form>
                            <p v-if="borrowForm.errors.inventory_code" class="mt-1 text-sm text-rose-600">{{ borrowForm.errors.inventory_code }}</p>
                        </div>
                    </Card>

                    <!-- Panel eksemplar -->
                    <Card v-if="mode === 'copy' && view.copy" :padded="false"
                          :title="`Eksemplar: ${view.copy.inventory_code}`"
                          :description="view.copy.shelf_location ? `Rak ${view.copy.shelf_location}` : null">
                        <template #actions>
                            <div class="flex flex-wrap gap-2 text-sm">
                                <ResourceLink kind="book" :record="view.copy.book" />
                                <ResourceLink v-if="view.copy.book?.collection_type" kind="collectionType" :record="view.copy.book.collection_type" />
                            </div>
                        </template>
                        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
                            <Badge :variant="view.copy.status_variant">{{ view.copy.status_label }}</Badge>
                            <span v-if="view.copy.price" class="text-sm text-slate-500">Harga buku {{ rupiah(view.copy.price) }}</span>
                            <span v-if="view.copy.condition_note" class="text-sm text-amber-700">{{ view.copy.condition_note }}</span>
                        </div>

                        <div v-if="view.activeLoan" class="space-y-4 px-5 py-4">
                            <div class="rounded-lg bg-slate-50 p-4 text-sm">
                                <p class="font-medium text-slate-800">Sedang dipinjam</p>
                                <p class="mt-1 text-slate-600">
                                    <ResourceLink kind="person" :record="view.activeLoan.borrower" />
                                    <span v-if="view.activeLoan.borrower?.classroom"> &middot; <ResourceLink kind="classroom" :record="view.activeLoan.borrower.classroom" /></span>
                                    &middot; dipinjam {{ tanggal(view.activeLoan.borrowed_at, 'short') }}
                                </p>
                                <p class="mt-1 text-slate-600">
                                    Jatuh tempo <span class="font-medium">{{ tanggal(view.activeLoan.due_at, 'short') }}</span>
                                    &middot; perpanjangan {{ view.activeLoan.extensions_count }}&times;
                                </p>
                                <p v-if="view.finePreview?.amount > 0" class="mt-2 text-rose-700">
                                    Terlambat {{ view.finePreview.days }} hari &times; {{ rupiah(view.finePreview.rate) }}
                                    = <span class="font-semibold">{{ rupiah(view.finePreview.amount) }}</span>
                                </p>
                            </div>

                            <form class="space-y-3" @submit.prevent="submitReturn">
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <label class="flex items-center gap-2 text-sm text-slate-700">
                                            <input v-model="returnForm.pay_fine" type="checkbox"
                                                   class="size-4 rounded border-slate-300 text-brand-700 focus:ring-2 focus:ring-brand-500/40">
                                            Denda dibayar tunai sekarang
                                        </label>
                                        <label for="waive_reason" class="block text-xs text-slate-500">atau bebankan denda dengan alasan</label>
                                        <input id="waive_reason" v-model="returnForm.waive_reason" placeholder="cth. sakit, izin kegiatan sekolah"
                                               class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                    </div>
                                    <div>
                                        <label for="return_notes" class="block text-xs text-slate-500">Catatan kondisi saat kembali</label>
                                        <input id="return_notes" v-model="returnForm.notes" placeholder="cth. sampul lepas"
                                               class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                    </div>
                                </div>

                                <p v-if="returnForm.errors.waive_reason" class="text-sm text-rose-600">{{ returnForm.errors.waive_reason }}</p>

                                <div class="flex flex-wrap items-center gap-2">
                                    <Button type="submit" :disabled="returnForm.processing">Catat pengembalian</Button>
                                    <Button :href="route('loans.show', view.activeLoan.id)" variant="secondary">Detail pinjaman</Button>
                                </div>
                            </form>

                            <div class="border-t border-slate-100 pt-3">
                                <Button variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700" @click="markLost">
                                    Tandai hilang
                                </Button>
                            </div>
                        </div>

                        <div v-else-if="view.copy.status === 'tersedia'" class="space-y-3 px-5 py-4">
                            <p class="text-sm text-slate-600">Eksemplar tersedia. Masukkan anggota yang akan meminjam.</p>

                            <form class="flex flex-wrap items-end gap-2" @submit.prevent="borrowFromCopy">
                                <div class="min-w-56 flex-1">
                                    <SearchSelect id="copy-borrow-member" ref="copyMember" v-model="copyBorrowForm.member"
                                                  :options="view.memberOptions"
                                                  placeholder="Scan kartu / cari nama anggota…"
                                                  search-placeholder="Cari nama, NIS, atau username…"
                                                  aria-label="Anggota peminjam"
                                                  @update:model-value="focusCopySubmit" />
                                </div>
                                <div class="min-w-40 flex-1">
                                    <input v-model="copyBorrowForm.notes" placeholder="Catatan (opsional)" aria-label="Catatan"
                                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                </div>
                                <Button id="copy-borrow-submit" type="submit" :disabled="copyBorrowForm.processing">Pinjamkan</Button>
                            </form>

                            <p class="text-xs text-slate-400">Pilih anggota lewat pencarian; setelah terpilih fokus pindah ke tombol Pinjamkan.</p>
                            <p v-if="copyBorrowForm.errors.member" class="text-sm text-rose-600">{{ copyBorrowForm.errors.member }}</p>
                        </div>

                        <div v-else class="px-5 py-6">
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                                Eksemplar berstatus {{ view.copy.status_label }} sehingga tidak dapat dipinjam.
                                <span v-if="view.copy.condition_note"> Catatan: {{ view.copy.condition_note }}.</span>
                            </div>
                        </div>
                    </Card>

                    <Card v-if="mode === ''">
                        <Empty title="Siap melayani"
                               description="Scan barcode buku untuk meminjamkan atau mengembalikan, atau ketik nama/NIS anggota. Hasil muncul otomatis." />
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
