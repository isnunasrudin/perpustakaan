<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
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
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'published_year' => fake()->numberBetween(2005, (int) date('Y')),
            'isbn' => fake()->optional()->isbn13(),
            'category_id' => Category::factory(),
            'ddc_code' => fake()->numerify('###.##'),
            'language' => 'Indonesia',
            'pages' => fake()->numberBetween(60, 600),
            'synopsis' => fake()->optional()->paragraph(),
        ];
    }
}
