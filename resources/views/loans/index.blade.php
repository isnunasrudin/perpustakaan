@php
    $statusOptions = [
        'aktif' => 'Aktif (belum kembali)',
        'terlambat' => 'Terlambat',
        'dikembalikan' => 'Sudah dikembalikan',
        'hilang' => 'Hilang',
        'semua' => 'Semua',
    ];
@endphp

<x-layouts.app title="Pinjaman">
    <x-ui.page-header title="Pinjaman"
                      description="Seluruh transaksi peminjaman. Peminjaman aktif dan yang terlambat ditampilkan lebih dahulu.">
        <x-slot:actions>
            <x-ui.button :href="route('circulation.index')">Meja sirkulasi</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Aktif', 'value' => $summary['aktif'], 'variant' => 'text-slate-900'],
            ['label' => 'Terlambat', 'value' => $summary['terlambat'], 'variant' => 'text-rose-600'],
            ['label' => 'Dipinjam hari ini', 'value' => $summary['hari_ini'], 'variant' => 'text-slate-900'],
            ['label' => 'Kembali hari ini', 'value' => $summary['dikembalikan_hari_ini'], 'variant' => 'text-emerald-600'],
        ] as $card)
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-sm text-slate-500">{{ $card['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold {{ $card['variant'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </section>

    <x-ui.card :padded="false">
        <x-slot:actions>
            <form method="GET" action="{{ route('loans.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari pinjaman</label>
                <input id="q" name="q" value="{{ $search }}" placeholder="Kode, anggota, eksemplar…"
                       class="w-44 rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 sm:w-56">

                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <x-ui.button type="submit" variant="secondary" size="sm">Terapkan</x-ui.button>
            </form>
        </x-slot:actions>

        @if ($loans->isEmpty())
            <x-ui.empty title="Tidak ada transaksi"
                        description="Belum ada pinjaman yang cocok dengan filter ini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode / eksemplar</th>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Pinjam</th>
                            <th class="px-5 py-3">Jatuh tempo</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($loans as $loan)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-mono text-xs font-semibold text-slate-700">{{ $loan->code }}</p>
                                    <p class="mt-0.5 text-sm text-slate-800">{{ $loan->copy?->book?->title }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $loan->copy?->inventory_code }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="text-slate-800">{{ $loan->user?->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $loan->user?->nis_nip ?: $loan->user?->username }}
                                    </p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ formatTanggal($loan->borrowed_at, 'short') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ formatTanggal($loan->due_at, 'short') }}</td>
                                <td class="px-5 py-3">
                                    @if ($loan->isOverdue())
                                        <x-ui.badge variant="danger">Terlambat {{ abs($loan->daysRemaining()) }} hari</x-ui.badge>
                                    @elseif ($loan->isActive())
                                        <x-ui.badge variant="info">Dipinjam</x-ui.badge>
                                    @else
                                        <x-ui.badge :variant="$loan->status->badgeVariant()">{{ $loan->status->label() }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <x-ui.button :href="route('loans.show', $loan)" variant="ghost" size="sm">Detail</x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-5 py-3">{{ $loans->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
