<?php

namespace App\Console\Commands;

use App\Services\SlimsImporter;
use App\Support\ConsoleProgress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReorganizeCollections extends Command
{
    protected $signature = 'sip:reorganize-collections
        {--write : Simpan reorganisasi ke database SIP}
        {--book= : Batasi ke satu ID buku SIP}';

    protected $description = 'Reorganisasi kelas DDC, jenis koleksi dan tajuk subjek dari SLiMS';

    public function handle(SlimsImporter $importer): int
    {
        $book = $this->option('book');
        if ($book !== null && (! ctype_digit($book) || (int) $book < 1)) {
            $this->error('ID buku harus berupa bilangan positif.');

            return self::INVALID;
        }

        try {
            DB::connection('slims')->getPdo();
        } catch (Throwable $exception) {
            $this->error('Tidak dapat terhubung ke database SLiMS: '.$exception->getMessage());

            return self::FAILURE;
        }

        $write = (bool) $this->option('write');
        $this->info($write ? 'MODE: MENULIS' : 'MODE: DRY-RUN');
        $result = $importer->repairDdc($write, $book !== null ? (int) $book : null, new ConsoleProgress($this->output), reorganize: true);
        $this->line('Diperiksa: '.$result['scanned'].' · berubah: '.$result['changed']);
        $this->line('DDC: '.$result['ddc'].' · kelas DDC: '.$result['category'].' · jenis koleksi: '.$result['collection_type'].' · tajuk subjek: '.$result['subjects']);
        $this->line('Nomor panggil: '.$result['call_number'].' · sumber hilang: '.$result['missing'].' · klasifikasi belum teridentifikasi: '.$result['unresolved']);
        if ($result['type_samples'] !== []) {
            $this->table(['ID', 'Judul', 'Jenis lama', 'Jenis baru'], $result['type_samples']);
        }

        if (! $write) {
            $this->warn('Tambahkan --write untuk menyimpan reorganisasi.');
        }

        return self::SUCCESS;
    }
}
