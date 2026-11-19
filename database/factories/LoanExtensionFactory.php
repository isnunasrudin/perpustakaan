<?php

namespace Database\Factories;

use App\Models\Loan;
use App\Models\LoanExtension;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<LoanExtension>
 */
class LoanExtensionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $previous = Carbon::instance(fake()->dateTimeBetween('-1 month', 'now'));

        return [
            'loan_id' => Loan::factory(),
            'previous_due_at' => $previous,
            'new_due_at' => $previous->copy()->addDays(7),
        ];
    }
}
