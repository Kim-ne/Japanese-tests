<?php

namespace Database\Factories;

use App\Models\ExamTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'template_id' => ExamTemplate::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'is_published' => false,
            'source_note' => 'original',
        ];
    }
}
