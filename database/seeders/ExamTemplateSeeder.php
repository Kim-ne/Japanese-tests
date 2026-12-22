<?php

namespace Database\Seeders;

use App\Models\Level;
use Illuminate\Database\Seeder;

class ExamTemplateSeeder extends Seeder
{
    public const TEMPLATE_NAME = 'JLPT N5';

    public function run(): void
    {
        $level = Level::query()->where('code', 'N5')->firstOrFail();
        $structure = config('jlpt.levels.N5');
        $sample = config('jlpt.n5_sample');
        $template = $level->examTemplates()->firstOrCreate(
            ['name' => self::TEMPLATE_NAME],
            ['total_score' => config('jlpt.total_score'), 'pass_total_score' => $structure['pass_total_score']],
        );

        $groups = [];
        foreach ($structure['score_groups'] as $code => $scores) {
            $groups[$code] = $template->scoreGroups()->firstOrCreate(
                ['code' => $code],
                ['name' => $sample['score_group_names'][$code], ...$scores],
            );
        }

        $sortOrder = 0;
        foreach ($structure['sections'] as $code => $attributes) {
            $section = $template->examSections()->firstOrCreate(
                ['name' => $sample['sections'][$code]['name']],
                [...$attributes, 'sort_order' => ++$sortOrder],
            );

            foreach ($sample['sections'][$code]['parts'] as $index => $part) {
                $section->examParts()->firstOrCreate(
                    ['type' => $part['type']],
                    [...$part, 'score_group_id' => $groups['language_knowledge_reading']->id, 'sort_order' => $index + 1],
                );
            }
        }
    }
}
