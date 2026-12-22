<?php

namespace App\Services;

use App\Enums\CopyStatus;
use App\Enums\FineType;
use App\Enums\LoanStatus;
use App\Enums\Role;
use App\Exceptions\CirculationException;
use App\Models\BookCopy;
use App\Models\CollectionType;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\LoanRule;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CirculationService
{
    public function __construct(private readonly FineCalculator $fines) {}

    /**
     * Catat peminjaman baru. Seluruh pengecekan dilakukan ulang di dalam
     * transaksi dengan baris eksemplar dikunci agar tidak terjadi peminjaman ganda.
     */
    public function borrow(BookCopy $copy, User $member, User $officer, ?string $notes = null): Loan
    {
        return DB::transaction(function () use ($copy, $member, $officer, $notes): Loan {
            $locked = BookCopy::query()->with('book.category')->lockForUpdate()->findOrFail($copy->getKey());

            $rule = LoanRule::for($member->role, $locked->book?->category_id, $locked->book?->collection_type_id);

            $this->ensureBorrowable($locked, $member, $rule);

            $loan = Loan::query()->create([
                'code' => $this->nextCode(),
                'book_copy_id' => $locked->id,
                'borrower_type' => $member::class,
                'borrower_id' => $member->id,
                'borrowed_at' => now(),
                'due_at' => now()->addDays(max(1, $rule->loan_days)),
                'status' => LoanStatus::Dipinjam,
                'borrowed_by' => $officer->id,
                'notes' => $notes,
            ]);

            $locked->update(['status' => CopyStatus::Dipinjam]);

            return $loan->load(['copy.book', 'borrower']);
        });
    }

    /**
     * Catat pengembalian beserta denda keterlambatan bila ada.
     *
     * @return array{loan: Loan, fine: Fine|null}
     */
    public function returnBook(
        Loan $loan,
        User $officer,
        bool $payFine = false,
        ?string $waiveReason = null,
        ?string $notes = null,
    ): array {
        return DB::transaction(function () use ($loan, $officer, $payFine, $waiveReason, $notes): array {
            /** @var Loan $locked */
            $locked = Loan::query()->with(['copy.book.category', 'borrower'])->lockForUpdate()->findOrFail($loan->getKey());

            if (! $locked->isActive()) {
                throw new CirculationException('Pinjaman '.$locked->code.' sudah tidak aktif (status: '.$locked->status->label().').');
            }

            $locked->forceFill([
                'returned_at' => now(),
                'returned_to' => $officer->id,
                'status' => LoanStatus::Dikembalikan,
                'notes' => filled($notes)
                    ? trim(($locked->notes ? $locked->notes.' — ' : '').$notes)
                    : $locked->notes,
            ])->save();

            if ($locked->copy->status === CopyStatus::Dipinjam) {
                $locked->copy->update(['status' => CopyStatus::Tersedia]);
            }

            $amount = $this->fines->lateAmount($locked);
            $fine = null;

            if ($amount > 0) {
                $fine = Fine::query()->create([
                    'loan_id' => $locked->id,
                    'borrower_type' => $locked->borrower_type,
                    'borrower_id' => $locked->borrower_id,
                    'type' => FineType::Terlambat,
                    'amount' => $amount,
                    'paid_amount' => 0,
                ]);

                if ($payFine) {
                    $this->settleFine($fine, $officer);
                } elseif (filled($waiveReason)) {
                    $this->waiveFine($fine, (string) $waiveReason, $officer);
                }
            }

            Cache::forget('fines.accruing.summary');

            return ['loan' => $locked, 'fine' => $fine];
        });
    }

    /**
     * Perpanjang masa pinjam. Ditolak bila sudah terlambat atau kuota habis.
     */
    public function extend(Loan $loan, User $officer): Loan
    {
        return DB::transaction(function () use ($loan, $officer): Loan {
            /** @var Loan $locked */
            $locked = Loan::query()->with(['copy.book.category', 'borrower'])->lockForUpdate()->findOrFail($loan->getKey());

            if (! $locked->isActive()) {
                throw new CirculationException('Pinjaman '.$locked->code.' sudah tidak aktif sehingga tidak dapat diperpanjang.');
            }

            if ($locked->isOverdue()) {
                throw new CirculationException('Pinjaman '.$locked->code.' sudah melewati jatuh tempo. Selesaikan pengembalian (dan denda) terlebih dahulu.');
            }

            $rule = LoanRule::for($locked->borrower?->role, $locked->copy->book?->category_id, $locked->copy->book?->collection_type_id);

            $max = max(0, $rule->max_extensions);

            if ($locked->extensions_count >= $max) {
                throw new CirculationException('Batas perpanjangan untuk koleksi ini sudah tercapai ('.$max.' kali).');
            }

            $previous = $locked->due_at;
            $newDue = $previous->copy()->addDays(max(1, $rule->loan_days));

            $locked->forceFill([
                'due_at' => $newDue,
                'extensions_count' => $locked->extensions_count + 1,
            ])->save();

            LoanExtension::query()->create([
                'loan_id' => $locked->id,
                'previous_due_at' => $previous,
                'new_due_at' => $newDue,
                'approved_by' => $officer->id,
            ]);

            Cache::forget('fines.accruing.summary');

            return $locked;
        });
    }

    /**
     * Tandai buku hilang: eksemplar tidak kembali, dikenakan denda seharga buku.
     *
     * @return array{loan: Loan, fine: Fine}
     */
    public function markLost(Loan $loan, User $officer, ?string $notes = null): array
    {
        return DB::transaction(function () use ($loan, $officer, $notes): array {
            /** @var Loan $locked */
            $locked = Loan::query()->with(['copy.book.category', 'borrower'])->lockForUpdate()->findOrFail($loan->getKey());

            if (! $locked->isActive()) {
                throw new CirculationException('Pinjaman '.$locked->code.' sudah tidak aktif.');
            }

            $locked->forceFill([
                'returned_at' => now(),
                'returned_to' => $officer->id,
                'status' => LoanStatus::Hilang,
                'notes' => filled($notes)
                    ? trim(($locked->notes ? $locked->notes.' — ' : '').$notes)
                    : $locked->notes,
            ])->save();

            $locked->copy->update([
                'status' => CopyStatus::Hilang,
                'condition_note' => $notes ?: 'Dilaporkan hilang saat dipinjam',
            ]);

            $fine = Fine::query()->create([
                'loan_id' => $locked->id,
                'borrower_type' => $locked->borrower_type,
                'borrower_id' => $locked->borrower_id,
                'type' => FineType::Hilang,
                'amount' => (int) ($locked->copy->price ?? 0),
                'paid_amount' => 0,
            ]);

            Cache::forget('fines.accruing.summary');

            Cache::forget('fines.accruing.summary');

            return ['loan' => $locked, 'fine' => $fine];
        });
    }

    /**
     * Tandai denda lunas.
     */
    public function settleFine(Fine $fine, User $officer): Fine
    {
        $fine->forceFill([
            'paid_amount' => $fine->amount,
            'paid_at' => now(),
            'processed_by' => $officer->id,
        ])->save();

        return $fine;
    }

    /**
     * Bebaskan denda dengan alasan tertulis.
     */
    public function waiveFine(Fine $fine, string $reason, User $officer): Fine
    {
        $fine->forceFill([
            'paid_amount' => $fine->amount,
            'paid_at' => now(),
            'waived_reason' => $reason,
            'processed_by' => $officer->id,
        ])->save();

        return $fine;
    }

    /**
     * Aturan bawaan peran (kategori apa pun) untuk tampilan ringkas.
     */
    public function defaultRule(User $member): LoanRule
    {
        return LoanRule::defaultFor($member->role);
    }

    public function ruleFor(User $member, ?int $categoryId = null, ?int $collectionTypeId = null): LoanRule
    {
        return LoanRule::for($member->role, $categoryId, $collectionTypeId);
    }

    public function maxBooks(User $member): int
    {
        return max(1, $this->defaultRule($member)->max_books);
    }

    public function loanDays(User $member): int
    {
        return max(1, $this->defaultRule($member)->loan_days);
    }

    public function maxExtensionsForLoan(Loan $loan): int
    {
        $loan->loadMissing(['borrower', 'copy.book']);

        return max(0, LoanRule::for(
            $loan->borrower?->role ?? Role::Siswa,
            $loan->copy?->book?->category_id,
            $loan->copy?->book?->collection_type_id,
        )->max_extensions);
    }

    public function maxExtensions(User $member): int
    {
        return max(0, $this->defaultRule($member)->max_extensions);
    }

    /**
     * Jumlah pinjaman aktif anggota pada satu kategori.
     */
    public function activeCountInCategory(User $member, ?int $categoryId): int
    {
        return $member->loans()
            ->active()
            ->whereHas('copy.book', fn ($query) => $query->where('category_id', $categoryId))
            ->count();
    }

    /**
     * Ringkasan aturan yang berlaku untuk anggota beserta pemakaiannya.
     *
     * @return array<int, array{rule_id: int|null, collection_type: array|null, category: array|null, label: string, max: int, used: int, days: int, extensions: int, fine: int}>
     */
    public function ruleSummary(User $member): array
    {
        $role = $member->role->loanRuleRole();
        $rules = LoanRule::query()
            ->active()
            ->where('role', $role->value)
            ->with(['category:id,code,name', 'collectionType:id,code,name'])
            ->get()
            ->sortBy(fn (LoanRule $rule) => $rule->category_id === null && $rule->collection_type_id === null ? 0 : 1)
            ->values();

        $specific = $rules->filter(fn (LoanRule $rule): bool => $rule->category_id !== null || $rule->collection_type_id !== null);
        $default = $rules->first(fn (LoanRule $rule): bool => $rule->category_id === null && $rule->collection_type_id === null) ?? LoanRule::fallback($role);
        $defaultRules = CollectionType::query()->whereNotIn('id', $specific->pluck('collection_type_id')->filter())->orderBy('code')->get()
            ->map(function (CollectionType $type) use ($default): LoanRule {
                $rule = clone $default;
                $rule->collection_type_id = $type->id;
                $rule->setRelation('collectionType', $type);

                return $rule;
            });
        $rules = $defaultRules->concat($specific);

        return $rules->map(function (LoanRule $rule) use ($member): array {
            $used = $this->activeCountForRule($member, $rule);

            return [
                'rule_id' => $rule->id,
                'collection_type' => $rule->collectionType?->only(['id', 'name']),
                'category' => $rule->category?->only(['id', 'name']),
                'label' => $rule->collectionType?->name ?? ($rule->category ? 'DDC '.$rule->category->code.' — '.$rule->category->name : 'Semua koleksi (bawaan)'),
                'max' => max(1, $rule->max_books),
                'used' => $used,
                'days' => max(1, $rule->loan_days),
                'extensions' => max(0, $rule->max_extensions),
                'fine' => max(0, $rule->fine_per_day),
            ];
        })->all();
    }

    private function activeCountForRule(User $member, LoanRule $rule, ?int $defaultTypeId = null): int
    {
        if ($rule->collection_type_id !== null || ($rule->category_id === null && $defaultTypeId !== null)) {
            $typeId = $rule->collection_type_id ?? $defaultTypeId;

            return $member->loans()->active()->whereHas('copy.book', fn ($query) => $query->where('collection_type_id', $typeId))->count();
        }

        return $rule->category_id !== null
            ? $this->activeCountInCategory($member, $rule->category_id)
            : $member->loans()->active()->count();
    }

    public function activeLoanCount(User $member): int
    {
        return $member->loans()->active()->count();
    }

    public function overdueLoanCount(User $member): int
    {
        return $member->loans()->overdue()->count();
    }

    public function outstandingFineTotal(User $member): int
    {
        return (int) $member->fines()->unpaid()->sum(DB::raw('amount - paid_amount'));
    }

    protected function ensureBorrowable(BookCopy $copy, User $member, LoanRule $rule): void
    {
        if ($copy->book === null) {
            throw new CirculationException('Data buku untuk eksemplar '.$copy->inventory_code.' tidak ditemukan.');
        }

        if (! $copy->isAvailable()) {
            throw new CirculationException('Eksemplar '.$copy->inventory_code.' tidak dapat dipinjam (status: '.$copy->status->label().').');
        }

        if (! $member->is_active) {
            throw new CirculationException('Akun '.$member->name.' tidak aktif.');
        }

        if (! $member->role->canBorrow()) {
            throw new CirculationException('Akun dengan peran '.$member->role->label().' tidak dapat meminjam buku.');
        }

        $overdue = $this->overdueLoanCount($member);

        if ($overdue > 0) {
            throw new CirculationException($member->name.' masih memiliki '.$overdue.' pinjaman terlambat. Selesaikan pengembaliannya terlebih dahulu.');
        }

        $outstanding = $this->outstandingFineTotal($member);

        if ($outstanding > 0) {
            throw new CirculationException($member->name.' masih memiliki denda belum lunas sebesar '.formatRupiah($outstanding).'.');
        }

        $max = max(1, $rule->max_books);
        $active = $this->activeCountForRule($member, $rule, $copy->book->collection_type_id);

        if ($active >= $max) {
            $categoryName = $rule->collectionType?->name ?? ($rule->category?->name ?? $copy->book->collectionType?->name ?? 'jenis koleksi ini');

            throw new CirculationException(
                'Batas peminjaman '.$member->name.' untuk '.$categoryName.' sudah tercapai ('.$active.'/'.$max.' eksemplar).'
            );
        }
    }

    protected function nextCode(): string
    {
        $prefix = 'PJM-'.now()->format('Ymd').'-';

        $last = Loan::query()
            ->whereLike('code', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $number = $last === null ? 1 : (int) substr($last, (int) strrpos($last, '-') + 1) + 1;

        return $prefix.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}
