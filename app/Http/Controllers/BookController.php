<?php

namespace App\Http\Controllers;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id') ?: null;
        $availability = (string) $request->query('availability', '');

        $books = Book::query()
            ->with('category')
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

        return view('books.index', [
            'books' => $books,
            'categories' => Category::query()->orderBy('code')->get(),
            'search' => $search,
            'categoryId' => $categoryId,
            'availability' => $availability,
        ]);
    }

    public function create(): View
    {
        return view('books.create', [
            'book' => new Book(['language' => 'Indonesia']),
            'categories' => Category::query()->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        $book = Book::query()->create($data);

        return redirect()->route('books.show', $book)
            ->with('status', 'Buku "'.$book->title.'" berhasil ditambahkan. Silakan tambahkan eksemplar fisiknya.');
    }

    public function show(Book $book): View
    {
        $book->load(['category', 'creator', 'copies' => fn ($query) => $query->orderBy('inventory_code')]);
        $book->loadCount([
            'copies',
            'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
        ]);

        return view('books.show', ['book' => $book]);
    }

    public function edit(Book $book): View
    {
        return view('books.edit', [
            'book' => $book,
            'categories' => Category::query()->orderBy('code')->get(),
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

        $book->update($data);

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
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Book $book = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'min:1900', 'max:'.((int) date('Y') + 1)],
            'isbn' => ['nullable', 'string', 'max:30'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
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
