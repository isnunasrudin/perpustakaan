<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'sip:backup {--keep=14 : Jumlah berkas backup terakhir yang disimpan}';

    protected $description = 'Membuat cadangan database ke storage/app/backups';

    public function handle(): int
    {
        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        $name = 'sip-perpus-'.now()->format('Ymd-His');
        $connection = config('database.default');

        $result = match ($connection) {
            'sqlite' => $this->backupSqlite($directory, $name),
            'mysql', 'mariadb' => $this->backupMySql($directory, $name),
            default => 'Koneksi database "'.$connection.'" belum didukung untuk backup.',
        };

        if ($result !== null) {
            $this->error($result);

            return self::FAILURE;
        }

        $this->prune($directory, max(1, (int) $this->option('keep')));

        $this->info('Backup dibuat: '.$name);

        return self::SUCCESS;
    }

    private function backupSqlite(string $directory, string $name): ?string
    {
        $database = DB::connection()->getDatabaseName();

        if (! is_file($database)) {
            return 'Berkas database SQLite tidak ditemukan: '.$database;
        }

        File::copy($database, $directory.DIRECTORY_SEPARATOR.$name.'.sqlite');

        return null;
    }

    private function backupMySql(string $directory, string $name): ?string
    {
        $config = config('database.connections.'.config('database.default'));
        $target = $directory.DIRECTORY_SEPARATOR.$name.'.sql';

        $command = [
            'mysqldump',
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? '3306'),
            '--user='.($config['username'] ?? 'root'),
            '--single-transaction',
            '--skip-lock-tables',
            $config['database'] ?? '',
        ];

        $process = new Process($command, null, [
            'MYSQL_PWD' => (string) ($config['password'] ?? ''),
        ]);

        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            return 'mysqldump gagal: '.trim($process->getErrorOutput());
        }

        File::put($target, $process->getOutput());

        return null;
    }

    private function prune(string $directory, int $keep): void
    {
        $files = collect(File::files($directory))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->values();

        $files->slice($keep)->each(fn ($file) => File::delete($file->getPathname()));
    }
}
