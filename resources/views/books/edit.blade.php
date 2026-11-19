<x-layouts.app :title="'Ubah buku — '.$book->title">
    <x-ui.page-header :title="'Ubah buku — '.$book->title" :description="$book->author" />

    <x-ui.card>
        @include('books._form', ['book' => $book, 'categories' => $categories])
    </x-ui.card>
</x-layouts.app>
