<?php

namespace Database\Factories;

use App\Models\CollectionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CollectionType> */
class CollectionTypeFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => fake()->unique()->bothify('T###'), 'name' => fake()->unique()->word()];
    }
}
