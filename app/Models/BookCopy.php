<?php

namespace App\Models;

use App\Enums\BookSource;
use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Models\Concerns\LogsActivity;
use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'slims_item_id', 'book_id', 'inventory_code', 'source', 'acquired_at', 'price',
    'shelf_location', 'status', 'condition_note',
])]
class BookCopy extends Model
{
    /** @use HasFactory<BookCopyFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @var array<int, string>
     */
    protected $appends = ['status_label', 'status_variant', 'source_label'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'price' => 'integer',
            'status' => CopyStatus::class,
            'source' => BookSource::class,
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function activeLoan(): HasOne
    {
        return $this->hasOne(Loan::class)->where('status', LoanStatus::Dipinjam->value);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', CopyStatus::Tersedia->value);
    }

    public function scopeCountedAsStock(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(
            fn (CopyStatus $status): string => $status->value,
            CopyStatus::active(),
        ));
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function getStatusVariantAttribute(): string
    {
        return $this->status?->badgeVariant() ?? 'neutral';
    }

    public function getSourceLabelAttribute(): string
    {
        return $this->source?->label() ?? '—';
    }

    public function isAvailable(): bool
    {
        return $this->status === CopyStatus::Tersedia;
    }

    public function activityLabel(): string
    {
        return $this->inventory_code;
    }
}
