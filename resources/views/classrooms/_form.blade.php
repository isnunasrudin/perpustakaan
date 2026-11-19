@props(['classroom', 'majors'])

<form method="POST" action="{{ $classroom->exists ? route('classrooms.update', $classroom) : route('classrooms.store') }}">
    @csrf
    @if ($classroom->exists)
        @method('PUT')
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <x-ui.input name="name" label="Nama kelas" :value="old('name', $classroom->name)" required maxlength="50"
                    placeholder="cth. X TKJ 1" hint="Gunakan format yang konsisten agar mudah dicari." />

        <x-ui.select name="grade_level" label="Tingkat" required>
            @foreach ([10 => 'Kelas X', 11 => 'Kelas XI', 12 => 'Kelas XII'] as $value => $label)
                <option value="{{ $value }}" @selected((int) old('grade_level', $classroom->grade_level) === $value)>{{ $label }}</option>
            @endforeach
        </x-ui.select>

        <x-ui.select name="major_id" label="Jurusan" required class="sm:col-span-2">
            <option value="">— pilih jurusan —</option>
            @foreach ($majors as $major)
                <option value="{{ $major->id }}" @selected((int) old('major_id', $classroom->major_id) === $major->id)>
                    {{ $major->code }} — {{ $major->name }}
                </option>
            @endforeach
        </x-ui.select>

        <div class="space-y-1.5 sm:col-span-2">
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $classroom->is_active))
                       class="size-4 rounded border-slate-300 text-brand-700 focus:ring-2 focus:ring-brand-500/40">
                Kelas aktif
            </label>
        </div>
    </div>

    <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
        <x-ui.button :href="route('classrooms.index')" variant="secondary">Batal</x-ui.button>
        <x-ui.button type="submit">{{ $classroom->exists ? 'Simpan perubahan' : 'Simpan kelas' }}</x-ui.button>
    </div>
</form>
