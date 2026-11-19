<?php

namespace Database\Factories;

use App\Models\Major;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Major>
 */
class MajorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = strtoupper(fake()->unique()->lexify('???'));
        $name = 'Konsentrasi '.fake()->unique()->words(2, true);

        return [
            'code' => $code,
            'name' => $name,
            'is_active' => true,
        ];
    }
}
