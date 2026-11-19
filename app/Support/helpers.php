<?php

use App\Models\Setting;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    /**
     * Baca satu nilai pengaturan aplikasi.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('formatRupiah')) {
    /**
     * Format angka menjadi rupiah tanpa desimal, contoh: Rp1.500.
     */
    function formatRupiah(int|float|null $amount, bool $withPrefix = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 0, ',', '.');

        return $withPrefix ? 'Rp'.$formatted : $formatted;
    }
}

if (! function_exists('formatTanggal')) {
    /**
     * Format tanggal gaya Indonesia, contoh: 19 November 2026.
     */
    function formatTanggal(DateTimeInterface|string|null $date, string $format = 'long'): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $carbon = $date instanceof DateTimeInterface
            ? Carbon::instance($date)
            : Carbon::parse($date);

        return match ($format) {
            'short' => $carbon->translatedFormat('d M Y'),
            'datetime' => $carbon->translatedFormat('d M Y H:i'),
            'iso' => $carbon->toDateString(),
            default => $carbon->translatedFormat('d F Y'),
        };
    }
}
