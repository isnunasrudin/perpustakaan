<script setup>
import { route } from 'ziggy-js';
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import Input from '@/Components/ui/Input.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { rupiah, tanggalWaktu } from '@/lib/format';

const props = defineProps({
    groups: { type: Object, required: true },
    fields: { type: Array, required: true },
    values: { type: Object, default: () => ({}) },
    sampleCode: { type: String, default: '' },
    backups: { type: Array, default: () => [] },
});

const inputName = (key) => key.replaceAll('.', '__');

const initial = Object.fromEntries(
    props.fields.map((field) => [inputName(field.key), props.values[field.key] ?? '']),
);

const form = useForm(initial);

const fieldsByGroup = computed(() =>
    Object.fromEntries(
        Object.keys(props.groups).map((group) => [
            group,
            props.fields.filter((field) => field.group === group),
        ]),
    ),
);

const fineSiswa = Number(props.values['fine.per_day_siswa'] ?? 0);
const fineGuru = Number(props.values['fine.per_day_guru'] ?? 0);
const maxPercent = Number(props.values['fine.max_percent_of_price'] ?? 100);

function submit() {
    form.put(route('settings.update'), { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Pengaturan">
        <PageHeader title="Pengaturan"
                    description="Perubahan berlaku langsung untuk transaksi berikutnya. Hanya administrator yang dapat mengubah." />

        <form class="space-y-6" @submit.prevent="submit">
            <Card v-for="(meta, group) in groups" :key="group" :title="meta.label" :description="meta.description">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Input v-for="field in fieldsByGroup[group]" :key="field.key"
                           v-model="form[inputName(field.key)]"
                           :name="inputName(field.key)"
                           :type="field.input"
                           :label="field.label"
                           :hint="field.hint"
                           :error="form.errors[inputName(field.key)]"
                           :min="field.type === 'int' ? 0 : undefined" />
                </div>

                <div v-if="group === 'denda'" class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                    <p class="font-medium text-slate-700">Contoh perhitungan (terlambat 3 hari)</p>
                    <p class="mt-1">
                        Siswa: 3 &times; {{ rupiah(fineSiswa) }} = <span class="font-semibold">{{ rupiah(fineSiswa * 3) }}</span>
                        &middot; Guru: 3 &times; {{ rupiah(fineGuru) }} = <span class="font-semibold">{{ rupiah(fineGuru * 3) }}</span>
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Denda dibatasi maksimal {{ maxPercent }}% dari harga buku yang tercatat pada eksemplar.
                    </p>
                </div>

                <div v-if="group === 'inventaris'" class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                    <p class="font-medium text-slate-700">Contoh kode yang akan dibuat</p>
                    <p class="mt-1 font-mono text-base font-semibold text-brand-800">{{ sampleCode }}</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Nomor urut berlanjut otomatis dari kode terakhir pada kategori dan tahun yang sama.
                    </p>
                </div>
            </Card>

            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
                <p class="text-xs text-slate-500">
                    Terakhir diperbarui: {{ tanggalWaktu(new Date()) }}
                </p>
                <Button type="submit" :disabled="form.processing">Simpan pengaturan</Button>
            </div>
        </form>

        <Card title="Cadangan database" description="Cadangan otomatis setiap hari pukul 23.00 selama scheduler berjalan." class="mt-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">
                    Tersimpan di <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">storage/app/backups</code>.
                    Maksimal 14 berkas terakhir.
                </p>

                <form method="POST" :action="route('settings.backup')" @submit.prevent="$inertia.post(route('settings.backup'), {}, { preserveScroll: true })">
                    <Button type="submit" variant="secondary" size="sm">Backup sekarang</Button>
                </form>
            </div>

            <ul v-if="backups.length" class="mt-4 divide-y divide-slate-100 border-t border-slate-100">
                <li v-for="backup in backups" :key="backup.name" class="flex items-center justify-between gap-3 py-2 text-sm">
                    <span class="truncate font-mono text-xs text-slate-700">{{ backup.name }}</span>
                    <span class="shrink-0 text-xs text-slate-500">{{ backup.size }} · {{ backup.time }}</span>
                </li>
            </ul>
            <p v-else class="mt-4 text-sm text-slate-500">Belum ada berkas cadangan.</p>
        </Card>
    </AppLayout>
</template>
