<x-layouts.app title="Tambah jurusan">
    <x-ui.page-header title="Tambah jurusan" description="Kode jurusan dipakai sebagai bagian kode inventaris buku." />

    <x-ui.card class="max-w-2xl">
        @include('majors._form', ['major' => $major])
    </x-ui.card>
</x-layouts.app>
