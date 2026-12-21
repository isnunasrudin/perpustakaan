<?php

namespace App\Services;

use App\Enums\BookSource;
use App\Enums\CopyStatus;
use App\Enums\Gmd;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\CollectionType;
use App\Models\Publisher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class BookImportService
{
    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly InventoryCodeGenerator $codes,
    ) {}

    /**
     * @return array{created: int, skipped: int, copies: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, int $userId): array
    {
        $matrix = $this->reader->matrix($file);

        if ($matrix === []) {
            return ['created' => 0, 'skipped' => 0, 'copies' => 0, 'errors' => ['Berkas tidak berisi data yang dapat dibaca.']];
        }

        $aliases = $this->aliases();

        $header = array_shift($matrix);
        $columns = array_map(fn (string $column): ?string => $aliases[strtolower(trim($column))] ?? null, $header);

        $created = 0;
        $skipped = 0;
        $copies = 0;
        $errors = [];
        $line = 1;

        foreach (array_slice($matrix, 0, 2000) as $cells) {
            $line++;
            $row = [];

            foreach ($columns as $position => $column) {
                if ($column !== null) {
                    $row[$column] = trim((string) ($cells[$position] ?? ''));
                }
            }

            $title = $row['title'] ?? '';
            $isbn = $row['isbn'] ?? '';
            $year = $this->integer($row['published_year'] ?? null, 1000, 2100);

            if ($title === '') {
                $skipped++;
                $errors[] = "Baris {$line}: judul wajib diisi.";

                continue;
            }

            // Baris contoh pada template berawalan "Contoh:" — tidak diimpor.
            if (str_starts_with(mb_strtolower($title), 'contoh')) {
                $skipped++;

                continue;
            }

            $this->applyCollation($row);

            if ($this->isDuplicate($title, $isbn, $year)) {
                $skipped++;
                $errors[] = "Baris {$line}: \"{$title}\" sudah ada di katalog.";

                continue;
            }

            $category = $this->category($row['category'] ?? '');

            if (! $category instanceof CollectionType) {
                $skipped++;
                $errors[] = "Baris {$line}: jenis koleksi \"".($row['category'] ?? '').'" tidak ditemukan.';

                continue;
            }

            if (filled($row['ddc_code'] ?? null) && $this->classification($row) === null) {
                $skipped++;
                $errors[] = "Baris {$line}: kode DDC tidak dikenali.";

                continue;
            }

            try {
                $copyCount = DB::transaction(function () use ($row, $title, $isbn, $year, $category, $userId): int {
                    $book = Book::query()->create([
                        'title' => $title,
                        'publisher_id' => $this->publisher($row['publisher'] ?? ''),
                        'publish_place' => $this->text($row['publish_place'] ?? null, 100),
                        'published_year' => $year,
                        'isbn' => $this->text($isbn, 30),
                        'collection_type_id' => $category->id,
                        'subjects' => array_values(array_unique(array_filter(array_map('trim', explode(';', $row['subjects'] ?? ''))))),
                        'gmd' => $this->gmd($row['gmd'] ?? '')->value,
                        'ddc_code' => $this->classification($row),
                        'language' => $this->text($row['language'] ?? null, 30) ?? 'Indonesia',
                        'pages' => $this->integer($row['pages'] ?? null, 1, 100000),
                        'preliminary_pages' => $this->text($row['preliminary_pages'] ?? null, 20),
                        'illustration' => $this->illustration($row['illustration'] ?? ''),
                        'collation_note' => $this->text($row['collation_note'] ?? null, 100),
                        'size_cm' => $this->integer($row['size_cm'] ?? null, 1, 100),
                        'accompanying' => $this->text($row['accompanying'] ?? null, 100),
                        'edition' => $this->text($row['edition'] ?? null, 50),
                        'series' => $this->text($row['series'] ?? null, 100),
                        'synopsis' => $this->text($row['synopsis'] ?? null),
                        'created_by' => $userId,
                    ]);

                    $book->authors()->sync($this->authors($row['authors'] ?? ''));
                    $book->load('authors');
                    $book->save();

                    $count = min(200, max(0, (int) $this->integer($row['copies_count'] ?? null, 0, 200)));

                    for ($i = 0; $i < $count; $i++) {
                        $book->copies()->create([
                            'inventory_code' => $this->codes->nextUnique($book->category),
                            'source' => BookSource::Pembelian->value,
                            'acquired_at' => now()->toDateString(),
                            'status' => CopyStatus::Tersedia->value,
                        ]);
                    }

                    return $count;
                });
            } catch (Throwable $exception) {
                report($exception);
                $skipped++;
                $errors[] = "Baris {$line}: gagal disimpan (".$exception->getMessage().').';

                continue;
            }

            $created++;
            $copies += $copyCount;
        }

        return ['created' => $created, 'skipped' => $skipped, 'copies' => $copies, 'errors' => $errors];
    }

    /**
     * Pecah satu kolom kolasi menjadi halaman, ilustrasi, ukuran, dan materi pendamping.
     *
     * @param  array<string, string>  $row
     */
    private function applyCollation(array &$row): void
    {
        $raw = trim((string) ($row['collation'] ?? ''));

        if ($raw === '') {
            return;
        }

        $parsed = app(CollationParser::class)->parse($raw);

        foreach (['preliminary_pages', 'pages', 'illustration', 'collation_note', 'size_cm'] as $key) {
            if (trim((string) ($row[$key] ?? '')) === '' && $parsed[$key] !== null) {
                $row[$key] = (string) $parsed[$key];
            }
        }

        if (trim((string) ($row['accompanying'] ?? '')) === '' && preg_match('/\+(.+)$/', $raw, $matches) === 1) {
            $row['accompanying'] = trim($matches[1]);
        }

        $lower = mb_strtolower($raw);
        $illustration = collect(Book::ILLUSTRATIONS)
            ->sortByDesc(fn (string $item): int => mb_strlen($item))
            ->first(fn (string $item): bool => str_contains($lower, mb_strtolower($item)));

        if ($illustration !== null) {
            $row['illustration'] = $illustration;
        }
    }

    /**
     * @return array<int, array{line: int, primary: string, secondary: string, meta: string, status: string, message: string}>
     */
    public function preview(UploadedFile $file): array
    {
        $matrix = $this->reader->matrix($file);
        $rows = [];
        $summary = ['total' => 0, 'valid' => 0, 'skipped' => 0, 'error' => 0];

        if ($matrix === []) {
            return ['summary' => $summary, 'rows' => [], 'truncated' => false];
        }

        $aliases = $this->aliases();
        $header = array_shift($matrix);
        $columns = array_map(fn (string $column): ?string => $aliases[strtolower(trim($column))] ?? null, $header);
        $line = 1;

        foreach (array_slice($matrix, 0, 2000) as $cells) {
            $line++;
            $row = [];

            foreach ($columns as $position => $column) {
                if ($column !== null) {
                    $row[$column] = trim((string) ($cells[$position] ?? ''));
                }
            }

            $title = $row['title'] ?? '';

            if ($title === '' && implode('', $row) === '') {
                continue;
            }

            $summary['total']++;
            $status = 'valid';
            $message = 'Siap diimpor.';
            $this->applyCollation($row);

            $category = $this->category($row['category'] ?? '');
            $isbn = $row['isbn'] ?? '';
            $year = $this->integer($row['published_year'] ?? null, 1000, 2100);
            $copies = (int) $this->integer($row['copies_count'] ?? null, 0, 200);

            if ($title === '') {
                $status = 'error';
                $message = 'Judul wajib diisi.';
            } elseif (str_starts_with(mb_strtolower($title), 'contoh')) {
                $status = 'skipped';
                $message = 'Baris contoh template — otomatis dilewati.';
            } elseif ($this->isDuplicate($title, $isbn, $year)) {
                $status = 'skipped';
                $message = 'Sudah ada di katalog (ISBN atau judul + tahun sama).';
            } elseif (! $category instanceof CollectionType) {
                $status = 'error';
                $message = 'Jenis koleksi "'.($row['category'] ?? '').'" tidak ditemukan.';
            } elseif (filled($row['ddc_code'] ?? null) && $this->classification($row) === null) {
                $status = 'error';
                $message = 'Kode DDC tidak dikenali.';
            }

            $summary[$status === 'skipped' ? 'skipped' : ($status === 'error' ? 'error' : 'valid')]++;

            $rows[] = [
                'line' => $line,
                'primary' => $title !== '' ? $title : '—',
                'secondary' => $this->text($row['authors'] ?? null) ?? 'Tanpa pengarang',
                'meta' => ($category?->code ?? ($row['category'] ?? '—')).' · '.$copies.' eksemplar',
                'status' => $status,
                'message' => $message,
            ];
        }

        return [
            'summary' => $summary,
            'rows' => array_slice($rows, 0, 100),
            'truncated' => count($rows) > 100,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function aliases(): array
    {
        return [
            'judul' => 'title', 'title' => 'title',
            'pengarang' => 'authors', 'penulis' => 'authors', 'author' => 'authors', 'authors' => 'authors',
            'penerbit' => 'publisher', 'publisher' => 'publisher',
            'tempat_terbit' => 'publish_place', 'kota' => 'publish_place', 'publish_place' => 'publish_place',
            'tahun' => 'published_year', 'tahun_terbit' => 'published_year', 'year' => 'published_year',
            'isbn' => 'isbn',
            'jenis_koleksi' => 'category', 'collection_type' => 'category', 'kategori' => 'category', 'category' => 'category', 'kode_kategori' => 'category',
            'tajuk_subjek' => 'subjects', 'subjects' => 'subjects', 'subjek' => 'subjects',
            'gmd' => 'gmd', 'bentuk' => 'gmd', 'media' => 'gmd',
            'ddc' => 'ddc_code', 'kode_ddc' => 'ddc_code', 'ddc_code' => 'ddc_code', 'klasifikasi' => 'ddc_code',
            'bahasa' => 'language', 'language' => 'language',
            'halaman' => 'pages', 'jumlah_halaman' => 'pages', 'pages' => 'pages',
            'halaman_pendahuluan' => 'preliminary_pages', 'preliminary_pages' => 'preliminary_pages',
            'ilustrasi' => 'illustration', 'illustration' => 'illustration',
            'ukuran' => 'size_cm', 'ukuran_cm' => 'size_cm', 'size_cm' => 'size_cm',
            'materi_pendamping' => 'accompanying', 'accompanying' => 'accompanying',
            'catatan_kolasi' => 'collation_note', 'collation_note' => 'collation_note',
            'kolasi' => 'collation', 'collation' => 'collation',
            'edisi' => 'edition', 'edition' => 'edition',
            'seri' => 'series', 'series' => 'series',
            'sinopsis' => 'synopsis', 'synopsis' => 'synopsis', 'catatan' => 'synopsis',
            'jumlah_eksemplar' => 'copies_count', 'eksemplar' => 'copies_count', 'copies' => 'copies_count',
        ];
    }

    private function isDuplicate(string $title, string $isbn, ?int $year): bool
    {
        $isbn = strtoupper((string) preg_replace('/[^0-9Xx]/', '', $isbn));

        if ($isbn !== '' && Book::withTrashed()
            ->whereRaw("replace(replace(replace(upper(isbn), '-', ''), ' ', ''), '.', '') = ?", [$isbn])
            ->exists()) {
            return true;
        }

        return Book::withTrashed()
            ->whereRaw('lower(title) = ?', [mb_strtolower($title)])
            ->when($year === null, fn ($query) => $query->whereNull('published_year'), fn ($query) => $query->where('published_year', $year))
            ->exists();
    }

    private function category(string $value): ?CollectionType
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return CollectionType::query()
            ->whereRaw('lower(code) = ?', [mb_strtolower($value)])
            ->orWhereRaw('lower(name) = ?', [mb_strtolower($value)])
            ->first() ?? ($this->legacyClass($value) !== null ? CollectionType::query()->where('code', CollectionType::DEFAULT_CODE)->first() : null);
    }

    private function legacyClass(string $value): ?string
    {
        return Category::query()->ddcClasses()->where('code', '!=', 'UNK')->where(function ($query) use ($value): void {
            $query->whereRaw('lower(code) = ?', [mb_strtolower($value)])->orWhereRaw('lower(name) = ?', [mb_strtolower($value)]);
        })->value('code');
    }

    private function classification(array $row): ?string
    {
        $raw = $row['ddc_code'] ?? '';

        return $raw !== '' ? app(DdcClassification::class)->normalize($raw) : $this->legacyClass($row['category'] ?? '');
    }

    private function publisher(string $value): ?int
    {
        $value = $this->text($value, 255);

        return $value === null ? null : Publisher::query()->firstOrCreate(['name' => $value])->id;
    }

    /**
     * @return array<int, int>
     */
    private function authors(string $value): array
    {
        $names = collect(preg_split('/[;|]/', $value) ?: [])
            ->map(fn (string $name): string => $this->text($name, 255) ?? '')
            ->filter()
            ->unique(fn (string $name): string => mb_strtolower($name));

        return $names
            ->map(fn (string $name): int => Author::query()->firstOrCreate(['name' => $name])->id)
            ->values()
            ->all();
    }

    private function gmd(string $value): Gmd
    {
        $value = mb_strtolower(trim($value));

        if ($value === '') {
            return Gmd::Teks;
        }

        foreach (Gmd::cases() as $gmd) {
            if ($value === $gmd->value || $value === mb_strtolower($gmd->label())) {
                return $gmd;
            }
        }

        return Gmd::Teks;
    }

    private function illustration(string $value): ?string
    {
        $value = mb_strtolower(trim($value));

        if ($value === '') {
            return null;
        }

        foreach (Book::ILLUSTRATIONS as $illustration) {
            if ($value === mb_strtolower($illustration)) {
                return $illustration;
            }
        }

        return null;
    }

    private function text(?string $value, ?int $limit = null): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return $limit === null ? $value : Str::limit($value, $limit, '');
    }

    private function integer(?string $value, int $min, int $max): ?int
    {
        $value = trim((string) $value);

        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number < $min || $number > $max ? null : $number;
    }
}
