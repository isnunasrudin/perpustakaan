<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aturan peminjaman untuk kombinasi peran × kategori (many-to-many).
 *
 * Baris dengan `category_id` = null adalah aturan bawaan untuk seluruh kategori
 * pada peran tersebut; baris dengan kategori tertentu menimpa aturan bawaan.
 */
#[Fillable([
    'role', 'category_id', 'max_books', 'loan_days', 'max_extensions',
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

    /**
     * Aturan yang berlaku: spesifik kategori → bawaan peran → fallback kode.
     */
    public static function for(Role $role, ?int $categoryId): self
    {
        $rules = static::query()
            ->where('role', $role->value)
            ->where('is_active', true)
            ->where(function ($query) use ($categoryId): void {
                $query->whereNull('category_id');

                if ($categoryId !== null) {
                    $query->orWhere('category_id', $categoryId);
                }
            })
            ->get();

        $specific = $categoryId === null ? null : $rules->firstWhere('category_id', $categoryId);
        $default = $rules->firstWhere('category_id', null);

        return $specific ?? $default ?? static::fallback($role);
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
        return $this->role->label().' · '.($this->category?->name ?? 'Semua kategori');
    }

    public function activityLabel(): string
    {
        return $this->label();
    }
}
