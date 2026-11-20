<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Models\BookCopy;
use App\Models\Category;

class InventoryCodeGenerator
{
    /**
     * Buat kode inventaris berikutnya, mengikuti format pada setting
     * `inventory.code_format`. Nomor urut otomatis mulai dari 1 lagi setiap
     * tahun karena prefiks tahun ikut berubah.
     *
     * Contoh hasil: 260001 (tahun 2026, urutan 1)
     */
    public function next(?Category $category = null, ?int $year = null): string
    {
        $year ??= (int) now()->year;

        $format = (string) setting('inventory.code_format', '{tahun2}-{urut}');
        $padding = max(1, (int) setting('inventory.code_padding', 4));

        $template = str_replace(
            ['{kategori}', '{tahun2}', '{tahun}'],
            [$category?->code ?? '', str_pad((string) ($year % 100), 2, '0', STR_PAD_LEFT), (string) $year],
            $format,
        );

        $prefix = str_replace('{urut}', '', $template);

        // Hanya kode yang benar-benar mengikuti format ini yang dihitung,
        // supaya kode warisan SLiMS (mis. 2601172) tidak menggeser urutan.
        $lastNumber = 0;

        BookCopy::withTrashed()
            ->where('inventory_code', 'like', $prefix.'%')
            ->pluck('inventory_code')
            ->each(function (string $code) use ($prefix, $padding, &$lastNumber): void {
                $tail = substr($code, strlen($prefix));

                if (strlen($tail) === $padding && ctype_digit($tail)) {
                    $lastNumber = max($lastNumber, (int) $tail);
                }
            });

        return $prefix.str_pad((string) ($lastNumber + 1), $padding, '0', STR_PAD_LEFT);
    }

    /**
     * Buat kode unik; bila terjadi bentrok (mis. dua petugas menyimpan
     * bersamaan), coba nomor berikutnya beberapa kali.
     */
    public function nextUnique(?Category $category = null, int $attempts = 5): string
    {
        $code = $this->next($category);

        for ($i = 1; $i < $attempts && $this->exists($code); $i++) {
            $code = $this->increment($code);
        }

        return $code;
    }

    protected function exists(string $code): bool
    {
        return BookCopy::withTrashed()->where('inventory_code', $code)->exists();
    }

    protected function increment(string $code): string
    {
        if (preg_match('/^(.*?)(\d+)$/', $code, $matches) !== 1) {
            return $code.'-1';
        }

        $next = (int) $matches[2] + 1;

        return $matches[1].str_pad((string) $next, strlen($matches[2]), '0', STR_PAD_LEFT);
    }

    /**
     * Status yang dihitung sebagai stok aktif — dipakai untuk ringkasan.
     *
     * @return array<int, string>
     */
    public static function activeStatuses(): array
    {
        return array_map(fn (CopyStatus $status): string => $status->value, CopyStatus::active());
    }
}
