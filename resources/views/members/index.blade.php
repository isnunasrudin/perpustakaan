@php
    $roleBadge = [
        'admin' => 'danger',
        'pustakawan' => 'info',
        'guru' => 'warning',
        'siswa' => 'neutral',
    ];
@endphp

<x-layouts.app title="Anggota">
    <x-ui.page-header title="Anggota"
                      description="Akun siswa, guru, dan petugas. Kata sandi awal memakai NIS/NIP dan wajib diganti saat login pertama.">
        <x-slot:actions>
            <x-ui.button :href="route('members.create')">Tambah anggota</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (session('import_errors'))
        <x-ui.alert variant="warning" class="mb-5">
            <p class="font-medium">Sebagian baris tidak diimpor:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach (session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="space-y-5">
        <div data-vue="collapse" class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <button type="button" v-on:click="open = ! open"
                    v-bind:aria-expanded="open ? 'true' : 'false'"
                    class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left">
                <span class="text-sm font-semibold text-slate-800">Impor anggota dari CSV</span>
                <span v-bind:class="open ? 'rotate-180' : ''" class="transition-transform">
                    <x-ui.icon name="chevron-down" class="size-4 text-slate-400" />
                </span>
            </button>

            <div v-show="open" v-cloak class="border-t border-slate-200 px-5 py-4">
                <p class="text-sm text-slate-600">
                    Baris pertama harus berisi nama kolom. Kolom yang dikenali:
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama, username, nis_nip, role, kelas, jurusan, telepon, email</code>.
                    Hanya <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">nama</code> dan
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">username</code> yang wajib.
                </p>

                <form method="POST" action="{{ route('members.import') }}" enctype="multipart/form-data"
                      class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-56 flex-1">
                        <label for="member-file" class="block text-sm font-medium text-slate-700">Berkas CSV</label>
                        <input id="member-file" type="file" name="file" accept=".csv,text/csv"
                               class="mt-1.5 block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                        @error('file')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-ui.button type="submit" variant="secondary">Impor</x-ui.button>
                </form>
            </div>
        </div>

        <x-ui.card :padded="false">
            <x-slot:actions>
                <form method="GET" action="{{ route('members.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="q" class="sr-only">Cari anggota</label>
                    <input id="q" name="q" value="{{ $search }}" placeholder="Nama, username, NIS…"
                           class="w-40 rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30 sm:w-52">

                    <label for="role" class="sr-only">Peran</label>
                    <select id="role" name="role"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                        <option value="">Semua peran</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected($role === $roleOption->value)>
                                {{ $roleOption->label() }}
                            </option>
                        @endforeach
                    </select>

                    <label for="class_id" class="sr-only">Kelas</label>
                    <select id="class_id" name="class_id"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                        <option value="">Semua kelas</option>
                        @foreach ($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected($classId === $classroom->id)>{{ $classroom->name }}</option>
                        @endforeach
                    </select>

                    <x-ui.button type="submit" variant="secondary" size="sm">Terapkan</x-ui.button>
                </form>
            </x-slot:actions>

            @if ($members->isEmpty())
                <x-ui.empty title="Belum ada anggota"
                            description="Tambahkan anggota satu per satu atau impor dari berkas CSV.">
                    <x-slot:action>
                        <x-ui.button :href="route('members.create')" size="sm">Tambah anggota</x-ui.button>
                    </x-slot:action>
                </x-ui.empty>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Nama</th>
                                <th class="px-5 py-3">NIS / NIP</th>
                                <th class="px-5 py-3">Peran</th>
                                <th class="px-5 py-3">Kelas / Unit</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($members as $member)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-800">{{ $member->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $member->username }}</p>
                                    </td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $member->nis_nip ?: '—' }}</td>
                                    <td class="px-5 py-3">
                                        <x-ui.badge :variant="$roleBadge[$member->role->value] ?? 'neutral'">
                                            {{ $member->role->label() }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">
                                        {{ $member->classroom?->name ?? $member->major?->code ?? '—' }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-ui.badge :variant="$member->is_active ? 'success' : 'neutral'">
                                            {{ $member->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-5 py-3">
                                        <div data-vue="dropdown" class="relative flex justify-end">
                                            <button type="button" ref="toggle" v-on:click="toggle()"
                                                    v-bind:aria-expanded="open ? 'true' : 'false'"
                                                    class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100">
                                                Tindakan
                                            </button>

                                            <div ref="menu" v-show="open" v-cloak
                                                 class="absolute right-0 top-full z-20 mt-1 w-48 overflow-hidden rounded-lg border border-slate-200 bg-white text-left shadow-lg">
                                                <a href="{{ route('members.edit', $member) }}"
                                                   class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Ubah data</a>

                                                <form method="POST" action="{{ route('members.reset-password', $member) }}"
                                                      onsubmit="return confirm('Reset kata sandi {{ $member->name }} ke NIS/NIP?')">
                                                    @csrf
                                                    <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                                        Reset sandi
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('members.toggle-active', $member) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                                        {{ $member->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('members.destroy', $member) }}"
                                                      onsubmit="return confirm('Hapus anggota {{ $member->name }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="block w-full border-t border-slate-100 px-4 py-2 text-left text-sm text-rose-600 hover:bg-rose-50">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-5 py-3">{{ $members->links() }}</div>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
