<?php

namespace App\Console\Commands;

use App\Services\SlimsImporter;
use App\Support\ConsoleProgress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportSlims extends Command
{
    protected $signature = 'sip:import-slims
        {--write : Benar-benar menulis ke database (tanpa ini = dry-run)}
        {--only=books,covers,copies,members,loans : Bagian yang diimpor (books,covers,copies,members,loans)}
        {--loans=active : active | history | all | none}
        {--history-since= : Batasi riwayat pinjam (YYYY-MM-DD)}
        {--limit= : Batasi jumlah baris per bagian untuk uji coba}
        {--fast-hash : Hash kata sandi dengan cost lebih rendah}
        {--include-hidden : Ikutkan judul yang disembunyikan di OPAC (opac_hide=1)}';

    protected $description = 'Impor katalog, sampul, eksemplar, anggota, dan pinjaman dari SLiMS';

    public function handle(SlimsImporter $importer): int
    {
        try {
            DB::connection('slims')->getPdo();
        } catch (Throwable $exception) {
            $this->error('Tidak dapat terhubung ke database SLiMS: '.$exception->getMessage());
            $this->line('Periksa SLIMS_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD di .env');

            return self::FAILURE;
        }

        $only = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('only')))));
        $loansMode = (string) $this->option('loans');

        if ($loansMode === 'none') {
            $only = array_values(array_diff($only, ['loans']));
        }

        $write = (bool) $this->option('write');

        $this->info($write ? 'MODE: MENULIS ke database' : 'MODE: DRY-RUN (tidak ada perubahan)');
        $this->line('Bagian: '.implode(', ', $only).' · pinjaman: '.$loansMode);

        $result = $importer->run([
            'dry_run' => ! $write,
            'only' => $only,
            'limit' => $this->option('limit') !== null ? (int) $this->option('limit') : null,
            'loans' => $loansMode,
            'history_since' => $this->option('history-since'),
            'fast_hash' => (bool) $this->option('fast-hash'),
            'include_hidden' => (bool) $this->option('include-hidden'),
        ], new ConsoleProgress($this->output));

        foreach ($result as $section => $data) {
            $this->newLine();
            $this->line('<fg=cyan>== '.strtoupper($section).' ==</>');
            $this->line('dibuat/diproses: '.$data['created'].' · dilewati: '.$data['skipped']);

            if ($section === 'covers') {
                $this->line('berkas tidak ditemukan: '.$data['missing'].' · gambar tidak valid: '.$data['invalid']);

                if (isset($data['message'])) {
                    $this->warn($data['message']);
                }
            }

            if (! empty($data['categories_created'])) {
                $this->line('kategori baru: '.collect($data['categories_created'])->pluck('name')->implode(', '));
            }

            if (! empty($data['types_created'])) {
                $this->line('jurusan/kelas baru: '.collect($data['types_created'])->pluck('name')->implode(', '));
            }

            if (! empty($data['alumni'])) {
                $this->line('alumni (berlabel ALUMNI): '.$data['alumni']);
            }

            foreach ($data['samples'] as $index => $sample) {
                $this->line('  contoh #'.($index + 1).': '.json_encode($sample, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }

        if (! $write) {
            $this->newLine();
            $this->warn('Dry-run selesai. Tambahkan --write untuk menyimpan ke database.');
        }

        return self::SUCCESS;
    }
}
