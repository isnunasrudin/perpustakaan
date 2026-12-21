<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aturan peminjaman per peran, jenis koleksi, atau kelas DDC.
 *
 * Aturan tanpa kedua lingkup berlaku sebagai bawaan per jenis koleksi.
 */
#[Fillable([
    'role', 'category_id', 'collection_type_id', 'max_books', 'loan_days', 'max_extensions',
    'fine_per_day', 'fine_max_percent', 'is_active',
])]
class LoanRule extends Model
{
    use LogsActivity;

    /**
     * @var array<int, string>
     */
    protected $appends = ['role_label', 'label'];

    /**
     * Nilai cadangan bila belum ada aturan sama sekali di database.
     *
     * @var array<string, array<string, int>>
     */
    public const FALLBACKS = [
        'siswa' => ['max_books' => 3, 'loan_days' => 7, 'max_extensions' => 1, 'fine_per_day' => 500, 'fine_max_percent' => 100],
        'guru' => ['max_books' => 6, 'loan_days' => 14, 'max_extensions' => 2, 'fine_per_day' => 1000, 'fine_max_percent' => 100],
        'pustakawan' => ['max_books' => 6, 'loan_days' => 14, 'max_extensions' => 2, 'fine_per_day' => 1000, 'fine_max_percent' => 100],
        'admin' => ['max_books' => 6, 'loan_days' => 14, 'max_extensions' => 2, 'fine_per_day' => 1000, 'fine_max_percent' => 100],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'max_books' => 'integer',
            'loan_days' => 'integer',
            'max_extensions' => 'integer',
            'fine_per_day' => 'integer',
            'fine_max_percent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function collectionType(): BelongsTo
    {
        return $this->belongsTo(CollectionType::class);
    }

    /** Aturan jenis koleksi didahulukan, lalu kelas DDC dan bawaan peran. */
    public static function for(Role $role, ?int $categoryId, ?int $collectionTypeId = null): self
    {
        $rules = static::query()->where('role', $role->value)->active()->get();
        $byType = $collectionTypeId === null ? null : $rules->firstWhere('collection_type_id', $collectionTypeId);
        $byClass = $categoryId === null ? null : $rules->whereNull('collection_type_id')->firstWhere('category_id', $categoryId);
        $default = $rules->whereNull('collection_type_id')->firstWhere('category_id', null);

        return $byType ?? $byClass ?? $default ?? static::fallback($role);
    }

    public static function defaultFor(Role $role): self
    {
        return static::for($role, null);
    }

    public static function fallback(Role $role): self
    {
        $values = self::FALLBACKS[$role->value] ?? self::FALLBACKS['siswa'];

        return new self([
            'role' => $role,
            'category_id' => null,
            'is_active' => true,
            ...$values,
        ]);
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->role?->label() ?? '—';
    }

    public function getLabelAttribute(): string
    {
        return $this->label();
    }

    public function label(): string
    {
        return $this->role->label().' · '.($this->collectionType?->name ?? ($this->category ? 'DDC '.$this->category->code.' — '.$this->category->name : 'Semua koleksi'));
    }

    public function activityLabel(): string
    {
        return $this->label();
    }
}
