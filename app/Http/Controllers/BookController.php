<?php

namespace App\Http\Controllers;

use App\Enums\CopyStatus;
use App\Enums\Gmd;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\CollectionType;
use App\Models\Publisher;
use App\Services\BookImportService;
use App\Services\DdcCatalog;
use App\Services\DdcClassification;
use App\Services\ImportTemplateService;
use App\Services\SubjectSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category_id') ?: null;
        $collectionTypeId = $request->integer('collection_type_id') ?: null;
        $availability = (string) $request->query('availability', '');

        $books = Book::query()
            ->with(['category', 'collectionType', 'authors', 'publisher'])
            ->withCount([
                'copies',
                'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
            ])
            ->search($search)
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($collectionTypeId, fn ($query) => $query->where('collection_type_id', $collectionTypeId))
            ->when($availability === 'tersedia', fn ($query) => $query->whereHas(
                'copies',
                fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Books/Index', [
            'books' => $books,
            'categories' => Category::query()->ddcClasses()->orderBy('code')->get(['id', 'code', 'name']),
            'collectionTypes' => CollectionType::query()->orderBy('code')->get(['id', 'code', 'name']),
            'filters' => ['q' => $search, 'category_id' => $categoryId, 'collection_type_id' => $collectionTypeId, 'availability' => $availability],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Books/Form', [
            'book' => null,
            'categories' => Category::query()->ddcClasses()->orderBy('code')->get(['id', 'code', 'name']),
            'collectionTypes' => CollectionType::query()->orderBy('code')->get(['id', 'code', 'name']),
            'gmds' => Gmd::options(),
            'illustrations' => Book::ILLUSTRATIONS,
            'authorOptions' => $this->authorOptions(),
            'publisherOptions' => $this->publisherOptions(),
            'ddcOptions' => app(DdcCatalog::class)->options(app(DdcClassification::class)),
        ]);
    }

    public function suggestSubjects(Request $request, SubjectSuggestionService $suggestions): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'ddc_code' => ['nullable', 'string', 'max:20'],
            'isbn' => ['nullable', 'string', 'max:35'],
        ]);

        return response()->json(['suggestions' => $suggestions->suggest(
            $data['title'] ?? '',
            $data['synopsis'] ?? '',
            $data['ddc_code'] ?? '',
            $data['isbn'] ?? '',
        )]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $this->storeCover($request->file('cover'));
        }

        $authors = $this->authorNames($data);
        unset($data['authors']);

        $data['publisher_id'] = $this->resolvePublisher($data);

        $book = Book::query()->create($data);
        $this->syncAuthors($book, $authors);

        return redirect()->route('books.show', $book)
            ->with('status', 'Buku "'.$book->title.'" berhasil ditambahkan. Silakan tambahkan eksemplar fisiknya.');
    }

    public function importTemplate(ImportTemplateService $templates): BinaryFileResponse
    {
        return response()
            ->download($templates->book(), 'template-impor-buku.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function preview(Request $request, BookImportService $import): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ], [
            'file.mimes' => 'Berkas harus berformat CSV, XLSX, atau XLS.',
        ]);

        return response()->json($import->preview($request->file('file')));
    }

    public function import(Request $request, BookImportService $import): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ], [
            'file.mimes' => 'Berkas harus berformat CSV, XLSX, atau XLS.',
        ]);

        $result = $import->import($request->file('file'), (int) $request->user()->id);

        $message = $result['created'].' buku diimpor, '.$result['copies'].' eksemplar dibuat, '.$result['skipped'].' baris dilewati.';

        if ($result['created'] === 0 && $result['errors'] !== []) {
            $message = 'Tidak ada buku yang diimpor. '.$result['errors'][0];
        }

        return back()
            ->with('status', $message)
            ->with('import_errors', array_slice($result['errors'], 0, 5));
    }

    public function show(Book $book): Response
    {
        $book->load([
            'category',
            'collectionType',
            'authors',
            'publisher',
            'creator',
        ]);
        $book->loadCount([
            'copies',
            'copies as available_copies_count' => fn ($query) => $query->where('status', CopyStatus::Tersedia->value),
        ]);

        return Inertia::render('Books/Show', [
            'book' => $book,
            'copies' => $book->copies()->orderBy('inventory_code')->paginate(10, ['*'], 'copies_page')->withQueryString(),
        ]);
    }

    public function edit(Book $book): Response
    {
        return Inertia::render('Books/Form', [
            'book' => $book->load(['authors', 'publisher']),
            'categories' => Category::query()->ddcClasses()->orderBy('code')->get(['id', 'code', 'name']),
            'collectionTypes' => CollectionType::query()->orderBy('code')->get(['id', 'code', 'name']),
            'gmds' => Gmd::options(),
            'illustrations' => Book::ILLUSTRATIONS,
            'authorOptions' => $this->authorOptions(),
            'publisherOptions' => $this->publisherOptions(),
            'ddcOptions' => app(DdcCatalog::class)->options(app(DdcClassification::class)),
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $data = $this->validated($request, $book);
        $request->validate(['remove_cover' => ['sometimes', 'boolean']]);

        $previousCover = $book->cover_path;

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $this->storeCover($request->file('cover'));
        } elseif ($request->boolean('remove_cover')) {
            $data['cover_path'] = null;
        }

        $authors = $this->authorNames($data);
        unset($data['authors']);

        $data['publisher_id'] = $this->resolvePublisher($data);

        $book->update($data);

        if ($previousCover && $previousCover !== $book->cover_path
            && ! Book::withTrashed()->where('cover_path', $previousCover)->exists()) {
            Storage::disk('public')->delete($previousCover);
        }

        $this->syncAuthors($book, $authors);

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
    private function authorOptions(): array
    {
        return Author::query()->orderBy('name')->pluck('name')->all();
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
     */
    private function resolvePublisher(array &$data): ?int
    {
        $name = trim((string) ($data['publisher'] ?? ''));
        unset($data['publisher']);

        return $name !== '' ? Publisher::query()->firstOrCreate(['name' => $name])->id : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function authorNames(array $data): array
    {
        return collect($data['authors'] ?? [])
            ->map(fn ($name): string => trim((string) $name))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $names
     */
    private function syncAuthors(Book $book, array $names): void
    {
        $ids = collect($names)
            ->map(fn (string $name): int => Author::query()->firstOrCreate(['name' => $name])->id);

        $book->authors()->sync($ids->all());

        // Nomor panggil memakai nama pengarang yang baru (saving event dijalankan).
        $book->load('authors');
        $book->save();
    }

    private function storeCover(UploadedFile $file): string
    {
        $name = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)), 100, '');
        $filename = ($name ?: 'sampul').'-'.Str::uuid().'.webp';
        $path = $file->storeAs('covers', $filename, 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['cover' => 'Sampul gagal disimpan. Silakan coba lagi.']);
        }

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Book $book = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'authors' => ['nullable', 'array', 'max:10'],
            'authors.*' => ['string', 'max:255', 'distinct'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publish_place' => ['nullable', 'string', 'max:100'],
            'preliminary_pages' => ['nullable', 'string', 'max:20'],
            'illustration' => ['nullable', 'in:'.implode(',', Book::ILLUSTRATIONS)],
            'collation_note' => ['nullable', 'string', 'max:100'],
            'size_cm' => ['nullable', 'integer', 'min:1', 'max:100'],
            'accompanying' => ['nullable', 'string', 'max:100'],
            'published_year' => ['nullable', 'integer', 'min:1900', 'max:'.((int) date('Y') + 1)],
            'isbn' => ['nullable', 'string', 'max:35'],
            'collection_type_id' => ['required', 'integer', 'exists:collection_types,id'],
            'subjects' => ['nullable', 'string', 'max:4000'],
            'gmd' => ['required', 'in:'.implode(',', Gmd::values())],
            'ddc_code' => ['nullable', 'string', 'max:20'],
            'language' => ['nullable', 'string', 'max:30'],
            'pages' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'edition' => ['nullable', 'string', 'max:50'],
            'series' => ['nullable', 'string', 'max:100'],
            'cover' => ['nullable', 'image', 'mimes:webp', 'dimensions:max_width=1600,max_height=1600'],
        ]);

        if (filled($data['ddc_code'] ?? null) && $data['ddc_code'] !== $book?->ddc_code) {
            $code = strtoupper(trim($data['ddc_code']));
            if (! app(DdcClassification::class)->isValid($code)) {
                throw ValidationException::withMessages(['ddc_code' => 'Masukkan kode DDC seperti 005.133 atau 2X7.3.']);
            }
            $data['ddc_code'] = $code;
        }

        if (array_key_exists('subjects', $data)) {
            $data['subjects'] = array_values(array_unique(array_filter(array_map('trim', explode(';', $data['subjects'] ?? '')), fn (string $subject): bool => $subject !== '')));
        }
        $data['isbn'] = filled($data['isbn'] ?? null) ? trim((string) $data['isbn']) : null;

        return $data;
    }
}
