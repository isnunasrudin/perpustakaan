<x-layouts.app :title="'Pinjaman '.$loan->code">
    <x-ui.page-header :title="'Pinjaman '.$loan->code"
                      :description="$loan->copy?->book?->title.' — '.$loan->copy?->inventory_code">
        <x-slot:actions>
            <x-ui.button :href="route('loans.index')" variant="secondary">Daftar pinjaman</x-ui.button>
            @if ($loan->isActive())
                <x-ui.button :href="route('circulation.index', ['member' => $loan->user->username, 'code' => $loan->copy->inventory_code])">
                    Proses di meja sirkulasi
                </x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card title="Ringkasan">
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Anggota</dt>
                        <dd class="font-medium text-slate-900">{{ $loan->user?->name }}</dd>
                        <dd class="text-xs text-slate-500">
                            {{ $loan->user?->username }}
                            @if ($loan->user?->classroom) &middot; {{ $loan->user->classroom->name }} @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Eksemplar</dt>
                        <dd class="font-medium text-slate-900">{{ $loan->copy?->inventory_code }}</dd>
                        <dd class="text-xs text-slate-500">{{ $loan->copy?->book?->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Tanggal pinjam</dt>
                        <dd class="font-medium text-slate-900">{{ formatTanggal($loan->borrowed_at, 'datetime') }}</dd>
                        <dd class="text-xs text-slate-500">Petugas: {{ $loan->borrowedBy?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Jatuh tempo</dt>
                        <dd class="font-medium text-slate-900">{{ formatTanggal($loan->due_at, 'datetime') }}</dd>
                        <dd class="text-xs {{ $loan->isOverdue() ? 'text-rose-600' : 'text-slate-500' }}">
                            {{ $loan->isOverdue() ? 'Terlambat '.abs($loan->daysRemaining()).' hari' : 'Sisa '.max(0, $loan->daysRemaining()).' hari' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Tanggal kembali</dt>
                        <dd class="font-medium text-slate-900">{{ formatTanggal($loan->returned_at, 'datetime') }}</dd>
                        <dd class="text-xs text-slate-500">Petugas: {{ $loan->returnedTo?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Status</dt>
                        <dd><x-ui.badge :variant="$loan->status->badgeVariant()">{{ $loan->status->label() }}</x-ui.badge></dd>
                        <dd class="mt-1 text-xs text-slate-500">Perpanjangan {{ $loan->extensions_count }}&times;</dd>
                    </div>
                </dl>

                @if ($loan->notes)
                    <div class="mt-4 border-t border-slate-100 pt-3">
                        <p class="text-xs text-slate-500">Catatan</p>
                        <p class="text-sm text-slate-700">{{ $loan->notes }}</p>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Riwayat perpanjangan" :padded="false">
                @if ($loan->extensions->isEmpty())
                    <x-ui.empty title="Belum pernah diperpanjang" />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($loan->extensions as $extension)
                            <li class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                                <div>
                                    <p class="text-slate-700">
                                        {{ formatTanggal($extension->previous_due_at, 'short') }}
                                        &rarr; <span class="font-medium">{{ formatTanggal($extension->new_due_at, 'short') }}</span>
                                    </p>
                                    <p class="text-xs text-slate-500">Oleh {{ $extension->approvedBy?->name ?? '—' }}</p>
                                </div>
                                <span class="text-xs text-slate-400">{{ formatTanggal($extension->created_at, 'datetime') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>

            <x-ui.card title="Denda" :padded="false">
                @if ($loan->fines->isEmpty())
                    <x-ui.empty title="Tidak ada denda"
                                description="Pinjaman ini tidak dikenakan denda." />
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($loan->fines as $fine)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-800">
                                        {{ $fine->type->label() }} — {{ formatRupiah($fine->amount) }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Dibayar {{ formatRupiah($fine->paid_amount) }}
                                        @if ($fine->waived_reason) &middot; dibebaskan: {{ $fine->waived_reason }} @endif
                                        @if ($fine->processedBy) &middot; oleh {{ $fine->processedBy->name }} @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-slate-500">Sisa {{ formatRupiah($fine->outstanding()) }}</span>
                                    <x-ui.badge :variant="$fine->statusBadgeVariant()">{{ $fine->statusLabel() }}</x-ui.badge>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="border-t border-slate-200 px-5 py-3 text-right">
                        <x-ui.button :href="route('fines.index', ['q' => $loan->user->username])" variant="secondary" size="sm">
                            Kelola denda
                        </x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card title="Perhitungan denda berjalan">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Hari terlambat</dt>
                        <dd class="font-medium text-slate-900">{{ $fineSummary['days'] }} hari</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Tarif per hari</dt>
                        <dd class="font-medium text-slate-900">{{ formatRupiah($fineSummary['rate']) }}</dd>
                    </div>
                    <div class="flex justify-between border-t border-slate-100 pt-2">
                        <dt class="text-slate-500">Denda</dt>
                        <dd class="font-semibold text-slate-900">{{ formatRupiah($fineSummary['amount']) }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-xs text-slate-500">
                    Dihitung terhadap tanggal {{ $loan->returned_at ? 'kembali' : 'hari ini' }},
                    dibatasi {{ (int) setting('fine.max_percent_of_price', 100) }}% harga buku.
                </p>
            </x-ui.card>

            @if ($loan->isActive())
                <x-ui.card title="Tindakan">
                    <div class="space-y-3">
                        <form method="POST" action="{{ route('circulation.extend', $loan) }}">
                            @csrf
                            <x-ui.button type="submit" variant="secondary" class="w-full">Perpanjang pinjaman</x-ui.button>
                        </form>

                        <a href="{{ route('circulation.index', ['member' => $loan->user->username, 'code' => $loan->copy->inventory_code]) }}"
                           class="block">
                            <x-ui.button class="w-full">Proses pengembalian</x-ui.button>
                        </a>

                        <form method="POST" action="{{ route('circulation.lost', $loan) }}"
                              onsubmit="return confirm('Tandai eksemplar hilang? Denda seharga buku akan dibuat.')">
                            @csrf
                            <input type="hidden" name="notes" value="Dilaporkan hilang">
                            <x-ui.button type="submit" variant="ghost" class="w-full text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                                Tandai hilang
                            </x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>
</x-layouts.app>
