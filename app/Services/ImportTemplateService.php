<?php

namespace App\Services;

use App\Enums\Gmd;
use App\Models\Book;
use App\Models\Category;
use App\Models\Classroom;
use App\Models\Major;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportTemplateService
{
    private const INK = 'FF223F37';

    private const CREAM = 'FFF7F4EC';

    private const ACCENT = 'FFC1842A';

    private const GOLD = 'FFF6E8C6';

    public function book(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Buku');

        $headers = [
            'judul', 'pengarang', 'penerbit', 'tempat_terbit', 'tahun_terbit', 'isbn',
            'kategori', 'gmd', 'ddc', 'bahasa', 'halaman', 'halaman_pendahuluan',
            'ilustrasi', 'ukuran', 'materi_pendamping', 'catatan_kolasi', 'edisi', 'seri',
            'sinopsis', 'jumlah_eksemplar',
        ];

        $notes = [
            'Wajib. Judul lengkap buku.',
            'Boleh lebih dari satu, pisahkan dengan titik koma (;).',
            'Nama penerbit. Penerbit baru akan dibuat otomatis.',
            'Kota/tempat terbit, contoh: Malang.',
            'Empat digit, contoh: 2026.',
            'ISBN tanpa spasi. Duplikat ISBN akan dilewati.',
            'Wajib. Isi kode kategori (lihat sheet Referensi).',
            'Bentuk/media. Pilih dari daftar, default teks.',
            'Kode DDC, contoh: 813.6. Opsional.',
            'Bahasa buku, default Indonesia.',
            'Jumlah halaman isi (angka).',
            'Angka romawi halaman depan, contoh: xii.',
            'Pilih dari daftar atau kosongkan.',
            'Ukuran tinggi buku dalam cm (angka).',
            'Materi pendamping, contoh: 1 CD-ROM.',
            'Catatan kolasi, contoh: bibl., ind.',
            'Edisi buku, contoh: Ed. rev.',
            'Nama seri/kelas buku bila ada.',
            'Ringkasan isi buku (teks panjang).',
            'Angka 0-200. Eksemplar dibuat otomatis dengan kode inventaris.',
        ];

        $required = ['judul', 'kategori'];

        $this->writeHeader($sheet, $headers, $notes, $required, count($headers));

        $widths = [42, 32, 26, 18, 14, 18, 14, 14, 12, 14, 11, 20, 22, 12, 22, 22, 16, 22, 48, 18];
        foreach ($widths as $index => $width) {
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }

        // Kolom teks: jaga angka nol di depan (ISBN, tahun, kode).
        foreach (['E2:E2001', 'F2:F2001'] as $range) {
            $sheet->getStyle($range)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        foreach (['I2:I2001', 'K2:K2001', 'N2:N2001', 'T2:T2001'] as $range) {
            $sheet->getStyle($range)->getNumberFormat()->setFormatCode('0');
        }

        $sheet->getStyle('S2:S2001')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('B2:B2001')->getAlignment()->setWrapText(true);

        $lastRow = 2001;

        $categoryCodes = Category::query()->orderBy('code')->pluck('code')->all();
        $gmdValues = Gmd::values();
        $illustrations = Book::ILLUSTRATIONS;

        $references = $this->referenceSheet(
            $spreadsheet,
            ['Kategori (kode)', 'Nama kategori', 'Kelas', 'Jurusan (kode)', 'GMD', 'Ilustrasi'],
            $this->referenceRows($categoryCodes, $gmdValues, $illustrations),
        );

        $this->listValidation($sheet, 'G2:G'.$lastRow, $this->range($references, 'A', count($categoryCodes)), 'Pilih kode kategori dari sheet Referensi.');
        $this->listValidation($sheet, 'H2:H'.$lastRow, $this->range($references, 'E', count($gmdValues)), 'Pilih GMD dari sheet Referensi.');
        $this->listValidation($sheet, 'M2:M'.$lastRow, $this->range($references, 'F', count($illustrations)), 'Pilih ilustrasi dari sheet Referensi.');

        $this->guideSheet($spreadsheet, 'Petunjuk Impor Buku', [
            'Impor buku dipakai untuk memasukkan banyak judul sekaligus. Eksemplar fisik bisa langsung dibuat lewat kolom jumlah_eksemplar.',
            '',
            'LANGKAH',
            '1. Isi data mulai baris 2 pada sheet "Buku". Jangan mengubah nama kolom di baris 1.',
            '2. Gunakan sheet "Referensi" untuk melihat kode kategori, GMD, dan pilihan ilustrasi.',
            '3. Simpan sebagai .xlsx, lalu unggah lewat menu Buku → Impor buku dari Excel / CSV.',
            '4. Baris yang bermasalah akan dilaporkan setelah proses selesai.',
            '',
            'ATURAN PENTING',
            '• Header berlatar emas = kolom wajib (judul dan kategori).',
            '• Beberapa pengarang dipisah titik koma (;). Contoh: Ahmad; Siti.',
            '• Duplikat dicek dari ISBN, atau judul + tahun terbit — baris duplikat dilewati.',
            '• Kolom jumlah_eksemplar membuat eksemplar otomatis dengan sumber Pembelian dan kode inventaris berurutan.',
            '• Maksimal 2.000 baris per unggahan, ukuran berkas maksimal 10 MB.',
            '',
            'CONTOH BARIS',
        ], [
            ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 'Yogyakarta', '2005', '9789793062792', '800', 'Teks', '813.6', 'Indonesia', '529', '', 'ilus.', '21', '', '', '', 'Laskar Pelangi', 'Kisah sepuluh anak Belitung.', '3'],
        ], $headers);

        return $this->save($spreadsheet, 'template-impor-buku.xlsx');
    }

    public function member(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Anggota');

        $headers = ['nama', 'username', 'nis_nip', 'role', 'kelas', 'jurusan', 'telepon', 'email'];
        $notes = [
            'Wajib. Nama lengkap anggota.',
            'Wajib. Huruf, angka, garis bawah, atau strip. Dipakai untuk login.',
            'NIS/NIP. Juga dipakai sebagai kata sandi awal.',
            'admin, pustakawan, guru, atau siswa.',
            'Wajib untuk siswa. Nama kelas harus sama dengan data kelas.',
            'Kode atau nama jurusan (untuk guru).',
            'Nomor telepon/HP.',
            'Email (opsional, harus unik).',
        ];
        $required = ['nama', 'username'];

        $this->writeHeader($sheet, $headers, $notes, $required, count($headers));

        $widths = [36, 24, 20, 16, 22, 24, 18, 30];
        foreach ($widths as $index => $width) {
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }

        $sheet->getStyle('C2:C2001')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $classrooms = Classroom::query()->orderBy('name')->pluck('name')->all();
        $majorCodes = Major::query()->orderBy('code')->pluck('code')->all();
        $roles = ['admin', 'pustakawan', 'guru', 'siswa'];

        $references = $this->referenceSheet(
            $spreadsheet,
            ['Kelas', 'Jurusan (kode)', 'Role'],
            $this->memberReferenceRows($classrooms, $majorCodes, $roles),
        );

        $this->listValidation($sheet, 'D2:D2001', $this->range($references, 'C', count($roles)), 'Pilih role dari daftar.');
        $this->listValidation($sheet, 'E2:E2001', $this->range($references, 'A', count($classrooms)), 'Pilih kelas dari daftar.');
        $this->listValidation($sheet, 'F2:F2001', $this->range($references, 'B', count($majorCodes)), 'Pilih kode jurusan dari daftar.');

        $this->guideSheet($spreadsheet, 'Petunjuk Impor Anggota', [
            'Impor anggota dipakai untuk membuat akun siswa, guru, dan petugas sekaligus.',
            '',
            'LANGKAH',
            '1. Isi data mulai baris 2 pada sheet "Anggota". Jangan mengubah nama kolom di baris 1.',
            '2. Pilih role, kelas, dan jurusan dari daftar agar tidak salah ketik.',
            '3. Simpan sebagai .xlsx, lalu unggah lewat menu Anggota → Impor anggota dari Excel / CSV.',
            '',
            'ATURAN PENTING',
            '• Header berlatar emas = kolom wajib (nama dan username).',
            '• Username dan NIS/NIP harus unik. Baris duplikat akan dilewati.',
            '• Kata sandi awal = NIS/NIP (atau username bila NIS kosong), wajib diganti saat login pertama.',
            '• Untuk siswa, kelas wajib diisi. Untuk guru, isi jurusan/unit kerja.',
            '• Maksimal 2.000 baris per unggahan, ukuran berkas maksimal 10 MB.',
            '',
            'CONTOH BARIS',
        ], [
            ['Ahmad Fauzi', 'ahmad.fauzi', '0051234567', 'siswa', 'X TKJ 1', 'TKJ', '081234567890', 'ahmad@example.test'],
        ], $headers);

        return $this->save($spreadsheet, 'template-impor-anggota.xlsx');
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $notes
     * @param  array<int, string>  $required
     */
    private function writeHeader(Worksheet $sheet, array $headers, array $notes, array $required, int $count): void
    {
        $sheet->fromArray($headers, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
        $sheet->getRowDimension(1)->setRowHeight(32);

        $lastColumn = Coordinate::stringFromColumnIndex($count);

        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFF7F4EC'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => self::ACCENT]]],
        ]);

        foreach ($headers as $index => $header) {
            $column = Coordinate::stringFromColumnIndex($index + 1);
            $cell = $sheet->getCell($column.'1');

            if (in_array($header, $required, true)) {
                $sheet->getStyle($column.'1')->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB(self::ACCENT);
            }

            $comment = $sheet->getComment($column.'1');
            $comment->setAuthor('SIP Perpustakaan');
            $richText = new RichText;
            $richText->createText($notes[$index] ?? '');
            $comment->setText($richText);
            $comment->setWidth('260px');
            $comment->setHeight('80px');
        }

        // Zebra halus untuk area input agar mudah dibaca.
        $sheet->getStyle('A2:'.$lastColumn.'2001')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFBFAF5');

        $sheet->getStyle($lastColumn.'2:'.$lastColumn.'2001')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function referenceSheet(Spreadsheet $spreadsheet, array $headers, array $rows): Worksheet
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Referensi');
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($rows as $values) {
            $sheet->fromArray($values, null, 'A'.$row);
            $row++;
        }

        $lastColumn = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFF7F4EC']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        foreach (range('A', $lastColumn) as $column) {
            $sheet->getColumnDimension($column)->setWidth(26);
        }

        $sheet->getStyle('A2:'.$lastColumn.$sheet->getHighestRow())->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB(self::CREAM);

        return $sheet;
    }

    /**
     * @param  array<int, string>  $categories
     * @param  array<int, string>  $gmds
     * @param  array<int, string>  $illustrations
     * @return array<int, array<int, mixed>>
     */
    private function referenceRows(array $categories, array $gmds, array $illustrations): array
    {
        $names = Category::query()->orderBy('code')->pluck('name', 'code')->all();
        $classrooms = Classroom::query()->orderBy('name')->pluck('name')->all();
        $majors = Major::query()->orderBy('code')->pluck('code')->all();
        $count = max(count($categories), count($gmds), count($illustrations), count($classrooms), count($majors));

        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                $categories[$i] ?? '',
                $names[$categories[$i] ?? ''] ?? '',
                $classrooms[$i] ?? '',
                $majors[$i] ?? '',
                $gmds[$i] ?? '',
                $illustrations[$i] ?? '',
            ];
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $classrooms
     * @param  array<int, string>  $majors
     * @param  array<int, string>  $roles
     * @return array<int, array<int, mixed>>
     */
    private function memberReferenceRows(array $classrooms, array $majors, array $roles): array
    {
        $count = max(count($classrooms), count($majors), count($roles));
        $rows = [];

        for ($i = 0; $i < $count; $i++) {
            $rows[] = [$classrooms[$i] ?? '', $majors[$i] ?? '', $roles[$i] ?? ''];
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $lines
     * @param  array<int, array<int, mixed>>  $example
     * @param  array<int, string>  $headers
     */
    private function guideSheet(Spreadsheet $spreadsheet, string $title, array $lines, array $example, array $headers): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Petunjuk');
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 18, 'color' => ['argb' => 'FFF7F4EC']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(46);

        $row = 3;
        foreach ($lines as $line) {
            $sheet->mergeCells('A'.$row.':F'.$row);
            $sheet->setCellValue('A'.$row, $line);
            $isHeading = in_array($line, ['LANGKAH', 'ATURAN PENTING', 'CONTOH BARIS'], true);
            $sheet->getStyle('A'.$row)->getFont()
                ->setBold($isHeading)
                ->setSize($isHeading ? 11 : 10)
                ->getColor()->setARGB($isHeading ? self::INK : 'FF5C5446');
            $sheet->getRowDimension($row)->setRowHeight($isHeading ? 24 : 18);
            $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true);
            $row++;
        }

        // Tabel contoh dengan header yang sama seperti sheet data.
        $sheet->fromArray($headers, null, 'A'.$row);
        $headerRange = 'A'.$row.':'.Coordinate::stringFromColumnIndex(count($headers)).$row;
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFF7F4EC'], 'size' => 9],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::INK]],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(28);
        $row++;

        $sheet->fromArray($example, null, 'A'.$row);
        $exampleRange = 'A'.$row.':'.Coordinate::stringFromColumnIndex(count($headers)).$row;
        $sheet->getStyle($exampleRange)->getFont()->setItalic(true)->setSize(9);
        $sheet->getStyle($exampleRange)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB(self::GOLD);

        foreach (range('A', Coordinate::stringFromColumnIndex(count($headers))) as $column) {
            $sheet->getColumnDimension($column)->setWidth(20);
        }

        $spreadsheet->setActiveSheetIndex(0);
    }

    private function range(Worksheet $sheet, string $column, int $count): string
    {
        return "'".$sheet->getTitle()."'!\$".$column.'$2:$'.$column.'$'.max(2, $count + 1);
    }

    private function listValidation(Worksheet $sheet, string $range, string $formula, string $message): void
    {
        $validation = new DataValidation;
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_STOP);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowErrorMessage(true);
        $validation->setError($message);
        $validation->setErrorTitle('Pilihan tidak valid');
        $validation->setPrompt($message);
        $validation->setPromptTitle('Pilih dari daftar');
        $validation->setShowInputMessage(true);
        $validation->setFormula1($formula);

        $sheet->setDataValidation($range, $validation);
    }

    private function save(Spreadsheet $spreadsheet, string $filename): string
    {
        $directory = storage_path('app/import-templates');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $path = $directory.'/'.$filename;

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
