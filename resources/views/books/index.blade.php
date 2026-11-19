<x-layouts.app title="Buku">
    <x-ui.page-header title="Buku" description="Katalog bibliografi. Jumlah eksemplar dicatat terpisah per buku fisik.">
        <x-slot:actions>
            <x-ui.button :href="route('books.create')">Tambah buku</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-slot:actions>
            <form method="GET" action="{{ route('books.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari buku</label>
                <input id="q" name="q" value="{{ $search }}" placeholder="Judul, pengarang, ISBN…"
                       class="w-44 rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 sm:w-56">

                <label for="category_id" class="sr-only">Kategori</label>
                <select id="category_id" name="category_id"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->code }}</option>
                    @endforeach
                </select>

                <label for="availability" class="sr-only">Ketersediaan</label>
                <select id="availability" name="availability"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    <option value="">Semua stok</option>
                    <option value="tersedia" @selected($availability === 'tersedia')>Ada eksemplar tersedia</option>
                </select>

                <x-ui.button type="submit" variant="secondary" size="sm">Terapkan</x-ui.button>
            </form>
        </x-slot:actions>

        @if ($books->isEmpty())
            <x-ui.empty title="Belum ada buku"
                        description="Tambahkan katalog buku, lalu catat eksemplar fisiknya beserta kode inventaris.">
                <x-slot:action>
                    <x-ui.button :href="route('books.create')" size="sm">Tambah buku</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Buku</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3">Eksemplar</th>
                            <th class="px-5 py-3">Tersedia</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($books as $book)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($book->coverUrl())
                                            <img src="{{ $book->coverUrl() }}" alt="Sampul {{ $book->title }}"
                                                 class="h-14 w-10 shrink-0 rounded object-cover ring-1 ring-slate-200">
                                        @else
                                            <span class="flex h-14 w-10 shrink-0 items-center justify-center rounded bg-slate-100 text-slate-400 ring-1 ring-slate-200">
                                                <x-ui.icon name="book" class="size-4" />
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('books.show', $book) }}" class="block truncate font-medium text-slate-800 hover:text-brand-700">
                                                {{ $book->title }}
                                            </a>
                                            <p class="truncate text-xs text-slate-500">
                                                {{ $book->author ?: 'Tanpa pengarang' }}@if ($book->published_year) &middot; {{ $book->published_year }}@endif
                                            </p>
                                            @if ($book->ddc_code)
                                                <p class="mt-0.5 font-mono text-[11px] text-slate-400">DDC {{ $book->ddc_code }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    <x-ui.badge variant="neutral">{{ $book->category?->code ?? '—' }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $book->copies_count }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :variant="$book->available_copies_count > 0 ? 'success' : 'warning'">
                                        {{ $book->available_copies_count }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <x-ui.button :href="route('copies.index', $book)" variant="ghost" size="sm">Eksemplar</x-ui.button>
                                        <x-ui.button :href="route('books.edit', $book)" variant="ghost" size="sm">Ubah</x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-5 py-3">{{ $books->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
