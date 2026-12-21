<?php

namespace App\Services;

use App\Models\Book;

class DdcCatalog
{
    /** @return array<string|int, string> */
    private function referenceLabels(): array
    {
        $divisions = [
            'Komputer, informasi dan karya umum', 'Bibliografi', 'Perpustakaan dan informasi', 'Ensiklopedia', null,
            'Terbitan berkala', 'Organisasi dan museum', 'Jurnalisme dan penerbitan', 'Kumpulan karya umum', 'Manuskrip dan buku langka',
            'Filsafat dan psikologi', 'Metafisika', 'Epistemologi dan sebab-akibat', 'Parapsikologi dan okultisme', 'Aliran filsafat',
            'Psikologi', 'Logika', 'Etika', 'Filsafat kuno dan Timur', 'Filsafat Barat modern',
            'Agama', 'Filsafat dan teori agama', 'Alkitab', 'Kekristenan dan teologi', 'Moral dan ibadah Kristen',
            'Pelayanan gereja', 'Organisasi gereja', 'Sejarah kekristenan', 'Denominasi Kristen', 'Agama lain',
            'Ilmu sosial', 'Statistik', 'Ilmu politik', 'Ekonomi', 'Hukum',
            'Administrasi publik dan militer', 'Masalah dan layanan sosial', 'Pendidikan', 'Perdagangan, komunikasi dan transportasi', 'Adat dan folklor',
            'Bahasa', 'Linguistik', 'Bahasa Inggris', 'Bahasa Jerman', 'Bahasa Prancis',
            'Bahasa Italia dan Rumania', 'Bahasa Spanyol dan Portugis', 'Bahasa Latin', 'Bahasa Yunani', 'Bahasa lain',
            'Sains', 'Matematika', 'Astronomi', 'Fisika', 'Kimia',
            'Ilmu bumi', 'Fosil dan kehidupan purba', 'Biologi', 'Botani', 'Zoologi',
            'Teknologi dan ilmu terapan', 'Kedokteran dan kesehatan', 'Teknik', 'Pertanian', 'Ekonomi rumah tangga',
            'Manajemen dan administrasi', 'Teknik kimia', 'Manufaktur', 'Produksi barang tertentu', 'Konstruksi',
            'Seni dan rekreasi', 'Perencanaan wilayah dan lanskap', 'Arsitektur', 'Patung dan seni tiga dimensi', 'Desain dan seni dekoratif',
            'Lukisan', 'Seni grafis', 'Fotografi dan media digital', 'Musik', 'Olahraga dan hiburan',
            'Sastra dan retorika', 'Sastra Amerika berbahasa Inggris', 'Sastra Inggris', 'Sastra Jerman', 'Sastra Prancis',
            'Sastra Italia dan Rumania', 'Sastra Spanyol dan Portugis', 'Sastra Latin', 'Sastra Yunani', 'Sastra bahasa lain',
            'Sejarah dan geografi', 'Geografi dan perjalanan', 'Biografi dan silsilah', 'Sejarah dunia kuno', 'Sejarah Eropa',
            'Sejarah Asia', 'Sejarah Afrika', 'Sejarah Amerika Utara', 'Sejarah Amerika Selatan', 'Sejarah wilayah lain',
        ];

        $labels = ['2X' => 'Islam (klasifikasi koleksi lokal)'];
        foreach ($divisions as $index => $label) {
            if ($label !== null) {
                $labels[str_pad((string) ($index * 10), 3, '0', STR_PAD_LEFT)] = $label;
            }
        }

        $labels += [
            '004' => 'Ilmu komputer', '005' => 'Pemrograman dan data komputer',
            '005.133' => 'Bahasa pemrograman', '153' => 'Proses mental dan kecerdasan',
            '297' => 'Islam', '305' => 'Kelompok sosial', '306' => 'Budaya dan lembaga sosial',
            '330' => 'Ekonomi', '332' => 'Keuangan', '338' => 'Produksi dan industri',
            '362' => 'Layanan kesejahteraan sosial', '371' => 'Sekolah dan pendidikan',
            '372' => 'Pendidikan dasar', '373' => 'Pendidikan menengah', '378' => 'Pendidikan tinggi',
            '499' => 'Bahasa lain termasuk bahasa Indonesia', '510' => 'Matematika',
            '613' => 'Kesehatan pribadi', '641' => 'Makanan dan minuman',
            '651' => 'Administrasi perkantoran', '657' => 'Akuntansi', '658' => 'Manajemen umum',
            '796' => 'Olahraga dan permainan atletik', '899' => 'Sastra bahasa lain termasuk Indonesia',
            '959' => 'Sejarah Asia Tenggara',
        ];

        return $labels;
    }

    public function subjectLabel(string $code): ?string
    {
        $labels = $this->referenceLabels();
        if (str_starts_with($code, '2X')) {
            return 'Islam';
        }

        for ($length = strlen($code); $length >= 3; $length--) {
            $prefix = substr($code, 0, $length);
            if (isset($labels[$prefix])) {
                return $labels[$prefix];
            }
        }

        return $labels[substr($code, 0, 2).'0'] ?? null;
    }

    /** @return array<int, array{value: string, label: string}> */
    public function options(DdcClassification $ddc): array
    {
        $labels = $this->referenceLabels();

        $codes = Book::query()->whereNotNull('ddc_code')->distinct()->pluck('ddc_code');
        foreach ($codes as $code) {
            if (! $ddc->isValid($code) || isset($labels[$code])) {
                continue;
            }

            $division = str_starts_with($code, '2X') ? '2X' : substr($code, 0, 2).'0';
            $section = substr($code, 0, 3);
            $labels[$code] = ($labels[$section] ?? $labels[$division] ?? 'Klasifikasi').' (kode katalog)';
        }

        ksort($labels, SORT_STRING);

        return collect($labels)->map(fn (string $label, string|int $code): array => [
            'value' => (string) $code,
            'label' => $code.' — '.$label,
        ])->values()->all();
    }
}
