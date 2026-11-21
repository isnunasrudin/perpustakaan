<?php

namespace App\Http\Controllers;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id') ?: null;
        $availableOnly = $request->boolean('tersedia');
        $sort = (string) $request->query('sort', 'terbaru');
        $sort = in_array($sort, ['terbaru', 'judul', 'tersedia'], true) ? $sort : 'terbaru';

        $books = Book::query()
            ->with('category')
            ->withCount([
                'copies',
                'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
            ])
            ->search($search)
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($availableOnly, fn ($query) => $query->whereHas(
                'copies',
                fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
            ))
            ->when($sort === 'judul', fn ($query) => $query->orderBy('title'))
            ->when($sort === 'tersedia', fn ($query) => $query->orderByDesc('available_copies_count')->orderBy('title'))
            ->when($sort === 'terbaru', fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Catalog/Index', [
            'books' => $books,
            'categories' => Category::query()->orderBy('code')->get(['id', 'code', 'name']),
            'highlights' => [
                'available_books' => Book::query()->whereHas(
                    'copies',
                    fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
                )->count(),
                'categories' => Category::query()->count(),
            ],
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'tersedia' => $availableOnly,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Book $book): Response
    {
        $book->load('category');

        $book->loadCount([
            'copies',
            'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
        ]);

        $copies = $book->copies()
            ->orderBy('inventory_code')
            ->paginate(30, ['*'], 'copies_page')
            ->withQueryString();

        return Inertia::render('Catalog/Show', [
            'book' => $book,
            'copies' => $copies,
        ]);
    }
}
