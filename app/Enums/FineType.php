<?php

namespace App\Enums;

enum FineType: string
{
    case Terlambat = 'terlambat';
    case Rusak = 'rusak';
    case Hilang = 'hilang';

    public function label(): string
    {
        return match ($this) {
            self::Terlambat => 'Keterlambatan',
            self::Rusak => 'Kerusakan',
            self::Hilang => 'Kehilangan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Terlambat => 'warning',
            self::Rusak => 'info',
            self::Hilang => 'danger',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }
}
