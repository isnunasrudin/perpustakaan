<?php

namespace Database\Factories;

use App\Enums\FineType;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fine>
 */
class FineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory(),
            'user_id' => User::factory(),
            'type' => FineType::Terlambat,
            'amount' => fake()->numberBetween(1, 12) * 500,
            'paid_amount' => 0,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'paid_amount' => $attributes['amount'] ?? 0,
            'paid_at' => now(),
        ]);
    }
}
