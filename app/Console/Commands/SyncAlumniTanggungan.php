<?php

namespace App\Console\Commands;

use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use App\Services\AlumniService;
use App\Support\ConsoleProgress;
use Illuminate\Console\Command;
use Throwable;

class SyncAlumniTanggungan extends Command
{
    protected $signature = 'sip:sync-alumni
        {--write : Benar-benar memindahkan ke alumni (tanpa ini = dry-run)}';

    protected $description = 'Pindahkan anggota berlabel "(ALUMNI ...)" dari SLiMS ke tabel alumni, termasuk pinjaman dan denda yang masih berjalan';

    public function handle(AlumniService $alumni): int
    {
        $write = (bool) $this->option('write');

        $users = User::query()
            ->whereLike('name', '%ALUMNI%')
            ->orderBy('id')
            ->get();

        if ($users->isEmpty()) {
            $this->info('Tidak ada anggota berlabel ALUMNI yang perlu dipindahkan.');

            return self::SUCCESS;
        }

        $this->info($write ? 'MODE: MENULIS ke database' : 'MODE: DRY-RUN (tidak ada perubahan)');

        $moved = 0;
        $activeLoans = 0;
        $loans = 0;
        $fines = 0;
        $errors = [];

        $progress = new ConsoleProgress($this->output);
        $progress->start('Sinkronisasi alumni dengan tanggungan', $users->count());

        foreach ($users as $index => $user) {
            $progress->setProgress($index);
            $marker = preg_match('/\s*\(\s*ALUMNI\b([^)]*)\)\s*$/i', $user->name, $matches) === 1;

            if (! $marker) {
                continue;
            }

            $year = preg_match('/(\d{4})/', $matches[1], $yearMatch) === 1 ? (int) $yearMatch[1] : null;
            $name = trim((string) preg_replace('/\s*\(\s*ALUMNI\b[^)]*\)\s*$/i', '', $user->name));
            $name = $name !== '' ? $name : $user->name;

            $userLoans = Loan::query()
                ->where('borrower_type', User::class)
                ->where('borrower_id', $user->id);

            $activeLoans += (clone $userLoans)->where('status', 'dipinjam')->count();
            $loans += (clone $userLoans)->count();
            $fines += Fine::query()
                ->where('borrower_type', User::class)
                ->where('borrower_id', $user->id)
                ->count();

            if (! $write) {
                $moved++;

                continue;
            }

            try {
                $alumni->transfer(
                    $user,
                    $year,
                    'Sinkronisasi SLiMS — alumni dengan tanggungan',
                    allowActiveLoans: true,
                    name: $name,
                );
                $moved++;
            } catch (Throwable $exception) {
                $errors[] = $user->name.': '.$exception->getMessage();
            }
        }

        $progress->finish();

        $this->newLine();
        $this->line($write ? 'dipindahkan: '.$moved : 'akan dipindahkan: '.$moved);
        $this->line('pinjaman aktif ikut tercatat: '.$activeLoans.' · total pinjaman: '.$loans.' · denda: '.$fines);

        if ($errors !== []) {
            $this->warn('Gagal: '.count($errors));

            foreach (array_slice($errors, 0, 5) as $error) {
                $this->line(' - '.$error);
            }
        }

        return self::SUCCESS;
    }
}
