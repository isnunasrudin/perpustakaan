<x-layouts.app :title="'Ubah jurusan — '.$major->name">
    <x-ui.page-header :title="'Ubah jurusan — '.$major->name" description="Perubahan kode tidak memengaruhi kode inventaris yang sudah ada." />

    <x-ui.card class="max-w-2xl">
        @include('majors._form', ['major' => $major])
    </x-ui.card>
</x-layouts.app>
