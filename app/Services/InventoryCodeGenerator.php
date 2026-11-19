<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Models\BookCopy;
use App\Models\Category;

class InventoryCodeGenerator
{
    /**
     * Buat kode inventaris berikutnya untuk sebuah kategori, mengikuti format
     * pada setting `inventory.code_format`.
     *
     * Contoh hasil: 600-2026-0001
     */
    public function next(Category $category, ?int $year = null): string
    {
        $year ??= (int) now()->year;

        $format = (string) setting('inventory.code_format', '{kategori}-{tahun}-{urut}');
        $padding = max(1, (int) setting('inventory.code_padding', 4));

        $template = str_replace(
            ['{kategori}', '{tahun}'],
            [$category->code, (string) $year],
            $format,
        );

        $lastCode = BookCopy::withTrashed()
            ->where('inventory_code', 'like', str_replace('{urut}', '%', $template))
            ->orderByDesc('inventory_code')
            ->value('inventory_code');

        $lastNumber = $lastCode !== null && preg_match('/(\d+)\s*$/', $lastCode, $matches) === 1
            ? (int) $matches[1]
            : 0;

        return str_replace(
            '{urut}',
            str_pad((string) ($lastNumber + 1), $padding, '0', STR_PAD_LEFT),
            $template,
        );
    }

    /**
     * Buat kode unik; bila terjadi bentrok (mis. dua petugas menyimpan
     * bersamaan), coba nomor berikutnya beberapa kali.
     */
    public function nextUnique(Category $category, int $attempts = 5): string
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
