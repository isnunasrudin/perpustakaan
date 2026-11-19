<x-layouts.app :title="'Ubah anggota — '.$member->name">
    <x-ui.page-header :title="'Ubah anggota — '.$member->name"
                      :description="'Peran saat ini: '.$member->role->label()" />

    <x-ui.card>
        @include('members._form', [
            'member' => $member,
            'roles' => $roles,
            'classrooms' => $classrooms,
            'majors' => $majors,
        ])
    </x-ui.card>
</x-layouts.app>
