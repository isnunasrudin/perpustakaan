<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Icon from '@/Components/ui/Icon.vue';
import ImportPreview from '@/Components/ImportPreview.vue';

const props = defineProps({
    title: { type: String, required: true },
    previewUrl: { type: String, required: true },
    importUrl: { type: String, required: true },
    templateUrl: { type: String, default: null },
    noun: { type: String, default: 'data' },
    accept: { type: String, default: '.csv,.xlsx,.xls,text/csv' },
});

const open = ref(false);
const modal = ref(false);
const preview = ref(null);
const loading = ref(false);
const error = ref('');
const form = useForm({ file: null });
const fileInput = ref(null);

function pickFile(event) {
    form.file = event.target.files?.[0] ?? null;
    preview.value = null;
    error.value = '';
}

function resetFile() {
    form.reset();
    preview.value = null;

    if (fileInput.value) {
        fileInput.value.value = '';
    }
}

async function requestPreview() {
    if (! form.file) {
        error.value = 'Pilih berkas Excel/CSV terlebih dahulu.';

        return;
    }

    loading.value = true;
    error.value = '';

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

        preview.value = await response.json();
        modal.value = true;
    } catch (requestError) {
        error.value = requestError.message;
    } finally {
        loading.value = false;
    }
}

function confirmImport() {
    form.post(props.importUrl, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            modal.value = false;
            resetFile();
        },
    });
}

function closeModal() {
    if (! form.processing) {
        modal.value = false;
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && modal.value) {
        closeModal();
    }
}

onMounted(() => document.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', onKeydown));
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

            <p v-if="error" class="mt-2 text-sm text-rose-600">{{ error }}</p>
            <p class="mt-3 text-xs text-slate-500">
                Pratinjau wajib ditampilkan sebelum impor. Anda bisa memeriksa baris bermasalah lalu membatalkan.
            </p>
        </div>

        <Teleport to="body">
            <div v-if="modal" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-950/45 p-4 backdrop-blur-sm sm:items-center"
                 role="dialog" aria-modal="true" aria-labelledby="import-preview-title" @click.self="closeModal">
                <div class="my-4 w-full max-w-5xl overflow-hidden rounded-2xl border border-slate-200 bg-parchment shadow-2xl">
                    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                        <div>
                            <h2 id="import-preview-title" class="font-display text-xl text-slate-900">Pratinjau impor {{ noun }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Periksa hasil di bawah. Impor baru dijalankan setelah Anda menekan “Impor sekarang”.
                            </p>
                        </div>
                        <button type="button" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                aria-label="Tutup pratinjau" @click="closeModal">
                            <Icon name="close" class="size-5" />
                        </button>
                    </div>

                    <div v-if="preview" class="max-h-[70vh] overflow-y-auto p-4">
                        <ImportPreview :preview="preview" :noun="noun" compact />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-5 py-3">
                        <p class="text-xs text-slate-500">
                            {{ preview?.summary.valid ?? 0 }} baris siap diimpor
                            <span v-if="(preview?.summary.skipped ?? 0) + (preview?.summary.error ?? 0) > 0">
                                · {{ (preview?.summary.skipped ?? 0) + (preview?.summary.error ?? 0) }} dilewati/gagal
                            </span>
                        </p>

                        <div class="flex items-center gap-2">
                            <Button variant="secondary" :disabled="form.processing" @click="closeModal">Batal</Button>
                            <Button :disabled="form.processing || (preview?.summary.valid ?? 0) === 0" @click="confirmImport">
                                {{ form.processing ? 'Mengimpor…' : 'Impor sekarang' }}
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
