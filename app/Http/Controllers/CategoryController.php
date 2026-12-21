<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\CollectionType;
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

        $categories = CollectionType::query()
            ->withCount('books')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('code', "%{$search}%")
                        ->orWhereLike('name', "%{$search}%");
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
        $category = CollectionType::query()->create($this->validated($request));

        return redirect()->route('categories.index')
            ->with('status', 'Jenis koleksi '.$category->code.' berhasil ditambahkan.');
    }

    public function edit(CollectionType $category): Response
    {
        return Inertia::render('Categories/Form', ['category' => $category]);
    }

    public function update(Request $request, CollectionType $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        if (array_key_exists($category->code, CollectionType::DEFAULTS)) {
            $data['code'] = $category->code;
        }
        $category->update($data);

        return redirect()->route('categories.index')
            ->with('status', 'Jenis koleksi '.$category->code.' berhasil diperbarui.');
    }

    public function destroy(CollectionType $category): RedirectResponse
    {
        $hasBooks = Book::withTrashed()->where('collection_type_id', $category->id)->exists();

        if ($hasBooks || $category->loanRules()->exists() || $category->code === CollectionType::DEFAULT_CODE) {
            return back()->withErrors(['category' => 'Jenis koleksi '.$category->code.' merupakan jenis bawaan atau masih dipakai buku/aturan pinjam.']);
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('status', 'Jenis koleksi '.$category->code.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?CollectionType $category = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('collection_types', 'code')->ignore($category)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
