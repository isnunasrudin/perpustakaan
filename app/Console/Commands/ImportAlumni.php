<?php

namespace App\Console\Commands;

use App\Models\Alumnus;
use App\Models\Loan;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportAlumni extends Command
{
    protected $signature = 'sip:import-alumni
        {--write : Benar-benar menulis ke database (tanpa ini = dry-run)}
        {--with-loans : Ikutkan riwayat pinjaman alumni yang eksemplarnya masih ada}
        {--limit= : Batasi jumlah alumni untuk uji coba}';

    protected $description = 'Rekonstruksi data alumni dari SLiMS (nama dari system_log, riwayat dari loan)';

    public function handle(): int
    {
        try {
            DB::connection('slims')->getPdo();
        } catch (Throwable $exception) {
            $this->error('Tidak dapat terhubung ke database SLiMS: '.$exception->getMessage());

            return self::FAILURE;
        }

        $slims = DB::connection('slims');
        $write = (bool) $this->option('write');
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $this->info($write ? 'MODE: MENULIS ke database' : 'MODE: DRY-RUN (tidak ada perubahan)');

        /** @var array<string, array{name: ?string, date: ?Carbon}> $logNames */
        $logNames = [];
        $nameCount = 0;

        $slims->table('system_log')
            ->where('log_msg', 'like', '%DELETE member data%')
            ->orderBy('log_id')
            ->chunk(5000, function ($rows) use (&$logNames, &$nameCount): void {
                foreach ($rows as $row) {
                    if (preg_match('/member data \((.*)\) with ID \((.*)\)/u', (string) $row->log_msg, $matches) !== 1) {
                        continue;
                    }

                    $id = trim($matches[2]);

                    if ($id === '') {
                        continue;
                    }

                    $logNames[$id] = [
                        'name' => trim($matches[1]),
                        'date' => $row->log_date ? Carbon::parse($row->log_date) : null,
                    ];
                    $nameCount++;
                }
            });

        /** @var array<string, array{name: ?string, classroom: ?string}> $history */
        $history = [];

        $slims->table('loan_history')
            ->select(['member_id', 'member_name', 'member_type_name'])
            ->orderBy('loan_id')
            ->chunk(10000, function ($rows) use (&$history): void {
                foreach ($rows as $row) {
                    $history[(string) $row->member_id] = [
                        'name' => trim((string) $row->member_name) ?: null,
                        'classroom' => trim((string) $row->member_type_name) ?: null,
                    ];
                }
            });

        $orphanIds = $slims->table('loan')
            ->whereNotIn('member_id', $slims->table('member')->select('member_id'))
            ->distinct()
            ->orderBy('member_id')
            ->pluck('member_id')
            ->map(fn ($id): string => (string) $id)
            ->values();

        if ($limit !== null) {
            $orphanIds = $orphanIds->take($limit);
        }

        $this->line('alumni di SLiMS: '.$orphanIds->count().' · nama dari system_log: '.$nameCount.' · nama dari loan_history: '.count($history));

        $created = 0;
        $updated = 0;

        $orphanIds->chunk(200)->each(function ($ids) use ($write, $logNames, $history, &$created, &$updated): void {
            foreach ($ids as $id) {
                $name = $logNames[$id]['name'] ?? $history[$id]['name'] ?? ('Alumni '.$id);
                $classroom = $history[$id]['classroom'] ?? null;
                $transferredAt = $logNames[$id]['date'] ?? null;

                if (! $write) {
                    continue;
                }

                $alumnus = Alumnus::query()->updateOrCreate(
                    ['slims_member_id' => $id],
                    [
                        'name' => $name,
                        'username' => $id,
                        'nis_nip' => $id,
                        'classroom_name' => $classroom,
                        'transferred_at' => $transferredAt,
                        'notes' => 'Impor riwayat SLiMS',
                    ],
                );

                $alumnus->wasRecentlyCreated ? $created++ : $updated++;
            }
        });

        $this->line($write
            ? 'alumni dibuat: '.$created.' · diperbarui: '.$updated
            : 'dry-run: '.$orphanIds->count().' alumni akan dibuat/diperbarui');

        if (! $write) {
            return self::SUCCESS;
        }

        if ($this->option('with-loans')) {
            $this->importLoans($orphanIds->all());
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $memberIds
     */
    private function importLoans(array $memberIds): void
    {
        $slims = DB::connection('slims');

        $itemIds = $slims->table('item')->pluck('item_id', 'item_code')->all();
        $copies = DB::table('book_copies')->whereNotNull('slims_item_id')->pluck('id', 'slims_item_id')->all();
        $alumniIds = Alumnus::query()->whereIn('slims_member_id', $memberIds)->pluck('id', 'slims_member_id')->all();
        $existing = DB::table('loans')->whereNotNull('slims_loan_id')->pluck('slims_loan_id')->all();
        $existing = array_flip($existing);

        $created = 0;
        $skipped = 0;

        $slims->table('loan')
            ->whereIn('member_id', $memberIds)
            ->orderBy('loan_id')
            ->chunk(2000, function ($rows) use ($itemIds, $copies, $alumniIds, $existing, &$created, &$skipped): void {
                $batch = [];

                foreach ($rows as $row) {
                    $alumniId = $alumniIds[(string) $row->member_id] ?? null;
                    $itemId = $itemIds[trim((string) $row->item_code)] ?? null;
                    $copyId = $itemId !== null ? ($copies[$itemId] ?? null) : null;

                    if ($alumniId === null || $copyId === null || isset($existing[$row->loan_id])) {
                        $skipped++;

                        continue;
                    }

                    $borrowedAt = $this->date($row->loan_date);
                    $returnedAt = $this->date($row->return_date);

                    if ($borrowedAt === null) {
                        $skipped++;

                        continue;
                    }

                    $batch[] = [
                        'slims_loan_id' => $row->loan_id,
                        'code' => 'SLIMS-'.$row->loan_id,
                        'book_copy_id' => $copyId,
                        'borrower_type' => Alumnus::class,
                        'borrower_id' => $alumniId,
                        'borrowed_at' => $borrowedAt,
                        'due_at' => $this->date($row->due_date) ?? $borrowedAt,
                        'returned_at' => $returnedAt,
                        'extensions_count' => min(255, (int) ($row->renewed ?? 0)),
                        'status' => $returnedAt !== null ? 'dikembalikan' : 'dipinjam',
                        'notes' => 'Impor riwayat SLiMS',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    $existing[$row->loan_id] = true;
                }

                if ($batch !== []) {
                    Loan::query()->insertOrIgnore($batch);
                    $created += count($batch);
                }
            });

        $this->line('riwayat pinjaman alumni diimpor: '.$created.' · dilewati: '.$skipped);
    }

    private function date(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        return Carbon::parse($value)->toDateTimeString();
    }
}
