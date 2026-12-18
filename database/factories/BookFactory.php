<?php

namespace Database\Factories;

use App\Enums\BookSkill;
use App\Models\Level;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'level_id' => Level::factory(),
            'code' => fake()->unique()->lexify('book_????????'),
            'title' => fake()->words(3, true),
            'skill' => BookSkill::Mixed,
            'sort_order' => 1,
        ];
    }
}
