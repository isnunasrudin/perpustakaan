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

    public function index(Request $request, Book $book): Response
    {
        $book->load('category');

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $copies = $book->copies()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('inventory_code', 'like', "%{$search}%")
                        ->orWhere('shelf_location', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, CopyStatus::values(), true), fn ($query) => $query->where('status', $status))
            ->orderBy('inventory_code')
            ->paginate(25)
            ->withQueryString();

        $counts = ['total' => (int) $book->copies()->count()];

        foreach (CopyStatus::cases() as $case) {
            $counts[$case->value] = (int) $book->copies()->where('status', $case->value)->count();
        }

        return Inertia::render('Copies/Index', [
            'book' => $book,
            'copies' => $copies,
            'counts' => $counts,
            'filters' => ['q' => $search, 'status' => $status],
            'statuses' => array_map(
                fn (CopyStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                CopyStatus::cases(),
            ),
            'sources' => array_map(
                fn (BookSource $source): array => ['value' => $source->value, 'label' => $source->label()],
                BookSource::cases(),
            ),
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

    public function bulkStore(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:500'],
            'source' => ['required', Rule::in(BookSource::values())],
            'acquired_at' => ['nullable', 'date'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'shelf_location' => ['nullable', 'string', 'max:50'],
        ], [
            'count.required' => 'Jumlah eksemplar wajib diisi.',
            'count.max' => 'Maksimal 500 eksemplar sekali buat.',
        ]);

        $count = (int) $data['count'];
        $codes = $this->codes->many($book->category, $count);
        $now = now();
        $rows = array_map(fn (string $code): array => [
            'book_id' => $book->id,
            'inventory_code' => $code,
            'source' => $data['source'],
            'acquired_at' => $data['acquired_at'] ?? $now->toDateString(),
            'price' => $data['price'] ?? null,
            'shelf_location' => $data['shelf_location'] ?? null,
            'status' => CopyStatus::Tersedia->value,
            'created_at' => $now,
            'updated_at' => $now,
        ], $codes);

        foreach (array_chunk($rows, 100) as $chunk) {
            $book->copies()->insert($chunk);
        }

        $total = $book->copies()->count();
        $lastPage = max(1, (int) ceil($total / 25));

        return redirect()
            ->route('copies.index', ['book' => $book->id, 'page' => $lastPage])
            ->with('status', $count.' eksemplar dibuat otomatis ('.$codes[0].'–'.$codes[$count - 1].').');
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
