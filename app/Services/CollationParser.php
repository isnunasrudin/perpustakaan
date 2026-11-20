<?php

namespace App\Services;

/**
 * Mengurai teks kolasi SLiMS yang tidak seragam menjadi kolom terpisah.
 *
 * Contoh: "xviii,ilus,;bibl,:238hlm.;25cm" → xviii / 238 / ilus. / 25
 */
class CollationParser
{
    /**
     * @return array{preliminary_pages: ?string, pages: ?int, illustration: ?string, collation_note: ?string, size_cm: ?int}
     */
    public function parse(?string $text): array
    {
        $raw = trim((string) $text);

        if ($raw === '') {
            return [
                'preliminary_pages' => null,
                'pages' => null,
                'illustration' => null,
                'collation_note' => null,
                'size_cm' => null,
            ];
        }

        $lower = mb_strtolower($raw);

        return [
            'preliminary_pages' => $this->preliminary($raw),
            'pages' => $this->pages($lower),
            'illustration' => $this->illustration($lower),
            'collation_note' => $this->notes($lower),
            'size_cm' => $this->size($lower),
        ];
    }

    private function preliminary(string $raw): ?string
    {
        if (preg_match('/^\s*([ivxlcdm]{1,8})\s*[,.;:]/i', $raw, $matches) === 1) {
            return mb_strtolower($matches[1]);
        }

        return null;
    }

    private function pages(string $lower): ?int
    {
        if (preg_match('/(\d{1,5})\s*(?:hlm|hal|halaman)/', $lower, $matches) === 1) {
            return (int) $matches[1];
        }

        if (preg_match('/:\s*(\d{1,5})\s*hlm/', $lower, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    private function illustration(string $lower): ?string
    {
        if (preg_match('/ilust?|gambar/', $lower) === 1) {
            return 'ilus.';
        }

        if (str_contains($lower, 'peta')) {
            return 'peta';
        }

        if (str_contains($lower, 'foto')) {
            return 'foto';
        }

        if (str_contains($lower, 'tabel')) {
            return 'tabel';
        }

        if (str_contains($lower, 'grafik')) {
            return 'grafik';
        }

        return null;
    }

    /**
     * Catatan tambahan pada kolasi: bibl., ind., glos., lamp.
     */
    private function notes(string $lower): ?string
    {
        $found = [];

        if (preg_match('/\bbibl\.?/', $lower) === 1) {
            $found[] = 'bibl.';
        }

        if (preg_match('/(\bind\.|\bindeks\b)/', $lower) === 1) {
            $found[] = 'ind.';
        }

        if (preg_match('/(\bglos\.?|\bglosar)/', $lower) === 1) {
            $found[] = 'glos.';
        }

        if (preg_match('/(\blamp\.?|\blampir)/', $lower) === 1) {
            $found[] = 'lamp.';
        }

        return $found !== [] ? implode(', ', $found) : null;
    }

    private function size(string $lower): ?int
    {
        if (preg_match('/(\d{1,3})\s*cm/', $lower, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }
}
