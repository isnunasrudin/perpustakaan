<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Swal } from '@/lib/sweetAlert';
import { normalizeUpload } from '@/lib/uploads';
import Button from '@/Components/ui/Button.vue';
import Icon from '@/Components/ui/Icon.vue';

const props = defineProps({
    title: { type: String, required: true },
    previewUrl: { type: String, required: true },
    importUrl: { type: String, required: true },
    templateUrl: { type: String, default: null },
    noun: { type: String, default: 'data' },
    accept: { type: String, default: '.csv,.xlsx,.xls,text/csv' },
});

const open = ref(false);
const loading = ref(false);
const form = useForm({ file: null });
const fileInput = ref(null);

const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
}[char]));

function pickFile(event) {
    const file = event.target.files?.[0];
    form.file = file ? normalizeUpload(file) : null;
}

function resetFile() {
    form.reset();

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

function previewHtml(preview) {
    const statuses = {
        valid: ['Siap', '#ecfdf5', '#047857'],
        skipped: ['Dilewati', '#fffbeb', '#b45309'],
        error: ['Gagal', '#fff1f2', '#be123c'],
    };

    const rows = preview.rows.map((row) => {
        const [label, background, color] = statuses[row.status] ?? ['—', '#f3efe5', '#5c5446'];

        return `<tr style="border-bottom:1px solid #f3efe5;vertical-align:top">
            <td style="padding:8px 10px;font-family:ui-monospace,monospace;font-size:11px;color:#7b7262">${row.line}</td>
            <td style="padding:8px 10px">
                <div style="font-weight:600;color:#2e2a23">${escape(row.primary)}</div>
                <div style="font-size:11px;color:#5c5446">${escape(row.secondary)}</div>
                <div style="font-size:10px;color:#7b7262">${escape(row.meta)}</div>
            </td>
            <td style="padding:8px 10px;font-size:11px;line-height:1.5;color:${row.status === 'error' ? '#be123c' : '#5c5446'}">${escape(row.message)}</td>
            <td style="padding:8px 10px;text-align:right">
                <span style="display:inline-block;border-radius:999px;background:${background};color:${color};padding:3px 8px;font-size:10px;font-weight:600;white-space:nowrap">${label}</span>
            </td>
        </tr>`;
    }).join('');

    const chip = (value, label, background, color) =>
        `<span style="display:inline-block;border-radius:999px;background:${background};color:${color};padding:4px 9px;font-size:11px;font-weight:600">${value} ${label}</span>`;

    return `
        <div style="display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-bottom:14px">
            ${chip(preview.summary.total, 'baris', '#f3efe5', '#453f34')}
            ${chip(preview.summary.valid, 'siap', '#ecfdf5', '#047857')}
            ${chip(preview.summary.skipped, 'dilewati', '#fffbeb', '#b45309')}
            ${chip(preview.summary.error, 'gagal', '#fff1f2', '#be123c')}
        </div>
        <div style="max-height:46vh;overflow:auto;border:1px solid #e6e0d2;border-radius:12px;text-align:left">
            <table style="width:100%;border-collapse:collapse;font-size:12px;text-align:left;background:#fbf9f3">
                <thead style="position:sticky;top:0;background:#f6f3ea;z-index:1">
                    <tr style="font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#7b7262">
                        <th style="padding:9px 10px">Baris</th>
                        <th style="padding:9px 10px">Data</th>
                        <th style="padding:9px 10px">Keterangan</th>
                        <th style="padding:9px 10px;text-align:right">Status</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>
        </div>
        ${preview.truncated ? '<p style="margin:10px 0 0;font-size:11px;color:#7b7262">Hanya 100 baris pertama ditampilkan; sisanya tetap diproses saat impor.</p>' : ''}
    `;
}

async function requestPreview() {
    if (! form.file) {
        await Swal.fire({ icon: 'error', title: 'Berkas belum dipilih', text: 'Pilih berkas Excel/CSV terlebih dahulu.' });

        return;
    }

    loading.value = true;

    try {
        const body = new FormData();
        body.append('file', form.file);

        const response = await fetch(props.previewUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                Accept: 'application/json',
            },
            body,
        });

        if (! response.ok) {
            const data = await response.json().catch(() => null);
            throw new Error(data?.message ?? data?.errors?.file?.[0] ?? 'Gagal membaca berkas.');
        }

        const preview = await response.json();

        const result = await Swal.fire({
            title: `Pratinjau impor ${props.noun}`,
            html: previewHtml(preview),
            width: 'min(960px, 94vw)',
            showCancelButton: true,
            confirmButtonText: 'Impor sekarang',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            confirmButtonColor: '#223f37',
            cancelButtonColor: '#7b7262',
            focusCancel: false,
            didOpen: () => {
                const confirmButton = Swal.getConfirmButton();

                if (confirmButton && preview.summary.valid === 0) {
                    confirmButton.disabled = true;
                    confirmButton.style.opacity = '0.45';
                    confirmButton.style.cursor = 'not-allowed';
                }
            },
        });

        if (result.isConfirmed) {
            confirmImport();
        }
    } catch (requestError) {
        await Swal.fire({
            icon: 'error',
            title: 'Gagal membaca berkas',
            text: requestError.message,
        });
    } finally {
        loading.value = false;
    }
}

function confirmImport() {
    Swal.fire({
        title: 'Mengimpor…',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => Swal.showLoading(),
    });

    form.post(props.importUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            Swal.close();
            resetFile();
        },
        onError: () => Swal.close(),
    });
}
</script>

<template>
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <button type="button" class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left"
                :aria-expanded="open ? 'true' : 'false'" @click="open = ! open">
            <span class="text-sm font-semibold text-slate-800">{{ title }}</span>
            <span :class="open ? 'rotate-180' : ''" class="transition-transform">
                <Icon name="chevron-down" class="size-4 text-slate-400" />
            </span>
        </button>

        <div v-show="open" class="border-t border-slate-200 px-5 py-4">
            <slot name="help" />

            <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="requestPreview">
                <div class="min-w-56 flex-1">
                    <label :for="`${noun}-file`" class="block text-sm font-medium text-slate-700">Berkas Excel / CSV</label>
                    <input :id="`${noun}-file`" ref="fileInput" type="file" :accept="accept" @change="pickFile"
                           class="mt-1.5 block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                    <p v-if="form.errors.file" class="mt-1 text-sm text-rose-600">{{ form.errors.file }}</p>
                </div>

                <Button type="submit" :disabled="loading || ! form.file">
                    {{ loading ? 'Membaca…' : 'Impor' }}
                </Button>

                <Button v-if="templateUrl" :href="templateUrl" variant="secondary" download>Unduh template</Button>
            </form>

            <p class="mt-3 text-xs text-slate-500">
                Pratinjau wajib ditampilkan sebelum impor. Anda bisa memeriksa baris bermasalah lalu membatalkan.
            </p>
        </div>
    </div>
</template>
