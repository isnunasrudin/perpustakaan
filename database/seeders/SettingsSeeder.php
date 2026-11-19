<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Nilai awal pengaturan aplikasi. Semua nilai dapat diubah dari halaman
     * Pengaturan (M5) tanpa mengubah kode.
     */
    public function run(): void
    {
        $settings = [
            // Aplikasi
            ['key' => 'app.name', 'value' => 'SIP Perpustakaan SMKN 1 Pogalan', 'type' => 'string', 'group' => 'aplikasi', 'label' => 'Nama aplikasi'],
            ['key' => 'app.school', 'value' => 'SMKN 1 Pogalan', 'type' => 'string', 'group' => 'aplikasi', 'label' => 'Nama sekolah'],
            ['key' => 'app.academic_year', 'value' => date('Y').'/'.((int) date('Y') + 1), 'type' => 'string', 'group' => 'aplikasi', 'label' => 'Tahun ajaran'],
            ['key' => 'app.headmaster', 'value' => '', 'type' => 'string', 'group' => 'aplikasi', 'label' => 'Nama kepala sekolah'],
            ['key' => 'app.librarian', 'value' => '', 'type' => 'string', 'group' => 'aplikasi', 'label' => 'Nama kepala perpustakaan'],

            // Aturan sirkulasi (nilai default — konfirmasi ke pustakawan)
            ['key' => 'loan.max_books_siswa', 'value' => 3, 'type' => 'int', 'group' => 'sirkulasi', 'label' => 'Maks. buku dipinjam siswa'],
            ['key' => 'loan.max_books_guru', 'value' => 6, 'type' => 'int', 'group' => 'sirkulasi', 'label' => 'Maks. buku dipinjam guru'],
            ['key' => 'loan.days_siswa', 'value' => 7, 'type' => 'int', 'group' => 'sirkulasi', 'label' => 'Lama pinjam siswa (hari)'],
            ['key' => 'loan.days_guru', 'value' => 14, 'type' => 'int', 'group' => 'sirkulasi', 'label' => 'Lama pinjam guru (hari)'],
            ['key' => 'loan.max_extensions_siswa', 'value' => 1, 'type' => 'int', 'group' => 'sirkulasi', 'label' => 'Maks. perpanjangan siswa'],
            ['key' => 'loan.max_extensions_guru', 'value' => 2, 'type' => 'int', 'group' => 'sirkulasi', 'label' => 'Maks. perpanjangan guru'],

            // Denda (rupiah)
            ['key' => 'fine.per_day_siswa', 'value' => 500, 'type' => 'int', 'group' => 'denda', 'label' => 'Denda per hari siswa'],
            ['key' => 'fine.per_day_guru', 'value' => 1000, 'type' => 'int', 'group' => 'denda', 'label' => 'Denda per hari guru'],
            ['key' => 'fine.max_percent_of_price', 'value' => 100, 'type' => 'int', 'group' => 'denda', 'label' => 'Batas maksimal denda (% harga buku)'],

            // Kode inventaris
            ['key' => 'inventory.code_format', 'value' => '{kategori}-{tahun}-{urut}', 'type' => 'string', 'group' => 'inventaris', 'label' => 'Format kode inventaris'],
            ['key' => 'inventory.code_padding', 'value' => 4, 'type' => 'int', 'group' => 'inventaris', 'label' => 'Jumlah digit nomor urut'],
        ];

        foreach ($settings as $setting) {
            Setting::query()->updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => (string) $setting['value'],
                    'type' => $setting['type'],
                    'group' => $setting['group'],
                    'label' => $setting['label'],
                ],
            );
        }

        Setting::flushCache();
    }
}
