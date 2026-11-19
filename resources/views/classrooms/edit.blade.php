<x-layouts.app :title="'Ubah kelas — '.$classroom->name">
    <x-ui.page-header :title="'Ubah kelas — '.$classroom->name" />

    <x-ui.card class="max-w-2xl">
        @include('classrooms._form', ['classroom' => $classroom, 'majors' => $majors])
    </x-ui.card>
</x-layouts.app>
