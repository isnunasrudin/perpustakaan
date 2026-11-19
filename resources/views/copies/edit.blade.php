<x-layouts.app :title="'Ubah eksemplar — '.$copy->inventory_code">
    <x-ui.page-header :title="'Ubah eksemplar — '.$copy->inventory_code" :description="$book->title">
        <x-slot:actions>
            <x-ui.button :href="route('copies.index', $book)" variant="secondary">Kembali</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="max-w-3xl">
        @include('copies._form', ['book' => $book, 'copy' => $copy, 'suggestedCode' => null])
    </x-ui.card>
</x-layouts.app>
