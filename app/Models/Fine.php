<?php

namespace App\Models;

use App\Enums\FineType;
use App\Models\Concerns\LogsActivity;
use Database\Factories\FineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'loan_id', 'borrower_type', 'borrower_id', 'type', 'amount', 'paid_amount',
    'paid_at', 'waived_reason', 'processed_by',
])]
class Fine extends Model
{
    /** @use HasFactory<FineFactory> */
    use HasFactory, LogsActivity;

    /**
     * @var array<int, string>
     */
    protected $appends = ['outstanding', 'status_label', 'status_variant'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => FineType::class,
            'amount' => 'integer',
            'paid_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function borrower(): MorphTo
    {
        return $this->morphTo();
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Denda yang belum dibayar penuh (termasuk belum dibebaskan).
     */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->whereColumn('paid_amount', '<', 'amount');
    }

    public function outstanding(): int
    {
        return max(0, $this->amount - $this->paid_amount);
    }

    public function isPaid(): bool
    {
        return $this->outstanding() === 0;
    }

    public function isWaived(): bool
    {
        return filled($this->waived_reason);
    }

    public function getOutstandingAttribute(): int
    {
        return $this->outstanding();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->statusLabel();
    }

    public function getStatusVariantAttribute(): string
    {
        return $this->statusBadgeVariant();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isWaived() => 'Dibebaskan',
            $this->isPaid() => 'Lunas',
            $this->paid_amount > 0 => 'Dibayar sebagian',
            default => 'Belum dibayar',
        };
    }

    public function statusBadgeVariant(): string
    {
        return match (true) {
            $this->isWaived() => 'neutral',
            $this->isPaid() => 'success',
            $this->paid_amount > 0 => 'warning',
            default => 'danger',
        };
    }
}
