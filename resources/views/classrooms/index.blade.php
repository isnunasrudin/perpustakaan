<x-layouts.app title="Kelas">
    <x-ui.page-header title="Kelas" description="Rombongan belajar per jurusan dan tingkat. Kelas dipakai saat menambah anggota siswa.">
        <x-slot:actions>
            <x-ui.button :href="route('classrooms.create')">Tambah kelas</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card :padded="false">
        <x-slot:actions>
            <form method="GET" action="{{ route('classrooms.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="q" class="sr-only">Cari kelas</label>
                <input id="q" name="q" value="{{ $search }}" placeholder="Cari nama kelas…"
                       class="w-40 rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">

                <label for="major_id" class="sr-only">Filter jurusan</label>
                <select id="major_id" name="major_id"
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    <option value="">Semua jurusan</option>
                    @foreach ($majors as $major)
                        <option value="{{ $major->id }}" @selected($majorId === $major->id)>{{ $major->code }}</option>
                    @endforeach
                </select>

                <x-ui.button type="submit" variant="secondary" size="sm">Terapkan</x-ui.button>
            </form>
        </x-slot:actions>

        @if ($classrooms->isEmpty())
            <x-ui.empty title="Belum ada kelas"
                        description="Tambahkan jurusan lalu buat kelas seperti “X TKJ 1”.">
                <x-slot:action>
                    <x-ui.button :href="route('classrooms.create')" size="sm">Tambah kelas</x-ui.button>
                </x-slot:action>
            </x-ui.empty>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Tingkat</th>
                            <th class="px-5 py-3">Jurusan</th>
                            <th class="px-5 py-3">Anggota</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($classrooms as $classroom)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $classroom->name }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $classroom->grade_level }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $classroom->major?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $classroom->users_count }}</td>
                                <td class="px-5 py-3">
                                    <x-ui.badge :variant="$classroom->is_active ? 'success' : 'neutral'">
                                        {{ $classroom->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <x-ui.button :href="route('classrooms.edit', $classroom)" variant="ghost" size="sm">Ubah</x-ui.button>
                                        <form method="POST" action="{{ route('classrooms.destroy', $classroom) }}"
                                              onsubmit="return confirm('Hapus kelas {{ $classroom->name }}?')">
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

            <div class="border-t border-slate-200 px-5 py-3">{{ $classrooms->links() }}</div>
        @endif
    </x-ui.card>
</x-layouts.app>
