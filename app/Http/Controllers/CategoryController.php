<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        $categories = Category::query()
            ->withCount('books')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Categories/Form', ['category' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = Category::query()->create($this->validated($request));

        return redirect()->route('categories.index')
            ->with('status', 'Kategori '.$category->code.' berhasil ditambahkan.');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('Categories/Form', ['category' => $category]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('categories.index')
            ->with('status', 'Kategori '.$category->code.' berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $hasBooks = Book::withTrashed()->where('category_id', $category->id)->exists();

        if ($hasBooks) {
            return back()->withErrors(['category' => 'Kategori '.$category->code.' masih dipakai oleh buku sehingga tidak dapat dihapus.']);
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('status', 'Kategori '.$category->code.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('categories', 'code')->ignore($category)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
