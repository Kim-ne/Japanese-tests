<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class LevelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->randomElement(array_keys(config('jlpt.levels'))),
            'name' => fn (array $attributes) => $attributes['code'],
            'sort_order' => fn (array $attributes) => 6 - (int) substr($attributes['code'], 1),
        ];
    }
}
