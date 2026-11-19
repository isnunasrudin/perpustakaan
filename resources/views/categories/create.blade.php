<x-layouts.app title="Tambah kategori">
    <x-ui.page-header title="Tambah kategori" description="Gunakan kode DDC tiga digit atau kode praktis seperti FKS/REF." />

    <x-ui.card class="max-w-2xl">
        @include('categories._form', ['category' => $category])
    </x-ui.card>
</x-layouts.app>
