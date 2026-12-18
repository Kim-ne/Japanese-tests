<?php

namespace Database\Factories;

use App\Models\Exam;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'part_id' => function (array $attributes): int {
                $template = Exam::query()->findOrFail($attributes['exam_id'])->template;
                $level = config("jlpt.levels.{$template->level->code}");
                $sectionCode = array_key_first($level['sections']);
                $groupCode = array_key_first($level['score_groups']);

                $section = $template->examSections()->firstOrCreate(
                    ['name' => $sectionCode],
                    [...$level['sections'][$sectionCode], 'sort_order' => 1],
                );
                $group = $template->scoreGroups()->firstOrCreate(
                    ['code' => $groupCode],
                    [...$level['score_groups'][$groupCode], 'name' => $groupCode],
                );

                return $section->examParts()->firstOrCreate(
                    ['mondai_no' => 1],
                    [
                        'score_group_id' => $group->id,
                        'type' => 'vocabulary',
                        'instruction' => 'Chọn một đáp án.',
                        'sort_order' => 1,
                    ],
                )->id;
            },
            'content' => fake()->sentence(),
            'points' => 1,
            'sort_order' => 1,
        ];
    }
}
