<?php

namespace App\Enums;

enum BookSource: string
{
    case Pembelian = 'pembelian';
    case Bosp = 'bosp';
    case Hibah = 'hibah';
    case Droping = 'droping';

    public function label(): string
    {
        return match ($this) {
            self::Pembelian => 'Pembelian',
            self::Bosp => 'Dana BOSP',
            self::Hibah => 'Hibah',
            self::Droping => 'Droping Pemerintah',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $source): string => $source->value, self::cases());
    }
}
