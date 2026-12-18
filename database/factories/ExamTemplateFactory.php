<?php

namespace Database\Factories;

use App\Models\Level;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'level_id' => Level::factory(),
            'name' => fake()->words(3, true),
            'total_score' => config('jlpt.total_score'),
            'pass_total_score' => function (array $attributes): int {
                $level = Level::query()->findOrFail($attributes['level_id']);

                return config("jlpt.levels.{$level->code}.pass_total_score");
            },
        ];
    }
}
