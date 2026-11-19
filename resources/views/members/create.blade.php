<x-layouts.app title="Tambah anggota">
    <x-ui.page-header title="Tambah anggota"
                      description="Buat akun untuk siswa, guru, atau petugas perpustakaan." />

    <x-ui.card>
        @include('members._form', [
            'member' => $member,
            'roles' => $roles,
            'classrooms' => $classrooms,
            'majors' => $majors,
        ])
    </x-ui.card>
</x-layouts.app>
