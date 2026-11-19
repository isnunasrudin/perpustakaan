<?php

namespace App\Services;

/**
 * Membuat nomor panggil (call number) gaya perpustakaan sekolah:
 *
 *   {klasifikasi} {3 huruf pengarang} {huruf awal judul}
 *   contoh: 005.133 BUD p
 *
 * Klasifikasi diambil dari kode DDC buku; bila kosong memakai kode kategori.
 */
class CallNumberGenerator
{
    /**
     * Kata yang dilewati saat mengambil huruf awal judul.
     *
     * @var array<int, string>
     */
    private const STOP_WORDS = [
        'the', 'a', 'an', 'and', 'of', 'for', 'to', 'in', 'on',
        'dan', 'yang', 'sebuah', 'para', 'di', 'ke', 'dari', 'untuk', 'dengan', 'pada',
    ];

    public function generate(?string $classification, ?string $author, ?string $title): string
    {
        $base = $this->classification($classification);
        $authorWords = $this->words($author);
        $titleWords = $this->words($title);

        $authorCode = $this->authorCode($authorWords, $titleWords);
        $titleCode = $this->titleCode($titleWords, $authorWords);

        return trim(implode(' ', array_filter([$base, $authorCode, $titleCode], fn (string $part): bool => $part !== '')));
    }

    private function classification(?string $value): string
    {
        $code = strtoupper(trim((string) $value));
        $code = preg_replace('/[^A-Z0-9.]/', '', $code) ?? '';

        return $code !== '' ? substr($code, 0, 20) : '000';
    }

    /**
     * @return array<int, string>
     */
    private function words(?string $value): array
    {
        $normalized = strtolower(trim((string) $value));
        $normalized = preg_replace('/[^a-z0-9]+/i', ' ', $normalized) ?? '';
        $words = preg_split('/\s+/', trim($normalized), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $meaningful = array_values(array_filter(
            $words,
            fn (string $word): bool => ! in_array($word, self::STOP_WORDS, true),
        ));

        return $meaningful !== [] ? $meaningful : $words;
    }

    /**
     * @param  array<int, string>  $authorWords
     * @param  array<int, string>  $titleWords
     */
    private function authorCode(array $authorWords, array $titleWords): string
    {
        $source = $authorWords !== [] ? $authorWords : $titleWords;

        if ($source === []) {
            return 'XXX';
        }

        return substr(strtoupper($source[0]), 0, 3);
    }

    /**
     * @param  array<int, string>  $titleWords
     * @param  array<int, string>  $authorWords
     */
    private function titleCode(array $titleWords, array $authorWords): string
    {
        if ($titleWords === []) {
            return '';
        }

        if ($authorWords !== []) {
            return strtolower(substr($titleWords[0], 0, 1));
        }

        // Tanpa pengarang: huruf awal kata kedua (bila ada) agar tidak kembar dengan kode pengarang.
        $word = $titleWords[1] ?? $titleWords[0];

        return strtolower(substr($word, 0, 1));
    }
}
