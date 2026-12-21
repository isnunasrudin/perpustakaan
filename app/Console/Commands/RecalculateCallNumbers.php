<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Support\ConsoleProgress;
use Illuminate\Console\Command;

class RecalculateCallNumbers extends Command
{
    protected $signature = 'sip:call-numbers';

    protected $description = 'Menghitung ulang nomor panggil seluruh buku';

    public function handle(): int
    {
        $count = 0;
        $progress = new ConsoleProgress($this->output);
        $progress->start('Menghitung ulang nomor panggil', Book::withTrashed()->count());

        Book::withTrashed()
            ->with('category:id,code')
            ->chunkById(200, function ($books) use (&$count, $progress): void {
                foreach ($books as $book) {
                    $book->save();
                    $count++;
                    $progress->advance();
                }
            });

        $progress->finish();

        $this->info('Nomor panggil diperbarui untuk '.$count.' buku.');

        return self::SUCCESS;
    }
}
