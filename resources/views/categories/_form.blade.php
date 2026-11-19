@props(['category'])

<form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
    @csrf
    @if ($category->exists)
        @method('PUT')
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.input name="code" label="Kode" :value="old('code', $category->code)" required maxlength="10"
                    placeholder="cth. 600 atau FKS" hint="Dipakai pada kode inventaris." class="sm:col-span-1" />

        <x-ui.input name="name" label="Nama kategori" :value="old('name', $category->name)" required maxlength="100"
                    placeholder="cth. Teknologi dan Ilmu Terapan" class="sm:col-span-2" />

        <x-ui.input name="description" label="Keterangan" :value="old('description', $category->description)"
                    maxlength="255" class="sm:col-span-3" hint="Opsional, misal cakupan DDC." />
    </div>

    <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
        <x-ui.button :href="route('categories.index')" variant="secondary">Batal</x-ui.button>
        <x-ui.button type="submit">{{ $category->exists ? 'Simpan perubahan' : 'Simpan kategori' }}</x-ui.button>
    </div>
</form>
