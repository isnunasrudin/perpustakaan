@php
    $isUpdate = $copy->exists;
    $submitLabel = $isUpdate ? 'Simpan perubahan' : 'Tambah eksemplar';
@endphp

<form method="POST"
      action="{{ $isUpdate ? route('copies.update', [$book, $copy]) : route('copies.store', $book) }}"
      class="grid gap-4 sm:grid-cols-2">
    @csrf
    @if ($isUpdate)
        @method('PUT')
    @endif

    <x-ui.input name="inventory_code" label="Kode inventaris"
                :value="old('inventory_code', $copy->inventory_code ?? $suggestedCode)"
                maxlength="50" hint="Kosongkan untuk dibuat otomatis."
                class="font-mono" />

    <x-ui.input name="shelf_location" label="Lokasi rak" :value="old('shelf_location', $copy->shelf_location)" maxlength="50"
                placeholder="cth. R-600-02" />

    <x-ui.select name="source" label="Sumber perolehan" required>
        @foreach (\App\Enums\BookSource::cases() as $source)
            <option value="{{ $source->value }}" @selected(old('source', $copy->source?->value ?? 'pembelian') === $source->value)>
                {{ $source->label() }}
            </option>
        @endforeach
    </x-ui.select>

    <x-ui.select name="status" label="Status" required>
        @foreach (\App\Enums\CopyStatus::cases() as $status)
            <option value="{{ $status->value }}" @selected(old('status', $copy->status?->value ?? 'tersedia') === $status->value)>
                {{ $status->label() }}
            </option>
        @endforeach
    </x-ui.select>

    <x-ui.input name="acquired_at" type="date" label="Tanggal perolehan"
                :value="old('acquired_at', $copy->acquired_at?->toDateString())" />

    <x-ui.input name="price" type="number" label="Harga (Rp)" :value="old('price', $copy->price)" min="0" step="500" />

    <x-ui.input name="condition_note" label="Catatan kondisi" :value="old('condition_note', $copy->condition_note)"
                maxlength="255" class="sm:col-span-2" placeholder="cth. sampul lepas, halaman 12 robek" />

    <div class="flex items-center justify-end gap-2 sm:col-span-2">
        @if ($isUpdate)
            <x-ui.button :href="route('copies.index', $book)" variant="secondary">Batal</x-ui.button>
        @endif
        <x-ui.button type="submit">{{ $submitLabel }}</x-ui.button>
    </div>
</form>
