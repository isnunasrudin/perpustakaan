<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Loan;
use App\Models\LoanRule;
use Carbon\CarbonInterface;

class FineCalculator
{
    /**
     * Cache aturan per kombinasi peran|kategori selama satu request.
     *
     * @var array<string, LoanRule>
     */
    private static array $rules = [];

    /**
     * Tarif denda harian sesuai aturan peran × kategori dari pinjaman.
     */
    public function rateFor(Loan $loan): int
    {
        return max(0, $this->ruleFor($loan)->fine_per_day);
    }

    /**
     * Jumlah hari keterlambatan. Dihitung per tanggal: kembali pada hari jatuh
     * tempo tidak dikenakan denda, kembali sehari setelahnya = 1 hari.
     */
    public function lateDays(Loan $loan, ?CarbonInterface $until = null): int
    {
        $end = $until ?? $loan->returned_at ?? now();

        if ($end->lessThanOrEqualTo($loan->due_at)) {
            return 0;
        }

        return (int) $loan->due_at->copy()->startOfDay()->diffInDays($end->copy()->startOfDay());
    }

    /**
     * Denda keterlambatan setelah dibatasi persentase harga buku.
     */
    public function lateAmount(Loan $loan, ?CarbonInterface $until = null): int
    {
        $days = $this->lateDays($loan, $until);

        if ($days === 0) {
            return 0;
        }

        $rate = $this->rateFor($loan);
        $amount = $rate > intdiv(PHP_INT_MAX, $days) ? PHP_INT_MAX : $days * $rate;

        return $this->capFor($loan, $amount);
    }

    /**
     * Batasi nominal denda dengan persentase harga eksemplar.
     */
    public function capFor(Loan $loan, int $amount): int
    {
        $price = (int) ($loan->copy?->price ?? 0);

        if ($price <= 0) {
            return $amount;
        }

        $percent = max(0, $this->ruleFor($loan)->fine_max_percent);

        if ($percent <= 0) {
            return $amount;
        }

        $cap = floor($price * $percent / 100);

        return $cap >= $amount ? $amount : (int) $cap;
    }

    /**
     * Ringkasan perhitungan untuk ditampilkan di UI.
     *
     * @return array{days: int, rate: int, amount: int}
     */
    public function summary(Loan $loan, ?CarbonInterface $until = null): array
    {
        return [
            'days' => $this->lateDays($loan, $until),
            'rate' => $this->rateFor($loan),
            'amount' => $this->lateAmount($loan, $until),
        ];
    }

    private function ruleFor(Loan $loan): LoanRule
    {
        $loan->loadMissing(['borrower', 'copy.book']);

        return LoanRule::for(
            $loan->borrower?->role ?? Role::Siswa,
            $loan->copy?->book?->category_id,
            $loan->copy?->book?->collection_type_id,
        );
    }
}
