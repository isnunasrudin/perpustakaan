<?php

namespace Database\Factories;

use App\Enums\BookSource;
use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'inventory_code' => strtoupper(fake()->unique()->bothify('??#-####-####')),
            'source' => fake()->randomElement(BookSource::cases()),
            'acquired_at' => fake()->dateTimeBetween('-5 years'),
            'price' => fake()->numberBetween(35, 250) * 1000,
            'shelf_location' => strtoupper(fake()->bothify('R-###-##')),
            'status' => CopyStatus::Tersedia,
        ];
    }
}
