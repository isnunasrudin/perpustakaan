<?php

namespace Database\Factories;

use App\Enums\LoanStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $borrowedAt = Carbon::instance(fake()->dateTimeBetween('-2 months', 'now'));

        return [
            'code' => 'PJM-'.fake()->unique()->numerify('########-####'),
            'book_copy_id' => BookCopy::factory(),
            'borrower_type' => User::class,
            'borrower_id' => User::factory(),
            'borrowed_at' => $borrowedAt,
            'due_at' => $borrowedAt->copy()->addDays(7),
            'extensions_count' => 0,
            'status' => LoanStatus::Dipinjam,
        ];
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LoanStatus::Dikembalikan,
            'returned_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'due_at' => now()->subDays(fake()->numberBetween(1, 10)),
        ]);
    }
}
