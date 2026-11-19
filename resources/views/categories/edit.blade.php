<x-layouts.app :title="'Ubah kategori — '.$category->code">
    <x-ui.page-header :title="'Ubah kategori — '.$category->code" />

    <x-ui.card class="max-w-2xl">
        @include('categories._form', ['category' => $category])
    </x-ui.card>
</x-layouts.app>
