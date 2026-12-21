<?php

namespace App\Services;

use App\Enums\Gmd;
use App\Models\Book;
use App\Models\Classroom;
use App\Models\CollectionType;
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
            'jenis_koleksi', 'gmd', 'ddc', 'bahasa', 'kolasi', 'edisi', 'seri', 'sinopsis',
            'jumlah_eksemplar', 'tajuk_subjek',
        ];

        $notes = [
            'Wajib. Judul lengkap buku.',
            'Boleh lebih dari satu, pisahkan dengan titik koma (;).',
            'Nama penerbit. Penerbit baru akan dibuat otomatis.',
            'Kota/tempat terbit, contoh: Malang.',
            'Empat digit, contoh: 2026.',
            'ISBN boleh memakai strip. Duplikat ISBN (tanpa/tanpa strip) dilewati.',
            'Wajib. Isi kode jenis koleksi (lihat sheet Referensi).',
            'Bentuk/media. Pilih dari daftar, default teks.',
            'Kode DDC, contoh: 813.6. Opsional.',
            'Bahasa buku, default Indonesia.',
            'Satu kolom kolasi, contoh: xii, 320 hlm. : ilus., bibl. ; 24 cm + 1 CD-ROM. '
                .'Sistem memecah sendiri menjadi halaman, ilustrasi, ukuran, dan materi pendamping.',
            'Edisi buku, contoh: Ed. rev.',
            'Nama seri/kelas buku bila ada.',
            'Ringkasan isi buku (teks panjang).',
            'Angka 0-200. Eksemplar dibuat otomatis dengan kode inventaris.',
            'Subjek buku, pisahkan dengan titik koma (;).',
        ];

        $required = ['judul', 'jenis_koleksi'];

        $this->writeHeader($sheet, $headers, $notes, $required, count($headers));

        $widths = [40, 30, 24, 18, 14, 18, 14, 14, 12, 14, 44, 16, 22, 44, 18, 28];
        foreach ($widths as $index => $width) {
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }

        // Format kolom saja (bukan seluruh area data) agar berkas tetap ringan.
        $sheet->getStyle('E:F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('I:I')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('O:O')->getNumberFormat()->setFormatCode('0');

        // Contoh baris pertama data — diabaikan otomatis saat impor.
        $example = [
            'Contoh: Laskar Pelangi', 'Contoh: Andrea Hirata', 'Contoh: Bentang Pustaka', 'Yogyakarta',
            '2005', '978-979-3062-79-2', 'FKS', 'Teks', '813.6', 'Indonesia',
            'xii, 529 hlm. : ilus., bibl. ; 21 cm', '', '', 'Kisah sepuluh anak Belitung.', '3', 'Pendidikan; Persahabatan',
        ];
        $sheet->fromArray($example, null, 'A2');
        $sheet->getStyle('A2:P2')->applyFromArray([
            'font' => ['italic' => true, 'color' => ['argb' => 'FF6B411A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::GOLD]],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(30);

        $categoryCodes = CollectionType::query()->orderBy('code')->pluck('code')->all();
        $gmdValues = Gmd::values();
        $illustrations = Book::ILLUSTRATIONS;

        $references = $this->referenceSheet(
            $spreadsheet,
            ['Jenis koleksi (kode)', 'Nama jenis koleksi', 'Kelas', 'Jurusan (kode)', 'GMD', 'Ilustrasi'],
            $this->referenceRows($categoryCodes, $gmdValues, $illustrations),
        );

        $this->listValidation($sheet, 'G3:G2001', $this->range($references, 'A', count($categoryCodes)), 'Pilih kode jenis koleksi dari sheet Referensi.');
        $this->listValidation($sheet, 'H3:H2001', $this->range($references, 'E', count($gmdValues)), 'Pilih GMD dari sheet Referensi.');

        $this->guideSheet($spreadsheet, 'Petunjuk Impor Buku', [
            'Impor buku dipakai untuk memasukkan banyak judul sekaligus. Eksemplar fisik bisa langsung dibuat lewat kolom jumlah_eksemplar.',
            '',
            'LANGKAH',
            '1. Baris 2 sudah berisi contoh (berwarna kuning) — hapus atau biarkan; sistem mengabaikan baris berawalan "Contoh:".',
            '2. Isi data mulai baris 3 pada sheet "Buku". Jangan mengubah nama kolom di baris 1.',
            '3. Gunakan sheet "Referensi" untuk melihat kode jenis koleksi dan pilihan GMD.',
            '4. Simpan sebagai .xlsx, lalu unggah lewat menu Buku → Impor buku dari Excel / CSV.',
            '',
            'ATURAN PENTING',
            '• Header berlatar emas = kolom wajib (judul dan jenis koleksi).',
            '• Beberapa pengarang dipisah titik koma (;). Contoh: Ahmad; Siti.',
            '• Kolom kolasi diisi satu kesatuan. Sistem memecah menjadi halaman pendahuluan, jumlah halaman, ilustrasi, catatan, ukuran, dan materi pendamping.',
            '• Duplikat dicek dari ISBN, atau judul + tahun terbit — baris duplikat dilewati.',
            '• Kolom jumlah_eksemplar membuat eksemplar otomatis dengan sumber Pembelian dan kode inventaris berurutan.',
            '• Maksimal 2.000 baris per unggahan, ukuran berkas maksimal 10 MB.',
            '',
            'CONTOH PENGISIAN',
        ], $example, $headers);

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
            'guru atau siswa.',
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

        $sheet->getStyle('C:C')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        // Contoh baris pertama data — diabaikan otomatis saat impor.
        $example = [
            'Contoh: Ahmad Fauzi', 'contoh.ahmad', '0051234567', 'siswa', 'X TKJ 1', 'TKJ',
            '081234567890', 'contoh@example.test',
        ];
        $sheet->fromArray($example, null, 'A2');
        $sheet->getStyle('A2:H2')->applyFromArray([
            'font' => ['italic' => true, 'color' => ['argb' => 'FF6B411A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::GOLD]],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $classrooms = Classroom::query()->orderBy('name')->pluck('name')->all();
        $majorCodes = Major::query()->orderBy('code')->pluck('code')->all();
        $roles = ['guru', 'siswa'];

        $references = $this->referenceSheet(
            $spreadsheet,
            ['Kelas', 'Jurusan (kode)', 'Role'],
            $this->memberReferenceRows($classrooms, $majorCodes, $roles),
        );

        $this->listValidation($sheet, 'D3:D2001', $this->range($references, 'C', count($roles)), 'Pilih role dari daftar.');
        $this->listValidation($sheet, 'E3:E2001', $this->range($references, 'A', count($classrooms)), 'Pilih kelas dari daftar.');
        $this->listValidation($sheet, 'F3:F2001', $this->range($references, 'B', count($majorCodes)), 'Pilih kode jurusan dari daftar.');

        $this->guideSheet($spreadsheet, 'Petunjuk Impor Anggota', [
            'Impor anggota dipakai untuk membuat akun siswa dan guru sekaligus.',
            '',
            'LANGKAH',
            '1. Baris 2 sudah berisi contoh (berwarna kuning) — hapus atau biarkan; sistem mengabaikan baris berawalan "Contoh:".',
            '2. Isi data mulai baris 3 pada sheet "Anggota". Jangan mengubah nama kolom di baris 1.',
            '3. Pilih role, kelas, dan jurusan dari daftar agar tidak salah ketik.',
            '4. Simpan sebagai .xlsx, lalu unggah lewat menu Anggota → Impor anggota dari Excel / CSV.',
            '',
            'ATURAN PENTING',
            '• Header berlatar emas = kolom wajib (nama dan username).',
            '• Username dan NIS/NIP harus unik. Baris duplikat akan dilewati.',
            '• Kata sandi awal = NIS/NIP (atau username bila NIS kosong), wajib diganti saat login pertama.',
            '• Untuk siswa, kelas wajib diisi. Untuk guru, isi jurusan/unit kerja.',
            '• Maksimal 2.000 baris per unggahan, ukuran berkas maksimal 10 MB.',
            '',
            'CONTOH BARIS',
        ], $example, $headers);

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
        $names = CollectionType::query()->orderBy('code')->pluck('name', 'code')->all();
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

        $path = $directory.'/'.pathinfo($filename, PATHINFO_FILENAME).'-'.uniqid().'.xlsx';

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
