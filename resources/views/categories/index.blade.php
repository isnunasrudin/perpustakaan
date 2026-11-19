<x-layouts.app title="Kategori">
    <x-ui.page-header title="Kategori" description="Kategori mengikuti klasifikasi DDC (000–900) ditambah kategori praktis seperti Fiksi dan Referensi.">
        <x-slot:actions>
            <x-ui.button :href="route('categories.create')">Tambah kategori</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-slot:actions>
            <form method="GET" action="{{ route('categories.index') }}" class="flex items-center gap-2">
                <label for="q" class="sr-only">Cari kategori</label>
                <input id="q" name="q" value="{{ $search }}" placeholder="Cari kode atau nama…"
                       class="w-44 rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 sm:w-56">
                <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>
            </form>
        </x-slot:actions>

        @if ($categories->isEmpty())
            <x-ui.empty title="Belum ada kategori"
                        description="Tambahkan kategori seperti 000 Karya Umum, 600 Teknologi, atau Fiksi.">
                <x-slot:action>
                    <x-ui.button :href="route('categories.create')" size="sm">Tambah kategori</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Nama kategori</th>
                            <th class="px-5 py-3">Keterangan</th>
                            <th class="px-5 py-3">Judul buku</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($categories as $category)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-slate-700">{{ $category->code }}</td>
                                <td class="px-5 py-3 text-slate-800">{{ $category->name }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $category->description ?: '—' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $category->books_count }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <x-ui.button :href="route('categories.edit', $category)" variant="ghost" size="sm">Ubah</x-ui.button>
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                              onsubmit="return confirm('Hapus kategori {{ $category->code }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="ghost" size="sm" class="text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                                                Hapus
                                            </x-ui.button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-slate-200 px-5 py-3">{{ $categories->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
