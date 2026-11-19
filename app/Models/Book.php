<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'title', 'author', 'publisher', 'published_year', 'isbn', 'category_id', 'ddc_code',
    'language', 'pages', 'synopsis', 'cover_path', 'edition', 'series', 'created_by',
])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var array<int, string>
     */
    protected $appends = ['cover_url'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'pages' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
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

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('author', 'like', "%{$term}%")
                ->orWhere('publisher', 'like', "%{$term}%")
                ->orWhere('isbn', 'like', "%{$term}%")
                ->orWhere('ddc_code', 'like', "%{$term}%");
        });
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->coverUrl();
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
