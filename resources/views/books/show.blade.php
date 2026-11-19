<x-layouts.app :title="$book->title">
    <x-ui.page-header :title="$book->title" :description="$book->author ?: 'Tanpa pengarang'">
        <x-slot:actions>
            <x-ui.button :href="route('books.index')" variant="secondary">Kembali</x-ui.button>
            <x-ui.button :href="route('books.edit', $book)" variant="secondary">Ubah data</x-ui.button>
            <x-ui.button :href="route('copies.index', $book)">Kelola eksemplar</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Informasi buku" class="lg:col-span-2">
            <div class="flex flex-col gap-6 sm:flex-row">
                @if ($book->coverUrl())
                    <img src="{{ $book->coverUrl() }}" alt="Sampul {{ $book->title }}"
                         class="h-56 w-40 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                @else
                    <div class="flex h-56 w-40 shrink-0 flex-col items-center justify-center gap-2 rounded-lg bg-slate-100 text-slate-400 ring-1 ring-slate-200">
                        <x-ui.icon name="book" class="size-8" />
                        <span class="text-xs">Tanpa sampul</span>
                    </div>
                @endif

                <dl class="grid flex-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Kategori</dt>
                        <dd class="font-medium text-slate-800">{{ $book->category?->code }} — {{ $book->category?->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Kode DDC</dt>
                        <dd class="font-medium text-slate-800">{{ $book->ddc_code ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Penerbit</dt>
                        <dd class="font-medium text-slate-800">{{ $book->publisher ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Tahun terbit</dt>
                        <dd class="font-medium text-slate-800">{{ $book->published_year ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">ISBN</dt>
                        <dd class="font-medium text-slate-800">{{ $book->isbn ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Bahasa</dt>
                        <dd class="font-medium text-slate-800">{{ $book->language ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Halaman</dt>
                        <dd class="font-medium text-slate-800">{{ $book->pages ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Edisi / Seri</dt>
                        <dd class="font-medium text-slate-800">
                            {{ $book->edition ?: '—' }}@if ($book->series) &middot; {{ $book->series }}@endif
                        </dd>
                    </div>
                </dl>
            </div>

            @if ($book->synopsis)
                <div class="mt-6 border-t border-slate-100 pt-4">
                    <p class="text-sm font-medium text-slate-700">Sinopsis</p>
                    <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $book->synopsis }}</p>
                </div>
            @endif
        </x-ui.card>

        <div class="space-y-6">
            <x-ui.card title="Stok">
                <dl class="grid grid-cols-2 gap-4 text-center">
                    <div class="rounded-lg bg-slate-50 p-3">
                        <dt class="text-xs text-slate-500">Eksemplar</dt>
                        <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $book->copies_count }}</dd>
                    </div>
                    <div class="rounded-lg bg-emerald-50 p-3">
                        <dt class="text-xs text-emerald-700">Tersedia</dt>
                        <dd class="mt-1 text-2xl font-semibold text-emerald-800">{{ $book->available_copies_count }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('books.destroy', $book) }}" class="mt-4"
                      onsubmit="return confirm('Hapus buku {{ $book->title }}?')">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="ghost" size="sm" class="w-full text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                        Hapus buku
                    </x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Daftar eksemplar" :padded="false">
                @if ($book->copies->isEmpty())
                    <x-ui.empty title="Belum ada eksemplar"
                                description="Tambahkan eksemplar agar buku dapat dipinjam.">
                        <x-slot:action>
                            <x-ui.button :href="route('copies.index', $book)" size="sm">Tambah eksemplar</x-ui.button>
                        </x-slot:action>
                    </x-ui.empty>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($book->copies as $copy)
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate font-mono text-xs font-semibold text-slate-700">{{ $copy->inventory_code }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $copy->shelf_location ?: 'Tanpa lokasi rak' }}</p>
                                </div>
                                <x-ui.badge :variant="$copy->status->badgeVariant()">{{ $copy->status->label() }}</x-ui.badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
