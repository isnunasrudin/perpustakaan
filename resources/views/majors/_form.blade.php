@props(['major'])

<form method="POST" action="{{ $major->exists ? route('majors.update', $major) : route('majors.store') }}">
    @csrf
    @if ($major->exists)
        @method('PUT')
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.input name="code" label="Kode jurusan" :value="old('code', $major->code)" required maxlength="20"
                    placeholder="cth. TKJ" hint="Huruf/angka tanpa spasi, maksimal 20 karakter." />

        <x-ui.input name="name" label="Nama jurusan" :value="old('name', $major->name)" required maxlength="100"
                    placeholder="cth. Teknik Komputer dan Jaringan" />

        <div class="space-y-1.5 sm:col-span-2">
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $major->is_active))
                       class="size-4 rounded border-slate-300 text-brand-700 focus:ring-2 focus:ring-brand-500/40">
                Jurusan aktif (dapat dipilih pada data kelas)
            </label>
            @error('is_active')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
        <x-ui.button :href="route('majors.index')" variant="secondary">Batal</x-ui.button>
        <x-ui.button type="submit">{{ $major->exists ? 'Simpan perubahan' : 'Simpan jurusan' }}</x-ui.button>
    </div>
</form>
