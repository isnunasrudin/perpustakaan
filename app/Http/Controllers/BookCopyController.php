<?php

namespace App\Http\Controllers;

use App\Enums\BookSource;
use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Services\InventoryCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class BookCopyController extends Controller
{
    public function __construct(private readonly InventoryCodeGenerator $codes) {}

    public function index(Book $book): Response
    {
        $book->load(['category', 'copies' => fn ($query) => $query->orderBy('inventory_code')]);

        return Inertia::render('Copies/Index', [
            'book' => $book,
            'suggestedCode' => $this->codes->nextUnique($book->category),
        ]);
    }

    public function store(Request $request, Book $book): RedirectResponse
    {
        $data = $this->validated($request);

        if (blank($data['inventory_code'] ?? null)) {
            $data['inventory_code'] = $this->codes->nextUnique($book->category);
        }

        $copy = $book->copies()->create($data);

        return redirect()->route('copies.index', $book)
            ->with('status', 'Eksemplar '.$copy->inventory_code.' berhasil ditambahkan.');
    }

    public function edit(Book $book, BookCopy $copy): Response
    {
        return Inertia::render('Copies/Form', ['book' => $book, 'copy' => $copy]);
    }

    public function update(Request $request, Book $book, BookCopy $copy): RedirectResponse
    {
        $copy->update($this->validated($request, $copy));

        return redirect()->route('copies.index', $book)
            ->with('status', 'Eksemplar '.$copy->inventory_code.' berhasil diperbarui.');
    }

    public function destroy(Book $book, BookCopy $copy): RedirectResponse
    {
        if ($copy->status === CopyStatus::Dipinjam) {
            return back()->withErrors(['copy' => 'Eksemplar '.$copy->inventory_code.' sedang dipinjam sehingga tidak dapat dihapus.']);
        }

        $copy->delete();

        return redirect()->route('copies.index', $book)
            ->with('status', 'Eksemplar '.$copy->inventory_code.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?BookCopy $copy = null): array
    {
        $data = $request->validate([
            'inventory_code' => ['nullable', 'string', 'max:50', Rule::unique('book_copies', 'inventory_code')->ignore($copy)],
            'source' => ['required', Rule::in(BookSource::values())],
            'acquired_at' => ['nullable', 'date'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'shelf_location' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(CopyStatus::values())],
            'condition_note' => ['nullable', 'string', 'max:255'],
        ]);

        $data['inventory_code'] = filled($data['inventory_code'] ?? null)
            ? strtoupper(trim($data['inventory_code']))
            : null;

        return $data;
    }
}
