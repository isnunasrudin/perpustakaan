<?php

namespace App\Enums;

/**
 * GMD (General Material Designation) — bentuk/media koleksi.
 * Berbeda dari kategori yang menunjukkan subjek/kelompok koleksi.
 */
enum Gmd: string
{
    case Teks = 'teks';
    case GambarBergerak = 'gambar bergerak';
    case RekamanSuara = 'rekaman suara';
    case Kartografis = 'kartografis';
    case SumberElektronik = 'sumber elektronik';
    case BendaTigaDimensi = 'benda tiga dimensi';
    case TanpaMedia = 'tanpa media';

    public function label(): string
    {
        return match ($this) {
            self::Teks => 'Teks',
            self::GambarBergerak => 'Gambar bergerak',
            self::RekamanSuara => 'Rekaman suara',
            self::Kartografis => 'Kartografis',
            self::SumberElektronik => 'Sumber elektronik',
            self::BendaTigaDimensi => 'Benda tiga dimensi',
            self::TanpaMedia => 'Tanpa media',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $gmd): string => $gmd->value, self::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $gmd): array => ['value' => $gmd->value, 'label' => $gmd->label()],
            self::cases(),
        );
    }
}
