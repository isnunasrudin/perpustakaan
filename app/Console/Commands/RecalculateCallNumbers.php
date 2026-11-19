<?php

namespace App\Console\Commands;

use App\Models\Book;
use Illuminate\Console\Command;

class RecalculateCallNumbers extends Command
{
    protected $signature = 'sip:call-numbers';

    protected $description = 'Menghitung ulang nomor panggil seluruh buku';

    public function handle(): int
    {
        $count = 0;

        Book::withTrashed()
            ->with('category:id,code')
            ->chunkById(200, function ($books) use (&$count): void {
                foreach ($books as $book) {
                    $book->saveQuietly();
                    $count++;
                }
            });

        $this->info('Nomor panggil diperbarui untuk '.$count.' buku.');

        return self::SUCCESS;
    }
}
