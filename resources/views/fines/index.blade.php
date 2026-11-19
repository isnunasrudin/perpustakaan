<x-layouts.app title="Denda">
    <x-ui.page-header title="Denda"
                      description="Denda keterlambatan, kerusakan, dan kehilangan. Pembayaran dapat dicicil atau dibebaskan dengan alasan." />

    <section class="mb-5 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
            <p class="text-sm text-rose-700">Belum lunas</p>
            <p class="mt-1 text-2xl font-semibold text-rose-800">{{ formatRupiah($summary['belum']) }}</p>
            <p class="text-xs text-rose-600">{{ $summary['jumlah_belum'] }} catatan denda</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-sm text-emerald-700">Lunas bulan ini</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-800">{{ formatRupiah($summary['lunas_bulan_ini']) }}</p>
            <p class="text-xs text-emerald-600">{{ now()->translatedFormat('F Y') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Aturan berlaku</p>
            <ul class="mt-1 space-y-0.5 text-xs text-slate-600">
                <li>Siswa: {{ formatRupiah((int) setting('fine.per_day_siswa', 0)) }}/hari</li>
                <li>Guru: {{ formatRupiah((int) setting('fine.per_day_guru', 0)) }}/hari</li>
                <li>Maks. {{ (int) setting('fine.max_percent_of_price', 100) }}% harga buku</li>
            </ul>
        </div>
    </section>

    <x-ui.card :padded="false">
        <x-slot:actions>
            <form method="GET" action="{{ route('fines.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari denda</label>
                <input id="q" name="q" value="{{ $search }}" placeholder="Anggota / kode pinjaman…"
                       class="w-40 rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 sm:w-52">

                <label for="status" class="sr-only">Status</label>
                <select id="status" name="status"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    <option value="belum" @selected($status === 'belum')>Belum lunas</option>
                    <option value="lunas" @selected($status === 'lunas')>Lunas / dibebaskan</option>
                    <option value="semua" @selected($status === 'semua')>Semua</option>
                </select>

                <label for="type" class="sr-only">Jenis</label>
                <select id="type" name="type"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $fineType)
                        <option value="{{ $fineType->value }}" @selected($type === $fineType->value)>{{ $fineType->label() }}</option>
                    @endforeach
                </select>

                <x-ui.button type="submit" variant="secondary" size="sm">Terapkan</x-ui.button>
            </form>
        </x-slot:actions>

        @if ($fines->isEmpty())
            <x-ui.empty title="Tidak ada denda"
                        description="Belum ada catatan denda yang cocok dengan filter ini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Denda</th>
                            <th class="px-5 py-3">Dibayar</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($fines as $fine)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $fine->user?->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $fine->user?->nis_nip ?: $fine->user?->username }}
                                        &middot; {{ $fine->loan?->code }}
                                    </p>
                                    <p class="text-xs text-slate-400">{{ $fine->loan?->copy?->book?->title }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :variant="$fine->type->badgeVariant()">{{ $fine->type->label() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ formatRupiah($fine->amount) }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ formatRupiah($fine->paid_amount) }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :variant="$fine->statusBadgeVariant()">{{ $fine->statusLabel() }}</x-ui.badge>
                                    @if ($fine->waived_reason)
                                        <p class="mt-1 max-w-40 truncate text-xs text-slate-500" title="{{ $fine->waived_reason }}">
                                            {{ $fine->waived_reason }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($fine->isPaid())
                                        <p class="text-right text-xs text-slate-400">
                                            {{ $fine->processedBy?->name }}<br>
                                            {{ formatTanggal($fine->paid_at, 'short') }}
                                        </p>
                                    @else
                                        <div data-vue="dropdown" class="relative flex justify-end">
                                            <button type="button" ref="toggle" v-on:click="toggle()"
                                                    v-bind:aria-expanded="open ? 'true' : 'false'"
                                                    class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100">
                                                Tindakan
                                            </button>

                                            <div ref="menu" v-show="open" v-cloak
                                                 class="absolute right-0 top-full z-20 mt-1 w-64 space-y-3 rounded-lg border border-slate-200 bg-white p-3 text-left shadow-lg">
                                                <form method="POST" action="{{ route('fines.pay', $fine) }}" class="space-y-2">
                                                    @csrf
                                                    <label for="amount-{{ $fine->id }}" class="block text-xs font-medium text-slate-600">
                                                        Nominal bayar (sisa {{ formatRupiah($fine->outstanding()) }})
                                                    </label>
                                                    <input id="amount-{{ $fine->id }}" name="amount" type="number" min="1"
                                                           max="{{ $fine->outstanding() }}" placeholder="Kosongkan = lunas"
                                                           class="block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                                    <x-ui.button type="submit" size="sm" class="w-full">Catat pembayaran</x-ui.button>
                                                </form>

                                                <form method="POST" action="{{ route('fines.waive', $fine) }}" class="space-y-2 border-t border-slate-100 pt-2">
                                                    @csrf
                                                    <label for="reason-{{ $fine->id }}" class="block text-xs font-medium text-slate-600">
                                                        Bebaskan denda
                                                    </label>
                                                    <input id="reason-{{ $fine->id }}" name="waived_reason" required minlength="5"
                                                           placeholder="Alasan pembebasan"
                                                           class="block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                                    <x-ui.button type="submit" variant="secondary" size="sm" class="w-full">Bebaskan</x-ui.button>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-5 py-3">{{ $fines->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
