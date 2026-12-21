<?php

namespace App\Console\Commands;

use App\Services\SlimsImporter;
use App\Support\ConsoleProgress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class RepairDdc extends Command
{
    protected $signature = 'sip:repair-ddc
        {--write : Simpan koreksi ke database SIP}
        {--book= : Koreksi satu ID buku SIP}';

    protected $description = 'Koreksi DDC, kategori, dan nomor panggil buku hasil impor SLiMS';

    public function handle(SlimsImporter $importer): int
    {
        try {
            DB::connection('slims')->getPdo();
        } catch (Throwable $exception) {
            $this->error('Tidak dapat terhubung ke database SLiMS: '.$exception->getMessage());

            return self::FAILURE;
        }

        $write = (bool) $this->option('write');
        $bookId = $this->option('book');
        if ($bookId !== null && (! ctype_digit($bookId) || (int) $bookId < 1)) {
            $this->error('ID buku harus berupa bilangan positif.');

            return self::INVALID;
        }

        $this->info($write ? 'MODE: MENULIS' : 'MODE: DRY-RUN');
        $result = $importer->repairDdc($write, $bookId !== null ? (int) $bookId : null, new ConsoleProgress($this->output));
        $this->table(['ID', 'Judul', 'DDC lama', 'DDC baru', 'Kategori lama', 'Kategori baru'], $result['samples']);
        $this->line('Diperiksa: '.$result['scanned'].' · berubah: '.$result['changed'].' · DDC: '.$result['ddc'].' · kategori: '.$result['category'].' · nomor panggil dikoreksi: '.$result['call_number']);
        $this->line('Sumber tidak ditemukan: '.$result['missing'].' · klasifikasi belum teridentifikasi: '.$result['unresolved']);

        if ($result['unresolved_samples'] !== []) {
            $this->warn('Contoh klasifikasi yang perlu diperiksa manual:');
            $this->table(['ID', 'Judul', 'Klasifikasi SLiMS', 'Nomor panggil SLiMS'], $result['unresolved_samples']);
        }

        if (! $write) {
            $this->warn('Tambahkan --write untuk menyimpan koreksi.');
        }

        return self::SUCCESS;
    }
}
