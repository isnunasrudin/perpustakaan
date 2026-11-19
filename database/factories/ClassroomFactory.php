<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Major;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grade = fake()->randomElement([10, 11, 12]);

        return [
            'name' => 'Kelas '.fake()->unique()->numerify('#####'),
            'grade_level' => $grade,
            'major_id' => Major::factory(),
            'is_active' => true,
        ];
    }
}
