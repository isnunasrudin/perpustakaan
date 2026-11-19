<?php

namespace App\Enums;

enum CopyStatus: string
{
    case Tersedia = 'tersedia';
    case Dipinjam = 'dipinjam';
    case Rusak = 'rusak';
    case Hilang = 'hilang';
    case Dihapus = 'dihapus';

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Dipinjam => 'Dipinjam',
            self::Rusak => 'Rusak',
            self::Hilang => 'Hilang',
            self::Dihapus => 'Dihapus',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Tersedia => 'success',
            self::Dipinjam => 'info',
            self::Rusak => 'warning',
            self::Hilang, self::Dihapus => 'danger',
        };
    }

    /**
     * Status yang masih dihitung sebagai bagian koleksi aktif.
     *
     * @return array<int, self>
     */
    public static function active(): array
    {
        return [self::Tersedia, self::Dipinjam];
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status): string => $status->value, self::cases());
    }
}
