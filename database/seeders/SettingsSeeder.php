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
