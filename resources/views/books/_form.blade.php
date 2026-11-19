@props(['book', 'categories'])

<form method="POST"
      action="{{ $book->exists ? route('books.update', $book) : route('books.store') }}"
      enctype="multipart/form-data"
      class="grid gap-6 lg:grid-cols-3">
    @csrf
    @if ($book->exists)
        @method('PUT')
    @endif

    <div class="space-y-4 lg:col-span-2">
        <x-ui.input name="title" label="Judul" :value="old('title', $book->title)" required maxlength="255" />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="author" label="Pengarang" :value="old('author', $book->author)" maxlength="255" />
            <x-ui.input name="publisher" label="Penerbit" :value="old('publisher', $book->publisher)" maxlength="255" />
            <x-ui.input name="published_year" type="number" label="Tahun terbit" :value="old('published_year', $book->published_year)"
                        min="1900" max="{{ (int) date('Y') + 1 }}" />
            <x-ui.input name="isbn" label="ISBN" :value="old('isbn', $book->isbn)" maxlength="30" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.select name="category_id" label="Kategori" required>
                <option value="">— pilih kategori —</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) old('category_id', $book->category_id) === $category->id)>
                        {{ $category->code }} — {{ $category->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.input name="ddc_code" label="Kode DDC" :value="old('ddc_code', $book->ddc_code)" maxlength="20"
                        placeholder="cth. 005.133" hint="Opsional, bila berbeda dari kode kategori." />
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <x-ui.input name="language" label="Bahasa" :value="old('language', $book->language ?? 'Indonesia')" maxlength="30" />
            <x-ui.input name="pages" type="number" label="Jumlah halaman" :value="old('pages', $book->pages)" min="1" />
            <x-ui.input name="edition" label="Edisi" :value="old('edition', $book->edition)" maxlength="50" />
        </div>

        <x-ui.input name="series" label="Seri" :value="old('series', $book->series)" maxlength="100" />

        <x-ui.textarea name="synopsis" label="Sinopsis / catatan" rows="4">{{ old('synopsis', $book->synopsis) }}</x-ui.textarea>
    </div>

    <div class="space-y-4">
        <div class="space-y-2">
            <p class="text-sm font-medium text-slate-700">Sampul</p>

            @if ($book->coverUrl())
                <img src="{{ $book->coverUrl() }}" alt="Sampul {{ $book->title }}"
                     class="h-48 w-32 rounded-lg object-cover ring-1 ring-slate-200">
            @endif

            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"
                   class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
            <p class="text-xs text-slate-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
            @error('cover')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
            Setelah buku disimpan, tambahkan eksemplar fisik pada halaman detail buku.
            Satu eksemplar memiliki satu kode inventaris yang bisa ditempel/di-scan.
        </div>
    </div>

    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4 lg:col-span-3">
        <x-ui.button :href="$book->exists ? route('books.show', $book) : route('books.index')" variant="secondary">Batal</x-ui.button>
        <x-ui.button type="submit">{{ $book->exists ? 'Simpan perubahan' : 'Simpan buku' }}</x-ui.button>
    </div>
</form>
