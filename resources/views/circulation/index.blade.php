<x-layouts.app title="Meja sirkulasi">
    <x-ui.page-header title="Meja sirkulasi"
                      description="Scan kode inventaris atau cari anggota. Semua aturan pinjam dan denda mengikuti halaman Pengaturan." />

    <div class="grid gap-5 md:grid-cols-2">
        <x-ui.card title="Cari anggota" description="Nama, username, atau NIS/NIP">
            <form method="GET" action="{{ route('circulation.index') }}" class="flex gap-2">
                <label for="member" class="sr-only">Anggota</label>
                <input id="member" name="member" value="{{ $memberQuery }}" placeholder="cth. siswa1 / 0051234567"
                       autocomplete="off"
                       class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Scan / cari eksemplar" description="Kode inventaris pada label buku">
            <form method="GET" action="{{ route('circulation.index') }}" class="flex gap-2">
                <label for="code" class="sr-only">Kode eksemplar</label>
                <input id="code" name="code" value="{{ $codeQuery }}" placeholder="cth. FKS-2026-0001"
                       autocomplete="off" autofocus
                       class="block w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                <x-ui.button type="submit" variant="secondary">Cari</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    @if ($memberQuery !== '' && ! $member)
        <x-ui.alert variant="warning" class="mt-5">
            Anggota dengan kata kunci <span class="font-semibold">{{ $memberQuery }}</span> tidak ditemukan.
        </x-ui.alert>
    @endif

    @if ($codeQuery !== '' && ! $copy)
        <x-ui.alert variant="warning" class="mt-5">
            Eksemplar dengan kode <span class="font-semibold">{{ $codeQuery }}</span> tidak ditemukan.
        </x-ui.alert>
    @endif

    <div class="mt-5 space-y-5">
        {{-- Panel anggota --}}
        @if ($member)
            <x-ui.card :padded="false">
                <x-slot:title>Anggota: {{ $member->name }}</x-slot:title>
                <x-slot:description>
                    {{ $member->username }} &middot; {{ $member->role->label() }}
                    @if ($member->classroom) &middot; {{ $member->classroom->name }} @endif
                    @if ($member->nis_nip) &middot; NIS/NIP {{ $member->nis_nip }} @endif
                </x-slot:description>

                <div class="grid gap-4 border-b border-slate-200 px-5 py-4 sm:grid-cols-4">
                    <div>
                        <p class="text-xs text-slate-500">Pinjaman aktif</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $quotas['active'] }} / {{ $quotas['max'] }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Lama pinjam</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $quotas['days'] }} hari</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Maks. perpanjangan</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $quotas['extensions'] }}&times;</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Denda belum lunas</p>
                        <p class="text-lg font-semibold {{ $unpaidFine > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                            {{ formatRupiah($unpaidFine) }}
                        </p>
                    </div>
                </div>

                @if ($overdueCount > 0)
                    <div class="border-b border-slate-200 px-5 py-3">
                        <x-ui.alert variant="danger" :dismissible="false">
                            {{ $overdueCount }} pinjaman sudah terlambat. Peminjaman baru diblokir sampai diselesaikan.
                        </x-ui.alert>
                    </div>
                @elseif ($unpaidFine > 0)
                    <div class="border-b border-slate-200 px-5 py-3">
                        <x-ui.alert variant="warning" :dismissible="false">
                            Masih ada denda belum lunas. Peminjaman baru diblokir sampai denda dibayar atau dibebaskan.
                        </x-ui.alert>
                    </div>
                @endif

                @if ($activeLoans->isEmpty())
                    <x-ui.empty title="Tidak ada pinjaman aktif"
                                description="Anggota ini dapat meminjam buku baru sesuai kuota." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Eksemplar</th>
                                    <th class="px-5 py-3">Jatuh tempo</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($activeLoans as $active)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3">
                                            <p class="font-medium text-slate-800">{{ $active->copy->book?->title }}</p>
                                            <p class="font-mono text-xs text-slate-500">{{ $active->copy->inventory_code }}</p>
                                            <p class="text-xs text-slate-400">{{ $active->code }}</p>
                                        </td>
                                        <td class="px-5 py-3 text-slate-600">{{ formatTanggal($active->due_at, 'short') }}</td>
                                        <td class="px-5 py-3">
                                            @if ($active->isOverdue())
                                                <x-ui.badge variant="danger">Terlambat {{ abs($active->daysRemaining()) }} hari</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="info">Sisa {{ $active->daysRemaining() }} hari</x-ui.badge>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="flex flex-wrap items-center justify-end gap-2">
                                                <form method="POST" action="{{ route('circulation.extend', $active) }}">
                                                    @csrf
                                                    <x-ui.button type="submit" variant="ghost" size="sm">Perpanjang</x-ui.button>
                                                </form>
                                                <x-ui.button :href="route('circulation.index', ['member' => $member->username, 'code' => $active->copy->inventory_code])"
                                                             size="sm">Proses kembali</x-ui.button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="border-t border-slate-200 px-5 py-4">
                    <p class="mb-2 text-sm font-medium text-slate-700">Pinjamkan buku baru</p>
                    <form method="POST" action="{{ route('circulation.store') }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <input type="hidden" name="member" value="{{ $member->username }}">
                        <div class="min-w-48 flex-1">
                            <label for="inventory_code" class="sr-only">Kode eksemplar</label>
                            <input id="inventory_code" name="inventory_code" value="{{ old('inventory_code') }}"
                                   placeholder="Scan / ketik kode eksemplar"
                                   class="block w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <div class="min-w-40 flex-1">
                            <label for="notes" class="sr-only">Catatan</label>
                            <input id="notes" name="notes" value="{{ old('notes') }}" placeholder="Catatan (opsional)"
                                   class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                        </div>
                        <x-ui.button type="submit">Pinjamkan</x-ui.button>
                    </form>
                    @error('inventory_code')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    @error('circulation')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </x-ui.card>
        @endif

        {{-- Panel eksemplar --}}
        @if ($copy)
            <x-ui.card :padded="false">
                <x-slot:title>Eksemplar: {{ $copy->inventory_code }}</x-slot:title>
                <x-slot:description>
                    {{ $copy->book?->title }} &middot; {{ $copy->book?->category?->code }}
                    @if ($copy->shelf_location) &middot; rak {{ $copy->shelf_location }} @endif
                </x-slot:description>

                <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
                    <x-ui.badge :variant="$copy->status->badgeVariant()">{{ $copy->status->label() }}</x-ui.badge>
                    @if ($copy->price)
                        <span class="text-sm text-slate-500">Harga buku {{ formatRupiah($copy->price) }}</span>
                    @endif
                    @if ($copy->condition_note)
                        <span class="text-sm text-amber-700">{{ $copy->condition_note }}</span>
                    @endif
                </div>

                @if ($activeLoan)
                    <div class="space-y-4 px-5 py-4">
                        <div class="rounded-lg bg-slate-50 p-4 text-sm">
                            <p class="font-medium text-slate-800">Sedang dipinjam</p>
                            <p class="mt-1 text-slate-600">
                                {{ $activeLoan->user->name }}
                                @if ($activeLoan->user->classroom) &middot; {{ $activeLoan->user->classroom->name }} @endif
                                &middot; dipinjam {{ formatTanggal($activeLoan->borrowed_at, 'short') }}
                            </p>
                            <p class="mt-1 text-slate-600">
                                Jatuh tempo <span class="font-medium">{{ formatTanggal($activeLoan->due_at, 'short') }}</span>
                                &middot; perpanjangan {{ $activeLoan->extensions_count }}&times;
                                &middot; petugas {{ $activeLoan->borrowedBy?->name ?? '—' }}
                            </p>
                            @if ($finePreview['amount'] > 0)
                                <p class="mt-2 text-rose-700">
                                    Terlambat {{ $finePreview['days'] }} hari &times; {{ formatRupiah($finePreview['rate']) }}
                                    = <span class="font-semibold">{{ formatRupiah($finePreview['amount']) }}</span>
                                </p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('circulation.return', $activeLoan) }}" class="space-y-3">
                            @csrf
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="checkbox" name="pay_fine" value="1"
                                               class="size-4 rounded border-slate-300 text-brand-700 focus:ring-2 focus:ring-brand-500/40">
                                        Denda dibayar tunai sekarang
                                    </label>
                                    <label for="waive_reason" class="block text-xs text-slate-500">atau bebankan denda dengan alasan</label>
                                    <input id="waive_reason" name="waive_reason" value="{{ old('waive_reason') }}"
                                           placeholder="cth. sakit, izin kegiatan sekolah"
                                           class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                </div>
                                <div>
                                    <label for="return_notes" class="block text-xs text-slate-500">Catatan kondisi saat kembali</label>
                                    <input id="return_notes" name="notes" value="{{ old('notes') }}"
                                           placeholder="cth. sampul lepas"
                                           class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                                </div>
                            </div>

                            @error('waive_reason')
                                <p class="text-sm text-rose-600">{{ $message }}</p>
                            @enderror

                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.button type="submit">Catat pengembalian</x-ui.button>
                                <x-ui.button :href="route('loans.show', $activeLoan)" variant="secondary">Detail pinjaman</x-ui.button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('circulation.lost', $activeLoan) }}"
                              onsubmit="return confirm('Tandai eksemplar ini hilang? Akan dibuat denda seharga buku.')"
                              class="border-t border-slate-100 pt-3">
                            @csrf
                            <input type="hidden" name="notes" value="Dilaporkan hilang di meja sirkulasi">
                            <x-ui.button type="submit" variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                                Tandai hilang
                            </x-ui.button>
                        </form>
                    </div>
                @elseif ($copy->isAvailable())
                    <div class="space-y-3 px-5 py-4">
                        <p class="text-sm text-slate-600">Eksemplar tersedia. Masukkan anggota yang akan meminjam.</p>

                        <form method="POST" action="{{ route('circulation.store') }}" class="flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="hidden" name="inventory_code" value="{{ $copy->inventory_code }}">
                            <div class="min-w-48 flex-1">
                                <label for="copy_member" class="sr-only">Anggota</label>
                                <input id="copy_member" name="member" value="{{ $member?->username ?? old('member') }}"
                                       placeholder="Nama / username / NIS anggota"
                                       class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                            </div>
                            <div class="min-w-40 flex-1">
                                <label for="copy_notes" class="sr-only">Catatan</label>
                                <input id="copy_notes" name="notes" value="{{ old('notes') }}" placeholder="Catatan (opsional)"
                                       class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                            </div>
                            <x-ui.button type="submit">Pinjamkan</x-ui.button>
                        </form>

                        @error('member')
                            <p class="text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="px-5 py-6">
                        <x-ui.alert variant="warning" :dismissible="false">
                            Eksemplar berstatus {{ $copy->status->label() }} sehingga tidak dapat dipinjam.
                            @if ($copy->condition_note) Catatan: {{ $copy->condition_note }}. @endif
                        </x-ui.alert>
                    </div>
                @endif
            </x-ui.card>
        @endif

        @if (! $member && ! $copy)
            <x-ui.card>
                <x-ui.empty title="Belum ada yang dipilih"
                            description="Cari anggota untuk melihat pinjaman aktif dan kuotanya, atau scan kode eksemplar untuk meminjamkan/mengembalikan." />
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
