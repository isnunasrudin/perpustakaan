<x-layouts.app :title="'Eksemplar — '.$book->title">
    <x-ui.page-header :title="'Eksemplar — '.$book->title"
                      :description="'Kategori '.$book->category?->code.'. Setiap baris mewakili satu buku fisik.'">
        <x-slot:actions>
            <x-ui.button :href="route('books.show', $book)" variant="secondary">Detail buku</x-ui.button>
            <x-ui.button :href="route('books.index')" variant="ghost">Daftar buku</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <x-ui.card title="Daftar eksemplar" :padded="false">
                @if ($book->copies->isEmpty())
                    <x-ui.empty title="Belum ada eksemplar"
                                description="Gunakan formulir di samping untuk menambahkan eksemplar pertama." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-5 py-3">Kode</th>
                                    <th class="px-5 py-3">Rak</th>
                                    <th class="px-5 py-3">Sumber</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($book->copies as $copy)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3">
                                            <p class="font-mono text-xs font-semibold text-slate-700">{{ $copy->inventory_code }}</p>
                                            @if ($copy->condition_note)
                                                <p class="mt-0.5 text-xs text-amber-700">{{ $copy->condition_note }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-slate-600">{{ $copy->shelf_location ?: '—' }}</td>
                                        <td class="px-5 py-3 text-slate-600">{{ $copy->source?->label() }}</td>
                                        <td class="px-5 py-3">
                                            <x-ui.badge :variant="$copy->status->badgeVariant()">{{ $copy->status->label() }}</x-ui.badge>
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center justify-end gap-2">
                                                <x-ui.button :href="route('copies.edit', [$book, $copy])" variant="ghost" size="sm">Ubah</x-ui.button>
                                                <form method="POST" action="{{ route('copies.destroy', [$book, $copy]) }}"
                                                      onsubmit="return confirm('Hapus eksemplar {{ $copy->inventory_code }}?')">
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
                @endif
            </x-ui.card>
        </div>

        <x-ui.card title="Tambah eksemplar" description="Kode dibuat otomatis bila dikosongkan.">
            @include('copies._form', [
                'book' => $book,
                'copy' => new \App\Models\BookCopy([
                    'status' => \App\Enums\CopyStatus::Tersedia,
                    'source' => \App\Enums\BookSource::Pembelian,
                ]),
                'suggestedCode' => $suggestedCode,
            ])
        </x-ui.card>
    </div>
</x-layouts.app>
