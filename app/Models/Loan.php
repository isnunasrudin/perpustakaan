<?php

namespace App\Models;

use App\Enums\FineType;
use App\Enums\LoanStatus;
use App\Models\Concerns\LogsActivity;
use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'slims_loan_id', 'code', 'book_copy_id', 'borrower_type', 'borrower_id', 'borrowed_at', 'due_at', 'returned_at',
    'extensions_count', 'status', 'borrowed_by', 'returned_to', 'notes',
])]
class Loan extends Model
{
    /** @use HasFactory<LoanFactory> */
    use HasFactory, LogsActivity;

    public function activityLabel(): string
    {
        return $this->code ?? '#'.$this->getKey();
    }

    /**
     * @var array<int, string>
     */
    protected $appends = ['is_overdue', 'days_remaining', 'status_label', 'status_variant'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'extensions_count' => 'integer',
            'status' => LoanStatus::class,
        ];
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function borrower(): MorphTo
    {
        return $this->morphTo();
    }

    public function borrowedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrowed_by');
    }

    public function returnedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_to');
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(LoanExtension::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', LoanStatus::Dipinjam->value);
    }

    /**
     * Pinjaman aktif yang sudah melewati tanggal jatuh tempo (dihitung per hari).
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->where('due_at', '<', now()->startOfDay());
    }

    public function isActive(): bool
    {
        return $this->status === LoanStatus::Dipinjam;
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && $this->due_at !== null && $this->due_at->lt(now()->startOfDay());
    }

    /**
     * Sisa hari menuju jatuh tempo; negatif berarti sudah terlambat.
     */
    public function daysRemaining(): int
    {
        if ($this->due_at === null) {
            return 0;
        }

        return (int) now()->startOfDay()->diffInDays($this->due_at->copy()->startOfDay(), false);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->isOverdue();
    }

    public function getDaysRemainingAttribute(): int
    {
        return $this->daysRemaining();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status?->label() ?? '—';
    }

    public function getStatusVariantAttribute(): string
    {
        return $this->status?->badgeVariant() ?? 'neutral';
    }

    public function fineOutstanding(): int
    {
        return (int) $this->fines
            ->filter(fn (Fine $fine): bool => $fine->type === FineType::Terlambat)
            ->sum(fn (Fine $fine): int => $fine->outstanding());
    }
}
