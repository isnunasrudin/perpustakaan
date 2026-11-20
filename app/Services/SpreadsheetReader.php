<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

class SpreadsheetReader
{
    /**
     * Baca sheet pertama dari berkas Excel/CSV menjadi matriks baris × kolom.
     * Sel numerik diubah ke string tanpa notasi ilmiah; baris kosong dibuang.
     *
     * @return array<int, array<int, string>>
     */
    public function matrix(UploadedFile $file): array
    {
        $sheets = Excel::toArray(new class implements ToArray
        {
            public function array(array $array): void
            {
                // Data diambil lewat Excel::toArray().
            }
        }, $file);

        $rows = [];

        foreach ($sheets[0] ?? [] as $row) {
            $cells = array_map(fn (mixed $value): string => $this->cell($value), (array) $row);

            if (implode('', $cells) === '') {
                continue;
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    private function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value) || is_int($value)) {
            $number = (float) $value;

            if (floor($number) === $number) {
                return number_format($number, 0, '', '');
            }

            return rtrim(rtrim(number_format($number, 6, '.', ''), '0'), '.');
        }

        return trim((string) $value);
    }
}
