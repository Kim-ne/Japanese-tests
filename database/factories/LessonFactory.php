<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

class LessonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'number' => fake()->unique()->numberBetween(1, 1000),
            'title' => fake()->words(3, true),
            'sort_order' => fn (array $attributes) => $attributes['number'],
        ];
    }
}
