<x-layouts.app title="Tambah buku">
    <x-ui.page-header title="Tambah buku" description="Catat data bibliografi terlebih dahulu, eksemplar fisik ditambahkan setelahnya." />

    <x-ui.card>
        @include('books._form', ['book' => $book, 'categories' => $categories])
    </x-ui.card>
</x-layouts.app>
