<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\Gmd;
use App\Enums\LoanStatus;
use App\Enums\Role;
use App\Models\Alumnus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Classroom;
use App\Models\CollectionType;
use App\Models\Loan;
use App\Models\Major;
use App\Models\Publisher;
use App\Models\User;
use App\Support\ConsoleProgress;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Impor data dari database SLiMS 9 (MySQL) ke skema aplikasi ini.
 *
 * Aman dijalankan berulang: setiap baris menyimpan ID asal (slims_*).
 */
class SlimsImporter
{
    private ConnectionInterface $db;

    /**
     * @var array<int, array{prefix: string, name: string}>
     */
    private array $logged = [];

    private ?int $placeholderBookId = null;

    private bool $writing = true;

    /** @var array<string, int> */
    private array $publisherCache = [];

    public function __construct(private readonly CollationParser $collation, private readonly SlimsCoverImporter $covers, private readonly DdcClassification $ddc)
    {
        $this->db = DB::connection('slims');
    }

    /**
     * @param  array{dry_run?: bool, only?: array<int, string>, limit?: int|null, loans?: string, history_since?: string|null, fast_hash?: bool}  $options
     * @return array<string, array<string, mixed>>
     */
    public function run(array $options = [], ?ConsoleProgress $progress = null): array
    {
        $write = ! ($options['dry_run'] ?? false);
        $this->writing = $write;
        $only = $options['only'] ?? ['books', 'copies', 'members', 'loans'];
        $limit = $options['limit'] ?? null;
        $includeHidden = (bool) ($options['include_hidden'] ?? false);

        $result = [];

        if (in_array('books', $only, true)) {
            $result['books'] = $this->importBooks($write, $limit, $includeHidden, $progress);
        }

        if (in_array('books', $only, true) || in_array('covers', $only, true)) {
            $result['covers'] = $this->covers->run($write, $limit, $progress);
        }

        if (in_array('copies', $only, true)) {
            $result['copies'] = $this->importCopies($write, $limit, $progress);
        }

        if (in_array('members', $only, true)) {
            $result['members'] = $this->importMembers($write, $limit, (bool) ($options['fast_hash'] ?? false), $progress);
        }

        if (in_array('loans', $only, true)) {
            $result['loans'] = $this->importLoans(
                $write,
                (string) ($options['loans'] ?? 'active'),
                $options['history_since'] ?? null,
                $limit,
                $progress,
            );
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function importBooks(bool $write, ?int $limit, bool $includeHidden, ?ConsoleProgress $progress): array
    {
        $categories = $this->ensureCategories($write);
        $authors = $this->authorMap();
        $topics = $this->topicMap();
        $collectionTypes = $this->ensureCollectionTypes($write);
        $dominant = $this->dominantCollType();
        $existing = Book::query()->whereNotNull('slims_biblio_id')->pluck('id', 'slims_biblio_id')->all();

        $created = 0;
        $skipped = 0;
        $samples = [];
        $batch = [];

        $query = $this->db->table('biblio as b')
            ->leftJoin('mst_publisher as p', 'p.publisher_id', '=', 'b.publisher_id')
            ->leftJoin('mst_place as pl', 'pl.place_id', '=', 'b.publish_place_id')
            ->leftJoin('mst_language as l', 'l.language_id', '=', 'b.language_id')
            ->leftJoin('mst_gmd as g', 'g.gmd_id', '=', 'b.gmd_id')
            ->select([
                'b.biblio_id', 'b.title', 'b.sor', 'b.edition', 'b.isbn_issn', 'b.publish_year',
                'b.collation', 'b.series_title', 'b.call_number', 'b.classification', 'b.notes',
                'b.publisher_id', 'b.publish_place_id', 'b.image',
                'p.publisher_name', 'pl.place_name', 'l.language_name', 'g.gmd_name',
            ])
            ->orderBy('b.biblio_id');

        if (! $includeHidden) {
            $query->where('b.opac_hide', 0);
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        $progress?->start('Impor buku', min($limit ?? PHP_INT_MAX, $query->count()));

        $query->chunk(400, function ($rows) use ($progress, &$created, &$skipped, &$samples, &$batch, $write, $existing, $categories, $authors, $dominant, $topics, $collectionTypes): void {
            foreach ($rows as $row) {
                if (isset($existing[$row->biblio_id])) {
                    $skipped++;

                    continue;
                }

                $mapped = $this->mapBook($row, $categories, $authors, $dominant, $topics, $collectionTypes);

                if (count($samples) < 3) {
                    $samples[] = $mapped;
                }

                if (! $write) {
                    $created++;

                    continue;
                }

                $batch[] = $mapped;
                $created++;

                if (count($batch) >= 200) {
                    $this->flushBooks($batch);
                    $batch = [];
                }
            }

            $progress?->advance($rows->count());
        });

        if ($write && $batch !== []) {
            $this->flushBooks($batch);
        }

        $progress?->finish();

        return [
            'created' => $created,
            'skipped' => $skipped,
            'samples' => $samples,
            'categories_created' => $this->logged,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function flushBooks(array $rows): void
    {
        $authors = [];

        foreach ($rows as $index => $row) {
            $names = $row['_author_names'] ?? [];
            unset($rows[$index]['_author_names']);

            if ($names !== []) {
                $authors[$row['slims_biblio_id']] = $names;
            }
        }

        Book::$generateCallNumber = false;

        try {
            Book::query()->insert($rows);
        } finally {
            Book::$generateCallNumber = true;
        }

        if ($authors === []) {
            return;
        }

        $ids = Book::query()
            ->whereIn('slims_biblio_id', array_keys($authors))
            ->pluck('id', 'slims_biblio_id');

        $pivot = [];
        $now = now();

        foreach ($authors as $biblioId => $names) {
            $bookId = $ids[$biblioId] ?? null;

            if ($bookId === null) {
                continue;
            }

            foreach (array_unique($names) as $name) {
                $authorId = Author::query()->firstOrCreate(['name' => $name])->id;

                $pivot[] = [
                    'book_id' => $bookId,
                    'author_id' => $authorId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($pivot !== []) {
            DB::table('book_author')->insertOrIgnore($pivot);
        }
    }

    /**
     * @param  array<string, int>  $categories
     * @param  array<int, string>  $authors
     * @param  array<int, string>  $dominant
     * @return array<string, mixed>
     */
    private function mapBook(object $row, array $categories, array $authors, array $dominant, array $topics, array $collectionTypes): array
    {
        $classification = $this->ddc->normalize($row->classification, $row->call_number);
        $collation = $this->collation->parse($row->collation);

        $categoryCode = $this->ddc->classCode($classification);
        $categoryId = $categories[$categoryCode];
        $collectionCode = $dominant[$row->biblio_id] ?? CollectionType::DEFAULT_CODE;

        $authorNames = $authors[$row->biblio_id] ?? [];
        $storedCallNumber = trim((string) $row->call_number);
        $callNumber = $storedCallNumber !== '' && ($classification === null || str_starts_with($storedCallNumber, $classification.' '))
            ? $storedCallNumber
            : app(CallNumberGenerator::class)->generate($classification, implode('; ', $authorNames), (string) $row->title);

        return [
            'slims_biblio_id' => $row->biblio_id,
            'title' => Str::limit(trim((string) $row->title), 255, ''),
            'publisher_id' => $this->publisherId($row->publisher_name),
            '_author_names' => $authorNames,
            'publish_place' => Str::limit((string) ($row->place_name ?? ''), 100, ''),
            'published_year' => $this->year($row->publish_year),
            'isbn' => Str::limit(trim((string) $row->isbn_issn), 30, ''),
            'category_id' => $categoryId,
            'collection_type_id' => $collectionTypes[$collectionCode],
            'subjects' => json_encode($topics[$row->biblio_id] ?? [], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'gmd' => $this->gmd($row->gmd_name),
            'ddc_code' => $classification,
            'call_number' => Str::limit($callNumber, 60, ''),
            'language' => Str::limit((string) ($row->language_name ?: 'Indonesia'), 30, ''),
            'pages' => $collation['pages'],
            'preliminary_pages' => $collation['preliminary_pages'],
            'illustration' => $collation['illustration'],
            'collation_note' => $collation['collation_note'],
            'size_cm' => $collation['size_cm'],
            'edition' => Str::limit(trim((string) $row->edition), 50, ''),
            'series' => Str::limit(trim((string) $row->series_title), 100, ''),
            'synopsis' => $row->notes !== null ? Str::limit((string) $row->notes, 5000, '') : null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function publisherId(?string $name): ?int
    {
        $name = Str::limit(trim((string) $name), 255, '');

        if ($name === '') {
            return null;
        }

        if (! $this->writing) {
            return Publisher::query()->where('name', $name)->value('id');
        }

        return $this->publisherCache[$name] ??= Publisher::query()->firstOrCreate(['name' => $name])->id;
    }

    private function year(?string $value): ?int
    {
        if (preg_match('/(\d{4})/', (string) $value, $matches) === 1) {
            $year = (int) $matches[1];

            return $year >= 1900 && $year <= ((int) date('Y') + 1) ? $year : null;
        }

        return null;
    }

    private function cleanClassification(?string $value): ?string
    {
        $raw = strtoupper(trim((string) $value));

        if ($raw === '' || in_array($raw, ['NONE', '-'], true)) {
            return null;
        }

        if (preg_match('/^(\d{1,3}(?:\.\d+)?)/', $raw, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function gmd(?string $name): string
    {
        $name = mb_strtolower(trim((string) $name));

        return match (true) {
            str_contains($name, 'dvd'), str_contains($name, 'cd'), str_contains($name, 'audio') => Gmd::SumberElektronik->value,
            str_contains($name, 'peta') => Gmd::Kartografis->value,
            default => Gmd::Teks->value,
        };
    }

    /**
     * Kategori dominan per biblio berdasarkan tipe koleksi eksemplarnya.
     *
     * @return array<int, string>
     */
    private function dominantCollType(): array
    {
        $mapping = [
            'Reference' => 'REF',
            'Fiction' => 'FKS',
            'Textbook' => CollectionType::DEFAULT_CODE,
            'Buku Paket' => 'PKT',
            'Buku Produktif' => 'PKK',
            'Audio Visual' => 'AV',
            'Bank Indonesia' => 'BI',
        ];

        $rows = $this->db->table('item as i')
            ->join('mst_coll_type as c', 'c.coll_type_id', '=', 'i.coll_type_id')
            ->whereNotNull('i.coll_type_id')
            ->selectRaw('i.biblio_id, c.coll_type_name, count(*) as total')
            ->groupBy('i.biblio_id', 'c.coll_type_name')
            ->orderByDesc('total')
            ->orderBy('c.coll_type_name')
            ->get();

        $dominant = [];

        foreach ($rows as $row) {
            $code = $mapping[$row->coll_type_name] ?? null;

            if ($code !== null && ! isset($dominant[$row->biblio_id])) {
                $dominant[$row->biblio_id] = $code;
            }
        }

        return $dominant;
    }

    /**
     * @return array<string, mixed>
     */
    public function repairDdc(bool $write, ?int $bookId, ConsoleProgress $progress, bool $reorganize = false): array
    {
        $categories = $this->ensureCategories($write);
        $types = $reorganize ? $this->dominantCollType() : [];
        $collectionTypes = $this->ensureCollectionTypes($write);
        $topics = $reorganize ? $this->topicMap() : [];
        $query = Book::withTrashed()->whereNotNull('slims_biblio_id')
            ->when($bookId !== null, fn ($query) => $query->whereKey($bookId));
        $result = ['scanned' => 0, 'changed' => 0, 'ddc' => 0, 'category' => 0, 'collection_type' => 0, 'subjects' => 0, 'type_samples' => [], 'call_number' => 0, 'missing' => 0, 'unresolved' => 0, 'unresolved_samples' => [], 'samples' => []];
        $progress->start($reorganize ? 'Reorganisasi koleksi SLiMS' : 'Koreksi DDC SLiMS', $query->count());

        $query->with(['authors' => fn ($query) => $query->orderBy('name')])->chunkById(200, function ($books) use ($write, $categories, $types, $collectionTypes, $topics, $reorganize, $progress, &$result): void {
            $sources = $this->db->table('biblio')->whereIn('biblio_id', $books->pluck('slims_biblio_id'))
                ->get(['biblio_id', 'classification', 'call_number'])->keyBy('biblio_id');

            foreach ($books as $book) {
                $result['scanned']++;
                $progress->advance();
                $source = $sources->get($book->slims_biblio_id);

                if ($source === null) {
                    $result['missing']++;

                    continue;
                }

                $oldDdc = $this->cleanClassification($source->classification);
                $newDdc = $this->ddc->normalize($source->classification, $source->call_number);
                $originalDdc = $book->ddc_code;
                $originalCategory = $book->category_id;

                if ($newDdc === null && filled($source->classification) && ! in_array(strtoupper(trim($source->classification)), ['NONE', '-'], true)) {
                    $result['unresolved']++;
                    if (count($result['unresolved_samples']) < 10) {
                        $result['unresolved_samples'][] = [$book->id, $book->title, $source->classification, $source->call_number];
                    }
                }

                if ($newDdc !== null && ($originalDdc === $oldDdc || ! $this->ddc->isValid($originalDdc))) {
                    $book->ddc_code = $newDdc;
                }

                $book->category_id = $categories[$this->ddc->classCode($book->ddc_code)];
                if ($reorganize) {
                    $sourceType = $types[$source->biblio_id] ?? CollectionType::DEFAULT_CODE;
                    $currentType = $book->collection_type_id;
                    if ($currentType === null || $currentType === $collectionTypes[CollectionType::DEFAULT_CODE]
                        || (isset($types[$source->biblio_id]) && $sourceType === CollectionType::DEFAULT_CODE && $currentType === $collectionTypes['PKT'])) {
                        $book->collection_type_id = $collectionTypes[$sourceType];
                    }
                    if (empty($book->subjects) && isset($topics[$source->biblio_id])) {
                        $book->subjects = $topics[$source->biblio_id];
                    }
                }

                if ($book->isDirty(['ddc_code', 'category_id']) || ($this->ddc->isValid($book->ddc_code) && ! str_starts_with((string) $book->call_number, $book->ddc_code.' '))) {
                    $classification = $book->ddc_code;
                    $book->call_number = app(CallNumberGenerator::class)->generate($classification, $book->author_names, $book->title);
                }

                if (! $book->isDirty(['ddc_code', 'category_id', 'call_number', 'collection_type_id', 'subjects'])) {
                    continue;
                }

                $result['changed']++;
                $result['ddc'] += (int) $book->isDirty('ddc_code');
                $result['category'] += (int) $book->isDirty('category_id');
                $result['collection_type'] += (int) $book->isDirty('collection_type_id');
                if ($book->isDirty('collection_type_id') && count($result['type_samples']) < 10) {
                    $result['type_samples'][] = [$book->id, $book->title, array_search($book->getOriginal('collection_type_id'), $collectionTypes), array_search($book->collection_type_id, $collectionTypes)];
                }
                $result['subjects'] += (int) $book->isDirty('subjects');
                $result['call_number'] += (int) $book->isDirty('call_number');

                if (count($result['samples']) < 10) {
                    $result['samples'][] = [$book->id, $book->title, $originalDdc, $book->ddc_code, array_search($originalCategory, $categories), array_search($book->category_id, $categories)];
                }

                if ($write) {
                    Book::$generateCallNumber = false;
                    try {
                        $book->save();
                    } finally {
                        Book::$generateCallNumber = true;
                    }
                }
            }
        });

        $progress->finish();

        return $result;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function authorMap(): array
    {
        $rows = $this->db->table('biblio_author as ba')
            ->join('mst_author as a', 'a.author_id', '=', 'ba.author_id')
            ->select(['ba.biblio_id', 'a.author_name'])
            ->orderBy('ba.biblio_id')
            ->get();

        $map = [];

        foreach ($rows as $row) {
            $name = trim((string) $row->author_name);

            if ($name === '') {
                continue;
            }

            $map[$row->biblio_id][] = $name;
        }

        return $map;
    }

    /**
     * Pastikan kategori dasar + kategori tambahan tersedia.
     *
     * @return array<string, int>
     */
    private function ensureCategories(bool $write): array
    {
        $needed = Category::DDC_CLASSES;

        $map = [];

        foreach ($needed as $code => $name) {
            $category = Category::query()->where('code', $code)->first();

            if ($category === null && $write) {
                $category = Category::query()->create(['code' => $code, 'name' => $name]);
                $this->logged[] = ['prefix' => 'kategori', 'name' => $code.' — '.$name];
            }

            $map[$code] = $category?->id;
        }

        $fallback = $map['UNK'] ?? (int) Category::query()->value('id');

        return array_map(fn (?int $id): int => $id ?? $fallback, $map);
    }

    /** @return array<string, int|null> */
    private function ensureCollectionTypes(bool $write): array
    {
        $map = CollectionType::query()->pluck('id', 'code')->all();
        foreach (CollectionType::DEFAULTS as $code => $name) {
            if (! isset($map[$code])) {
                $map[$code] = $write ? CollectionType::query()->firstOrCreate(['code' => $code], ['name' => $name])->id : null;
            }
        }

        return $map;
    }

    /** @return array<int, array<int, string>> */
    private function topicMap(): array
    {
        $topics = $this->db->table('biblio_topic as bt')
            ->join('mst_topic as t', 't.topic_id', '=', 'bt.topic_id')
            ->select(['bt.biblio_id', 't.topic'])->orderBy('bt.biblio_id')->orderBy('t.topic')->get();
        $map = [];
        foreach ($topics as $topic) {
            $name = trim((string) $topic->topic);
            if ($name !== '') {
                $map[$topic->biblio_id][] = $name;
            }
        }

        return array_map(fn (array $values): array => array_values(array_unique($values)), $map);
    }

    /**
     * @return array<string, mixed>
     */
    private function importCopies(bool $write, ?int $limit, ?ConsoleProgress $progress): array
    {
        $books = Book::query()->whereNotNull('slims_biblio_id')->pluck('id', 'slims_biblio_id')->all();
        $biblioExists = $this->db->table('biblio')->pluck('biblio_id')->flip()->all();
        $existing = BookCopy::query()->whereNotNull('slims_item_id')->pluck('id', 'slims_item_id')->all();

        $created = 0;
        $skipped = 0;
        $samples = [];
        $batch = [];

        $query = $this->db->table('item as i')
            ->leftJoin('mst_location as loc', 'loc.location_id', '=', 'i.location_id')
            ->leftJoin('mst_item_status as st', 'st.item_status_id', '=', 'i.item_status_id')
            ->select([
                'i.item_id', 'i.biblio_id', 'i.item_code', 'i.received_date', 'i.price',
                'i.item_status_id', 'loc.location_name as shelf', 'st.item_status_name',
            ])
            ->orderBy('i.item_id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $progress?->start('Impor eksemplar', min($limit ?? PHP_INT_MAX, $query->count()));

        $query->chunk(800, function ($rows) use ($progress, &$created, &$skipped, &$samples, &$batch, $write, $existing, $books, $biblioExists): void {
            foreach ($rows as $row) {
                $code = trim((string) $row->item_code);

                $biblioAda = isset($biblioExists[$row->biblio_id]);
                $bookId = $books[$row->biblio_id] ?? null;

                if (! $biblioAda) {
                    // Eksemplar tanpa judul valid (biblio_id 0 / NULL) → placeholder tersembunyi.
                    $bookId = $this->placeholderBook($write);

                    if ($bookId === null && $write) {
                        $skipped++;

                        continue;
                    }
                } elseif ($bookId === null && $write) {
                    $skipped++;

                    continue;
                }

                if ($code === '' || isset($existing[$row->item_id])) {
                    $skipped++;

                    continue;
                }

                $mapped = [
                    'slims_item_id' => $row->item_id,
                    'book_id' => $bookId ?? 0,
                    'inventory_code' => Str::limit($code, 50, ''),
                    'source' => 'pembelian',
                    'acquired_at' => $this->dateOrNull($row->received_date),
                    'price' => $row->price !== null ? max(0, (int) $row->price) : null,
                    'shelf_location' => Str::limit((string) ($row->shelf ?? ''), 50, ''),
                    'status' => $this->copyStatus($row->item_status_id),
                    'condition_note' => $this->conditionNote($row->item_status_id, $row->item_status_name),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($samples) < 3) {
                    $samples[] = $mapped;
                }

                if (! $write) {
                    $created++;

                    continue;
                }

                $batch[] = $mapped;
                $created++;

                if (count($batch) >= 400) {
                    BookCopy::query()->insert($batch);
                    $batch = [];
                }
            }

            $progress?->advance($rows->count());
        });

        if ($write && $batch !== []) {
            BookCopy::query()->insert($batch);
        }

        $progress?->finish();

        return ['created' => $created, 'skipped' => $skipped, 'samples' => $samples];
    }

    /**
     * Buku tersembunyi sebagai penampung eksemplar tanpa judul valid.
     */
    private function placeholderBook(bool $write): ?int
    {
        if ($this->placeholderBookId !== null) {
            return $this->placeholderBookId;
        }

        $existing = Book::withTrashed()->where('title', 'Tanpa Judul (migrasi SLiMS)')->first();

        if ($existing !== null) {
            return $this->placeholderBookId = $existing->id;
        }

        if (! $write) {
            return 0;
        }

        $book = Book::query()->create([
            'title' => 'Tanpa Judul (migrasi SLiMS)',
            'category_id' => Category::query()->where('code', '000')->value('id'),
            'gmd' => Gmd::Teks->value,
            'call_number' => '000 XXX',
        ]);

        // Disembunyikan dari daftar buku, tetap dipakai sebagai penampung eksemplar.
        $book->delete();

        return $this->placeholderBookId = $book->id;
    }

    /**
     * MySQL mengizinkan tanggal "0000-00-00"; ubah menjadi null.
     */
    private function dateOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        return $value;
    }

    private function copyStatus(?string $statusId): string
    {
        return match (strtoupper(trim((string) $statusId))) {
            'R' => CopyStatus::Rusak->value,
            'MIS' => CopyStatus::Hilang->value,
            default => CopyStatus::Tersedia->value,
        };
    }

    private function conditionNote(?string $statusId, ?string $statusName): ?string
    {
        $status = strtoupper(trim((string) $statusId));

        return in_array($status, ['R', 'MIS', 'NL'], true) ? Str::limit((string) $statusName, 255, '') : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function importMembers(bool $write, ?int $limit, bool $fastHash, ?ConsoleProgress $progress): array
    {
        $existing = User::query()->whereNotNull('slims_member_id')->pluck('id', 'slims_member_id')->all();
        $existingAlumni = Alumnus::query()->whereNotNull('slims_member_id')->pluck('id', 'slims_member_id')->all();
        $usedUsernames = User::query()->pluck('username')->filter()->flip()->all();
        $usedEmails = User::query()->pluck('email')->filter()->flip()->all();
        $typeCache = [];
        $rombelService = app(RombelService::class);

        $created = 0;
        $skipped = 0;
        $alumniCount = 0;
        $samples = [];
        $batch = [];

        $query = $this->db->table('member as m')
            ->leftJoin('mst_member_type as t', 't.member_type_id', '=', 'm.member_type_id')
            ->select([
                'm.member_id', 'm.member_name', 'm.member_type_id', 't.member_type_name',
                'm.member_email', 'm.member_phone', 'm.member_address', 'm.expire_date',
                'm.is_pending', 'm.member_since_date',
            ])
            ->orderBy('m.member_id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        $progress?->start('Impor anggota dan alumni', min($limit ?? PHP_INT_MAX, $query->count()));

        $query->chunk(400, function ($rows) use ($progress, &$created, &$skipped, &$alumniCount, &$samples, &$batch, $write, $existing, $existingAlumni, &$usedUsernames, &$usedEmails, &$typeCache, $fastHash, $rombelService): void {
            foreach ($rows as $row) {
                $progress?->setProgress($created + $skipped + $alumniCount);
                $username = trim((string) $row->member_id);
                $rawName = trim((string) $row->member_name);

                if ($username === '') {
                    $skipped++;

                    continue;
                }

                // Anggota SLiMS berlabel "(ALUMNI ...)" tetap alumni, walau masih punya tanggungan.
                if (preg_match('/\(\s*ALUMNI\b/i', $rawName) === 1) {
                    if (isset($existingAlumni[$username])) {
                        $skipped++;

                        continue;
                    }

                    [$role, $classId, $majorId] = $this->resolveMemberType($row, $write, $typeCache);
                    $cleanName = trim((string) preg_replace('/\s*\(\s*ALUMNI\b[^)]*\)\s*$/i', '', $rawName));
                    $year = preg_match('/\(\s*ALUMNI\b[^)]*?(\d{4})/i', $rawName, $yearMatch) === 1 ? (int) $yearMatch[1] : null;

                    $parsed = $rombelService->split($cleanName);
                    $cleanName = $parsed['name'];
                    $baseClass = $classId ? Classroom::query()->find($classId) : null;
                    $rombelClass = $baseClass && $parsed['rombel']
                        ? $rombelService->classroomFor($baseClass, $parsed['rombel'], $write)
                        : null;

                    if ($rombelClass?->id) {
                        $classId = $rombelClass->id;
                    }

                    if ($write) {
                        Alumnus::query()->updateOrCreate(
                            ['slims_member_id' => $username],
                            [
                                'name' => Str::limit($cleanName !== '' ? $cleanName : $rawName, 255, ''),
                                'username' => Str::limit($username, 50, ''),
                                'nis_nip' => Str::limit($username, 50, ''),
                                'class_id' => $classId,
                                'major_id' => $majorId,
                                'classroom_name' => $rombelClass?->name,
                                'graduation_year' => $year,
                                'transferred_at' => now(),
                                'notes' => 'Impor SLiMS — alumni dengan tanggungan',
                            ],
                        );
                    }

                    $existingAlumni[$username] = true;
                    $alumniCount++;

                    continue;
                }

                if (isset($existing[$row->member_id]) || isset($usedUsernames[$username])) {
                    $skipped++;

                    continue;
                }

                [$role, $classId, $majorId] = $this->resolveMemberType($row, $write, $typeCache);

                $parsedStudent = $rombelService->split($rawName);
                $cleanStudentName = $parsedStudent['name'];
                $baseClass = $classId ? Classroom::query()->find($classId) : null;
                $rombelClass = $baseClass && $parsedStudent['rombel']
                    ? $rombelService->classroomFor($baseClass, $parsedStudent['rombel'], $write)
                    : null;

                if ($rombelClass?->id) {
                    $classId = $rombelClass->id;
                }

                $email = trim((string) $row->member_email);
                $email = filter_var($email, FILTER_VALIDATE_EMAIL) && ! isset($usedEmails[mb_strtolower($email)])
                    ? $email
                    : null;

                $mapped = [
                    'slims_member_id' => $row->member_id,
                    'name' => Str::limit(trim($cleanStudentName), 100, ''),
                    'username' => Str::limit($username, 50, ''),
                    'nis_nip' => Str::limit($username, 30, ''),
                    'email' => $email,
                    'phone' => Str::limit(trim((string) $row->member_phone), 20, '') ?: null,
                    'role' => $role,
                    'class_id' => $classId,
                    'major_id' => $majorId,
                    'password' => $write ? Hash::make($username, ['rounds' => $fastHash ? 8 : 10]) : '—',
                    'is_active' => ! $this->isExpired($row->expire_date),
                    'must_change_password' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($samples) < 3) {
                    $samples[] = [...$mapped, 'password' => '(dihasilkan)'];
                }

                $usedUsernames[$username] = true;

                if ($email !== null) {
                    $usedEmails[mb_strtolower($email)] = true;
                }

                if (! $write) {
                    $created++;

                    continue;
                }

                $batch[] = $mapped;
                $created++;

                if (count($batch) >= 200) {
                    User::query()->insert($batch);
                    $batch = [];
                }
            }
        });

        if ($write && $batch !== []) {
            User::query()->insert($batch);
        }

        $progress?->finish();

        return ['created' => $created, 'skipped' => $skipped, 'alumni' => $alumniCount, 'samples' => $samples, 'types_created' => $this->logged];
    }

    private function isExpired(mixed $expireDate): bool
    {
        if ($expireDate === null || $expireDate === '') {
            return false;
        }

        return Carbon::parse($expireDate)->lt(today());
    }

    /**
     * @param  array<int, array{role: string, class_id: ?int, major_id: ?int}>  $cache
     * @return array{0: string, 1: ?int, 2: ?int}
     */
    private function resolveMemberType(object $row, bool $write, array &$cache): array
    {
        if (isset($cache[$row->member_type_id])) {
            return [$cache[$row->member_type_id]['role'], $cache[$row->member_type_id]['class_id'], $cache[$row->member_type_id]['major_id']];
        }

        $name = trim(preg_replace('/\s+/', ' ', (string) $row->member_type_name));
        $isStaff = preg_match('/guru|pegawai|karyawan/i', $name) === 1;

        if ($isStaff || $name === '') {
            $cache[$row->member_type_id] = ['role' => Role::Guru->value, 'class_id' => null, 'major_id' => null];

            return [Role::Guru->value, null, null];
        }

        $grade = 10;

        if (preg_match('/^(XII|XI|X)\b/i', $name, $matches) === 1) {
            $grade = ['X' => 10, 'XI' => 11, 'XII' => 12][strtoupper($matches[1])];
        }

        $className = $name;
        $majorName = trim(preg_replace('/^(XII|XI|X)\b/i', '', $name));

        if (preg_match('/^(.*?)\s*\((.*)\)\s*$/', $name, $matches) === 1) {
            $className = trim($matches[1]);
            $majorName = trim($matches[2]);
        }

        $majorId = null;

        if ($majorName !== '') {
            $majorCode = Str::upper(Str::slug($majorName, ''));
            $majorCode = substr($majorCode !== '' ? $majorCode : 'UMUM', 0, 20);

            $major = Major::query()->where('code', $majorCode)->first();

            if ($major === null && $write) {
                $major = Major::query()->create(['code' => $this->uniqueMajorCode($majorCode), 'name' => Str::limit($majorName, 100, '')]);
                $this->logged[] = ['prefix' => 'jurusan', 'name' => $major->code];
            }

            $majorId = $major?->id;
        }

        $classroom = Classroom::query()->where('name', Str::limit($className, 50, ''))->first();

        if ($classroom === null && $write && $majorId !== null) {
            $classroom = Classroom::query()->create([
                'name' => Str::limit($className, 50, ''),
                'grade_level' => $grade,
                'major_id' => $majorId,
            ]);
            $this->logged[] = ['prefix' => 'kelas', 'name' => $classroom->name];
        }

        $cache[$row->member_type_id] = [
            'role' => Role::Siswa->value,
            'class_id' => $classroom?->id,
            'major_id' => $majorId,
        ];

        return [Role::Siswa->value, $classroom?->id, $majorId];
    }

    private function uniqueMajorCode(string $base): string
    {
        $code = $base;
        $i = 2;

        while (Major::query()->where('code', $code)->exists()) {
            $suffix = (string) $i++;
            $code = substr($base, 0, 20 - strlen($suffix)).$suffix;
        }

        return $code;
    }

    /**
     * @return array<string, mixed>
     */
    private function importLoans(bool $write, string $mode, ?string $since, ?int $limit, ?ConsoleProgress $progress): array
    {
        $copies = BookCopy::query()->whereNotNull('slims_item_id')->pluck('id', 'inventory_code')->all();
        $members = User::query()->whereNotNull('slims_member_id')->pluck('id', 'slims_member_id')->all();
        $alumni = Alumnus::query()->whereNotNull('slims_member_id')->pluck('id', 'slims_member_id')->all();
        $existing = Loan::query()->whereNotNull('slims_loan_id')->pluck('id', 'slims_loan_id')->all();

        // Untuk dry-run saat katalog belum diimpor: validasi langsung ke SLiMS.
        $itemExists = $this->db->table('item')->pluck('item_code')->flip()->all();
        $memberExists = $this->db->table('member')->pluck('member_id')->flip()->all();

        $created = 0;
        $skipped = 0;
        $samples = [];
        $batch = [];
        $activeCopyIds = [];

        $query = $this->db->table('loan')
            ->select([
                'loan_id', 'item_code', 'member_id', 'loan_date', 'due_date', 'return_date',
                'actual', 'renewed', 'is_lent', 'is_return',
            ])
            ->orderBy('loan_id');

        if ($mode === 'active') {
            $query->where('is_lent', 1)->where('is_return', 0);
        } elseif ($mode === 'history') {
            $query->where('is_return', 1);

            if ($since !== null) {
                $query->where('loan_date', '>=', $since);
            }
        }

        if ($limit !== null) {
            $query->limit($limit);
        }

        $progress?->start('Impor pinjaman', min($limit ?? PHP_INT_MAX, $query->count()));

        $query->chunk(600, function ($rows) use ($progress, &$created, &$skipped, &$samples, &$batch, &$activeCopyIds, $write, $copies, $members, $alumni, $existing, $itemExists, $memberExists): void {
            foreach ($rows as $row) {
                $itemCode = trim((string) $row->item_code);
                $memberKey = trim((string) $row->member_id);

                $copyId = $copies[$itemCode] ?? null;
                $userId = $members[$memberKey] ?? null;
                $alumniId = $alumni[$memberKey] ?? null;
                $borrowerType = $alumniId !== null ? Alumnus::class : User::class;
                $borrowerId = $alumniId ?? $userId;

                $copyExists = $copyId !== null || (! $write && isset($itemExists[$itemCode]));
                $memberExistsRow = $borrowerId !== null || (! $write && isset($memberExists[$memberKey]));

                if (isset($existing[$row->loan_id]) || ! $copyExists || ! $memberExistsRow) {
                    $skipped++;

                    continue;
                }

                $copyId ??= 0;
                $borrowerId ??= 0;

                $returned = (int) $row->is_return === 1;
                $returnedAt = $returned ? ($row->return_date ?: $row->actual) : null;

                $mapped = [
                    'slims_loan_id' => $row->loan_id,
                    'code' => 'SLIMS-'.$row->loan_id,
                    'book_copy_id' => $copyId,
                    'borrower_type' => $borrowerType,
                    'borrower_id' => $borrowerId,
                    'borrowed_at' => $this->dateOrNull($row->loan_date),
                    'due_at' => $this->dateOrNull($row->due_date),
                    'returned_at' => $this->dateOrNull($returnedAt),
                    'extensions_count' => (int) $row->renewed,
                    'status' => $returned ? LoanStatus::Dikembalikan->value : LoanStatus::Dipinjam->value,
                    'borrowed_by' => null,
                    'returned_to' => null,
                    'notes' => 'Impor SLiMS',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($samples) < 3) {
                    $samples[] = $mapped;
                }

                if (! $returned && $copyId > 0) {
                    $activeCopyIds[] = $copyId;
                }

                if (! $write) {
                    $created++;

                    continue;
                }

                $batch[] = $mapped;
                $created++;

                if (count($batch) >= 400) {
                    Loan::query()->insert($batch);
                    $batch = [];
                }
            }

            $progress?->advance($rows->count());
        });

        if ($write && $batch !== []) {
            Loan::query()->insert($batch);
        }

        if ($write && $activeCopyIds !== []) {
            foreach (array_chunk($activeCopyIds, 500) as $chunk) {
                BookCopy::query()->whereIn('id', $chunk)->update(['status' => CopyStatus::Dipinjam->value]);
            }
        }

        $progress?->finish();

        return ['mode' => $mode, 'created' => $created, 'skipped' => $skipped, 'samples' => $samples];
    }
}
