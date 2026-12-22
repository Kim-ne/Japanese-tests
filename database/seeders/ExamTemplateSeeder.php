<?php

namespace Database\Seeders;

use App\Models\Level;
use Illuminate\Database\Seeder;

class ExamTemplateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('jlpt.levels') as $levelCode => $structure) {
            $level = Level::query()->where('code', $levelCode)->firstOrFail();
            $template = $level->examTemplates()->firstOrCreate(
                ['name' => "JLPT {$levelCode}"],
                ['total_score' => config('jlpt.total_score'), 'pass_total_score' => $structure['pass_total_score']],
            );

            $groups = [];
            foreach ($structure['score_groups'] as $code => $scores) {
                $groups[$code] = $template->scoreGroups()->firstOrCreate(
                    ['code' => $code],
                    ['name' => config("jlpt.score_group_names.{$code}"), ...$scores],
                );
            }

            $sortOrder = 0;
            foreach ($structure['sections'] as $code => $attributes) {
                $section = $template->examSections()->firstOrCreate(
                    ['name' => config("jlpt.section_names.{$code}")],
                    [...$attributes, 'sort_order' => ++$sortOrder],
                );

                if ($levelCode === 'N5') {
                    foreach (config("jlpt.n5_sample_parts.{$code}", []) as $index => $part) {
                        $section->examParts()->firstOrCreate([
                            ...$part,
                            'score_group_id' => $groups['language_knowledge_reading']->id,
                            'sort_order' => $index + 1,
                        ]);
                    }
                }
            }
        }
    }
}
