@props(['member', 'roles', 'classrooms', 'majors'])

@php
    $currentRole = old('role', $member->role?->value ?? 'siswa');
@endphp

<form method="POST"
      action="{{ $member->exists ? route('members.update', $member) : route('members.store') }}"
      data-vue="member-form"
      data-role="{{ $currentRole }}"
      class="grid gap-6 lg:grid-cols-3">
    @csrf
    @if ($member->exists)
        @method('PUT')
    @endif

    <div class="space-y-4 lg:col-span-2">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="name" label="Nama lengkap" :value="old('name', $member->name)" required maxlength="100" />
            <x-ui.input name="username" label="Nama pengguna" :value="old('username', $member->username)" required maxlength="50"
                        hint="Dipakai untuk login, tanpa spasi." />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="nis_nip" label="NIS / NIP" :value="old('nis_nip', $member->nis_nip)" maxlength="30" />
            <x-ui.input name="phone" label="Nomor telepon" :value="old('phone', $member->phone)" maxlength="20" />
        </div>

        <x-ui.input name="email" type="email" label="Email" :value="old('email', $member->email)" maxlength="255"
                    hint="Opsional." />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.select name="role" label="Peran" required v-model="selectedRole">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected($currentRole === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </x-ui.select>

            <div v-show="selectedRole === 'siswa'" v-cloak>
                <x-ui.select name="class_id" label="Kelas">
                    <option value="">— pilih kelas —</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected((int) old('class_id', $member->class_id) === $classroom->id)>
                            {{ $classroom->name }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <div v-show="selectedRole === 'guru'" v-cloak>
                <x-ui.select name="major_id" label="Jurusan / unit kerja">
                    <option value="">— tidak ditentukan —</option>
                    @foreach ($majors as $major)
                        <option value="{{ $major->id }}" @selected((int) old('major_id', $member->major_id) === $major->id)>
                            {{ $major->code }} — {{ $major->name }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>
        </div>

        <div class="space-y-1.5">
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $member->is_active ?? true))
                       class="size-4 rounded border-slate-300 text-brand-700 focus:ring-2 focus:ring-brand-500/40">
                Akun aktif (dapat login dan meminjam)
            </label>
        </div>
    </div>

    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <p class="text-sm font-medium text-slate-700">Kata sandi</p>

            <div class="mt-3">
                <x-ui.input name="password" type="password" label="Kata sandi baru"
                            autocomplete="new-password" minlength="8"
                            :hint="$member->exists
                                ? 'Kosongkan bila tidak ingin mengubah kata sandi.'
                                : 'Kosongkan untuk memakai NIS/NIP atau nama pengguna sebagai kata sandi awal (wajib diganti saat login).'" />
            </div>

            @if ($member->exists)
                <p class="mt-2 text-xs text-slate-500">
                    Lupa kata sandi? Gunakan tombol “Reset sandi” pada daftar anggota untuk mengembalikannya ke NIS/NIP.
                </p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 p-4 text-xs text-slate-500">
            <p class="font-medium text-slate-700">Hak akses</p>
            <ul class="mt-2 space-y-1">
                <li><span class="font-medium">Siswa / Guru</span> — katalog dan riwayat pinjam sendiri.</li>
                <li><span class="font-medium">Pustakawan</span> — kelola master data dan sirkulasi.</li>
                <li><span class="font-medium">Administrator</span> — seluruh fitur termasuk pengaturan.</li>
            </ul>
        </div>
    </div>

    <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4 lg:col-span-3">
        <x-ui.button :href="route('members.index')" variant="secondary">Batal</x-ui.button>
        <x-ui.button type="submit">{{ $member->exists ? 'Simpan perubahan' : 'Simpan anggota' }}</x-ui.button>
    </div>
</form>
