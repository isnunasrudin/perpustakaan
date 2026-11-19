<x-layouts.app title="Tambah kelas">
    <x-ui.page-header title="Tambah kelas" description="Kelas terdiri dari tingkat, jurusan, dan nomor rombel." />

    <x-ui.card class="max-w-2xl">
        @include('classrooms._form', ['classroom' => $classroom, 'majors' => $majors])
    </x-ui.card>
</x-layouts.app>
