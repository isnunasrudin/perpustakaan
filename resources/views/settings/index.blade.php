@php
    $fineSiswa = (int) ($values['fine.per_day_siswa'] ?? 0);
    $fineGuru = (int) ($values['fine.per_day_guru'] ?? 0);
    $maxPercent = (int) ($values['fine.max_percent_of_price'] ?? 100);
@endphp

<x-layouts.app title="Pengaturan">
    <x-ui.page-header title="Pengaturan"
                      description="Perubahan berlaku langsung untuk transaksi berikutnya. Hanya administrator yang dapat mengubah." />

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        @foreach ($groups as $groupKey => $group)
            @php $groupFields = array_values(array_filter($fields, fn ($field) => $field['group'] === $groupKey)); @endphp

            <x-ui.card :title="$group['label']" :description="$group['description']">
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($groupFields as $field)
                        @php $inputName = \App\Http\Controllers\SettingController::inputName($field['key']); @endphp

                        <x-ui.input
                            :name="$inputName"
                            :type="$field['input']"
                            :label="$field['label']"
                            :hint="$field['hint']"
                            :value="old($inputName, $values[$field['key']] ?? '')"
                            :min="$field['type'] === 'int' ? 0 : null"
                        />
                    @endforeach
                </div>

                @if ($groupKey === 'denda')
                    <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                        <p class="font-medium text-slate-700">Contoh perhitungan (terlambat 3 hari)</p>
                        <p class="mt-1">
                            Siswa: 3 &times; {{ formatRupiah($fineSiswa) }} = <span class="font-semibold">{{ formatRupiah($fineSiswa * 3) }}</span>
                            &middot; Guru: 3 &times; {{ formatRupiah($fineGuru) }} = <span class="font-semibold">{{ formatRupiah($fineGuru * 3) }}</span>
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Denda dibatasi maksimal {{ $maxPercent }}% dari harga buku yang tercatat pada eksemplar.
                        </p>
                    </div>
                @endif

                @if ($groupKey === 'inventaris')
                    <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                        <p class="font-medium text-slate-700">Contoh kode yang akan dibuat</p>
                        <p class="mt-1 font-mono text-base font-semibold text-brand-800">{{ $sampleCode }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Nomor urut berlanjut otomatis dari kode terakhir pada kategori dan tahun yang sama.
                            Kode yang sudah ada tidak berubah.
                        </p>
                    </div>
                @endif
            </x-ui.card>
        @endforeach

        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            <p class="text-xs text-slate-500">
                Terakhir diperbarui:
                {{ formatTanggal(\App\Models\Setting::query()->max('updated_at'), 'datetime') }}
            </p>
            <x-ui.button type="submit">Simpan pengaturan</x-ui.button>
        </div>
    </form>
</x-layouts.app>
