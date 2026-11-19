<?php

namespace App\Http\Controllers;

use App\Enums\CopyStatus;
use App\Enums\Gmd;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id') ?: null;
        $availability = (string) $request->query('availability', '');

        $books = Book::query()
            ->with(['category', 'publishers'])
            ->withCount([
                'copies',
                'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
            ])
            ->search($search)
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($availability === 'tersedia', fn ($query) => $query->whereHas(
                'copies',
                fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
            ))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Books/Index', [
            'books' => $books,
            'categories' => Category::query()->orderBy('code')->get(['id', 'code', 'name']),
            'filters' => ['q' => $search, 'category_id' => $categoryId, 'availability' => $availability],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Books/Form', [
            'book' => null,
            'categories' => Category::query()->orderBy('code')->get(['id', 'code', 'name']),
            'gmds' => Gmd::options(),
            'illustrations' => Book::ILLUSTRATIONS,
            'publisherOptions' => $this->publisherOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        $publishers = $this->publisherNames($data);
        unset($data['publishers']);

        $book = Book::query()->create($data);
        $this->syncPublishers($book, $publishers);

        return redirect()->route('books.show', $book)
            ->with('status', 'Buku "'.$book->title.'" berhasil ditambahkan. Silakan tambahkan eksemplar fisiknya.');
    }

    public function show(Book $book): Response
    {
        $book->load([
            'category',
            'publishers',
            'creator',
            'copies' => fn ($query) => $query->orderBy('inventory_code'),
        ]);
        $book->loadCount([
            'copies',
            'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
        ]);

        return Inertia::render('Books/Show', ['book' => $book]);
    }

    public function edit(Book $book): Response
    {
        return Inertia::render('Books/Form', [
            'book' => $book->load('publishers'),
            'categories' => Category::query()->orderBy('code')->get(['id', 'code', 'name']),
            'gmds' => Gmd::options(),
            'illustrations' => Book::ILLUSTRATIONS,
            'publisherOptions' => $this->publisherOptions(),
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $data = $this->validated($request, $book);

        if ($request->hasFile('cover')) {
            if ($book->cover_path) {
                Storage::disk('public')->delete($book->cover_path);
            }

            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        $publishers = $this->publisherNames($data);
        unset($data['publishers']);

        $book->update($data);
        $this->syncPublishers($book, $publishers);

        return redirect()->route('books.show', $book)
            ->with('status', 'Buku "'.$book->title.'" berhasil diperbarui.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        $isBorrowed = $book->copies()->where('status', CopyStatus::Dipinjam->value)->exists();

        if ($isBorrowed) {
            return back()->withErrors(['book' => 'Buku ini masih memiliki eksemplar yang dipinjam sehingga belum dapat dihapus.']);
        }

        $book->delete();

        return redirect()->route('books.index')
            ->with('status', 'Buku "'.$book->title.'" berhasil dihapus.');
    }

    /**
     * @return array<int, string>
     */
    private function publisherOptions(): array
    {
        return Publisher::query()->orderBy('name')->pluck('name')->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function publisherNames(array $data): array
    {
        return collect($data['publishers'] ?? [])
            ->map(fn ($name): string => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $names
     */
    private function syncPublishers(Book $book, array $names): void
    {
        $ids = collect($names)
            ->map(fn (string $name): int => Publisher::query()->firstOrCreate(['name' => $name])->id);

        $book->publishers()->sync($ids->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Book $book = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'publishers' => ['nullable', 'array', 'max:10'],
            'publishers.*' => ['string', 'max:255', 'distinct'],
            'publish_place' => ['nullable', 'string', 'max:100'],
            'preliminary_pages' => ['nullable', 'string', 'max:20'],
            'illustration' => ['nullable', 'in:'.implode(',', Book::ILLUSTRATIONS)],
            'size_cm' => ['nullable', 'integer', 'min:1', 'max:100'],
            'accompanying' => ['nullable', 'string', 'max:100'],
            'published_year' => ['nullable', 'integer', 'min:1900', 'max:'.((int) date('Y') + 1)],
            'isbn' => ['nullable', 'string', 'max:30'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'gmd' => ['required', 'in:'.implode(',', Gmd::values())],
            'ddc_code' => ['nullable', 'string', 'max:20'],
            'language' => ['nullable', 'string', 'max:30'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'edition' => ['nullable', 'string', 'max:50'],
            'series' => ['nullable', 'string', 'max:100'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
