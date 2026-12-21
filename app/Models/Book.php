<?php

namespace App\Models;

use App\Enums\Gmd;
use App\Models\Concerns\LogsActivity;
use App\Services\CallNumberGenerator;
use App\Services\DdcClassification;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'slims_biblio_id', 'title', 'publisher_id', 'publish_place', 'published_year', 'isbn', 'category_id', 'collection_type_id', 'subjects', 'gmd',
    'ddc_code', 'call_number', 'language', 'pages', 'preliminary_pages', 'illustration', 'size_cm',
    'accompanying', 'collation_note', 'synopsis', 'cover_path', 'edition', 'series', 'created_by',
])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var array<int, string>
     */
    protected $appends = ['cover_url', 'gmd_label', 'collation', 'author_names', 'publisher_name'];

    /**
     * Pilihan ilustrasi untuk kolasi (nilai = tampilan).
     *
     * @var array<int, string>
     */
    public const ILLUSTRATIONS = [
        'ilus.',
        'ilus. sebagian berwarna',
        'ilus. berwarna',
        'peta',
        'foto',
        'tabel',
        'grafik',
    ];

    /**
     * Dimatikan sementara oleh importer agar nomor panggil lama dipertahankan.
     */
    public static bool $generateCallNumber = true;

    protected static function booted(): void
    {
        // Kelas utama dan nomor panggil mengikuti kode DDC.
        static::saving(function (Book $book): void {
            $classCode = app(DdcClassification::class)->classCode($book->ddc_code);
            $book->category_id = Category::query()->where('code', $classCode)->value('id');
            $book->collection_type_id ??= CollectionType::query()->where('code', CollectionType::DEFAULT_CODE)->value('id');

            if (! static::$generateCallNumber) {
                return;
            }

            $book->call_number = app(CallNumberGenerator::class)->generate(
                $book->ddc_code ?: null,
                $book->author_names,
                $book->title,
            );
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'subjects' => 'array',
            'pages' => 'integer',
            'size_cm' => 'integer',
            'gmd' => Gmd::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function collectionType(): BelongsTo
    {
        return $this->belongsTo(CollectionType::class);
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'book_author');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $isbnTerm = strtoupper((string) preg_replace('/[^0-9Xx]/', '', $term));

        return $query->where(function (Builder $query) use ($term, $isbnTerm): void {
            $query->whereLike('title', "%{$term}%")
                ->orWhereHas('authors', fn (Builder $query) => $query->whereLike('name', "%{$term}%"))
                ->orWhereHas('publisher', fn (Builder $query) => $query->whereLike('name', "%{$term}%"))
                ->orWhereLike('isbn', "%{$term}%")
                ->orWhereLike('ddc_code', "%{$term}%")
                ->orWhereLike('subjects', "%{$term}%");

            if ($isbnTerm !== '') {
                $query->orWhereRaw(
                    "replace(replace(replace(upper(isbn), '-', ''), ' ', ''), '.', '') like ?",
                    ['%'.$isbnTerm.'%'],
                );
            }
        });
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->coverUrl();
    }

    public function getPublisherNameAttribute(): ?string
    {
        return $this->publisher?->name;
    }

    public function getAuthorNamesAttribute(): string
    {
        $authors = $this->relationLoaded('authors')
            ? $this->authors
            : $this->authors()->orderBy('name')->get();

        return $authors->pluck('name')->implode('; ');
    }

    public function getGmdLabelAttribute(): string
    {
        return $this->gmd?->label() ?? Gmd::Teks->label();
    }

    /**
     * Kolasi terstandar: "xii, 320 hlm. : ilus. ; 24 cm + 1 CD-ROM".
     * Dirangkai dari kolom terpisah agar tidak duplikat dengan jumlah halaman.
     */
    public function getCollationAttribute(): ?string
    {
        $parts = array_filter([
            $this->preliminary_pages,
            $this->pages ? $this->pages.' hlm.' : null,
        ]);

        $collation = implode(', ', $parts);

        $illustration = implode(', ', array_filter([$this->illustration, $this->collation_note]));

        if ($illustration !== '') {
            $collation = $collation !== '' ? $collation.' : '.$illustration : $illustration;
        }

        if ($this->size_cm) {
            $collation = $collation !== '' ? $collation.' ; '.$this->size_cm.' cm' : $this->size_cm.' cm';
        }

        if (filled($this->accompanying)) {
            $collation = $collation !== '' ? $collation.' + '.$this->accompanying : (string) $this->accompanying;
        }

        return $collation !== '' ? $collation : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? asset('storage/'.$this->cover_path) : null;
    }

    /**
     * Label singkat: judul beserta tahun terbit.
     */
    public function shortTitle(): string
    {
        return $this->published_year
            ? $this->title.' ('.$this->published_year.')'
            : $this->title;
    }

    public function activityLabel(): string
    {
        return $this->title;
    }
}
