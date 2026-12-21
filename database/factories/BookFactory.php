<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\CollectionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->unique()->sentence(4)),

            'published_year' => fake()->numberBetween(2005, (int) date('Y')),
            'isbn' => fake()->optional()->isbn13(),
            'collection_type_id' => CollectionType::factory(),
            'ddc_code' => fake()->numerify('###.##'),
            'language' => 'Indonesia',
            'pages' => fake()->numberBetween(60, 600),
            'synopsis' => fake()->optional()->paragraph(),
        ];
    }
}
